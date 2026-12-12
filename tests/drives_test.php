<?php
// Prüfstand GetDrives/GetDriveOdometer gegen einen lokalen Testserver: php tests/drives_test.php
declare(strict_types=1);
require __DIR__ . '/stubs.php';
if (!defined('KL_WARNING')) { define('KL_WARNING', 10206); }
require dirname(__DIR__) . '/TessieVehicle/module.php';

$router = tempnam(sys_get_temp_dir(), 'drv') . '.php';
file_put_contents($router, <<<'PHP'
<?php
$p = parse_url($_SERVER['REQUEST_URI']);
parse_str($p['query'] ?? '', $q);
header('Content-Type: application/json');
if (($_SERVER['HTTP_AUTHORIZATION'] ?? '') !== 'Bearer T') { http_response_code(401); echo '{}'; return; }
if (str_ends_with($p['path'], '/drives')) {
    echo json_encode(['results' => [['id' => 7, 'started_at' => 100, 'ended_at' => 200, 'starting_location' => 'A', 'ending_location' => 'B', 'odometer_distance' => 10.0, 'tag' => null, 'km_param' => $q['distance_format']]]]);
} else {
    $f = (int)$q['from'] === 1 ? 1 / 1.609344 : 1.0; // from=1: Fahrweg in Meilen
    echo json_encode(['results' => [['odometer' => 5000 * $f], ['odometer' => 5010 * $f]]]);
}
PHP);
$s = stream_socket_server('tcp://127.0.0.1:0');
$port = (int)substr(strrchr(stream_socket_get_name($s, false), ':'), 1);
fclose($s);
$proc = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", $router], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
usleep(400000);

$fails = 0; $checks = 0;
function check(string $label, bool $ok, string $detail = ''): void { global $fails, $checks; $checks++; if (!$ok) { $fails++; } echo ($ok ? 'OK   ' : 'FAIL ') . $label . ($ok ? '' : '  -> ' . $detail) . "\n"; }

$m = new TessieVehicle(1);
$m->props = ['VIN' => 'V', 'ApiBase' => "http://127.0.0.1:$port"];
$r = json_decode($m->GetDrives(0, 1000), true);
check('ohne Zugangsschlüssel: ok=false', $r['ok'] === false && $r['error'] !== null);
$m->attrs['ApiTokenSecret'] = 'T';
$r = json_decode($m->GetDrives(0, 1000), true);
check('Vertrag drives 1.0 mit Fahrt in km', $r['ok'] && $r['contractType'] === 'drives' && $r['drives'][0]['id'] === '7' && $r['drives'][0]['distanceKm'] == 10.0, json_encode($r));
$o = json_decode($m->GetDriveOdometer(1000, 2000, 1.0), true);
check('kurze Fahrt, Einheit noch unbekannt: kein Schätzwert', $o['ok'] === false);
$o = json_decode($m->GetDriveOdometer(1, 2000, 10.0), true);
check('Fahrweg in Meilen erkannt und umgerechnet', $o['ok'] && abs($o['startKm'] - 5000) < 0.2 && abs($o['endKm'] - 5010) < 0.2, json_encode($o));
$o = json_decode($m->GetDriveOdometer(1000, 2000, 10.0), true);
check('Fahrweg in km erkannt', $o['ok'] && $o['endKm'] == 5010.0, json_encode($o));
$m->attrs['ApiTokenSecret'] = 'falsch';
check('abgelehnter Zugriff: ok=false', json_decode($m->GetDrives(0, 1), true)['ok'] === false);

proc_terminate($proc);
unlink($router);
echo "\n$checks Prüfungen, $fails Fehler\n";
exit($fails ? 1 : 0);
