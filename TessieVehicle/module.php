<?php
declare(strict_types=1);

require_once __DIR__ . '/libs/TessieTelemetryNamesEn.php';

class TessieVehicle extends IPSModule
{
    // Eigene GUID (module.json "id") - für IPS_GetInstanceListByModuleID() bei der
    // Geschwister-Instanz-Synchronisierung des Ausblenden-Zustands (siehe PropagateDismiss()).
    private const SELF_MODULE_ID = '{3F1F7E31-8BA0-4B8F-9B62-47DAD7A0B6C9}';
    // Grün für automatisch übernommene Werte (🔗-Statuszeilen, SUITE.md "Wert kommt automatisch"); -1 = Standardfarbe.
    private const AUTO_COLOR = 0x2E8B3D;
    // library.json "id" - für IPS_GetLibrary() in AckNews() (tatsächlich installierte Version).
    private const LIBRARY_GUID = '{A9E66B36-2E8F-4F52-9E4D-1A1D2F0E6F40}';

    // -------------------- Variable Idents (Aktionen) --------------------
    private const ACT_LOCKED                = 'act_locked';
    private const ACT_CLIMATE               = 'act_climate';
    private const ACT_START_CHARGING        = 'act_charging';
    private const ACT_CHARGE_LIMIT          = 'act_charge_limit';
    private const ACT_CHARGING_AMPS_REQUEST = 'act_charging_amps';
    private const ACT_FLASH                 = 'act_flash';
    private const ACT_HONK                  = 'act_honk';


    private const ACT_SENTRY_MODE            = 'act_sentry';
    private const ACT_VALET_MODE             = 'act_valet';
    private const ACT_DEFROST                = 'act_defrost';
    private const ACT_STEERING_WHEEL_HEATER  = 'act_steering_wheel';
    private const ACT_TEMP_DRIVER            = 'act_temp_driver';
    private const ACT_TEMP_PASSENGER         = 'act_temp_passenger';
    private const ACT_SEAT_HEAT_DRIVER       = 'act_seat_heat_driver';
    private const ACT_SEAT_HEAT_PASSENGER    = 'act_seat_heat_passenger';
    private const ACT_OPEN_CHARGE_PORT       = 'act_open_charge_port';
    private const ACT_CLOSE_CHARGE_PORT      = 'act_close_charge_port';
    private const ACT_VENT_WINDOWS           = 'act_vent_windows';
    private const ACT_CLOSE_WINDOWS          = 'act_close_windows';
    private const ACT_CLIMATE_KEEPER_MODE               = 'act_climate_keeper_mode';
    private const ACT_COP_ENABLED               = 'act_cop_enabled';
    private const ACT_COP_FAN_ONLY               = 'act_cop_fan_only';
    private const ACT_COP_TEMP               = 'act_cop_temp';
    private const ACT_BIO_DEFENSE               = 'act_bio_defense';
    private const ACT_HOMELINK               = 'act_homelink';
    private const ACT_FRONT_TRUNK               = 'act_front_trunk';
    private const ACT_REAR_TRUNK               = 'act_rear_trunk';


    // -------------------- Umrechnung (Einheiten) --------------------
    private const MI_TO_KM   = 1.609344;
    private const MPH_TO_KMH = 1.609344;

    // -------------------- Variable Idents (Status) --------------------
    private const STAT_CHARGING_AMPS_ACTUAL = 'stat_charge_amps_actual';
    private const STAT_CHARGING_AMPS_MAX    = 'stat_charge_amps_max';
    private const STAT_AC_CHARGING_POWER    = 'stat_ac_charging_power';
    private const STAT_AT_HOME              = 'stat_at_home';
    private const STAT_LOCATION_NAME        = 'stat_location_name';
    private const GEO_IDENT_PREFIX          = 'stat_geo_';

    // -------------------- Timer --------------------
    private const TIMER_UPDATE = 'UpdateTimer';

    // -------------------- Kategorien (Links) --------------------
    // ACHTUNG Kennungen: Aus diesen Werten werden die Idents der Kategorien gebildet (IDENT_PURP_PREFIX .
    // makeIdent()) - nicht aendern, sonst entstehen auf Bestandsinstanzen doppelte Kategorien.
    // Der angezeigte Name kommt aus purposeLabel().
    private const PURPOSE_CHARGING = 'Laden';
    private const PURPOSE_CLIMATE  = 'Klima';
    private const PURPOSE_SECURITY = 'Sicherheit';
    private const PURPOSE_OTHER    = 'Sonstiges';

    // -------------------- Attribute --------------------
    private const ATTR_VEHICLE_NAME        = 'VehicleName';
    private const ATTR_LAST_LINKS_LOCATION = 'LastLinksLocation';
    private const ATTR_TELEMETRY_REGISTRY  = 'TelemetryRegistry';
    private const ATTR_GEO_STATE           = 'GeoState';
    private const ATTR_RULE_STATE          = 'RuleState';
    private const ATTR_REVIEW_HINT_GONE    = 'ReviewHintDismissed';
    private const ATTR_PURPOSE_INTRO_GONE  = 'PurposeIntroGone';
    private const ATTR_SEEN_NEWS           = 'SeenNews';
    private const ATTR_LAST_TELEMETRY_AT   = 'LastTelemetryAt';
    private const ATTR_API_ERROR_STREAK    = 'ApiErrorStreak';
    // Letzter von Tessie gemeldeter Schlaf-/Wachzustand ('asleep'/'waiting_for_sleep'/'awake',
    // per /status-Endpunkt - siehe getVehicleStatus()), fuer GetVehicleState() gespeichert.
    private const ATTR_LAST_VEHICLE_STATUS = 'LastVehicleStatus';

    // -------------------- Status-Codes (sichtbar ohne Log-Zugriff) --------------------
    // 102 = Aktiv (IP-Symcon-Standard). Eigene Codes bewusst oberhalb 200 (Konvention:
    // 1xx = Systemzustände, 2xx = modulspezifische Fehler-/Warnzustände).
    private const STATUS_API_ERROR       = 201; // Zugangsschlüssel ungültig / API wiederholt nicht erreichbar
    private const STATUS_TELEMETRY_STALE = 203; // Telemetrie seit TELEMETRY_STALE_AFTER Sekunden nicht aktualisiert (Warnung, kein harter Fehler)
    // Schwelle orientiert an der bekannten ~15-Minuten-Sendehäufigkeit seltener Telemetriewerte.
    private const TELEMETRY_STALE_AFTER  = 900;

    private const FORUM_THREAD_URL = 'https://community.symcon.de/t/modul-tessie-tesla-fahrzeuge-in-ip-symcon-steuerung-telemetrie-kachel/143995';
    private const LICENSE_URL = 'https://github.com/DG65/NRGTessie/blob/main/LICENSE';
    private const PAYPAL_URL = 'https://paypal.me/DietmarGureth';

    // NEWS_VERSIONS statt einzelnem NEWS_VERSION/NEWS_ITEMS (Verbund-Konvention, Dashboard/
    // Dietmar 23.09.2026, SUITE.md "Einheitliche Formular-Optik"): Schlüssel = Versionsnummer
    // ohne Beta-/Build-Suffix, Wert = Zeilen wie bisher NEWS_ITEMS. newsBanner() zeigt alle
    // Einträge, die neuer sind als das gespeicherte SeenNews - die Lücke seit dem letzten
    // Bestätigen, nie mehr und nie weniger, auch wenn eine Version dazwischen keinen Eintrag
    // hatte. Der alte, gewachsene Block bleibt unter seiner letzten bisherigen NEWS_VERSION-
    // Nummer (2.33.0) erhalten; neue Einträge ab hier bekommen ihre eigene, korrekte Version.
    private const NEWS_VERSIONS = [
        '2.33.0' => [
            'The feedback notice is now a separate panel that you can dismiss; new: "About this module" with license information and a donation link.',
            'If you have several vehicles: you only need to dismiss "What is this module for?" and "What is new?" on one instance, not on each one separately.',
            '👋 New introduction at the very top of the form: a short explanation of what Tessie does and what it is good for.',
            'GetVehicleState() now also returns the current range (km) directly from the telemetry.',
            'New button "Wake vehicle now" – wakes the vehicle on demand, e.g. when the telemetry has been asleep for a while and up-to-date data is needed.',
            'GetVehicleState() now returns the distance to home, whether the current navigation destination really is home and (only then) the arrival SoC forecast from Tesla itself – the basis for an EMS price reserve when a return home is expected.',
            'New button "Force apply" – re-applies the instance even without a form change, handy for checking after a module update.'
        ],
        '2.34.0' => [
            'The form now shows live in several places whether an automatic connection really worked, instead of merely claiming it – e.g. for "Home location", whether a manual entry or the system location applies.'
        ],
        '2.35.0' => [
            'When a value arrives automatically (e.g. the home location from the system location), the empty input field behind it disappears – if needed you can still show it through a collapsed "…use instead" panel.'
        ],
        '2.36.0' => [
            'Tessie Configurator: a new status line below the access token shows whether it was saved and accepted by Tessie.'
        ],
        '2.39.0' => [
            'Now bilingual (German/English): form, messages, variable names, status lines and tile follow the language of your Symcon installation. Existing variables keep their names; new variables are named in the current language.'
        ]
    ];
    // Zugangsschlüssel: liegt in einem Attribut (Modul-Hoheit), nicht als Property (Nutzer-
    // Hoheit/Formular). Die Property 'ApiToken' bleibt nur als Schreib-Kanal des Konfigurators
    // bestehen und wird in ApplyChanges sofort ins Attribut übernommen und geleert.
    private const ATTR_API_TOKEN           = 'ApiTokenSecret';

    // Durchfahrt = Einfahrt mit anschließender Ausfahrt binnen dieser Zeit
    private const GEO_PASS_MAX_SECONDS = 900;

    // Toleranzradius, innerhalb dessen ein Navigationsziel als "Heimfahrt" gilt (GetVehicleState)
    private const HEADING_HOME_TOLERANCE_M = 500;

    // Durchfahrts-Ereignisse der aktuellen Datenmeldung (Ident => true);
    // von updateHomeStatus gefüllt, von evaluateDataActions (Op 'pass') konsumiert
    private $geoPassEvents = [];

    // -------------------- Ident-Prefixe (Link-Baum) --------------------
    private const IDENT_ROOT_PREFIX = 'TESSIE_LINKROOT_';
    private const IDENT_PURP_PREFIX = 'PURP_';
    private const IDENT_LINK_PREFIX = 'LNK_';

    // -------------------- Property --------------------
    private const PROP_VISIBLE_VARS = 'VisibleVars';

    // (versteckt, kein eigenes Formularfeld)
    private const PROP_AUTO_CREATE_TELEMETRY_VARS  = 'AutoCreateTelemetryVars';
    private const PROP_AUTO_PROFILE_TELEMETRY_VARS = 'AutoProfileTelemetryVars';
    private const PROP_TELEMETRY_DEBUG_EVERY_KEY   = 'TelemetryDebugEveryKey';
    private const PROP_TELEMETRY_DEFAULT_ENABLED   = 'TelemetryDefaultEnabled';

    public function Create()
    {
        parent::Create();

        // API
        $this->RegisterPropertyString('ApiToken', '');
        $this->RegisterPropertyString('VIN', '');
        $this->RegisterPropertyString('ApiBase', 'https://api.tessie.com');
        // Einheit des Kilometerstands aus Tessies Fahrweg ('km'/'mi', siehe GetDriveOdometer)
        $this->RegisterAttributeString('PathOdometerUnit', '');
        // Kompatibilität: wird vom TessieConfigurator verwendet
        $this->RegisterPropertyString('InstanceInterface', '[]');

        // Kompatibilität: Property existiert (Telemetrie wird intern verarbeitet)
        $this->RegisterPropertyBoolean('TelemetryEnabled', true);

        // Update-Intervall
        $this->RegisterPropertyInteger('UpdateInterval', 300);

        // Debug
        $this->RegisterPropertyBoolean('DebugHTTP', false);

        // Links / Ablageorte
        // Hinweis: 'InstanceLocation' ist KEINE Eigenschaft mehr – das SelectCategory wird in
        // GetConfigurationForm mit dem aktuellen Parent gefüllt und verschiebt die Instanz nur
        // einmalig per onChange (TESSIE_SetInstanceLocation).
        $this->RegisterPropertyInteger('LinksLocation', 0);
        $this->RegisterPropertyBoolean('CreateLinks', true);
        $this->RegisterPropertyBoolean('CleanupLinks', true);

        // Standort-Erkennung (Geofence): setzt Status-Variablen, sobald die
        // Fahrzeugposition innerhalb des Radius um einen der Standorte liegt.
        $this->RegisterPropertyBoolean('HomeDetection', false);
        $this->RegisterPropertyString('HomeLocation', '');
        $this->RegisterPropertyInteger('HomeRadius', 100);
        // Weitere Standorte: [{Name, Location(JSON lat/lon), Radius}, ...]
        $this->RegisterPropertyString('GeofenceList', '[]');
        // Automationen (Wenn -> Dann): [{Active, Source(Ident), Op, Compare, Target, Action, Value}, ...]
        // Standort-Ereignisse laufen ebenfalls hierüber: wird EIN/AUS auf der
        // Standort-Variable = Einfahrt/Ausfahrt, Op 'pass' = Durchfahrt.
        $this->RegisterPropertyString('DataActions', '[]');

        // Eine Liste für ALLE Variablen (Bestand + Telemetrie)
        $this->RegisterPropertyString(self::PROP_VISIBLE_VARS, json_encode($this->getDefaultVisibleVars()));

        // Telemetrie: neue Keys erkennen (versteckt)
        $this->RegisterPropertyBoolean(self::PROP_AUTO_CREATE_TELEMETRY_VARS, true);
        $this->RegisterPropertyBoolean(self::PROP_AUTO_PROFILE_TELEMETRY_VARS, true);
        $this->RegisterPropertyBoolean(self::PROP_TELEMETRY_DEBUG_EVERY_KEY, false);

        // Standard: neue Telemetrie-Variablen in der Liste deaktiviert
        $this->RegisterPropertyBoolean(self::PROP_TELEMETRY_DEFAULT_ENABLED, false);

        // Intern
        $this->RegisterTimer(self::TIMER_UPDATE, 0, 'TESSIE_Update($_IPS["TARGET"]);');
        $this->RegisterAttributeString(self::ATTR_VEHICLE_NAME, '');
        $this->RegisterAttributeInteger(self::ATTR_LAST_LINKS_LOCATION, 0);
        $this->RegisterAttributeString(self::ATTR_TELEMETRY_REGISTRY, json_encode(new stdClass()));
        $this->RegisterAttributeString(self::ATTR_GEO_STATE, '{}');
        $this->RegisterAttributeString(self::ATTR_RULE_STATE, '{}');
        $this->RegisterAttributeBoolean(self::ATTR_REVIEW_HINT_GONE, false);
        $this->RegisterAttributeBoolean(self::ATTR_PURPOSE_INTRO_GONE, false);
        $this->RegisterAttributeString(self::ATTR_SEEN_NEWS, '');
        $this->RegisterAttributeString(self::ATTR_API_TOKEN, '');
        $this->RegisterAttributeInteger(self::ATTR_LAST_TELEMETRY_AT, 0);
        $this->RegisterAttributeInteger(self::ATTR_API_ERROR_STREAK, 0);
        $this->RegisterAttributeString(self::ATTR_LAST_VEHICLE_STATUS, '');
    }


    public function ApplyChanges()
    {
        parent::ApplyChanges();

        // Zugangsschlüssel: Der Konfigurator schreibt ihn per IPS_SetProperty in die
        // Property 'ApiToken' (Schreib-Kanal, kein eigenes Formularfeld hier). Sofort
        // ins Attribut übernehmen und die Property wieder leeren, damit der Klartext
        // nicht dauerhaft in der Property-Konfiguration liegt (NRG-Stack-Konvention).
        $this->migrateApiTokenToAttribute();

        $interval = (int)$this->ReadPropertyInteger('UpdateInterval');
        if ($interval < 0) {
            $interval = 0;
        }
        $this->SetTimerInterval(self::TIMER_UPDATE, $interval > 0 ? $interval * 1000 : 0);

        $this->refreshTelemetryRegistryNames();
        $this->ensureVariables();

        try {
            $this->ensureLinkTree();
        } catch (Throwable $e) {
            $this->LogMessage(sprintf($this->t('ensureLinkTree failed: %s'), $e->getMessage()), KL_WARNING);
        }

        // Bereits gespeicherte Roh-JSON-Telemetriewerte (z.B. von vor einem Update oder
        // selten gesendete/stale Datenpunkte) nachträglich lesbar machen
        $this->migrateTelemetryValues();

        // Standort-Erkennung sofort mit der letzten bekannten Position neu auswerten
        // (z. B. nach Anlegen/Ändern eines Standorts über die Kachel) – sonst bliebe
        // "Aktueller Standort" bis zur nächsten GPS-Meldung auf dem alten Stand stehen.
        if ($this->ReadPropertyBoolean('HomeDetection')) {
            $latVid = @IPS_GetObjectIDByIdent('stat_tel_Location_lat', $this->InstanceID);
            $lonVid = @IPS_GetObjectIDByIdent('stat_tel_Location_lon', $this->InstanceID);
            if ($latVid > 0 && $lonVid > 0) {
                $lat = GetValueFloat($latVid);
                $lon = GetValueFloat($lonVid);
                if (is_finite($lat) && is_finite($lon) && !($lat == 0.0 && $lon == 0.0)) {
                    try { $this->updateHomeStatus($lat, $lon); } catch (Throwable $e) { /* ignorieren */ }
                }
            }
        }

        // Automations-Baseline: Zustände neu einlesen, ohne auszulösen
        // (verhindert Fehlauslösungen durch bereits erfüllte Bedingungen)
        try { $this->evaluateDataActions(false); } catch (Throwable $e) { /* ignorieren */ }

        $this->SetStatus(102);
    }

    // Einmalige/idempotente Nachbesserung: gespeicherte Telemetriewerte, die noch als
    // Roh-JSON ({"...Value":...}) vorliegen, erneut durch den Parser schicken. Greift nur
    // bei String-Variablen mit JSON-Inhalt; bereits lesbare Werte bleiben unberührt.
    private function migrateTelemetryValues(): void
    {
        $registry = $this->getTelemetryRegistry();
        foreach ($registry as $ident => $meta) {
            if (!is_string($ident) || $ident === '' || !is_array($meta)) continue;

            $vid = @IPS_GetObjectIDByIdent($ident, $this->InstanceID);
            if ($vid <= 0) continue;
            if ((IPS_GetVariable($vid)['VariableType'] ?? null) !== VARIABLETYPE_STRING) continue;

            $cur = (string)GetValue($vid);
            $trim = ltrim($cur);
            if ($trim === '') continue;

            if ($trim[0] === '{' || $trim[0] === '[') {
                // Roh-JSON erneut durch den Parser schicken
                $decoded = json_decode($cur, true);
                if (!is_array($decoded)) continue;

                $key = (string)($meta['key'] ?? $ident);
                [$type, $value] = $this->telemetryInferTypeAndValue($key, $decoded);

                // Nicht deutbar -> der Parser gibt erneut JSON zurück, dann nicht überschreiben
                if (is_string($value) && $value === json_encode($decoded)) continue;

                $this->safeSetValueIfExists($ident, $value);
            } else {
                // Klartext-Enum (z.B. WheelType "Induction20Black") nachträglich lesbar machen
                $t = $this->readableEnumString($cur);
                if ($t !== '' && $t !== $cur) {
                    $this->safeSetValueIfExists($ident, $t);
                }
            }
        }
    }

    // Dynamisches Formular: eine Liste "Anzuzeigende Variablen" inkl. Telemetrie-Einträgen
    // Reichert eine Basisliste (Ident/Name/Enabled) um die Anzeigespalten an: übersetzter
    // Name, Gruppe (Domäne) und "Empfangen". Genutzt von GetConfigurationForm und den Buttons.
    private function buildFormRows(array $base): array
    {
        $registry = $this->getTelemetryRegistry();
        $names = [];
        foreach ($this->getDefaultVisibleVars() as $d) {
            $names[(string)($d['Ident'] ?? '')] = $this->t((string)($d['Name'] ?? ''));
        }
        foreach ($registry as $tid => $m) {
            if (is_array($m)) $names[(string)$tid] = (string)($m['name'] ?? $tid);
        }
        foreach ($base as &$row) {
            if (!is_array($row)) continue;
            $ident = (string)($row['Ident'] ?? '');
            // $names[$ident] (kuratierter Default/Registry-Eintrag) und $row['Name'] (Property,
            // ggf. vom Nutzer umbenannt) sind bereits fertige, lokalisierte Anzeigenamen - nur
            // der letzte Fallback (roher Ident) ist ein tatsaechlicher Translate()-Kandidat.
            // Store-Review 9: sonst wuerde ein bereits deutscher String nochmal durch
            // Translate() laufen, was auf einem nicht-deutschen Symcon-Server sichtbar falsch waere.
            $row['Name']   = $names[$ident] ?? (string)($row['Name'] ?? $this->Translate($ident));
            $row['Gruppe'] = $this->purposeLabel($this->purposeForIdent($ident, $registry));
            $vid = @IPS_GetObjectIDByIdent($ident, $this->InstanceID);
            $row['Empfangen'] = ($vid > 0 && (int)(@IPS_GetVariable($vid)['VariableUpdated'] ?? 0) > 0) ? 'Ja' : '';
        }
        unset($row);
        return $base;
    }

    /**
     * Gleicht die gespeicherte Reihenfolge der Datenpunktliste mit der tatsächlichen Position
     * der Variablen im Objektbaum ab (Symcon-Review-Ablehnung HeishaMon v1.33.0, SUITE.md 9m,
     * 28.09.2026): ApplyChanges() persistiert beim nächsten Übernehmen die GESAMTE offene
     * Liste, unabhängig davon, ob der Nutzer sie angefasst hat - zeigte die Maske weiterhin nur
     * die zuletzt gespeicherte Reihenfolge, wurde eine Umsortierung von außen (Ziehen im
     * Objektbaum der Konsole) beim nächsten Übernehmen automatisch wieder überschrieben (siehe
     * getOrderPosMap()/IPS_SetPosition() in ApplyChanges() und ensureLinkUnder()). Jetzt zeigt
     * die offene Maske die WIRKLICHE Reihenfolge; nur eine tatsächliche Umsortierung IN der
     * Maske selbst führt danach noch zu einer aktiven IPS_SetPosition(). Zeilen ohne
     * existierende Variable (noch nie aktiviert) haben keine echte Position und behalten daher
     * ihren bisherigen relativen Platz, gebündelt ans Ende.
     */
    private function reconcileOrderWithLivePositions(array $rows): array
    {
        $sortKeys = [];
        foreach ($rows as $i => $row) {
            $ident = is_array($row) ? (string)($row['Ident'] ?? '') : '';
            $vid = ($ident !== '') ? @IPS_GetObjectIDByIdent($ident, $this->InstanceID) : false;
            $sortKeys[$i] = ($vid === false || $vid <= 0) ? [1, 0] : [0, (int)(IPS_GetObject($vid)['ObjectPosition'] ?? 0)];
        }
        $indices = array_keys($rows);
        usort($indices, fn($a, $b) => $sortKeys[$a] <=> $sortKeys[$b]);
        return array_map(fn($i) => $rows[$i], $indices);
    }

    public function GetConfigurationForm()
    {
        // Eine neu angelegte Instanz übernimmt den Ausblenden-Stand einer Geschwister-Instanz.
        // Hier statt in ApplyChanges(): beim Neuladen der Module (Update/Symcon-Start) sind die
        // anderen Instanzen dort evtl. noch nicht geladen; wird das Formular geöffnet, ist
        // definitiv Normalbetrieb (Store-Review-Hinweis 2.38.3).
        $this->AdoptDismissFromSibling();

        $form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        if (!is_array($form)) {
            $form = ['elements' => [], 'actions' => [], 'status' => []];
        }

        $fullList = $this->reconcileOrderWithLivePositions($this->buildFormRows($this->getEffectiveList()));

        // Telemetrie-Status für den Sammelbutton
        $hasTelemetry = false;
        $allTelemetryOn = true;
        foreach ($fullList as $row) {
            if (!is_array($row) || strpos((string)($row['Ident'] ?? ''), 'stat_tel_') !== 0) continue;
            $hasTelemetry = true;
            if (!(bool)($row['Enabled'] ?? false)) $allTelemetryOn = false;
        }
        if (!$hasTelemetry) $allTelemetryOn = false;

        // Datenpunkt-Auswahl für die Automationsliste: alle Datenpunkte + Geofence-Variablen
        $sourceOptions = $this->getAutomationSourceOptions($fullList);

        // form.json-Elemente befüllen (rekursiv, Listen liegen z. T. in ExpansionPanels):
        // Datenpunkt-Liste, aktueller Ablageort, Datenpunkt-Optionen der Automationsliste
        $homeStatus = $this->homeSourceStatus();
        $patch = function (array &$elements) use (&$patch, $fullList, $sourceOptions, $homeStatus) {
            foreach ($elements as &$element) {
                if (!is_array($element)) continue;
                $elName = $element['name'] ?? '';
                if ($elName === 'VisibleVars') {
                    $element['values'] = $fullList;
                } elseif (($element['type'] ?? '') === 'ExpansionPanel' && strpos((string)($element['caption'] ?? ''), '📖') === 0) {
                    // Versionsnummer gehört ins Doku-Panel (nicht ins Neu-Banner, das trägt nur die
                    // Version, bis zu der die Neuigkeiten zusammengefasst sind).
                    $v = $this->moduleVersion();
                    if ($v !== '') {
                        $element['caption'] = sprintf($this->t('📖 Documentation & help (module version %s)'), $v);
                    }
                } elseif ($elName === 'HomeSourceStatus') {
                    $element['caption'] = $homeStatus['line'];
                    $element['color'] = strpos($homeStatus['line'], '🔗') === 0 ? self::AUTO_COLOR : -1;
                } elseif ($elName === 'InstanceLocation') {
                    // Aktuellen Parent anzeigen; verschoben wird nur per onChange (siehe SetInstanceLocation)
                    $element['value'] = IPS_GetParent($this->InstanceID);
                } elseif ($elName === 'DataActions' && isset($element['columns']) && is_array($element['columns'])) {
                    // Achtung: nicht über ($element['columns'] ?? []) iterieren – der ??-Ausdruck
                    // liefert eine Kopie, Referenz-Änderungen gingen verloren.
                    foreach ($element['columns'] as &$col) {
                        if (($col['name'] ?? '') === 'Source') {
                            $col['edit']['options'] = $sourceOptions;
                        }
                    }
                    unset($col);
                }
                if (isset($element['items']) && is_array($element['items'])) {
                    $patch($element['items']);
                }
            }
            unset($element);
        };
        $patch($form['elements']);

        // Kommt der Standort automatisch (Systemstandort), verschwindet das leere Auswahlfeld in
        // einem eingeklappten Überschreiben-Panel (SUITE.md "Wert kommt automatisch").
        if ($homeStatus['auto']) {
            $this->foldFieldIntoOverridePanel($form['elements'], 'HomeLocation', '✏️ Use a custom location instead');
        }

        // Symcon-Forum-Hinweis (dismissible) und Lizenz-/Spenden-Hinweis (dauerhaft) ganz unten.
        $forumHint = $this->forumHint();
        if ($forumHint !== null) {
            $form['elements'][] = $forumHint;
        }
        $form['elements'][] = $this->licenseHint();

        // Telemetrie-Sammelbutton dynamisch beschriften
        foreach (($form['actions'] ?? []) as &$action) {
            if (($action['name'] ?? '') === 'ToggleTelemetry') {
                $action['caption'] = $allTelemetryOn ? 'Telemetry: hide all' : 'Telemetry: show all';
                $action['confirm'] = $allTelemetryOn ? 'Really hide all telemetry data points?' : '';
                $action['enabled'] = $hasTelemetry;
                break;
            }
        }
        unset($action);

        // „Was ist neu"-Banner nach einem Update ganz oben.
        $banner = $this->newsBanner();
        if ($banner !== null) {
            array_unshift($form['elements'], $banner);
        }

        // „Wozu dieses Modul?" ganz vorn, noch vor dem News-Banner.
        $purposeIntro = $this->purposeIntro();
        if ($purposeIntro !== null) {
            array_unshift($form['elements'], $purposeIntro);
        }

        return json_encode($form);
    }

    /**
     * onChange des "Ablageort Instanz"-Feldes: verschiebt die Instanz einmalig an die gewählte
     * Kategorie. Keine Eigenschaft – beim nächsten Laden zeigt das Feld den tatsächlichen Parent.
     */
    public function SetInstanceLocation(int $categoryID): void
    {
        if ($categoryID > 0 && IPS_ObjectExists($categoryID) && IPS_GetParent($this->InstanceID) != $categoryID) {
            @IPS_SetParent($this->InstanceID, $categoryID);
        }
    }

    /**
     * Symcon-Forum-Hinweis – einmalig dismissible, kein Versionsbezug (Formular-Konvention
     * Punkt 4, SUITE.md, Referenz MeterHub).
     */
    private function forumHint(): ?array
    {
        if ($this->ReadAttributeBoolean(self::ATTR_REVIEW_HINT_GONE)) {
            return null;
        }
        return [
            'type' => 'ExpansionPanel', 'name' => 'ForumHintPanel', 'expanded' => true,
            'caption' => '💬  Feedback in the Symcon forum',
            'items' => [
                ['type' => 'Label', 'caption' => 'Tessie is in beta – feedback, ideas and field reports are very welcome in the community thread.'],
                ['type' => 'Button', 'caption' => 'To the forum thread', 'onClick' => "echo '" . self::FORUM_THREAD_URL . "';", 'link' => true],
                ['type' => 'Button', 'caption' => 'Got it – do not show again', 'onClick' => 'TESSIE_AckForumHint($id);'],
            ],
        ];
    }

    public function AckForumHint(): void
    {
        $this->WriteAttributeBoolean(self::ATTR_REVIEW_HINT_GONE, true);
        $this->UpdateFormField('ForumHintPanel', 'visible', false);
        $this->PropagateDismiss('ForumHint');
    }

    /**
     * Abwärtskompatibler Alias - TESSIE_DismissReviewHint() war auf main öffentlich, bevor der
     * Forum-Hinweis auf das aktuelle Panel-Muster umgestellt wurde (jetzt AckForumHint()).
     * Öffentliche Funktionen sind der Vertrag (Verbund-Regel) - Migrationsvergleich main→beta
     * hat das Entfernen als Bruch gemeldet, daher hier als reiner Weiterleiter erhalten.
     */
    public function DismissReviewHint(): void
    {
        $this->AckForumHint();
    }

    /**
     * "Über dieses Modul" – Lizenz-/Spenden-Hinweis, ganz unten NACH dem Forum-Hinweis.
     * Bewusst NICHT dismissible (Formular-Konvention Punkt 5, SUITE.md) – eine Lizenz ist
     * kein einmaliger Hinweis, der nach dem ersten Lesen verschwinden sollte. Wortlaut
     * verbundweit identisch ("Variante A").
     */
    private function licenseHint(): array
    {
        return [
            'type' => 'ExpansionPanel', 'expanded' => false,
            'caption' => '🧡  About this module',
            'items' => [
                ['type' => 'Label', 'caption' => 'Born out of genuine enthusiasm for my own installation — and a few evenings of typing. Still: hobby software or not, this is intellectual property and real work went into it.'],
                ['type' => 'Label', 'caption' => 'License: PolyForm Noncommercial 1.0.0 — free for private and non-commercial use; commercial use needs a separate license from the rights holder.'],
                ['type' => 'Button', 'caption' => 'View license text', 'onClick' => "echo '" . self::LICENSE_URL . "';", 'link' => true],
                ['type' => 'Label', 'caption' => 'Commercial use or questions about the license? Just get in touch: dietmar@gureth.eu'],
                ['type' => 'Label', 'caption' => 'Do you like the module and still want to leave something? I would be happy about a small donation — completely voluntary, nothing owed in return.'],
                ['type' => 'Button', 'caption' => '☕  Donate via PayPal', 'onClick' => "echo '" . self::PAYPAL_URL . "';", 'link' => true],
            ],
        ];
    }

    /** Modulversion aus library.json (Repo-Wurzel), leer wenn nicht lesbar. */
    private function moduleVersion(): string
    {
        $raw = @file_get_contents(__DIR__ . '/../library.json');
        $d = is_string($raw) ? json_decode($raw, true) : null;
        return is_array($d) ? (string)($d['version'] ?? '') : '';
    }

    /**
     * "Wozu dieses Modul?" – ganz vorn, noch vor dem News-Banner (SUITE.md Formular-Konvention
     * Punkt 0). Anders als das News-Panel einmalig dismissible (kein Versionsbezug): der Zweck
     * eines Moduls ändert sich nicht mit jedem Release.
     */
    private function purposeIntro(): ?array
    {
        if ($this->ReadAttributeBoolean(self::ATTR_PURPOSE_INTRO_GONE)) {
            return null;
        }
        return [
            'type' => 'ExpansionPanel', 'name' => 'PurposeIntroPanel', 'expanded' => true,
            'caption' => '👋  What is this module for?',
            'items' => [
                ['type' => 'Label', 'caption' => 'Tessie brings your Tesla vehicle into Symcon: charge level, location, temperatures and vehicle status become ordinary Symcon variables, and the vehicle can be remote-controlled (lock/unlock, climate, charging, windows and more).'],
                ['type' => 'Label', 'caption' => 'The benefit: your car becomes part of your home automation – e.g. coupling charging to your own PV/battery system or to cheap electricity tariffs, preconditioning before departure, or simply seeing the charge level on a dashboard.'],
                ['type' => 'Label', 'caption' => 'For configuration and vehicle search you need the TessieConfigurator instance; TessieVehicleTile provides a tile view.'],
                ['type' => 'Button', 'caption' => 'Got it – do not show again', 'onClick' => 'TESSIE_AckPurposeIntro($id);'],
            ],
        ];
    }

    public function AckPurposeIntro(): void
    {
        $this->WriteAttributeBoolean(self::ATTR_PURPOSE_INTRO_GONE, true);
        $this->UpdateFormField('PurposeIntroPanel', 'visible', false);
        $this->PropagateDismiss('PurposeIntro');
    }

    /** Reine Versionszahl ohne Beta-/Build-Zusatz ("2.36.0-beta.1" -> "2.36.0") - Vergleichsbasis
     * für NEWS_VERSIONS, damit Schlüssel und tatsächlich installierte Bibliotheksversion als
     * gleich gelten. */
    /**
     * Translate() mit Prozess-Cache: Symcon liest bei jedem Aufruf die locale.json - fuer Texte, die
     * pro Telemetrie-Paket oder Timer-Lauf gebraucht werden, wird jeder Quelltext nur einmal uebersetzt.
     */
    private function t(string $source): string
    {
        static $cache = [];
        return $cache[$source] ??= $this->Translate($source);
    }

    private function BaseVersion(string $v): string
    {
        return preg_replace('/-.*$/', '', $v) ?? $v;
    }

    /**
     * „Was ist neu"-Banner: erscheint nach einem Update (Attribut startet leer), bis der Nutzer
     * „Verstanden" klickt - zeigt nur die Versionen, die neuer sind als die zuletzt bestätigte,
     * gruppiert nach Version (SUITE.md "NEWS_VERSIONS-Array", Dashboard/Dietmar 23.09.2026).
     */
    private function newsBanner(): ?array
    {
        $seen = $this->ReadAttributeString(self::ATTR_SEEN_NEWS);
        $pending = [];
        foreach (self::NEWS_VERSIONS as $ver => $lines) {
            if ($seen === '' || version_compare($ver, $seen, '>')) {
                $pending[$ver] = $lines;
            }
        }
        if (count($pending) === 0) {
            return null;
        }
        uksort($pending, 'version_compare');
        $items = [['type' => 'Label', 'caption' => 'New since the last store version – please take a quick look and check your settings if necessary:']];
        $multi = count($pending) > 1;
        foreach ($pending as $ver => $lines) {
            if ($multi) {
                $items[] = ['type' => 'Label', 'caption' => sprintf($this->t('Version %s:'), $ver)];
            }
            foreach ($lines as $line) {
                $items[] = ['type' => 'Label', 'caption' => '• ' . $this->t($line)];
            }
        }
        $items[] = ['type' => 'Button', 'caption' => 'Got it – do not show again', 'onClick' => 'TESSIE_AckNews($id);'];
        $latest = array_key_last($pending);
        return ['type' => 'ExpansionPanel', 'name' => 'NewsPanel', 'caption' => sprintf($this->t('🆕 New up to version %s'), $latest), 'expanded' => true, 'items' => $items];
    }

    public function AckNews(): void
    {
        $lib = @IPS_GetLibrary(self::LIBRARY_GUID);
        $ver = is_array($lib) ? $this->BaseVersion((string)($lib['Version'] ?? '')) : '';
        if ($ver === '') {
            $ver = (string) array_key_last(self::NEWS_VERSIONS);
        }
        $this->WriteAttributeString(self::ATTR_SEEN_NEWS, $ver);
        $this->UpdateFormField('NewsPanel', 'visible', false);
        $this->PropagateDismiss('News', $ver);
    }

    /**
     * Ausblenden von "Wozu dieses Modul?"/"Was ist Neu?"/Forum-Hinweis über alle Geschwister-
     * Instanzen dieses Moduls teilen (SUITE.md "Ausblenden über mehrere Instanzen desselben
     * Moduls teilen", 14.09.2026, Referenz MeterHub). Ruft bei jeder Geschwister-Instanz NUR
     * den reinen Übernahme-Schritt auf (AdoptDismissState), nicht erneut die volle Ack-Methode
     * - dadurch kein Ping-Pong möglich, ganz ohne Prozessmerker.
     */
    private function PropagateDismiss(string $what, string $value = ''): void
    {
        foreach (IPS_GetInstanceListByModuleID(self::SELF_MODULE_ID) as $sib) {
            if ($sib === $this->InstanceID) {
                continue;
            }
            try {
                TESSIE_AdoptDismissState($sib, $what, $value);
            } catch (\Throwable $e) {
                // Eine Geschwister-Instanz mitten im Reload/Löschen darf das Ausblenden der
                // aufrufenden Instanz nicht mitreißen - @ hält Fatals nicht auf.
            }
        }
    }

    /** Reiner Übernahme-Schritt für eine Geschwister-Instanz - siehe PropagateDismiss(). */
    public function AdoptDismissState(string $what, string $value): void
    {
        switch ($what) {
            case 'PurposeIntro':
                $this->WriteAttributeBoolean(self::ATTR_PURPOSE_INTRO_GONE, true);
                $this->UpdateFormField('PurposeIntroPanel', 'visible', false);
                break;
            case 'ForumHint':
                $this->WriteAttributeBoolean(self::ATTR_REVIEW_HINT_GONE, true);
                $this->UpdateFormField('ForumHintPanel', 'visible', false);
                break;
            case 'News':
                $this->WriteAttributeString(self::ATTR_SEEN_NEWS, $value);
                $this->UpdateFormField('NewsPanel', 'visible', false);
                break;
        }
    }

    /** Für Geschwister-Instanzen, die beim erstmaligen Kontakt den Ausblenden-Stand übernehmen wollen. */
    public function GetDismissState(): array
    {
        return [
            'purposeIntroGone' => $this->ReadAttributeBoolean(self::ATTR_PURPOSE_INTRO_GONE),
            'forumHintGone'    => $this->ReadAttributeBoolean(self::ATTR_REVIEW_HINT_GONE),
            'seenNews'         => $this->ReadAttributeString(self::ATTR_SEEN_NEWS),
        ];
    }

    /**
     * Gegenrichtung zu PropagateDismiss(): eine neu angelegte Instanz sieht beim ersten
     * Öffnen des Formulars (GetConfigurationForm) bei einer beliebigen Geschwister-Instanz nach und übernimmt deren Stand,
     * statt die Hinweise erneut zu zeigen, obwohl der Nutzer sie an anderer Instanz schon
     * bestätigt hat. Zieht nur vor (false→true, ältere→neuere News-Version), überschreibt nie
     * einen schon weiter fortgeschrittenen eigenen Stand.
     */
    private function AdoptDismissFromSibling(): void
    {
        $latestNews = (string) array_key_last(self::NEWS_VERSIONS);
        $mySeen = $this->ReadAttributeString(self::ATTR_SEEN_NEWS);
        if ($this->ReadAttributeBoolean(self::ATTR_PURPOSE_INTRO_GONE) && $this->ReadAttributeBoolean(self::ATTR_REVIEW_HINT_GONE)
            && $mySeen !== '' && version_compare($mySeen, $latestNews, '>=')) {
            return;
        }
        foreach (IPS_GetInstanceListByModuleID(self::SELF_MODULE_ID) as $sib) {
            if ($sib === $this->InstanceID) {
                continue;
            }
            try {
                $state = TESSIE_GetDismissState($sib);
            } catch (\Throwable $e) {
                continue;
            }
            if (!is_array($state)) {
                continue;
            }
            if (!$this->ReadAttributeBoolean(self::ATTR_PURPOSE_INTRO_GONE) && !empty($state['purposeIntroGone'])) {
                $this->WriteAttributeBoolean(self::ATTR_PURPOSE_INTRO_GONE, true);
            }
            if (!$this->ReadAttributeBoolean(self::ATTR_REVIEW_HINT_GONE) && !empty($state['forumHintGone'])) {
                $this->WriteAttributeBoolean(self::ATTR_REVIEW_HINT_GONE, true);
            }
            // Nur vorziehen (ältere -> neuere News-Version), nie einen schon weiter
            // fortgeschrittenen eigenen Stand überschreiben.
            $sibSeen = (string)($state['seenNews'] ?? '');
            if ($sibSeen !== '' && ($mySeen === '' || version_compare($sibSeen, $mySeen, '>'))) {
                $this->WriteAttributeString(self::ATTR_SEEN_NEWS, $sibSeen);
                $mySeen = $sibSeen;
            }
            break;
        }
    }

    public function ResetVisibleVars()
    {
        // Nur die offene Konfiguration zurücksetzen; der Nutzer bestätigt selbst mit „Änderungen übernehmen".
        $this->UpdateFormField('VisibleVars', 'values', json_encode($this->buildFormRows($this->getDefaultVisibleVars())));
        $this->UpdateFormField('ToggleTelemetry', 'caption', 'Telemetry: show all');
        $this->UpdateFormField('ToggleTelemetry', 'confirm', '');
    }

    public function ToggleAllTelemetry(): void
    {
        $base = $this->getEffectiveList();
        $hasTelemetry = false;
        $allOn = true;
        foreach ($base as $row) {
            if (!is_array($row) || strpos((string)($row['Ident'] ?? ''), 'stat_tel_') !== 0) {
                continue;
            }
            $hasTelemetry = true;
            if (!(bool)($row['Enabled'] ?? false)) {
                $allOn = false;
            }
        }
        if (!$hasTelemetry) {
            return;
        }
        $this->SetAllTelemetryEnabled(!$allOn);
    }


    public function SetAllTelemetryEnabled(bool $enabled): void
    {
        $base = $this->getEffectiveList();
        foreach ($base as &$row) {
            if (is_array($row) && strpos((string)($row['Ident'] ?? ''), 'stat_tel_') === 0) {
                $row['Enabled'] = $enabled;
            }
        }
        unset($row);
        // Nur die offene Liste anpassen; Anwendung erst beim „Übernehmen" durch den Nutzer.
        $this->UpdateFormField('VisibleVars', 'values', json_encode($this->buildFormRows($base)));
        $this->UpdateFormField('ToggleTelemetry', 'caption', $enabled ? 'Telemetry: hide all' : 'Telemetry: show all');
        $this->UpdateFormField('ToggleTelemetry', 'confirm', $enabled ? 'Really hide all telemetry data points?' : '');
    }

    public function SetImportantTelemetryEnabled(): void
    {
        $importantKeys = [
            'Soc',
            'ChargeLimitSoc',
            'ChargeAmps',
            'ChargeCurrentRequest',
            'ChargeCurrentRequestMax',
            'ACChargingPower',
            'DCChargingPower',
            'EnergyRemaining',
            'RatedRange',
            'Odometer',
            'InsideTemp',
            'OutsideTemp',
            'HvacLeftTemperatureRequest',
            'CabinOverheatProtectionMode',
            'CabinOverheatProtectionTemperatureLimit',
            'Locked',
            'SentryMode',
            'ValetModeEnabled',
            'ChargePortDoorOpen',
            'Location'
        ];
        $important = array_flip($importantKeys);

        $registry = $this->getTelemetryRegistry();
        $base = $this->getEffectiveList();

        foreach ($base as &$row) {
            if (!is_array($row)) {
                continue;
            }
            $ident = (string)($row['Ident'] ?? '');
            if (strpos($ident, 'stat_tel_') !== 0) {
                continue;
            }
            $key = (isset($registry[$ident]) && is_array($registry[$ident])) ? (string)($registry[$ident]['key'] ?? '') : '';
            $row['Enabled'] = ($key !== '' && isset($important[$key]));
        }
        unset($row);

        // Nur die offene Liste anpassen; Anwendung erst beim „Übernehmen" durch den Nutzer.
        $this->UpdateFormField('VisibleVars', 'values', json_encode($this->buildFormRows($base)));
        $this->UpdateFormField('ToggleTelemetry', 'caption', 'Telemetry: show all');
        $this->UpdateFormField('ToggleTelemetry', 'confirm', '');
    }

    /**
     * Gibt einen Ergebnistext zurück (nicht void) - Verbund-Konvention "Sichtbare
     * Rückmeldung bei jeder Aktion" (SUITE.md, 20.08.2026): onClick nutzt "echo", da eine
     * einmalige Aktion ohne dauerhaften Status ist, für den sich UpdateFormField eignet.
     */
    public function RenameTelemetryVariables(): string
    {
        $registry = $this->getTelemetryRegistry();
        if (count($registry) === 0) {
            return $this->t('No telemetry variables present.');
        }

        $renamed = 0;
        foreach ($registry as $ident => $meta) {
            if (!is_string($ident) || strpos($ident, 'stat_tel_') !== 0) {
                continue;
            }
            if (!is_array($meta)) {
                continue;
            }

            $key = (string)($meta['key'] ?? '');
            if ($key === '') {
                continue;
            }

            $name = $this->translateTelemetryKey($key);
            if (str_ends_with($ident, '_lat')) {
                $name .= ' – ' . $this->Translate('Latitude');
            } elseif (str_ends_with($ident, '_lon')) {
                $name .= ' – ' . $this->Translate('Longitude');
            }

            $varId = @IPS_GetObjectIDByIdent($ident, $this->InstanceID);
            if ($varId > 0 && IPS_GetName($varId) !== $name) {
                IPS_SetName($varId, $name);
                $renamed++;
            }
        }

        try {
            $this->ensureLinkTree(true);
        } catch (Throwable $e) {
            // ignorieren
        }

        return $renamed > 0
            ? sprintf($this->t('%d variable name(s) updated.'), $renamed)
            : $this->t('All variable names were already up to date.');
    }

    private function getDefaultVisibleVars(): array
    {
        return [
            ['Ident' => self::ACT_LOCKED,               'Name' => 'Vehicle locked',                      'Enabled' => true],
            ['Ident' => self::ACT_SENTRY_MODE,          'Name' => 'Sentry mode',                     'Enabled' => true],
            ['Ident' => self::ACT_VALET_MODE,           'Name' => 'Valet mode',                     'Enabled' => true],
            ['Ident' => self::ACT_FLASH,                'Name' => 'Flash lights',                   'Enabled' => true],
            ['Ident' => self::ACT_HONK,                 'Name' => 'Honk horn',                            'Enabled' => true],
            ['Ident' => self::ACT_VENT_WINDOWS,         'Name' => 'Vent windows',                  'Enabled' => true],
            ['Ident' => self::ACT_CLOSE_WINDOWS,        'Name' => 'Close windows',               'Enabled' => true],

            ['Ident' => self::ACT_CLIMATE,              'Name' => 'Climate',                           'Enabled' => true],
            
            ['Ident' => self::ACT_CLIMATE_KEEPER_MODE, 'Name' => 'Climate keeper', 'Enabled' => true],
            ['Ident' => self::ACT_COP_ENABLED, 'Name' => 'Cabin overheat protection', 'Enabled' => true],
            ['Ident' => self::ACT_COP_FAN_ONLY, 'Name' => 'Cabin overheat protection: fan only', 'Enabled' => true],
            ['Ident' => self::ACT_COP_TEMP, 'Name' => 'Cabin overheat protection: temperature limit', 'Enabled' => true],
            ['Ident' => self::ACT_BIO_DEFENSE, 'Name' => 'Bioweapon defense mode', 'Enabled' => true],
            ['Ident' => self::ACT_HOMELINK, 'Name' => 'Trigger HomeLink', 'Enabled' => false],
            ['Ident' => self::ACT_FRONT_TRUNK, 'Name' => 'Open front trunk', 'Enabled' => false],
            ['Ident' => self::ACT_REAR_TRUNK, 'Name' => 'Open/close rear trunk', 'Enabled' => false],

['Ident' => self::ACT_TEMP_DRIVER,          'Name' => 'Driver target temperature (°C)',      'Enabled' => true],
            ['Ident' => self::ACT_TEMP_PASSENGER,       'Name' => 'Passenger target temperature (°C)',   'Enabled' => true],
            ['Ident' => self::ACT_DEFROST,              'Name' => 'Max defrost',                      'Enabled' => true],
            ['Ident' => self::ACT_STEERING_WHEEL_HEATER,'Name' => 'Steering wheel heater',                  'Enabled' => true],
            ['Ident' => self::ACT_SEAT_HEAT_DRIVER,     'Name' => 'Driver seat heater',              'Enabled' => true],
            ['Ident' => self::ACT_SEAT_HEAT_PASSENGER,  'Name' => 'Passenger seat heater',           'Enabled' => true],

            ['Ident' => self::ACT_START_CHARGING,       'Name' => 'Charging',                           'Enabled' => true],
            ['Ident' => self::ACT_CHARGE_LIMIT,         'Name' => 'Charge limit (%)',                   'Enabled' => true],
            ['Ident' => self::ACT_CHARGING_AMPS_REQUEST,'Name' => 'Requested charge current (A)',              'Enabled' => true],
            ['Ident' => self::ACT_OPEN_CHARGE_PORT,     'Name' => 'Open/unlock charge port',      'Enabled' => true],
            ['Ident' => self::ACT_CLOSE_CHARGE_PORT,    'Name' => 'Close charge port',              'Enabled' => true],

            ['Ident' => self::STAT_CHARGING_AMPS_ACTUAL,'Name' => 'Actual charge current (A)',               'Enabled' => true],
            ['Ident' => self::STAT_CHARGING_AMPS_MAX,   'Name' => 'Maximum charge current (A)',               'Enabled' => true],
            ['Ident' => self::STAT_AC_CHARGING_POWER,   'Name' => 'AC charging power (kW)',            'Enabled' => true]
        ];
    }

    /** Übernimmt einen von außen (Konfigurator) gesetzten Zugangsschlüssel ins Attribut und leert die Property. */
    private function migrateApiTokenToAttribute(): void
    {
        $prop = trim((string)$this->ReadPropertyString('ApiToken'));
        if ($prop === '') {
            return;
        }
        $this->WriteAttributeString(self::ATTR_API_TOKEN, $prop);
        IPS_SetProperty($this->InstanceID, 'ApiToken', '');
    }

    /** Liest den Zugangsschlüssel aus dem Attribut (siehe migrateApiTokenToAttribute). */
    private function getApiToken(): string
    {
        return trim((string)$this->ReadAttributeString(self::ATTR_API_TOKEN));
    }

    // Timer
    public function Update()
    {
        $token = $this->getApiToken();
        $vin = trim((string)$this->ReadPropertyString('VIN'));
        if ($token === '' || $vin === '') {
            return;
        }

        $status = $this->getVehicleStatus($vin, $token);
        $inst = IPS_GetInstance($this->InstanceID);
        $current = (int)($inst['InstanceStatus'] ?? 0);
        if ($status !== '') {
            $this->SendDebug('Vehicle status', $status, 0);
            $this->WriteAttributeInteger(self::ATTR_API_ERROR_STREAK, 0);
            $this->WriteAttributeString(self::ATTR_LAST_VEHICLE_STATUS, $status);
            if ($current === self::STATUS_API_ERROR) {
                $this->SetStatus(102);
            }
        } else {
            // Erst nach zwei aufeinanderfolgenden Fehlschlägen sichtbar melden (vermeidet
            // Fehlalarm bei einem einzelnen vorübergehenden Netz-/API-Aussetzer).
            $streak = (int)$this->ReadAttributeInteger(self::ATTR_API_ERROR_STREAK) + 1;
            $this->WriteAttributeInteger(self::ATTR_API_ERROR_STREAK, $streak);
            if ($streak >= 2) {
                $this->LogMessage($this->t('Tessie API: repeatedly no valid response to the status query (access token invalid or API unreachable).'), KL_WARNING);
                $this->SetStatus(self::STATUS_API_ERROR);
            }
        }

        $this->checkTelemetryStale();
    }

    /**
     * Prüft, ob seit TELEMETRY_STALE_AFTER Sekunden kein Telemetrie-Paket mehr empfangen
     * wurde, und setzt/entfernt den sichtbaren Warnstatus entsprechend. Ein API-Fehler
     * (schwerwiegender) wird dabei nicht überschrieben.
     */
    private function checkTelemetryStale(): void
    {
        $inst = IPS_GetInstance($this->InstanceID);
        $current = (int)($inst['InstanceStatus'] ?? 0);
        if ($current === self::STATUS_API_ERROR) {
            return;
        }

        $last = (int)$this->ReadAttributeInteger(self::ATTR_LAST_TELEMETRY_AT);
        if ($last <= 0) {
            return;
        }
        $stale = (time() - $last) > self::TELEMETRY_STALE_AFTER;

        if ($stale && $current === 102) {
            $this->LogMessage(sprintf($this->t('Tessie: no telemetry received for over %d minutes.'), (int)(self::TELEMETRY_STALE_AFTER / 60)), KL_WARNING);
            $this->SetStatus(self::STATUS_TELEMETRY_STALE);
        } elseif (!$stale && $current === self::STATUS_TELEMETRY_STALE) {
            $this->SetStatus(102);
        }
    }

    // Telemetrie ReceiveData
    public function ReceiveData($JSONString)
    {
        $packet = json_decode($JSONString, true);
        if (!is_array($packet)) {
            return;
        }
        $buf = (string)($packet['Buffer'] ?? '');
        if ($buf === '') {
            return;
        }

        $payload = json_decode($buf, true);
        if (!is_array($payload)) {
            $this->SendDebug('Telemetry', 'No JSON in buffer: ' . substr($buf, 0, 300), 0);
            return;
        }

        if (isset($payload['errors'])) {
            $this->SendDebug('Telemetry error', json_encode($payload['errors']), 0);
            return;
        }
        if (isset($payload['status']) && isset($payload['connectionId'])) {
            $this->SendDebug('Telemetry connection', json_encode($payload), 0);
            return;
        }

        if (!isset($payload['data']) || !is_array($payload['data'])) {
            return;
        }

        $this->WriteAttributeInteger(self::ATTR_LAST_TELEMETRY_AT, time());
        $inst = IPS_GetInstance($this->InstanceID);
        if ((int)($inst['InstanceStatus'] ?? 0) === self::STATUS_TELEMETRY_STALE) {
            $this->SetStatus(102);
        }

        $this->syncFromTelemetry($payload['data']);
    }

    // RequestAction
    public function RequestAction($Ident, $Value)
    {
        $token = $this->getApiToken();
        $vin = trim((string)$this->ReadPropertyString('VIN'));
        if ($token === '' || $vin === '') {
            throw new Exception($this->t('Access token or VIN is missing.'));
        }

        switch ((string)$Ident) {
            case self::ACT_LOCKED:
                $wantLocked = (bool)$Value;
                $this->sendCommand($vin, $token, $wantLocked ? 'lock' : 'unlock');
                $this->safeSetValue(self::ACT_LOCKED, $wantLocked);
                break;

            case self::ACT_CLIMATE:
                $on = (bool)$Value;
                $this->sendCommand($vin, $token, $on ? 'start_climate' : 'stop_climate');
                $this->safeSetValue(self::ACT_CLIMATE, $on);
                break;

            case self::ACT_START_CHARGING:
                $on = (bool)$Value;
                $this->sendCommand($vin, $token, $on ? 'start_charging' : 'stop_charging');
                $this->safeSetValue(self::ACT_START_CHARGING, $on);
                break;

            case self::ACT_CHARGE_LIMIT:
                $percent = (int)$Value;
                if ($percent < 0) $percent = 0;
                if ($percent > 100) $percent = 100;
                $this->sendCommand($vin, $token, 'set_charge_limit', ['percent' => $percent]);
                $this->safeSetValue(self::ACT_CHARGE_LIMIT, $percent);
                break;

            case self::ACT_CHARGING_AMPS_REQUEST:
                $amps = (int)$Value;
                if ($amps < 0) $amps = 0;
                if ($amps > 48) $amps = 48;
                $this->sendCommand($vin, $token, 'set_charging_amps', ['amps' => $amps]);
                $this->safeSetValue(self::ACT_CHARGING_AMPS_REQUEST, $amps);
                break;

            case self::ACT_FLASH:
                if ((bool)$Value) {
                    $this->sendCommand($vin, $token, 'flash');
                }
                $this->safeSetValue(self::ACT_FLASH, false);
                break;

            case self::ACT_HONK:
                if ((bool)$Value) {
                    $this->sendCommand($vin, $token, 'honk');
                }
                $this->safeSetValue(self::ACT_HONK, false);
                break;


            case self::ACT_SENTRY_MODE:
                $on = (bool)$Value;
                $this->sendCommand($vin, $token, $on ? 'enable_sentry' : 'disable_sentry');
                $this->safeSetValue(self::ACT_SENTRY_MODE, $on);
                break;

            case self::ACT_VALET_MODE:
                $on = (bool)$Value;
                $this->sendCommand($vin, $token, $on ? 'enable_valet' : 'disable_valet');
                $this->safeSetValue(self::ACT_VALET_MODE, $on);
                break;

            case self::ACT_DEFROST:
                $on = (bool)$Value;
                $this->sendCommand($vin, $token, $on ? 'start_max_defrost' : 'stop_max_defrost');
                $this->safeSetValue(self::ACT_DEFROST, $on);
                break;

            case self::ACT_STEERING_WHEEL_HEATER:
                $on = (bool)$Value;
                $this->sendCommand($vin, $token, $on ? 'start_steering_wheel_heater' : 'stop_steering_wheel_heater');
                $this->safeSetValue(self::ACT_STEERING_WHEEL_HEATER, $on);
                break;

            case self::ACT_TEMP_DRIVER:
            case self::ACT_TEMP_PASSENGER:
                $temp = (float)$Value;
                if ($temp < 15) $temp = 15;
                if ($temp > 28) $temp = 28;
                $this->sendCommand($vin, $token, 'set_temperatures', ['temperature' => $temp]);
                $this->safeSetValue(self::ACT_TEMP_DRIVER, $temp);
                $this->safeSetValue(self::ACT_TEMP_PASSENGER, $temp);
                break;

            case self::ACT_SEAT_HEAT_DRIVER:
                $lvl = (int)$Value;
                if ($lvl < 0) $lvl = 0;
                if ($lvl > 3) $lvl = 3;
                $this->sendCommand($vin, $token, 'set_seat_heat', ['seat' => 'front_left', 'level' => $lvl]);
                $this->safeSetValue(self::ACT_SEAT_HEAT_DRIVER, $lvl);
                break;

            case self::ACT_SEAT_HEAT_PASSENGER:
                $lvl = (int)$Value;
                if ($lvl < 0) $lvl = 0;
                if ($lvl > 3) $lvl = 3;
                $this->sendCommand($vin, $token, 'set_seat_heat', ['seat' => 'front_right', 'level' => $lvl]);
                $this->safeSetValue(self::ACT_SEAT_HEAT_PASSENGER, $lvl);
                break;

            case self::ACT_OPEN_CHARGE_PORT:
                if ((bool)$Value) {
                    $this->sendCommand($vin, $token, 'open_charge_port');
                }
                $this->safeSetValue(self::ACT_OPEN_CHARGE_PORT, false);
                break;

            case self::ACT_CLOSE_CHARGE_PORT:
                if ((bool)$Value) {
                    $this->sendCommand($vin, $token, 'close_charge_port');
                }
                $this->safeSetValue(self::ACT_CLOSE_CHARGE_PORT, false);
                break;

            case self::ACT_VENT_WINDOWS:
                if ((bool)$Value) {
                    $this->sendCommand($vin, $token, 'vent_windows');
                }
                $this->safeSetValue(self::ACT_VENT_WINDOWS, false);
                break;

            case self::ACT_CLOSE_WINDOWS:
                if ((bool)$Value) {
                    $this->sendCommand($vin, $token, 'close_windows');
                }
                $this->safeSetValue(self::ACT_CLOSE_WINDOWS, false);
                break;
            case self::ACT_CLIMATE_KEEPER_MODE:
                $mode = (int)$Value;
                if ($mode < 0) $mode = 0;
                if ($mode > 3) $mode = 3;
                $this->sendCommand($vin, $token, 'set_climate_keeper_mode', ['mode' => $mode]);
                $this->safeSetValue(self::ACT_CLIMATE_KEEPER_MODE, $mode);
                break;

            case self::ACT_COP_ENABLED:
                $on = (bool)$Value;
                $fanOnlyId = @IPS_GetObjectIDByIdent(self::ACT_COP_FAN_ONLY, $this->InstanceID);
                $fanOnly = ($fanOnlyId > 0) ? (bool)@GetValueBoolean($fanOnlyId) : false;
                $this->sendCommand($vin, $token, 'set_cabin_overheat_protection', ['on' => $on, 'fan_only' => $fanOnly]);
                $this->safeSetValue(self::ACT_COP_ENABLED, $on);
                break;

            case self::ACT_COP_FAN_ONLY:
                $fanOnly = (bool)$Value;
                $onId = @IPS_GetObjectIDByIdent(self::ACT_COP_ENABLED, $this->InstanceID);
                $on = ($onId > 0) ? (bool)@GetValueBoolean($onId) : true;
                $this->sendCommand($vin, $token, 'set_cabin_overheat_protection', ['on' => $on, 'fan_only' => $fanOnly]);
                $this->safeSetValue(self::ACT_COP_FAN_ONLY, $fanOnly);
                break;

            case self::ACT_COP_TEMP:
                $lvl = (int)$Value;
                if ($lvl < 1) $lvl = 1;
                if ($lvl > 3) $lvl = 3;
                $this->sendCommand($vin, $token, 'set_cop_temp', ['cop_temp' => $lvl]);
                $this->safeSetValue(self::ACT_COP_TEMP, $lvl);
                break;

            case self::ACT_BIO_DEFENSE:
                $on = (bool)$Value;
                $this->sendCommand($vin, $token, 'set_bioweapon_mode', ['on' => $on]);
                $this->safeSetValue(self::ACT_BIO_DEFENSE, $on);
                break;

            case self::ACT_HOMELINK:
                if ((bool)$Value) {
                    $this->sendCommand($vin, $token, 'trigger_homelink');
                }
                $this->safeSetValue(self::ACT_HOMELINK, false);
                break;

            case self::ACT_FRONT_TRUNK:
                if ((bool)$Value) {
                    $this->sendCommand($vin, $token, 'activate_front_trunk');
                }
                $this->safeSetValue(self::ACT_FRONT_TRUNK, false);
                break;

            case self::ACT_REAR_TRUNK:
                if ((bool)$Value) {
                    $this->sendCommand($vin, $token, 'activate_rear_trunk');
                }
                $this->safeSetValue(self::ACT_REAR_TRUNK, false);
                break;




            default:
                throw new Exception(sprintf($this->t('Unknown action: %s'), (string)$Ident));
        }
    }

    // Commands
    private function sendCommand(string $vin, string $token, string $command, array $queryParams = []): void
    {
        $this->ensureAwake($vin, $token);

        $params = $queryParams;
        $params['wait_for_completion'] = 'true';

        $path = '/' . rawurlencode($vin) . '/command/' . rawurlencode($command);
        if (count($params) > 0) {
            $path .= '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        }

        $resp = $this->apiRequest($token, 'POST', $path, null);
        $ok = (bool)($resp['result'] ?? ($resp['response']['result'] ?? false));
        $this->SendDebug('Command', ($ok ? 'OK: ' : 'Failed: ') . $command . ($ok ? '' : (' ' . json_encode($resp))), 0);
    }

    /**
     * Weckt das Fahrzeug GEZIELT auf Nutzerwunsch auf (Tessie-API "/wake") - anders als
     * die regelmäßige, schlaf-sichere Statusabfrage in Update() ist dies ein bewusster
     * Weck-Befehl. Sinnvoll z. B. wenn die Telemetrie eine Weile eingeschlafen ist und
     * aktuelle Daten gebraucht werden (siehe Status 203 "Telemetrie veraltet"). Liefert
     * einen Ergebnistext statt void - Verbund-Konvention "Sichtbare Rückmeldung bei jeder
     * Aktion" (SUITE.md, 20.08.2026), onClick nutzt "echo".
     */
    public function WakeUp(): string
    {
        $token = $this->getApiToken();
        $vin = trim((string)$this->ReadPropertyString('VIN'));
        if ($token === '' || $vin === '') {
            return $this->t('Access token or VIN is missing.');
        }

        if ($this->getVehicleStatus($vin, $token) === 'awake') {
            return $this->t('✅ The vehicle is already awake.');
        }

        $path = '/' . rawurlencode($vin) . '/wake';
        $resp = $this->apiRequest($token, 'POST', $path, null);
        $this->SendDebug('Wake-up', 'Response=' . json_encode($resp), 0);

        $after = $this->getVehicleStatus($vin, $token);
        if ($after === 'awake') {
            return $this->t('✅ The vehicle has been woken up.');
        }
        return sprintf($this->t('⏳ Wake command sent – the vehicle currently reports "%s", this can take up to a minute.'), $after !== '' ? $after : $this->t('unknown'));
    }

    private function ensureAwake(string $vin, string $token): void
    {
        $status = $this->getVehicleStatus($vin, $token);
        if ($status === 'awake') {
            return;
        }
        $path = '/' . rawurlencode($vin) . '/wake';
        $resp = $this->apiRequest($token, 'POST', $path, null);
        $this->SendDebug('Wake-up', 'Response=' . json_encode($resp), 0);
    }

    private function getVehicleStatus(string $vin, string $token): string
    {
        $path = '/' . rawurlencode($vin) . '/status';
        $resp = $this->apiRequest($token, 'GET', $path, null);
        $st = $resp['status'] ?? '';
        return is_string($st) ? $st : '';
    }


    private function convertTelemetryToMetric(string $key, int $type, $value)
    {
        if ($type !== VARIABLETYPE_FLOAT && $type !== VARIABLETYPE_INTEGER) {
            return $value;
        }

        $k = strtolower($key);

        // VehicleSpeed kommt in der Telemetrie typischerweise in mph
        if ($k === 'vehiclespeed') {
            return (float)$value * self::MPH_TO_KMH;
        }

        // mph -> km/h
        if (strpos($k, 'mph') !== false) {
            return (float)$value * self::MPH_TO_KMH;
        }

        // miles -> km (Odometer/Range/Miles*)
        if (strpos($k, 'odometer') !== false || strpos($k, 'range') !== false || strpos($k, 'miles') !== false) {
            return (float)$value * self::MI_TO_KM;
        }

        return $value;
    }

    // Telemetrie: bestehende Mappings + Registry + Werte nur setzen, wenn Variable existiert (Enabled)
    private function syncFromTelemetry(array $dataItems): void
    {
        $locked = null;
        $limit  = null;
        $req    = null;
        $act    = null;
        $max    = null;
        $acp    = null;
        $vehicleName = null;

        $autoCreate = (bool)$this->ReadPropertyBoolean(self::PROP_AUTO_CREATE_TELEMETRY_VARS);
        $debugEveryKey = (bool)$this->ReadPropertyBoolean(self::PROP_TELEMETRY_DEBUG_EVERY_KEY);

        $registry = $this->getTelemetryRegistry();
        $registryChanged = false;

        foreach ($dataItems as $item) {
            if (!is_array($item)) continue;
            $key = (string)($item['key'] ?? '');
            $val = $item['value'] ?? null;
            if ($key === '' || !is_array($val)) continue;

            if ($debugEveryKey) {
                $this->SendDebug('Telemetry key', $key . ' => ' . json_encode($val), 0);
            }

            // Bestehende Mappings
            if ($key === 'Locked') {
                $b = $this->telemetryGetBool($val);
                if ($b !== null) $locked = $b;
                continue;
            }
            if ($key === 'ChargeLimitSoc') {
                $n = $this->telemetryGetNumber($val);
                if ($n !== null) $limit = (int)round($n);
                continue;
            }
            if ($key === 'ChargeCurrentRequest') {
                $n = $this->telemetryGetNumber($val);
                if ($n !== null) $req = (int)round($n);
                continue;
            }
            if ($key === 'ChargeAmps') {
                $n = $this->telemetryGetNumber($val);
                if ($n !== null) $act = (float)$n;
                continue;
            }
            if ($key === 'ChargeCurrentRequestMax') {
                $n = $this->telemetryGetNumber($val);
                if ($n !== null) $max = (int)round($n);
                continue;
            }
            if ($key === 'ACChargingPower') {
                $n = $this->telemetryGetNumber($val);
                if ($n !== null) $acp = (float)$n;
                continue;
            }
            if ($key === 'VehicleName') {
                $s = $this->telemetryGetString($val);
                if ($s !== null && $s !== '') $vehicleName = $s;
                continue;
            }


            if ($key === 'ClimateKeeperMode') {
                // Tesla sendet entweder eine Zahl oder einen Enum-String (z.B. "ClimateKeeperModeStateOff")
                $n = $this->telemetryGetNumber($val);
                if ($n === null) {
                    $s = strtolower((string)$this->telemetryFirstEnumString($val));
                    if (strpos($s, 'off') !== false) $n = 0;
                    elseif (strpos($s, 'dog') !== false) $n = 2;
                    elseif (strpos($s, 'party') !== false || strpos($s, 'camp') !== false) $n = 3;
                    elseif (strpos($s, 'keep') !== false || strpos($s, 'on') !== false) $n = 1;
                }
                if ($n !== null) {
                    $this->safeSetValueIfExists(self::ACT_CLIMATE_KEEPER_MODE, (int)round($n));
                }
                continue;
            }
            if ($key === 'CabinOverheatProtectionTemperatureLimit') {
                // Zahl oder Enum-String (z.B. "ClimateOverheatProtectionTempLimitLow")
                $n = $this->telemetryGetNumber($val);
                if ($n === null) {
                    $s = strtolower((string)$this->telemetryFirstEnumString($val));
                    if (strpos($s, 'low') !== false) $n = 1;
                    elseif (strpos($s, 'medium') !== false) $n = 2;
                    elseif (strpos($s, 'high') !== false) $n = 3;
                }
                if ($n !== null) {
                    $this->safeSetValueIfExists(self::ACT_COP_TEMP, (int)round($n));
                }
                continue;
            }
            if ($key === 'ValetModeEnabled') {
                $b = $this->telemetryGetBool($val);
                if ($b !== null) $this->safeSetValueIfExists(self::ACT_VALET_MODE, $b);
                continue;
            }

            if ($key === 'SentryMode') {
                if (isset($val['sentryModeStateValue'])) {
                    $sv = strtolower((string)$val['sentryModeStateValue']);
                    $isOn = (strpos($sv, 'off') === false);
                    $this->safeSetValueIfExists(self::ACT_SENTRY_MODE, $isOn);
                }
                continue;
            }

            // Zuhause-Erkennung: Position immer auswerten, unabhängig von Auto-Discovery.
            if (array_key_exists('locationValue', $val) && is_array($val['locationValue'])) {
                $loc = $val['locationValue'];
                if (isset($loc['latitude'], $loc['longitude'])) {
                    $this->updateHomeStatus((float)$loc['latitude'], (float)$loc['longitude']);
                }
            }

            if (!$autoCreate) {
                continue;
            }

            // Auto-Discovery
            $baseIdent = 'stat_tel_' . $this->makeIdent($key);

            // Location -> Lat/Lon
            if (array_key_exists('locationValue', $val) && is_array($val['locationValue'])) {
                $identLat = $baseIdent . '_lat';
                $identLon = $baseIdent . '_lon';

                if (!isset($registry[$identLat])) {
                    $registry[$identLat] = $this->makeRegistryEntry($key, $this->translateTelemetryKey($key) . ' – ' . $this->Translate('Latitude'), VARIABLETYPE_FLOAT);
                    $registryChanged = true;
                }
                if (!isset($registry[$identLon])) {
                    $registry[$identLon] = $this->makeRegistryEntry($key, $this->translateTelemetryKey($key) . ' – ' . $this->Translate('Longitude'), VARIABLETYPE_FLOAT);
                    $registryChanged = true;
                }

                // Werte nur setzen, wenn Variablen existieren (Enabled)
                $loc = $val['locationValue'];
                if (is_array($loc)) {
                    if (isset($loc['latitude']))  $this->safeSetValueIfExists($identLat, (float)$loc['latitude']);
                    if (isset($loc['longitude'])) $this->safeSetValueIfExists($identLon, (float)$loc['longitude']);
                }

                continue;
            }

            // Tesla meldet fehlende/aktuell nicht vorliegende Werte als {"invalid":true}.
            // Das bedeutet "gerade kein Messwert", NICHT "Wert ist jetzt leer" – daher den
            // zuletzt bekannten Wert behalten und auch keine leere Variable neu anlegen.
            // (Sonst verschwinden z.B. Ladekabeltyp/Schnelllader-Typ ~15 min nach dem Anstecken,
            // sobald Tesla das Feld turnusmäßig als invalid nachsendet.)
            if (array_key_exists('invalid', $val)) {
                continue;
            }

            [$type, $value] = $this->telemetryInferTypeAndValue($key, $val);

            // Einheiten umrechnen (mi->km, mph->km/h)
            $value = $this->convertTelemetryToMetric($key, $type, $value);

            if (!isset($registry[$baseIdent])) {
                $registry[$baseIdent] = $this->makeRegistryEntry($key, $this->translateTelemetryKey($key), $type);
                $registryChanged = true;
            }

            $this->safeSetValueIfExists($baseIdent, $value);
        }

        if ($registryChanged) {
            $this->WriteAttributeString(self::ATTR_TELEMETRY_REGISTRY, json_encode($registry));
        }

        // Bestehende Werte setzen
        if ($locked !== null) $this->safeSetValueIfExists(self::ACT_LOCKED, $locked);
        if ($limit  !== null) $this->safeSetValueIfExists(self::ACT_CHARGE_LIMIT, $limit);
        if ($req    !== null) $this->safeSetValueIfExists(self::ACT_CHARGING_AMPS_REQUEST, $req);
        if ($act    !== null) $this->safeSetValueIfExists(self::STAT_CHARGING_AMPS_ACTUAL, $act);
        if ($max    !== null) $this->safeSetValueIfExists(self::STAT_CHARGING_AMPS_MAX, $max);
        if ($acp    !== null) $this->safeSetValueIfExists(self::STAT_AC_CHARGING_POWER, $acp);

        if ($vehicleName !== null) {
            $old = $this->ReadAttributeString(self::ATTR_VEHICLE_NAME);
            if ($old !== $vehicleName) {
                $this->WriteAttributeString(self::ATTR_VEHICLE_NAME, $vehicleName);
                try { $this->ensureLinkTree(true); } catch (Throwable $e) { /* ignorieren */ }
            }
        }

        // Wenn->Dann-Automationen nach jedem Datenpaket auswerten (flankengesteuert)
        try { $this->evaluateDataActions(); } catch (Throwable $e) {
            $this->SendDebug('Automation', 'Error: ' . $e->getMessage(), 0);
        }
    }

    private function safeSetValueIfExists(string $ident, $value): void
    {
        $id = @IPS_GetObjectIDByIdent($ident, $this->InstanceID);
        if ($id <= 0) {
            return;
        }
        $type = IPS_GetVariable($id)['VariableType'] ?? null;
        if ($type === VARIABLETYPE_BOOLEAN) {
            @SetValueBoolean($id, (bool)$value);
        } elseif ($type === VARIABLETYPE_INTEGER) {
            @SetValueInteger($id, (int)$value);
        } elseif ($type === VARIABLETYPE_FLOAT) {
            @SetValueFloat($id, (float)$value);
        } else {
            @SetValueString($id, (string)$value);
        }
    }

    private function telemetryInferTypeAndValue(string $key, array $val): array
    {
        // Tesla meldet fehlende/ungültige Werte als {"invalid":true}
        if (array_key_exists('invalid', $val)) {
            return [VARIABLETYPE_STRING, ''];
        }

        if (array_key_exists('booleanValue', $val)) return [VARIABLETYPE_BOOLEAN, (bool)$val['booleanValue']];
        if (array_key_exists('intValue', $val)) return $this->telemetryScalar($key, $val['intValue']);
        if (array_key_exists('longValue', $val)) return $this->telemetryScalar($key, $val['longValue']);
        if (array_key_exists('doubleValue', $val)) return [VARIABLETYPE_FLOAT, (float)$val['doubleValue']];
        if (array_key_exists('floatValue', $val)) return [VARIABLETYPE_FLOAT, (float)$val['floatValue']];
        if (array_key_exists('stringValue', $val)) return $this->telemetryScalar($key, $val['stringValue']);

        // Generischer Tesla-Wrapper: erster Schlüssel auf "...Value"
        foreach ($val as $k => $inner) {
            if (!is_string($k) || substr($k, -5) !== 'Value') continue;

            // Verschachteltes Objekt, z.B. {"doorValue":{"DriverFront":false,...}}:
            // boolesche Map -> lesbare Liste der aktiven/offenen Einträge (leer = nichts aktiv).
            // Für "DoorState" (-> stat_tel_DoorState) live verifiziert (04.09.2026): die Liste
            // spiegelt den AKTUELLEN Zustand wider (offene Klappe -> Eintrag da, geschlossen ->
            // Eintrag verschwindet), keine Historie. Siehe README ("Hinweise") fuer die moeglichen
            // Werte und die Sicherheitsimplikation fuer act_front_trunk/act_rear_trunk (reine
            // Umschalt-Befehle ohne Richtung).
            if (is_array($inner)) {
                $allBool = true;
                $active = [];
                foreach ($inner as $sub => $state) {
                    if (!is_bool($state)) { $allBool = false; break; }
                    if ($state) $active[] = $this->translateTelemetryKey((string)$sub);
                }
                if ($allBool) {
                    return [VARIABLETYPE_STRING, implode(', ', $active)];
                }
                continue;
            }

            return $this->telemetryScalar($key, $inner);
        }

        return [VARIABLETYPE_STRING, json_encode($val)];
    }

    // Einen skalaren Telemetrie-Wert in [Typ, Wert] übersetzen: Enum-Strings über
    // locale.json lesbar, große Zeitstempel (Schlüssel enthält "time") als Datum.
    private function telemetryScalar(string $key, $inner): array
    {
        if (is_bool($inner)) {
            return [VARIABLETYPE_BOOLEAN, $inner];
        }
        $isTime = stripos($key, 'time') !== false;
        if (is_int($inner) || is_float($inner)) {
            if ($isTime && (float)$inner > 1000000000) {
                return [VARIABLETYPE_STRING, date($this->t('Y-m-d H:i'), (int)$inner)];
            }
            return [is_int($inner) ? VARIABLETYPE_INTEGER : VARIABLETYPE_FLOAT, $inner];
        }
        $s = trim((string)$inner);
        if (is_numeric($s)) {
            if ($isTime && (float)$s > 1000000000) {
                return [VARIABLETYPE_STRING, date($this->t('Y-m-d H:i'), (int)$s)];
            }
            if (strpos($s, '.') === false && stripos($s, 'e') === false) {
                return [VARIABLETYPE_INTEGER, (int)$s];
            }
            return [VARIABLETYPE_FLOAT, (float)$s];
        }
        return [VARIABLETYPE_STRING, $this->readableEnumString((string)$inner)];
    }

    // Enum-/Code-String lesbar machen: zuerst locale.json, sonst generischer Fallback
    private function readableEnumString(string $s): string
    {
        $t = $this->translateTelemetryKey($s);
        if ($t !== $s) {
            return $t;
        }
        return $this->prettifyCode($s);
    }

    // Fallback für unbekannte CamelCase-/Code-Werte ohne locale-Eintrag:
    // "Induction20Black" -> "Induction 20 Black", "Apollo19CapKit" -> "Apollo 19 Cap Kit".
    // Nur einzelne Tokens (keine Leerzeichen, nur Buchstaben/Ziffern) werden zerlegt.
    private function prettifyCode(string $s): string
    {
        if ($s === '' || !preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $s)) {
            return $s;
        }
        $r = preg_replace('/(?<=[a-z0-9])(?=[A-Z])/', ' ', $s);
        $r = preg_replace('/(?<=[A-Za-z])(?=[0-9])/', ' ', (string)$r);
        $r = preg_replace('/(?<=[0-9])(?=[A-Za-z])/', ' ', (string)$r);
        return (string)$r;
    }

    // Ersten skalaren String-Wert aus einem Telemetrie-Wrapper holen (stringValue oder *Value)
    private function telemetryFirstEnumString(array $val): ?string
    {
        if (isset($val['stringValue']) && is_string($val['stringValue'])) {
            return $val['stringValue'];
        }
        foreach ($val as $k => $inner) {
            if (is_string($k) && substr($k, -5) === 'Value' && is_string($inner)) {
                return $inner;
            }
        }
        return null;
    }

    private function getTelemetryRegistry(): array
    {
        $raw = (string)$this->ReadAttributeString(self::ATTR_TELEMETRY_REGISTRY);
        $arr = json_decode($raw, true);
        return is_array($arr) ? $arr : [];
    }

    private function makeRegistryEntry(string $key, string $name, int $type): array
    {
        $profile = '';
        if ((bool)$this->ReadPropertyBoolean(self::PROP_AUTO_PROFILE_TELEMETRY_VARS)) {
            $profile = $this->guessProfileForTelemetryKey($key, $type);
        }
        return ['key' => $key, 'name' => $name, 'type' => $type, 'profile' => $profile];
    }

    private function translateTelemetryKey(string $key): string
    {
        // Deutsch: locale.json. Ohne Eintrag liefert Translate() den Schlüssel zurück - dann die englische
        // Tabelle (Englisch ist die Quellsprache, keine locale-Tabelle), sonst bleibt der Schlüssel stehen
        // und readableEnumString() zerlegt ihn lesbar.
        $t = $this->t($key);
        if ($t !== $key) {
            return $t;
        }
        return TessieTelemetryNamesEn::NAMES[$key] ?? $key;
    }


    private function getVisibleList(): array
    {
        $arr = json_decode((string)$this->ReadPropertyString(self::PROP_VISIBLE_VARS), true);
        return is_array($arr) ? $arr : [];
    }

    // Vollständige Liste: gespeicherte Reihenfolge + fehlende Kern-Standardvariablen
    // (z.B. nach einem Modul-Update neu hinzugekommene) + Telemetrie. Basis für
    // Anzeige und Positions-/Aktiv-Zuordnung, unabhängig davon, was gerade gespeichert ist.
    private function getEffectiveList(): array
    {
        $base = $this->getVisibleList();
        $present = [];
        foreach ($base as $row) {
            if (is_array($row)) {
                $id = (string)($row['Ident'] ?? '');
                if ($id !== '') $present[$id] = true;
            }
        }
        foreach ($this->getDefaultVisibleVars() as $def) {
            $id = (string)($def['Ident'] ?? '');
            if ($id !== '' && !isset($present[$id])) {
                $base[] = $def;
                $present[$id] = true;
            }
        }
        return $this->mergeTelemetryIntoVisibleVars($base);
    }

    private function mergeTelemetryIntoVisibleVars(array $list): array
    {
        $registry = $this->getTelemetryRegistry();
        if (count($registry) === 0) return $list;

        $present = [];
        foreach ($list as $row) {
            if (!is_array($row)) continue;
            $id = (string)($row['Ident'] ?? '');
            if ($id !== '') $present[$id] = true;
        }

        $defaultEnabled = (bool)$this->ReadPropertyBoolean(self::PROP_TELEMETRY_DEFAULT_ENABLED);

        foreach ($registry as $ident => $meta) {
            if (!is_string($ident) || $ident === '') continue;
            if (isset($present[$ident])) continue;
            $name = is_array($meta) ? (string)($meta['name'] ?? $ident) : $ident;
            $list[] = ['Ident' => $ident, 'Name' => $name, 'Enabled' => $defaultEnabled];
            $present[$ident] = true;
        }
        return array_values($list);
    }

    private function getEnabledMap(): array
    {
        $map = [];
        foreach ($this->getEffectiveList() as $row) {
            if (!is_array($row)) continue;
            $ident = (string)($row['Ident'] ?? '');
            if ($ident === '') continue;
            $map[$ident] = (bool)($row['Enabled'] ?? true);
        }
        return $map;
    }

    private function getOrderPosMap(int $step = 10): array
    {
        $posMap = [];
        $pos = $step;
        foreach ($this->getEffectiveList() as $row) {
            if (!is_array($row)) continue;
            $ident = (string)($row['Ident'] ?? '');
            if ($ident === '') continue;
            $posMap[$ident] = $pos;
            $pos += $step;
        }
        return $posMap;
    }

    private function safeSetValue(string $ident, $value): void
    {
        $this->safeSetValueIfExists($ident, $value);
    }

    private function telemetryGetNumber(array $val): ?float
    {
        if (array_key_exists('doubleValue', $val)) return (float)$val['doubleValue'];
        if (array_key_exists('intValue', $val)) return (float)$val['intValue'];
        if (array_key_exists('stringValue', $val)) {
            $s = trim((string)$val['stringValue']);
            if ($s !== '' && is_numeric($s)) return (float)$s;
        }
        return null;
    }

    private function telemetryGetBool(array $val): ?bool
    {
        if (array_key_exists('booleanValue', $val)) return (bool)$val['booleanValue'];
        if (array_key_exists('stringValue', $val)) {
            $s = strtolower(trim((string)$val['stringValue']));
            if ($s == 'true' || $s == '1') return true;
            if ($s == 'false' || $s == '0') return false;
        }
        return null;
    }

    private function telemetryGetString(array $val): ?string
    {
        if (array_key_exists('stringValue', $val)) return (string)$val['stringValue'];
        if (array_key_exists('doubleValue', $val)) return (string)$val['doubleValue'];
        if (array_key_exists('intValue', $val)) return (string)$val['intValue'];
        if (array_key_exists('booleanValue', $val)) return ((bool)$val['booleanValue'] ? 'true' : 'false');
        return null;
    }


    private function refreshTelemetryRegistryNames(): void
    {
        $registry = $this->getTelemetryRegistry();
        if (count($registry) === 0) {
            return;
        }

        $changed = false;
        foreach ($registry as $ident => $meta) {
            if (!is_array($meta)) {
                continue;
            }
            $key = (string)($meta['key'] ?? '');
            if ($key === '') {
                continue;
            }

            // Namen immer aus Übersetzung ableiten
            $name = $this->translateTelemetryKey($key);
            if (is_string($ident)) {
                if (str_ends_with($ident, '_lat')) {
                    $name .= ' – ' . $this->Translate('Latitude');
                } elseif (str_ends_with($ident, '_lon')) {
                    $name .= ' – ' . $this->Translate('Longitude');
                }
            }

            if (($meta['name'] ?? '') !== $name) {
                $registry[$ident]['name'] = $name;
                $changed = true;
            }
        }

        if ($changed) {
            $this->WriteAttributeString(self::ATTR_TELEMETRY_REGISTRY, json_encode($registry));
        }
    }

    // -------- Presentations (IPS 9.0) statt Variablenprofile --------
    /**
     * CAPTION_ON/CAPTION_OFF sind bei VARIABLE_PRESENTATION_SWITCH keine gültigen Parameter
     * (offizielle SDK-Doku: nur Icon-/Glow-Parameter, keine Text-Beschriftung für Ein/Aus) -
     * IP-Symcon hat sie bisher stillschweigend ignoriert, eine angekündigte strengere
     * Validierung würde künftig hart fehlschlagen (Fund eines Symcon-Entwicklers, 16.09.2026,
     * derselbe Fehler auch bei HeishaMon). Eigene Ein-/Aus-Beschriftungen ("Verriegelt"/
     * "Entriegelt" o. ä.) sind mit dieser Presentation demnach gar nicht darstellbar und waren
     * es nie - die frühere Signatur mit $on/$off-Parametern täuschte das nur vor.
     */
    private function presSwitch(): array
    {
        return ['PRESENTATION' => VARIABLE_PRESENTATION_SWITCH];
    }

    /**
     * MIN/MAX/STEP_SIZE müssen zum Typ der Variable passen: Integer-Variable -> int, Float-Variable
     * -> float (Symcon-Review 23.10.2026: "Der Parameter MAX hat einen falschen Typ", weil 100.0 an
     * einer Integer-Variable steht). Deshalb bewusst int|float ohne Umwandlung - der Aufrufer
     * übergibt Literale passend zur Variable (100 bzw. 100.0), siehe presFor().
     */
    private function presSlider(int|float $min, int|float $max, int|float $step, string $suffix, int $digits): array
    {
        return ['PRESENTATION' => VARIABLE_PRESENTATION_SLIDER, 'MIN' => $min, 'MAX' => $max, 'STEP_SIZE' => $step, 'SUFFIX' => $suffix, 'DIGITS' => $digits];
    }

    private function presValue(string $suffix = '', int $digits = 0): array
    {
        return ['PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION, 'SUFFIX' => $suffix, 'DIGITS' => $digits];
    }

    // DIGITS (Nachkommastellen) gibt es nur bei Zahlen-Variablen. Bei String-/Boolean-Variablen
    // lehnt Symcon den Parameter ab (Review-Ablehnung 2.39.0, module.php Zeile 3163) - daher
    // je Variablentyp bereinigen, nicht in den Presentation-Helfern raten.
    private function fitPresentationToType(array $presentation, int $variableType): array
    {
        if ($variableType === VARIABLETYPE_STRING || $variableType === VARIABLETYPE_BOOLEAN) {
            unset($presentation['DIGITS']);
        }
        return $presentation;
    }

    private function presEnum(array $map): array
    {
        $options = [];
        foreach ($map as $v => $caption) {
            $caption = $this->t((string)$caption);
            // Gültige OPTIONS-Schlüssel laut Symcon-Doku (Darstellung Aufzählung): Value, Caption,
            // IconActive, IconValue, Color. Ein 'Icon' bricht auf neueren Symcon-Versionen das
            // Anlegen der Instanz ab (SUITE.md Stolperfalle 9, Fund RoboHub 13.10.2026).
            $options[] = ['Value' => $v, 'Caption' => $caption, 'IconActive' => false, 'IconValue' => '', 'Color' => -1];
        }
        return ['PRESENTATION' => VARIABLE_PRESENTATION_ENUMERATION, 'OPTIONS' => json_encode($options)];
    }

    // Bildet die früheren Variablenprofile auf IPS-9.0-Presentations ab.
    // $settable steuert Eingabe-Darstellung (Slider) vs. reine Anzeige (Wert).
    private function presFor(string $profile, bool $settable): array
    {
        switch ($profile) {
            case '~Lock':                    return $this->presSwitch();
            case '~Switch':                  return $this->presSwitch();
            case 'Tessie.AtHome':            return $this->presSwitch();
            case 'Tessie.PercentInt':        return $settable ? $this->presSlider(0, 100, 1, ' %', 0) : $this->presValue(' %', 0);
            case 'Tessie.Amps':              return $settable ? $this->presSlider(0, 48, 1, ' A', 0) : $this->presValue(' A', 0);
            case 'Tessie.AmpsFloat':         return $this->presValue(' A', 1);
            case 'Tessie.kW':                return $this->presValue(' kW', 2);
            case 'Tessie.kWh':               return $this->presValue(' kWh', 2);
            case 'Tessie.Voltage':           return $this->presValue(' V', 1);
            case 'Tessie.PressureBar':       return $this->presValue(' bar', 2);
            case 'Tessie.Degrees':           return $this->presValue(' °', 1);
            case 'Tessie.SpeedKmh':          return $this->presValue(' km/h', 1);
            case 'Tessie.DistanceKm':        return $this->presValue(' km', 1);
            case 'Tessie.TempC':             return $this->presValue(' °C', 1);
            case 'Tessie.TempSetC':          return $settable ? $this->presSlider(15.0, 28.0, 0.5, ' °C', 1) : $this->presValue(' °C', 1);
            case 'Tessie.SeatHeatLevel':     return $this->presEnum([0 => 'Off', 1 => 'Low', 2 => 'Medium', 3 => 'High']);
            // Wert 3 = "Camp Mode" (so auch im Fahrzeugmenü benannt; Kommando
            // set_climate_keeper_mode erwartet mode=3 für diesen Zustand). Die
            // Fahrzeug-Telemetrie meldet den Zustand allerdings als "Party" zurück
            // (ClimateKeeperModeStateParty) - daher matcht syncFromTelemetry() sowohl
            // "party" als auch "camp" auf denselben Wert 3.
            case 'Tessie.ClimateKeeperMode': return $this->presEnum([0 => 'Off', 1 => 'Keep', 2 => 'Dog mode', 3 => 'Camp mode']);
            case 'Tessie.COPTemp':           return $this->presEnum([1 => 'Low', 2 => 'Medium', 3 => 'High']);
            default:                         return $this->presValue('', 0);
        }
    }

    
    private function guessProfileForTelemetryKey(string $key, int $type): string
    {
        $k = strtolower($key);

        if ($type !== VARIABLETYPE_STRING && (strpos($k, 'soc') !== false || strpos($k, 'percent') !== false)) {
            return 'Tessie.PercentInt';
        }
        if ($type !== VARIABLETYPE_STRING && (strpos($k, 'temp') !== false || strpos($k, 'temperature') !== false)) {
            return 'Tessie.TempC';
        }
        if ($type !== VARIABLETYPE_STRING && (strpos($k, 'power') !== false || strpos($k, 'kw') !== false)) {
            return 'Tessie.kW';
        }
        if ($type !== VARIABLETYPE_STRING && (strpos($k, 'energy') !== false || strpos($k, 'kwh') !== false)) {
            return 'Tessie.kWh';
        }
        if ($type !== VARIABLETYPE_STRING && strpos($k, 'voltage') !== false) {
            return 'Tessie.Voltage';
        }
        if ($type !== VARIABLETYPE_STRING && strpos($k, 'tpmspressure') !== false) {
            return 'Tessie.PressureBar';
        }
        if ($type !== VARIABLETYPE_STRING && strpos($k, 'heading') !== false) {
            return 'Tessie.Degrees';
        }
        if ($type !== VARIABLETYPE_STRING && (strpos($k, 'mph') !== false || $k === 'vehiclespeed')) {
            return 'Tessie.SpeedKmh';
        }
        if ($type !== VARIABLETYPE_STRING && (strpos($k, 'odometer') !== false || strpos($k, 'range') !== false || strpos($k, 'miles') !== false)) {
            return 'Tessie.DistanceKm';
        }

        return '';
    }


    /**
     * Alle konfigurierten Geofences (Zuhause + weitere Standorte) als Liste:
     * [['ident' => ..., 'name' => ..., 'lat' => ..., 'lon' => ..., 'radius' => ...], ...]
     * Einträge ohne gültige Position werden übersprungen.
     */
    private function getGeofences(): array
    {
        $fences = [];

        $parse = fn($locJson) => $this->parseLatLon($locJson);

        // Zuhause (fester erster Eintrag, kompatibel zu 2.4.0).
        // Ohne eigene Angabe wird der Systemstandort aus der Kern-Instanz
        // "Location Control" übernommen (dort ist das Zuhause ohnehin gepflegt).
        $home = $parse($this->ReadPropertyString('HomeLocation'));
        if ($home === null) {
            $home = $parse($this->getSystemLocation());
        }
        if ($home !== null) {
            $fences[] = [
                'ident'  => self::STAT_AT_HOME,
                'name'   => $this->t('Home'),
                'lat'    => $home[0],
                'lon'    => $home[1],
                'radius' => max(1, (int)$this->ReadPropertyInteger('HomeRadius'))
            ];
        }

        // Weitere Standorte aus der Liste
        $list = json_decode((string)$this->ReadPropertyString('GeofenceList'), true);
        if (is_array($list)) {
            foreach ($list as $row) {
                if (!is_array($row)) continue;
                $name = trim((string)($row['Name'] ?? ''));
                $pos = $parse($row['Location'] ?? '');
                if ($name === '' || $pos === null) continue;
                $fences[] = [
                    'ident'  => self::GEO_IDENT_PREFIX . strtolower($this->makeIdent($name)),
                    'name'   => $name,
                    'lat'    => $pos[0],
                    'lon'    => $pos[1],
                    'radius' => max(1, (int)($row['Radius'] ?? 100))
                ];
            }
        }

        return $fences;
    }

    /**
     * Systemstandort aus der Kern-Instanz "Location Control" (JSON {latitude, longitude}).
     * Leerer String, wenn keine Instanz vorhanden oder kein Standort gepflegt ist.
     */
    /** Liest [lat, lon] aus einer SelectLocation-Angabe; null bei leerer/ungültiger Auswahl. */
    private function parseLatLon($locJson): ?array
    {
        $loc = is_array($locJson) ? $locJson : json_decode((string)$locJson, true);
        if (!is_array($loc) || !isset($loc['latitude'], $loc['longitude'])) {
            return null;
        }
        $lat = (float)$loc['latitude'];
        $lon = (float)$loc['longitude'];
        if (($lat == 0.0 && $lon == 0.0) || !is_finite($lat) || !is_finite($lon)) {
            return null; // kein Standort gewählt
        }
        return [$lat, $lon];
    }

    /**
     * Statuszeile zu "Standort Zuhause" (Formular-Konvention "Verbund-Verbindungen sichtbar
     * machen", SUITE.md): zeigt, welche Koordinaten tatsächlich gelten und woher sie stammen.
     * Spiegelt die Reihenfolge aus getGeofences() wider: eigene Angabe vor Systemstandort.
     */
    private function homeSourceStatus(): array
    {
        $radius = max(1, (int)$this->ReadPropertyInteger('HomeRadius'));
        $fmt = fn(array $c) => str_replace('.', $this->t('.'), number_format($c[0], 5, '.', '')) . ' / ' . str_replace('.', $this->t('.'), number_format($c[1], 5, '.', ''));

        $own = $this->parseLatLon($this->ReadPropertyString('HomeLocation'));
        if ($own !== null) {
            return ['auto' => false, 'line' => sprintf($this->t('✏️ Home location: %s (manual entry), radius %d m.'), $fmt($own), $radius)];
        }
        $system = $this->parseLatLon($this->getSystemLocation());
        if ($system !== null) {
            return ['auto' => true, 'line' => sprintf($this->t('🔗 Home location: %s (automatically from the system location of the core instance "Location"), radius %d m.'), $fmt($system), $radius)];
        }
        return ['auto' => false, 'line' => $this->t('ℹ️ No home location can be determined: neither a manual entry nor a system location in the core instance "Location" is set. The "Home" location detection and the homeward-trip/distance values stay empty until one of the two is set.')];
    }

    /**
     * Packt das Feld $name in ein eingeklapptes Panel (Überschreiben bleibt möglich, das Feld
     * steht aber nicht mehr leer neben dem automatisch ermittelten Wert). Rekursiv über `items`.
     */
    private function foldFieldIntoOverridePanel(array &$items, string $name, string $panelCaption): bool
    {
        foreach ($items as &$item) {
            if (!is_array($item)) {
                continue;
            }
            if (($item['name'] ?? '') === $name) {
                $item = ['type' => 'ExpansionPanel', 'caption' => $panelCaption, 'expanded' => false, 'items' => [$item]];
                return true;
            }
            if (isset($item['items']) && is_array($item['items']) && $this->foldFieldIntoOverridePanel($item['items'], $name, $panelCaption)) {
                return true;
            }
        }
        return false;
    }

    private function getSystemLocation(): string
    {
        $ids = @IPS_GetInstanceListByModuleID('{45E97A63-F870-408A-B259-2933F7EABF74}');
        if (!is_array($ids) || count($ids) === 0) {
            return '';
        }
        $loc = @IPS_GetProperty($ids[0], 'Location');
        return is_string($loc) ? $loc : '';
    }

    /**
     * Standort-Erkennung (Geofence): setzt je Standort die Boolean-Variable und
     * die Textvariable "Aktueller Standort" (Name des nächsten passenden Standorts,
     * sonst "Unterwegs"). No-op, solange die Erkennung deaktiviert ist.
     */
    private function updateHomeStatus(float $lat, float $lon): void
    {
        if (!$this->ReadPropertyBoolean('HomeDetection')) {
            return;
        }
        if (!is_finite($lat) || !is_finite($lon)) {
            return;
        }

        $bestName = '';
        $bestDist = PHP_FLOAT_MAX;

        // Vorheriger Zonen-Zustand für die Übergangs-Erkennung (Einfahrt/Ausfahrt/Durchfahrt)
        $state = json_decode((string)$this->ReadAttributeString(self::ATTR_GEO_STATE), true);
        if (!is_array($state)) {
            $state = [];
        }
        $stateChanged = false;
        $now = time();
        $seen = [];

        foreach ($this->getGeofences() as $f) {
            $dist = $this->haversineMeters($lat, $lon, $f['lat'], $f['lon']);
            $inside = ($dist <= $f['radius']);
            $seen[$f['ident']] = true;

            $vid = @IPS_GetObjectIDByIdent($f['ident'], $this->InstanceID);
            if ($vid > 0 && GetValueBoolean($vid) !== $inside) {
                SetValueBoolean($vid, $inside);
            }

            // Übergänge auswerten – die erste Positionsmeldung nach Anlage der Zone
            // initialisiert nur den Zustand. Ein-/Ausfahrt lösen die Automationen
            // über die Standort-Variable aus (wird EIN/AUS); Durchfahrten werden
            // hier erkannt und für Op 'pass' vorgemerkt.
            if (!isset($state[$f['ident']])) {
                $state[$f['ident']] = ['in' => $inside, 'since' => $now];
                $stateChanged = true;
            } elseif ((bool)$state[$f['ident']]['in'] !== $inside) {
                if (!$inside) {
                    $dwell = $now - (int)($state[$f['ident']]['since'] ?? $now);
                    if ($dwell <= self::GEO_PASS_MAX_SECONDS) {
                        $this->geoPassEvents[$f['ident']] = true;
                    }
                }
                $state[$f['ident']] = ['in' => $inside, 'since' => $now];
                $stateChanged = true;
            }

            // Bei überlappenden Zonen gewinnt der nächstgelegene Standort
            if ($inside && $dist < $bestDist) {
                $bestDist = $dist;
                $bestName = $f['name'];
            }
        }

        // Zustände entfernter Zonen aufräumen
        foreach (array_keys($state) as $ident) {
            if (!isset($seen[$ident])) {
                unset($state[$ident]);
                $stateChanged = true;
            }
        }
        if ($stateChanged) {
            $this->WriteAttributeString(self::ATTR_GEO_STATE, json_encode($state));
        }

        $nameVid = @IPS_GetObjectIDByIdent(self::STAT_LOCATION_NAME, $this->InstanceID);
        if ($nameVid > 0) {
            $text = ($bestName !== '') ? $bestName : $this->Translate('On the road');
            if (GetValueString($nameVid) !== $text) {
                SetValueString($nameVid, $text);
            }
        }
    }

    /**
     * Führt eine Aktion (on|off|toggle|value) auf einer Zielvariable aus:
     * per RequestAction, falls die Variable eine Aktion hat, sonst per SetValue.
     * $context beschreibt den Auslöser für Debug/Log.
     */
    private function applyActionToVariable(int $vid, string $action, string $rawValue, string $context): bool
    {
        if ($vid <= 0 || !IPS_VariableExists($vid)) {
            $this->SendDebug('Action', sprintf('%s: target variable #%d does not exist', $context, $vid), 0);
            return false;
        }

        $var = IPS_GetVariable($vid);
        switch ($action) {
            case 'off':    $value = false; break;
            case 'toggle': $value = !(bool)GetValue($vid); break;
            case 'value':  $value = $this->castToVariableType($rawValue, (int)$var['VariableType']); break;
            case 'on':
            default:       $value = true; break;
        }
        // Bool-Aktionen auf Nicht-Bool-Variablen sinnvoll abbilden (0/1)
        if (is_bool($value) && (int)$var['VariableType'] !== VARIABLETYPE_BOOLEAN) {
            $value = $this->castToVariableType($value ? '1' : '0', (int)$var['VariableType']);
        }

        $hasAction = ((int)$var['VariableAction'] > 0 || (int)$var['VariableCustomAction'] > 0);
        $ok = $hasAction ? @RequestAction($vid, $value) : @SetValue($vid, $value);

        $this->SendDebug('Action', sprintf(
            '%s -> %s #%d = %s (%s)',
            $context, $hasAction ? 'RequestAction' : 'SetValue',
            $vid, json_encode($value), ($ok === false) ? 'ERROR' : 'ok'
        ), 0);
        if ($ok === false) {
            $this->LogMessage(sprintf($this->t('Action "%s" on variable #%d failed'), $context, $vid), KL_WARNING);
        }
        return $ok !== false;
    }

    /** Wandelt den Regel-Wert (Text) in den Typ der Zielvariable um. */
    private function castToVariableType(string $raw, int $type)
    {
        $raw = trim($raw);
        switch ($type) {
            case VARIABLETYPE_BOOLEAN:
                // akzeptierte Eingabe-Schreibweisen (keine Anzeigetexte): englisch und deutsch
                return in_array(strtolower($raw), ['1', 'true', 'on', 'yes', 'ein', 'ja', 'an'], true);
            case VARIABLETYPE_INTEGER:
                return (int)$raw;
            case VARIABLETYPE_FLOAT:
                return (float)str_replace(',', '.', $raw);
            default:
                return $raw;
        }
    }

    // ---------------------------------------------------------------------
    // Automationen (Wenn -> Dann): generische Regeln über beliebige Datenpunkte
    // ---------------------------------------------------------------------

    /**
     * Wertet alle Wenn->Dann-Regeln aus. Flankengesteuert: eine Regel feuert nur,
     * wenn ihre Bedingung von unerfüllt auf erfüllt wechselt (bzw. bei 'change',
     * wenn sich der Wert ändert) – nicht bei jeder Datenmeldung erneut.
     * $fire=false aktualisiert nur den Zustand ohne auszulösen (Baseline nach
     * Übernehmen, verhindert Fehlauslösungen durch alte Flanken).
     */
    /**
     * Liest die Bedingungsliste einer Regel, egal ob im neuen Mehrfach-Format
     * ({Conditions:[{Source,Op,Compare},...]}) oder im alten flachen Format
     * (Source/Op/Compare direkt in der Regel – Bestand vor der UND-Unterstützung)
     * gespeichert. Alle Bedingungen werden mit UND verknüpft ausgewertet.
     */
    private function normalizeRuleConditions(array $rule): array
    {
        if (isset($rule['Conditions']) && is_array($rule['Conditions'])) {
            $out = [];
            foreach ($rule['Conditions'] as $c) {
                if (!is_array($c)) continue;
                $src = (string)($c['Source'] ?? '');
                if ($src === '') continue;
                $out[] = ['Source' => $src, 'Op' => (string)($c['Op'] ?? 'true'), 'Compare' => (string)($c['Compare'] ?? '')];
            }
            return $out;
        }
        // Legacy: einzelne Bedingung flach in der Regel
        $src = (string)($rule['Source'] ?? '');
        if ($src === '') {
            return [];
        }
        return [['Source' => $src, 'Op' => (string)($rule['Op'] ?? 'true'), 'Compare' => (string)($rule['Compare'] ?? '')]];
    }

    private function evaluateDataActions(bool $fire = true): void
    {
        $rules = json_decode((string)$this->ReadPropertyString('DataActions'), true);
        if (!is_array($rules)) {
            $rules = [];
        }
        $state = json_decode((string)$this->ReadAttributeString(self::ATTR_RULE_STATE), true);
        if (!is_array($state)) {
            $state = [];
        }
        $stateChanged = false;

        foreach ($rules as $i => $rule) {
            if (!is_array($rule)) continue;
            $key = (string)$i;

            $conditions = $this->normalizeRuleConditions($rule);
            if (count($conditions) === 0) continue;

            $prevState = $state[$key] ?? null;
            // Zustand aus einer älteren Version (Schlüssel 'cond'/'val' statt 'overall'/'vals')
            // nicht als Baseline verwenden, sonst könnte die Regel direkt nach dem Update
            // fälschlich auslösen, falls die Bedingung zufällig schon erfüllt ist.
            if (is_array($prevState) && !array_key_exists('overall', $prevState)) {
                $prevState = null;
            }
            $prevVals = is_array($prevState['vals'] ?? null) ? $prevState['vals'] : [];

            $newVals = [];
            $allSatisfied = true;
            $hasMomentary = false;
            $sourcesValid = true;

            foreach ($conditions as $ci => $cond) {
                $srcIdent = $cond['Source'];
                $op = $cond['Op'];

                if ($op === 'pass') {
                    // Durchfahrt: Ereignis kommt aus updateHomeStatus, kein Wert-Tracking nötig
                    $hasMomentary = true;
                    if (!isset($this->geoPassEvents[$srcIdent])) {
                        $allSatisfied = false;
                    }
                    continue;
                }

                $vid = @IPS_GetObjectIDByIdent($srcIdent, $this->InstanceID);
                if ($vid <= 0) {
                    $sourcesValid = false;
                    break;
                }
                $cur = GetValue($vid);
                $serial = json_encode($cur);
                $newVals[$ci] = $serial;

                if ($op === 'change') {
                    $hasMomentary = true;
                    // Erste Auswertung nach Anlage: nur Baseline, noch kein "hat sich geändert"
                    $changed = array_key_exists($ci, $prevVals) && ($prevVals[$ci] !== $serial);
                    if (!$changed) $allSatisfied = false;
                } elseif (!$this->evalRuleCondition($cur, $op, $cond['Compare'])) {
                    $allSatisfied = false;
                }
            }

            if (!$sourcesValid) continue; // eine der Quellen existiert (aktuell) nicht

            if ($hasMomentary) {
                // Eine Durchfahrt/Änderung ist selbst schon einmalig – kein zusätzliches
                // Flanken-Tracking nötig, die anderen (UND-verknüpften) Bedingungen gelten
                // einfach im Moment des Ereignisses.
                $fireNow = $allSatisfied;
            } else {
                // Reine Vergleichsbedingungen: nur bei der Flanke "vorher nicht erfüllt,
                // jetzt erfüllt" auslösen, nicht bei jeder Datenmeldung erneut.
                $prevOverall = (bool)($prevState['overall'] ?? false);
                $fireNow = ($prevState !== null) && !$prevOverall && $allSatisfied;
            }

            $newState = ['overall' => $allSatisfied, 'vals' => $newVals];
            if ($prevState === null || ($prevState['overall'] ?? null) !== $allSatisfied || ($prevState['vals'] ?? null) !== $newVals) {
                $state[$key] = $newState;
                $stateChanged = true;
            }

            if ($fire && $fireNow && (bool)($rule['Active'] ?? true)) {
                $this->applyActionToVariable(
                    (int)($rule['Target'] ?? 0),
                    (string)($rule['Action'] ?? 'on'),
                    (string)($rule['Value'] ?? ''),
                    'Automation ' . $this->describeDataAction($rule)
                );
            }
        }

        // Zustände gelöschter Regeln aufräumen
        foreach (array_keys($state) as $k) {
            if (!isset($rules[(int)$k])) {
                unset($state[$k]);
                $stateChanged = true;
            }
        }
        if ($stateChanged) {
            $this->WriteAttributeString(self::ATTR_RULE_STATE, json_encode($state));
        }

        // Durchfahrts-Ereignisse sind verbraucht
        $this->geoPassEvents = [];
    }

    /** Prüft, ob der aktuelle Wert die Bedingung erfüllt. */
    private function evalRuleCondition($cur, string $op, string $cmp): bool
    {
        switch ($op) {
            case 'true':   return (bool)$cur === true;
            case 'false':  return (bool)$cur === false;
            case 'change': return false; // Sonderfall, wird über den Wertvergleich behandelt
        }

        $cmp = trim($cmp);
        if (is_bool($cur)) {
            $cur = $cur ? 1 : 0;
        }
        $numeric = is_numeric($cur) && is_numeric(str_replace(',', '.', $cmp));
        if ($numeric) {
            $a = (float)$cur;
            $b = (float)str_replace(',', '.', $cmp);
        } else {
            $a = (string)$cur;
            $b = $cmp;
        }

        switch ($op) {
            case 'eq': return $numeric ? (abs($a - $b) < 1e-9) : (strcasecmp($a, $b) === 0);
            case 'ne': return $numeric ? (abs($a - $b) >= 1e-9) : (strcasecmp($a, $b) !== 0);
            case 'gt': return $numeric && $a > $b;
            case 'ge': return $numeric && $a >= $b;
            case 'lt': return $numeric && $a < $b;
            case 'le': return $numeric && $a <= $b;
        }
        return false;
    }

    /** Menschenlesbare Beschreibung einer einzelnen Bedingung, z. B. „Ladestand ≥ 80". */
    private function describeCondition(array $cond): string
    {
        $opText = [
            'true' => $this->t('becomes ON'), 'false' => $this->t('becomes OFF'), 'change' => $this->t('changes'),
            'pass' => $this->t('drives past'),
            'eq' => '=', 'ne' => '≠', 'gt' => '>', 'ge' => '≥', 'lt' => '<', 'le' => '≤'
        ];

        $srcIdent = (string)($cond['Source'] ?? '');
        $srcVid = ($srcIdent !== '') ? @IPS_GetObjectIDByIdent($srcIdent, $this->InstanceID) : 0;
        $srcName = ($srcVid > 0) ? IPS_GetName($srcVid) : $srcIdent;

        $op = (string)($cond['Op'] ?? 'true');
        $condText = $opText[$op] ?? $op;
        if (!in_array($op, ['true', 'false', 'change', 'pass'], true)) {
            $condText .= ' ' . (string)($cond['Compare'] ?? '');
        }

        return $srcName . ' ' . $condText;
    }

    /** Menschenlesbare Beschreibung einer Regel (alle Bedingungen mit UND), z. B. für Kachel und Debug. */
    private function describeDataAction(array $rule): string
    {
        $conditions = $this->normalizeRuleConditions($rule);
        $parts = array_map([$this, 'describeCondition'], $conditions);
        $condText = (count($parts) > 0) ? implode(' ' . $this->t('AND') . ' ', $parts) : '?';

        $tVid = (int)($rule['Target'] ?? 0);
        $tName = ($tVid > 0 && IPS_VariableExists($tVid)) ? IPS_GetName($tVid) : ('#' . $tVid);
        switch ((string)($rule['Action'] ?? 'on')) {
            case 'off':    $do = sprintf($this->t('switch off %s'), $tName); break;
            case 'toggle': $do = sprintf($this->t('toggle %s'), $tName); break;
            case 'value':  $do = $tName . ' = ' . (string)($rule['Value'] ?? ''); break;
            default:       $do = sprintf($this->t('switch on %s'), $tName); break;
        }

        return sprintf($this->t('If %s → %s'), $condText, $do);
    }

    /** Datenpunkt-Optionen für Regelquellen: alle Datenpunkte + Geofence-Variablen. */
    private function getAutomationSourceOptions(?array $fullList = null): array
    {
        if ($fullList === null) {
            $fullList = $this->buildFormRows($this->getEffectiveList());
        }
        $options = [];
        foreach ($fullList as $row) {
            if (!is_array($row)) continue;
            $ident = (string)($row['Ident'] ?? '');
            if ($ident === '') continue;
            $options[] = ['caption' => (string)($row['Name'] ?? $ident), 'value' => $ident];
        }
        if ($this->ReadPropertyBoolean('HomeDetection')) {
            $options[] = ['caption' => $this->t('Current location'), 'value' => self::STAT_LOCATION_NAME];
            foreach ($this->getGeofences() as $f) {
                $options[] = [
                    'caption' => ($f['ident'] === self::STAT_AT_HOME) ? $this->t('At home') : $f['name'],
                    'value'   => $f['ident']
                ];
            }
        }
        return $options;
    }

    /**
     * Daten für den Regel-Editor der Kachel: Datenpunkte (Quellen) und
     * schaltbare Zielvariablen mit Objektbaum-Pfad. JSON:
     * {sources:[{v,c}], targets:[{v,c,p}]}
     */
    public function GetDataActionEditor(): string
    {
        $sources = [];
        foreach ($this->getAutomationSourceOptions() as $o) {
            $sources[] = ['v' => $o['value'], 'c' => $o['caption']];
        }

        // Schaltbare Variablen (mit Aktion) als sinnvolle Ziele; nach Pfad sortiert.
        // Beliebige weitere Ziele lassen sich im Instanzformular wählen.
        $targets = [];
        foreach (IPS_GetVariableList() as $vid) {
            $var = IPS_GetVariable($vid);
            if ((int)$var['VariableAction'] <= 0 && (int)$var['VariableCustomAction'] <= 0) {
                continue;
            }
            $targets[] = ['v' => $vid, 'c' => IPS_GetName($vid), 'p' => IPS_GetLocation($vid)];
            if (count($targets) >= 1000) break;
        }
        usort($targets, function ($a, $b) { return strcasecmp($a['p'], $b['p']); });

        return json_encode(['sources' => $sources, 'targets' => $targets]);
    }

    /**
     * Auswählbare Werte einer Zielvariable (Presentation-Enumeration/-Switch bzw.
     * Legacy-Profil-Assoziationen) als JSON [{v, c}]. Leer, wenn frei einzugeben.
     */
    public function GetTargetValueOptions(int $VariableID): string
    {
        if ($VariableID <= 0 || !IPS_VariableExists($VariableID)) {
            return '[]';
        }
        $out = [];
        $var = IPS_GetVariable($VariableID);

        $pres = @IPS_GetVariablePresentation($VariableID);
        if (is_array($pres)) {
            $p = $pres['PRESENTATION'] ?? '';
            if ($p === VARIABLE_PRESENTATION_ENUMERATION) {
                $opts = json_decode((string)($pres['OPTIONS'] ?? '[]'), true);
                if (is_array($opts)) {
                    foreach ($opts as $o) {
                        if (is_array($o) && isset($o['Value'])) {
                            $out[] = ['v' => $o['Value'], 'c' => (string)($o['Caption'] ?? $o['Value'])];
                        }
                    }
                }
            } elseif ($p === VARIABLE_PRESENTATION_SWITCH) {
                // Keine eigene Ein-/Aus-Beschriftung möglich (presSwitch() liefert keine
                // CAPTION_ON/CAPTION_OFF mehr - siehe dortiger Kommentar), daher feste Texte.
                $out[] = ['v' => 1, 'c' => $this->t('On')];
                $out[] = ['v' => 0, 'c' => $this->t('Off')];
            }
        }

        // Legacy-Variablenprofil
        if (count($out) === 0) {
            $profile = ($var['VariableCustomProfile'] !== '') ? $var['VariableCustomProfile'] : $var['VariableProfile'];
            if ($profile !== '' && IPS_VariableProfileExists($profile)) {
                foreach (IPS_GetVariableProfile($profile)['Associations'] as $a) {
                    $out[] = ['v' => $a['Value'], 'c' => (string)$a['Name']];
                }
            }
        }

        if (count($out) === 0 && (int)$var['VariableType'] === VARIABLETYPE_BOOLEAN) {
            $out = [['v' => 1, 'c' => $this->t('On')], ['v' => 0, 'c' => $this->t('Off')]];
        }
        return json_encode($out);
    }

    /**
     * Legt eine Regel an oder überschreibt sie ($Index < 0 = anhängen).
     * $RuleJSON: {Active, Conditions:[{Source,Op,Compare},...] (mit UND verknüpft), Target, Action, Value}
     */
    public function SetDataAction(int $Index, string $RuleJSON): void
    {
        $in = json_decode($RuleJSON, true);
        if (!is_array($in)) {
            return;
        }
        $ops = ['true', 'false', 'eq', 'ne', 'gt', 'ge', 'lt', 'le', 'change', 'pass'];
        $acts = ['on', 'off', 'toggle', 'value'];

        $conditions = [];
        foreach ((array)($in['Conditions'] ?? []) as $c) {
            if (!is_array($c)) continue;
            $src = trim((string)($c['Source'] ?? ''));
            if ($src === '') continue;
            $conditions[] = [
                'Source'  => $src,
                'Op'      => in_array(($c['Op'] ?? ''), $ops, true) ? (string)$c['Op'] : 'true',
                'Compare' => (string)($c['Compare'] ?? '')
            ];
        }
        $conditions = array_slice($conditions, 0, 5); // mehr UND-Bedingungen sind praktisch nie sinnvoll
        if (count($conditions) === 0) {
            return;
        }

        $rule = [
            'Active'     => (bool)($in['Active'] ?? true),
            'Conditions' => $conditions,
            // Erste Bedingung zusätzlich flach spiegeln: Damit zeigt die klassische
            // Formular-Liste (Source/Op/Compare-Spalten) wenigstens die erste Bedingung
            // an. Wird die Regel dort ohne die Kachel übernommen, geht das Formular nur
            // von genau dieser einen Bedingung aus (die weiteren UND-Bedingungen entfallen
            // dann) statt die Regel unbrauchbar zu machen.
            'Source'     => $conditions[0]['Source'],
            'Op'         => $conditions[0]['Op'],
            'Compare'    => $conditions[0]['Compare'],
            'Target'     => (int)($in['Target'] ?? 0),
            'Action'     => in_array(($in['Action'] ?? ''), $acts, true) ? (string)$in['Action'] : 'on',
            'Value'      => (string)($in['Value'] ?? '')
        ];
        if ($rule['Target'] <= 0) {
            return;
        }

        $rules = json_decode((string)$this->ReadPropertyString('DataActions'), true);
        if (!is_array($rules)) {
            $rules = [];
        }
        if ($Index >= 0 && isset($rules[$Index])) {
            $rules[$Index] = $rule;
        } else {
            $rules[] = $rule;
        }
        IPS_SetProperty($this->InstanceID, 'DataActions', json_encode(array_values($rules)));
        IPS_ApplyChanges($this->InstanceID);
    }

    /**
     * Standort-Konfiguration für die Kachel:
     * {enabled, home:{lat,lon,radius,fromSystem}, fences:[{i,name,lat,lon,radius}]}
     */
    /**
     * Bestimmt bestmöglich, ob ein Ladekabel gesteckt ist (nicht: ob gerade aktiv geladen wird).
     * Primär über den Telemetrie-Datenpunkt "Ladestatus (Detail)" (Tesla-Zustände: Disconnected/
     * NoPower/Starting/Charging/Complete/Stopped – alles außer Disconnected = angesteckt).
     * Fällt auf "wird gerade geladen" zurück, falls dieser Datenpunkt (noch) nicht aktiv ist.
     * null = keine der beiden Quellen verfügbar (unbekannt).
     */
    private function isVehicleConnected(): ?bool
    {
        $vid = @IPS_GetObjectIDByIdent('stat_tel_DetailedChargeState', $this->InstanceID);
        if ($vid > 0) {
            $s = strtolower((string)@GetValueString($vid));
            if ($s !== '') {
                return (strpos($s, 'disconnected') === false && strpos($s, 'getrennt') === false);
            }
        }
        $chargingVid = @IPS_GetObjectIDByIdent(self::ACT_START_CHARGING, $this->InstanceID);
        if ($chargingVid > 0) {
            return (bool)@GetValueBoolean($chargingVid);
        }
        return null;
    }

    /**
     * Ob gerade aktiv geladen wird, aus der Telemetrie abgeleitet (stat_tel_DetailedChargeState
     * = "Charging"). Der Ident ACT_START_CHARGING ('act_charging') ist NUR ein Aktions-Kanal
     * für vom Nutzer/einer Automation über IP-Symcon ausgelöste Lade-Befehle – er wird nie aus
     * der Telemetrie aktualisiert und bleibt daher auf "aus", wenn der Ladevorgang anders
     * gestartet wurde (Tesla-App, geplantes Laden, direkt am Fahrzeug). Fallback auf den
     * Aktions-Kanal nur, wenn die Telemetrie (noch) keinen Wert geliefert hat.
     */
    private function isChargingActive(): ?bool
    {
        $vid = @IPS_GetObjectIDByIdent('stat_tel_DetailedChargeState', $this->InstanceID);
        if ($vid > 0) {
            $s = strtolower((string)@GetValueString($vid));
            if ($s !== '') {
                return strpos($s, 'charging') !== false || strpos($s, strtolower($this->t('charging'))) !== false;
            }
        }
        return $this->stateBoolOrNull(self::ACT_START_CHARGING);
    }

    /** Zahlenwert einer Variable per Ident, oder null falls nicht vorhanden. */
    private function stateNumberOrNull(string $ident): ?float
    {
        $vid = @IPS_GetObjectIDByIdent($ident, $this->InstanceID);
        return ($vid > 0) ? (float)@GetValue($vid) : null;
    }

    /** Bool-Wert einer Variable per Ident, oder null falls nicht vorhanden. */
    private function stateBoolOrNull(string $ident): ?bool
    {
        $vid = @IPS_GetObjectIDByIdent($ident, $this->InstanceID);
        return ($vid > 0) ? (bool)@GetValue($vid) : null;
    }

    /**
     * Näherungsweise Batteriekapazität in kWh, hochgerechnet aus Restenergie (Telemetrie
     * "EnergyRemaining") und SoC – Tesla liefert die tatsächliche Kapazität über keine der
     * verfügbaren APIs direkt. Null, wenn eine der beiden Größen fehlt oder der SoC zu klein
     * für eine belastbare Hochrechnung ist (Rundungsfehler nehmen nahe 0% stark zu).
     */
    private function batteryCapacityKwhOrNull(): ?float
    {
        $energy = $this->stateNumberOrNull('stat_tel_EnergyRemaining');
        $soc = $this->stateNumberOrNull('stat_tel_Soc');
        if ($energy === null || $soc === null || $soc < 5.0) {
            return null;
        }
        return round($energy / ($soc / 100.0), 1);
    }

    /**
     * Heimkoordinaten (lat, lon), generisch für jeden Nutzer: eigene HomeLocation-Property,
     * sonst Systemstandort-Fallback - dieselbe Quelle wie getGeofences() ("Zuhause"-Eintrag),
     * hier nur direkt statt über die volle Standortliste abgefragt. Null ohne Heimkoordinaten.
     */
    private function resolveHomeCoords(): ?array
    {
        foreach ($this->getGeofences() as $f) {
            if (($f['ident'] ?? '') === self::STAT_AT_HOME) {
                return [$f['lat'], $f['lon']];
            }
        }
        return null;
    }

    /** Entfernung aktuelle Fahrzeugposition -> Zuhause in km, oder null ohne Heimkoordinaten/Position. */
    private function distanceToHomeKmOrNull(): ?float
    {
        $home = $this->resolveHomeCoords();
        if ($home === null) {
            return null;
        }
        $latVid = @IPS_GetObjectIDByIdent('stat_tel_Location_lat', $this->InstanceID);
        $lonVid = @IPS_GetObjectIDByIdent('stat_tel_Location_lon', $this->InstanceID);
        if ($latVid <= 0 || $lonVid <= 0) {
            return null;
        }
        $lat = @GetValueFloat($latVid);
        $lon = @GetValueFloat($lonVid);
        if (!is_finite($lat) || !is_finite($lon) || ($lat == 0.0 && $lon == 0.0)) {
            return null;
        }
        return round($this->haversineMeters($lat, $lon, $home[0], $home[1]) / 1000.0, 1);
    }

    /**
     * Ob das aktuelle Navigationsziel den Heimkoordinaten entspricht (Toleranzradius
     * HEADING_HOME_TOLERANCE_M) - bewusst NICHT "ist ein Ziel gesetzt", da ein beliebiges
     * Fremdziel (z.B. Zwischenstopp auf einer Reise) sonst fälschlich als Heimfahrt zählen
     * würde. Null ohne aktive Navigation oder ohne Heimkoordinaten.
     */
    private function isHeadingHome(): ?bool
    {
        $home = $this->resolveHomeCoords();
        if ($home === null) {
            return null;
        }
        $latVid = @IPS_GetObjectIDByIdent('stat_tel_DestinationLocation_lat', $this->InstanceID);
        $lonVid = @IPS_GetObjectIDByIdent('stat_tel_DestinationLocation_lon', $this->InstanceID);
        if ($latVid <= 0 || $lonVid <= 0) {
            return null;
        }
        $lat = @GetValueFloat($latVid);
        $lon = @GetValueFloat($lonVid);
        if (!is_finite($lat) || !is_finite($lon) || ($lat == 0.0 && $lon == 0.0)) {
            return null; // keine aktive Navigation
        }
        return $this->haversineMeters($lat, $lon, $home[0], $home[1]) <= self::HEADING_HOME_TOLERANCE_M;
    }

    /** Teslas eigene Ankunfts-SoC-Prognose (%) für das aktuelle Navigationsziel, gerundet. */
    private function expectedArrivalSocOrNull(): ?int
    {
        $v = $this->stateNumberOrNull('stat_tel_ExpectedEnergyPercentAtTripArrival');
        return $v !== null ? (int)round($v) : null;
    }

    /**
     * Ob das Fahrzeug SELBST ein geplantes Laden/eine geplante Abfahrt aktiv hat (zweiter Regler
     * auf derselben Batterie neben einer EMS-Wallboxsteuerung). Basiert auf dem Telemetrie-
     * Datenpunkt "Geplantes Laden: Modus" (Tesla: Off/StartAt/DepartBy). Der Wert wird lesbar
     * als String gespeichert – robuste Auswertung: gesetzt und nicht "aus/off" = aktiv,
     * "unbekannt/unknown" oder fehlend = null.
     */
    private function isScheduledChargingActive(): ?bool
    {
        $vid = @IPS_GetObjectIDByIdent('stat_tel_ScheduledChargingMode', $this->InstanceID);
        if ($vid <= 0) {
            return null;
        }
        $s = strtolower(trim((string)@GetValueString($vid)));
        if ($s === '' || strpos($s, strtolower($this->t('unknown'))) !== false || strpos($s, 'unknown') !== false) {
            return null;
        }
        // "Geplantes Laden: aus" bzw. "Scheduled Charging Mode Off" = nicht aktiv
        return (strpos($s, strtolower($this->t('off'))) === false && strpos($s, 'off') === false);
    }

    /**
     * Öffentliche Zustandsabfrage für andere Module (z. B. das EMS oder eine Wallbox-/
     * Stromfluss-Kachel): liefert Fahrzeugname, VIN, Ladestand, Ladeparameter, Standort und
     * einen "geplantes Laden aktiv"-Hinweis als JSON. Rein additiv/lesend – ändert nichts am
     * Modulverhalten. Felder sind null, wenn der zugehörige Datenpunkt nicht aktiviert/empfangen
     * ist. Werte-IDs (…ID) sind 0, falls der Datenpunkt fehlt.
     */
    public function GetVehicleState(): string
    {
        $socVid = @IPS_GetObjectIDByIdent('stat_tel_Soc', $this->InstanceID);
        $chargingVid = @IPS_GetObjectIDByIdent('stat_tel_DetailedChargeState', $this->InstanceID);
        $atHomeVid = @IPS_GetObjectIDByIdent(self::STAT_AT_HOME, $this->InstanceID);
        $depVid = @IPS_GetObjectIDByIdent('stat_tel_ScheduledDepartureTime', $this->InstanceID);
        $headingHome = $this->isHeadingHome();

        return json_encode([
            // Vertragsversion (Major.Minor) für Konsumenten im DG65-Suite-Verbund.
            // Major nur bei brechender Änderung erhöhen; Kompatibilität nur innerhalb
            // derselben Major. 1.0 = name/vin/socID/soc/connected; 1.1 = + charging/
            // chargeLimit/chargeAmps*/atHome/scheduledChargingActive/scheduledDeparture;
            // 1.2 = + energyRemainingKwh/batteryCapacityKwh; 1.3 = + chargingID;
            // 1.4 = + distanceToHomeKm/headingHome/expectedHomeArrivalSocPercent;
            // 1.5 = + rangeKm (Teslas eigene Reichweitenprognose bei aktuellem SoC,
            // aus stat_tel_RatedRange - bereits in km, siehe convertTelemetryToMetric()/miles->km).
            // Kein Verbrauchsfeld (kWh/100km): die Telemetrie liefert keinen solchen
            // Wert direkt, ein selbst berechneter Schätzwert wurde bewusst nicht
            // hinzugefügt (keine Vertragsdaten erfinden).
            // 1.6 = + vehicleStatus (roher Schlaf-/Wachzustand von Tessie: 'asleep',
            // 'waiting_for_sleep' oder 'awake', laut offizieller Tessie-API-Doku die
            // einzigen drei Werte - siehe getVehicleStatus()/Update()). Zuletzt bekannter
            // Wert aus der eigenen REST-Statusabfrage, null falls noch keine Antwort kam.
            // Bewusst roh statt einer eigenen "healthOk"-Bewertung: ob ein schlafendes
            // Fahrzeug bei ausbleibender Telemetrie als unauffällig gilt, ist eine
            // Geschäftsregel des Konsumenten (z. B. EMS_FederationHealth), keine hier zu
            // treffende Entscheidung - analog distanceToHomeKm/headingHome (1.4).
            'contractVersion'         => '1.6',
            'instanceID'              => $this->InstanceID,
            'name'                    => IPS_GetName($this->InstanceID),
            'vin'                     => trim((string)$this->ReadPropertyString('VIN')),
            'socID'                   => ($socVid > 0) ? $socVid : 0,
            'soc'                     => ($socVid > 0) ? @GetValueFloat($socVid) : null,
            'connected'               => $this->isVehicleConnected(),
            // Zusatzfelder fürs EMS (alle additiv, null falls Datenpunkt nicht vorhanden)
            // chargingID: Variablen-ID von stat_tel_DetailedChargeState (Telemetrie-Rohwert,
            // String) mit eigenem VariableChanged-Ereignis - bewusst NICHT die Ident des
            // Aktions-Kanals ACT_START_CHARGING, dessen Zeitstempel nur bei über IP-Symcon
            // ausgelösten Befehlen aktualisiert wird, nicht bei Ladevorgängen, die z.B. über
            // die Tesla-App oder geplantes Laden gestartet wurden.
            'chargingID'              => ($chargingVid > 0) ? $chargingVid : 0,
            'charging'                => $this->isChargingActive(),
            'chargeLimit'             => $this->stateNumberOrNull(self::ACT_CHARGE_LIMIT),
            'chargeAmpsRequest'       => $this->stateNumberOrNull(self::ACT_CHARGING_AMPS_REQUEST),
            'chargeAmpsMax'           => $this->stateNumberOrNull(self::STAT_CHARGING_AMPS_MAX),
            // atHome nur, wenn die Standort-Erkennung aktiv ist (sonst keine verlässliche Aussage)
            'atHome'                  => ($this->ReadPropertyBoolean('HomeDetection') && $atHomeVid > 0) ? (bool)@GetValueBoolean($atHomeVid) : null,
            // Zweiter Regler: fahrzeugeigenes geplantes Laden/Abfahrt aktiv?
            'scheduledChargingActive' => $this->isScheduledChargingActive(),
            // geplante Abfahrtszeit als reine Information (formatierter String, "" falls nicht gesetzt)
            'scheduledDeparture'      => ($depVid > 0) ? (string)@GetValueString($depVid) : null,
            // Restenergie direkt aus der Telemetrie sowie daraus hochgerechnete Kapazität
            // (für Ladeplanung nach tatsächlichem Energiebedarf statt festem SoC%)
            'energyRemainingKwh'      => $this->stateNumberOrNull('stat_tel_EnergyRemaining'),
            'batteryCapacityKwh'      => $this->batteryCapacityKwhOrNull(),
            // Für eine Preis-Reserve bei erwarteter Heimkehr (EMS-Tagesplanung):
            // distanceToHomeKm/headingHome unabhängig vom Ziel ermittelt, die Tesla-eigene
            // Ankunfts-SoC-Prognose aber NUR übernommen, wenn tatsächlich nach Hause navigiert
            // wird - sonst wäre sie die Prognose fürs aktuelle (Fremd-)Ziel und irreführend.
            'distanceToHomeKm'               => $this->distanceToHomeKmOrNull(),
            'headingHome'                     => $headingHome,
            'expectedHomeArrivalSocPercent'   => ($headingHome === true) ? $this->expectedArrivalSocOrNull() : null,
            // Teslas eigene Reichweitenprognose beim aktuellen SoC (nicht auf 100% SoC
            // normiert), aus der Telemetrie (stat_tel_RatedRange) - wird beim Empfang
            // bereits von Meilen nach km umgerechnet (siehe convertTelemetryToMetric()),
            // hier also unverändert übernehmen.
            'rangeKm'                 => $this->stateNumberOrNull('stat_tel_RatedRange'),
            'vehicleStatus'           => $this->lastVehicleStatusOrNull()
        ]);
    }

    /**
     * Herstellerneutraler Fahrzeug-Vertrag `vehicle` 1.0 (SUITE.md, "Kanonisches Feldregister:
     * vehicle-Vertrag 1.0", verbindlich ab 15.11.2026). Gleiche Funktion und gleiches Format bei
     * jedem Fahrzeugmodul, nur das Präfix unterscheidet sich (TESSIE_, später z. B. BMW-Modul).
     * GetVehicleState() (Vertrag 1.6) ist eingefroren; beide Funktionen speisen sich aus demselben
     * Zustand: die gemeinsamen Felder kommen unverändert aus GetVehicleState(), hier werden sie nur
     * auf die Vertragsregeln gebracht (Einheiten, Ganzzahlen) und um die neuen Felder ergänzt.
     *
     * Regeln: Pflichtfelder sind immer vorhanden, null = unbekannt (nie 0 als "unbekannt").
     * Einheiten: % / W / kWh / A / km / Minuten / Unix-Sekunden. Keine Rohkoordinaten.
     * Die Bidirektional-Felder (Entladen/V2H) liefert Tesla über Tessie nicht - dauerhaft null.
     */
    public function GetVehicleData(): string
    {
        $v = json_decode($this->GetVehicleState(), true);
        if (!is_array($v)) {
            $v = [];
        }
        $charging = $v['charging'] ?? null;
        $chargeLimit = $v['chargeLimit'] ?? null;
        $atHomeNow = $v['atHome'] ?? null;

        return json_encode([
            'contractType'                  => 'vehicle',
            'contractVersion'               => '1.0',
            'instanceID'                    => $this->InstanceID,
            'name'                          => IPS_GetName($this->InstanceID),
            'provider'                      => 'TESSIE',
            // Pflicht
            'soc'                           => $v['soc'] ?? null,
            'connected'                     => $v['connected'] ?? null,
            'charging'                      => $charging,
            'chargeLimit'                   => ($chargeLimit !== null) ? (int)round((float)$chargeLimit) : null,
            'atHome'                        => $v['atHome'] ?? null,
            'batteryCapacityKwh'            => $v['batteryCapacityKwh'] ?? null,
            'lastSeenAt'                    => $this->lastSeenAtOrNull(),
            // Empfohlen: Variablen-IDs für ereignisgesteuertes Lesen (0 = nicht vorhanden)
            'socID'                         => (int)($v['socID'] ?? 0),
            'chargingID'                    => (int)($v['chargingID'] ?? 0),
            // Optional
            'vin'                           => $v['vin'] ?? '',
            'manufacturer'                  => 'Tesla',
            'powertrain'                    => 'bev',
            'chargeState'                   => $this->chargeStateOrNull(),
            'chargePowerW'                  => $this->chargePowerWOrNull($charging),
            'chargeAmpsRequest'             => $v['chargeAmpsRequest'] ?? null,
            'chargeAmpsMax'                 => $v['chargeAmpsMax'] ?? null,
            'chargeTimeRemainingMin'        => ($charging === true) ? $this->chargeTimeRemainingMinOrNull() : null,
            'energyRemainingKwh'            => $v['energyRemainingKwh'] ?? null,
            'rangeKm'                       => $v['rangeKm'] ?? null,
            'scheduledChargingActive'       => $v['scheduledChargingActive'] ?? null,
            'scheduledDepartureAt'          => $this->scheduledDepartureAtOrNull(),
            'distanceToHomeKm'              => $v['distanceToHomeKm'] ?? null,
            // Steht das Fahrzeug schon zu Hause, fährt es nicht heim: ein Navigationsziel "Zuhause"
            // (oft ein altes) darf dann weder headingHome noch den Ankunfts-SoC auslösen.
            'headingHome'                   => $atHomeNow === true ? false : ($v['headingHome'] ?? null),
            'expectedHomeArrivalSocPercent' => $atHomeNow === true ? null : ($v['expectedHomeArrivalSocPercent'] ?? null),
            'vehicleStatus'                 => $v['vehicleStatus'] ?? null,
            'bidirectionalCapable'          => null,
            'dischargeAllowed'              => null,
            'targetSocProfessionalPercent'  => null,
            'departureRelevant'             => null
        ]);
    }

    /** Zeitpunkt des letzten Telemetrie-Pakets (Unix, UTC), null solange noch keines empfangen wurde. */
    private function lastSeenAtOrNull(): ?int
    {
        $t = (int)$this->ReadAttributeInteger(self::ATTR_LAST_TELEMETRY_AT);
        return $t > 0 ? $t : null;
    }

    /**
     * Normalisierter Ladezustand aus dem gespeicherten Telemetrie-Text ("Ladestatus (Detail)").
     * Feste Menge laut Vertrag; was nicht eindeutig zuzuordnen ist (u. a. "unbekannt"), bleibt null -
     * es werden keine eigenen Werte erfunden. Der Text liegt sprachabhängig vor (Deutsch/Englisch),
     * daher wie bei isChargingActive() Englisch-Stichwort plus übersetztes Stichwort. Reihenfolge
     * wichtig: "charging" zuletzt, weil kein anderer Zustandstext dieses Wort enthalten darf
     * (der Prüfstand stellt das sicher).
     */
    private function chargeStateOrNull(): ?string
    {
        $vid = @IPS_GetObjectIDByIdent('stat_tel_DetailedChargeState', $this->InstanceID);
        if ($vid <= 0) {
            return null;
        }
        $s = strtolower(trim((string)@GetValueString($vid)));
        if ($s === '') {
            return null;
        }
        $map = [
            'disconnected' => 'disconnected',
            'no power'     => 'idle',
            'starting'     => 'starting',
            'complete'     => 'complete',
            'stopped'      => 'paused',
            'charging'     => 'charging'
        ];
        foreach ($map as $keyword => $state) {
            if (strpos($s, $keyword) !== false || strpos($s, strtolower($this->t($keyword))) !== false) {
                return $state;
            }
        }
        return null;
    }

    /**
     * Aktuelle Ladeleistung in W (positiv = ins Auto). AC kommt aus der Kernvariable, DC aus der
     * Telemetrie (Supercharger) - es zählt der größere Wert, da nie beide gleichzeitig laden.
     * Wird sicher nicht geladen, ist die Leistung 0 (ein alter Telemetriewert darf nicht stehen
     * bleiben); ist der Ladezustand unbekannt, wird der letzte bekannte Wert gemeldet.
     */
    private function chargePowerWOrNull($charging): ?float
    {
        if ($charging === false) {
            return 0.0;
        }
        $ac = $this->stateNumberOrNull(self::STAT_AC_CHARGING_POWER);
        $dc = $this->stateNumberOrNull('stat_tel_DCChargingPower');
        if ($ac === null && $dc === null) {
            return null;
        }
        return round(max($ac ?? 0.0, $dc ?? 0.0) * 1000.0, 0);
    }

    /** Restladedauer in Minuten (Telemetrie liefert Stunden), null ohne Datenpunkt. */
    private function chargeTimeRemainingMinOrNull(): ?int
    {
        $h = $this->stateNumberOrNull('stat_tel_TimeToFullCharge');
        return ($h !== null && $h >= 0.0) ? (int)round($h * 60.0) : null;
    }

    /**
     * Geplante Abfahrt als Unix-Zeit (UTC). Die Telemetrie speichert Zeitstempel als lesbaren Text
     * in der Serverzeit (je nach Sprache "Y-m-d H:i" oder "d.m.Y H:i", siehe telemetryScalar()) -
     * hier zurückgerechnet; beide Formate werden probiert, damit ein Sprachwechsel zwischen
     * Empfang und Abruf nichts kaputt macht. Zahlen über 10^9 gelten bereits als Unix-Zeit.
     * Null, wenn kein Datenpunkt da ist, der Wert leer/ungültig ist oder keine Abfahrt geplant ist.
     */
    private function scheduledDepartureAtOrNull(): ?int
    {
        $vid = @IPS_GetObjectIDByIdent('stat_tel_ScheduledDepartureTime', $this->InstanceID);
        if ($vid <= 0) {
            return null;
        }
        $raw = @GetValue($vid);
        if (is_int($raw) || is_float($raw)) {
            return ((float)$raw > 1000000000) ? (int)$raw : null;
        }
        $text = trim((string)$raw);
        if ($text === '') {
            return null;
        }
        if (is_numeric($text)) {
            return ((float)$text > 1000000000) ? (int)$text : null;
        }
        foreach (['Y-m-d H:i', 'd.m.Y H:i'] as $format) {
            $d = \DateTime::createFromFormat('!' . $format, $text);
            if ($d !== false && $d->format($format) === $text) {
                return $d->getTimestamp();
            }
        }
        return null;
    }

    /** Zuletzt bekannter Schlaf-/Wachzustand (aus getVehicleStatus()/Update()), null falls noch keiner bekannt. */
    private function lastVehicleStatusOrNull(): ?string
    {
        $v = $this->ReadAttributeString(self::ATTR_LAST_VEHICLE_STATUS);
        return $v !== '' ? $v : null;
    }

    public function GetGeofenceConfig(): string
    {
        $parse = function ($locJson) {
            $loc = json_decode((string)$locJson, true);
            if (!is_array($loc) || !isset($loc['latitude'], $loc['longitude'])) return null;
            $lat = (float)$loc['latitude'];
            $lon = (float)$loc['longitude'];
            if (($lat == 0.0 && $lon == 0.0) || !is_finite($lat) || !is_finite($lon)) return null;
            return [$lat, $lon];
        };

        $own = $parse($this->ReadPropertyString('HomeLocation'));
        $sys = ($own === null) ? $parse($this->getSystemLocation()) : null;
        $eff = $own ?? $sys;
        $home = [
            'lat'        => $eff[0] ?? null,
            'lon'        => $eff[1] ?? null,
            'radius'     => max(1, (int)$this->ReadPropertyInteger('HomeRadius')),
            'fromSystem' => ($own === null && $sys !== null)
        ];

        $fences = [];
        $list = json_decode((string)$this->ReadPropertyString('GeofenceList'), true);
        if (is_array($list)) {
            foreach ($list as $i => $row) {
                if (!is_array($row)) continue;
                $pos = $parse($row['Location'] ?? '');
                $icon = trim((string)($row['Icon'] ?? ''));
                $fences[] = [
                    'i'      => $i,
                    'name'   => (string)($row['Name'] ?? ''),
                    'icon'   => ($icon !== '') ? $icon : '📍',
                    'lat'    => $pos[0] ?? null,
                    'lon'    => $pos[1] ?? null,
                    'radius' => max(1, (int)($row['Radius'] ?? 100))
                ];
            }
        }

        return json_encode([
            'enabled' => $this->ReadPropertyBoolean('HomeDetection'),
            'home'    => $home,
            'fences'  => $fences
        ]);
    }

    /** Schaltet die Standort-Erkennung ein/aus (z. B. aus der Kachel). */
    public function SetGeofenceEnabled(bool $Enabled): void
    {
        if ($this->ReadPropertyBoolean('HomeDetection') === $Enabled) {
            return;
        }
        IPS_SetProperty($this->InstanceID, 'HomeDetection', $Enabled);
        IPS_ApplyChanges($this->InstanceID);
    }

    /**
     * Setzt den Zuhause-Standort ({lat, lon, radius}); lat/lon leer/null = Systemstandort.
     */
    public function SetHomeGeofence(string $JSON): void
    {
        $in = json_decode($JSON, true);
        if (!is_array($in)) {
            return;
        }
        $lat = isset($in['lat']) && $in['lat'] !== '' && $in['lat'] !== null ? (float)$in['lat'] : null;
        $lon = isset($in['lon']) && $in['lon'] !== '' && $in['lon'] !== null ? (float)$in['lon'] : null;
        $loc = ($lat !== null && $lon !== null && is_finite($lat) && is_finite($lon))
            ? json_encode(['latitude' => $lat, 'longitude' => $lon])
            : '';
        IPS_SetProperty($this->InstanceID, 'HomeLocation', $loc);
        IPS_SetProperty($this->InstanceID, 'HomeRadius', min(5000, max(10, (int)($in['radius'] ?? 100))));
        IPS_ApplyChanges($this->InstanceID);
    }

    /**
     * Legt einen weiteren Standort an oder überschreibt ihn ($Index < 0 = anhängen).
     * $JSON: {name, lat, lon, radius, icon}
     */
    public function SetGeofence(int $Index, string $JSON): void
    {
        $in = json_decode($JSON, true);
        if (!is_array($in)) {
            return;
        }
        $name = trim((string)($in['name'] ?? ''));
        $lat = (float)($in['lat'] ?? NAN);
        $lon = (float)($in['lon'] ?? NAN);
        if ($name === '' || $name === $this->t('Home') || !is_finite($lat) || !is_finite($lon) || ($lat == 0.0 && $lon == 0.0)) {
            return;
        }
        // Icon: einzelnes Emoji/Symbol, grob auf wenige Zeichen begrenzt (Sicherheitsnetz
        // gegen versehentlich eingefügten Fließtext); leer = Standard-Pin in der Kachel.
        $icon = trim((string)($in['icon'] ?? ''));
        if (function_exists('mb_substr')) {
            $icon = mb_substr($icon, 0, 4);
        } else {
            $icon = substr($icon, 0, 16);
        }
        $row = [
            'Name'     => $name,
            'Location' => json_encode(['latitude' => $lat, 'longitude' => $lon]),
            'Radius'   => min(5000, max(10, (int)($in['radius'] ?? 100))),
            'Icon'     => $icon
        ];

        $list = json_decode((string)$this->ReadPropertyString('GeofenceList'), true);
        if (!is_array($list)) {
            $list = [];
        }
        if ($Index >= 0 && isset($list[$Index])) {
            $list[$Index] = $row;
        } else {
            $list[] = $row;
        }
        IPS_SetProperty($this->InstanceID, 'GeofenceList', json_encode(array_values($list)));
        IPS_ApplyChanges($this->InstanceID);
    }

    /** Löscht einen weiteren Standort (z. B. aus der Kachel). */
    public function DeleteGeofence(int $Index): void
    {
        $list = json_decode((string)$this->ReadPropertyString('GeofenceList'), true);
        if (!is_array($list) || !isset($list[$Index])) {
            return;
        }
        unset($list[$Index]);
        IPS_SetProperty($this->InstanceID, 'GeofenceList', json_encode(array_values($list)));
        IPS_ApplyChanges($this->InstanceID);
    }

    /** Löscht eine Regel (z. B. aus der Kachel). */
    public function DeleteDataAction(int $Index): void
    {
        $rules = json_decode((string)$this->ReadPropertyString('DataActions'), true);
        if (!is_array($rules) || !isset($rules[$Index])) {
            return;
        }
        unset($rules[$Index]);
        IPS_SetProperty($this->InstanceID, 'DataActions', json_encode(array_values($rules)));
        IPS_ApplyChanges($this->InstanceID);
    }

    /**
     * Regeln als JSON für die Kachel: [{i, text, active}, ...]
     */
    public function GetDataActions(): string
    {
        $rules = json_decode((string)$this->ReadPropertyString('DataActions'), true);
        $out = [];
        if (is_array($rules)) {
            foreach ($rules as $i => $rule) {
                if (!is_array($rule)) continue;
                $out[] = [
                    'i'      => $i,
                    'text'   => $this->describeDataAction($rule),
                    'active' => (bool)($rule['Active'] ?? true),
                    // Rohfelder (normalisiert auf Conditions-Array), damit der Kachel-Editor
                    // die Regel laden kann – auch für Bestandsregeln im alten flachen Format.
                    'rule'   => [
                        'Conditions' => $this->normalizeRuleConditions($rule),
                        'Target'     => (int)($rule['Target'] ?? 0),
                        'Action'     => (string)($rule['Action'] ?? 'on'),
                        'Value'      => (string)($rule['Value'] ?? '')
                    ]
                ];
            }
        }
        return json_encode($out);
    }

    /**
     * Aktiviert/deaktiviert eine Regel (z. B. aus der Kachel). Schreibt die
     * Eigenschaft und übernimmt sie – wie eine Änderung im Formular.
     */
    public function SetDataActionActive(int $Index, bool $Active): void
    {
        $rules = json_decode((string)$this->ReadPropertyString('DataActions'), true);
        if (!is_array($rules) || !isset($rules[$Index]) || !is_array($rules[$Index])) {
            return;
        }
        if ((bool)($rules[$Index]['Active'] ?? true) === $Active) {
            return;
        }
        $rules[$Index]['Active'] = $Active;
        IPS_SetProperty($this->InstanceID, 'DataActions', json_encode($rules));
        IPS_ApplyChanges($this->InstanceID);
    }

    /** Entfernung zweier Koordinaten in Metern (Haversine). */
    private function haversineMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earth = 6371000.0; // m
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        return $earth * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    private function ensureVariables(): void
    {
        $enabled = $this->getEnabledMap();
        $posMap  = $this->getOrderPosMap(10);

        $keep = fn(string $ident) => ($enabled[$ident] ?? true);
        $pos  = fn(string $ident) => ($posMap[$ident] ?? 0);

        // Links löschen, wenn deaktiviert
        foreach (array_keys($posMap) as $ident) {
            if (!$keep($ident)) {
                $this->deleteManagedLinksForIdent($ident);
            }
        }

        // Core Variablen
        $this->MaintainVariable(self::ACT_LOCKED, $this->t('Vehicle locked'), VARIABLETYPE_BOOLEAN, $this->presFor('~Lock', true), $pos(self::ACT_LOCKED), true);
        if ($keep(self::ACT_LOCKED)) $this->EnableAction(self::ACT_LOCKED);

        $this->MaintainVariable(self::ACT_CLIMATE, $this->t('Climate'), VARIABLETYPE_BOOLEAN, $this->presFor('~Switch', true), $pos(self::ACT_CLIMATE), true);
        if ($keep(self::ACT_CLIMATE)) $this->EnableAction(self::ACT_CLIMATE);


        $this->MaintainVariable(self::ACT_CLIMATE_KEEPER_MODE, $this->t('Climate keeper'), VARIABLETYPE_INTEGER, $this->presFor('Tessie.ClimateKeeperMode', true), $pos(self::ACT_CLIMATE_KEEPER_MODE), true);
        if ($keep(self::ACT_CLIMATE_KEEPER_MODE)) $this->EnableAction(self::ACT_CLIMATE_KEEPER_MODE);

        $this->MaintainVariable(self::ACT_COP_ENABLED, $this->t('Cabin overheat protection'), VARIABLETYPE_BOOLEAN, $this->presFor('~Switch', true), $pos(self::ACT_COP_ENABLED), true);
        if ($keep(self::ACT_COP_ENABLED)) $this->EnableAction(self::ACT_COP_ENABLED);

        $this->MaintainVariable(self::ACT_COP_FAN_ONLY, $this->t('Cabin overheat protection: fan only'), VARIABLETYPE_BOOLEAN, $this->presFor('~Switch', true), $pos(self::ACT_COP_FAN_ONLY), true);
        if ($keep(self::ACT_COP_FAN_ONLY)) $this->EnableAction(self::ACT_COP_FAN_ONLY);

        $this->MaintainVariable(self::ACT_COP_TEMP, $this->t('Cabin overheat protection: temperature limit'), VARIABLETYPE_INTEGER, $this->presFor('Tessie.COPTemp', true), $pos(self::ACT_COP_TEMP), true);
        if ($keep(self::ACT_COP_TEMP)) $this->EnableAction(self::ACT_COP_TEMP);

        $this->MaintainVariable(self::ACT_BIO_DEFENSE, $this->t('Bioweapon defense mode'), VARIABLETYPE_BOOLEAN, $this->presFor('~Switch', true), $pos(self::ACT_BIO_DEFENSE), true);
        if ($keep(self::ACT_BIO_DEFENSE)) $this->EnableAction(self::ACT_BIO_DEFENSE);

        $this->MaintainVariable(self::ACT_HOMELINK, $this->t('Trigger HomeLink'), VARIABLETYPE_BOOLEAN, $this->presFor('~Switch', true), $pos(self::ACT_HOMELINK), true);
        if ($keep(self::ACT_HOMELINK)) $this->EnableAction(self::ACT_HOMELINK);

        $this->MaintainVariable(self::ACT_FRONT_TRUNK, $this->t('Open front trunk'), VARIABLETYPE_BOOLEAN, $this->presFor('~Switch', true), $pos(self::ACT_FRONT_TRUNK), true);
        if ($keep(self::ACT_FRONT_TRUNK)) $this->EnableAction(self::ACT_FRONT_TRUNK);

        $this->MaintainVariable(self::ACT_REAR_TRUNK, $this->t('Open/close rear trunk'), VARIABLETYPE_BOOLEAN, $this->presFor('~Switch', true), $pos(self::ACT_REAR_TRUNK), true);
        if ($keep(self::ACT_REAR_TRUNK)) $this->EnableAction(self::ACT_REAR_TRUNK);

        $this->MaintainVariable(self::ACT_START_CHARGING, $this->t('Charging'), VARIABLETYPE_BOOLEAN, $this->presFor('~Switch', true), $pos(self::ACT_START_CHARGING), true);
        if ($keep(self::ACT_START_CHARGING)) $this->EnableAction(self::ACT_START_CHARGING);

        $this->MaintainVariable(self::ACT_CHARGE_LIMIT, $this->t('Charge limit (%)'), VARIABLETYPE_INTEGER, $this->presFor('Tessie.PercentInt', true), $pos(self::ACT_CHARGE_LIMIT), true);
        if ($keep(self::ACT_CHARGE_LIMIT)) $this->EnableAction(self::ACT_CHARGE_LIMIT);

        $this->MaintainVariable(self::ACT_CHARGING_AMPS_REQUEST, $this->t('Requested charge current (A)'), VARIABLETYPE_INTEGER, $this->presFor('Tessie.Amps', true), $pos(self::ACT_CHARGING_AMPS_REQUEST), true);
        if ($keep(self::ACT_CHARGING_AMPS_REQUEST)) $this->EnableAction(self::ACT_CHARGING_AMPS_REQUEST);

        $this->MaintainVariable(self::ACT_FLASH, $this->t('Flash lights'), VARIABLETYPE_BOOLEAN, $this->presFor('~Switch', true), $pos(self::ACT_FLASH), true);
        if ($keep(self::ACT_FLASH)) $this->EnableAction(self::ACT_FLASH);

        $this->MaintainVariable(self::ACT_HONK, $this->t('Honk horn'), VARIABLETYPE_BOOLEAN, $this->presFor('~Switch', true), $pos(self::ACT_HONK), true);
        if ($keep(self::ACT_HONK)) $this->EnableAction(self::ACT_HONK);

        $this->MaintainVariable(self::ACT_SENTRY_MODE, $this->t('Sentry mode'), VARIABLETYPE_BOOLEAN, $this->presFor('~Switch', true), $pos(self::ACT_SENTRY_MODE), true);
        if ($keep(self::ACT_SENTRY_MODE)) $this->EnableAction(self::ACT_SENTRY_MODE);

        $this->MaintainVariable(self::ACT_VALET_MODE, $this->t('Valet mode'), VARIABLETYPE_BOOLEAN, $this->presFor('~Switch', true), $pos(self::ACT_VALET_MODE), true);
        if ($keep(self::ACT_VALET_MODE)) $this->EnableAction(self::ACT_VALET_MODE);

        $this->MaintainVariable(self::ACT_VENT_WINDOWS, $this->t('Vent windows'), VARIABLETYPE_BOOLEAN, $this->presFor('~Switch', true), $pos(self::ACT_VENT_WINDOWS), true);
        if ($keep(self::ACT_VENT_WINDOWS)) $this->EnableAction(self::ACT_VENT_WINDOWS);

        $this->MaintainVariable(self::ACT_CLOSE_WINDOWS, $this->t('Close windows'), VARIABLETYPE_BOOLEAN, $this->presFor('~Switch', true), $pos(self::ACT_CLOSE_WINDOWS), true);
        if ($keep(self::ACT_CLOSE_WINDOWS)) $this->EnableAction(self::ACT_CLOSE_WINDOWS);

        $this->MaintainVariable(self::ACT_DEFROST, $this->t('Max defrost'), VARIABLETYPE_BOOLEAN, $this->presFor('~Switch', true), $pos(self::ACT_DEFROST), true);
        if ($keep(self::ACT_DEFROST)) $this->EnableAction(self::ACT_DEFROST);

        $this->MaintainVariable(self::ACT_STEERING_WHEEL_HEATER, $this->t('Steering wheel heater'), VARIABLETYPE_BOOLEAN, $this->presFor('~Switch', true), $pos(self::ACT_STEERING_WHEEL_HEATER), true);
        if ($keep(self::ACT_STEERING_WHEEL_HEATER)) $this->EnableAction(self::ACT_STEERING_WHEEL_HEATER);

        $this->MaintainVariable(self::ACT_TEMP_DRIVER, $this->t('Driver target temperature (°C)'), VARIABLETYPE_FLOAT, $this->presFor('Tessie.TempSetC', true), $pos(self::ACT_TEMP_DRIVER), true);
        if ($keep(self::ACT_TEMP_DRIVER)) $this->EnableAction(self::ACT_TEMP_DRIVER);

        $this->MaintainVariable(self::ACT_TEMP_PASSENGER, $this->t('Passenger target temperature (°C)'), VARIABLETYPE_FLOAT, $this->presFor('Tessie.TempSetC', true), $pos(self::ACT_TEMP_PASSENGER), true);
        if ($keep(self::ACT_TEMP_PASSENGER)) $this->EnableAction(self::ACT_TEMP_PASSENGER);

        $this->MaintainVariable(self::ACT_SEAT_HEAT_DRIVER, $this->t('Driver seat heater'), VARIABLETYPE_INTEGER, $this->presFor('Tessie.SeatHeatLevel', true), $pos(self::ACT_SEAT_HEAT_DRIVER), true);
        if ($keep(self::ACT_SEAT_HEAT_DRIVER)) $this->EnableAction(self::ACT_SEAT_HEAT_DRIVER);

        $this->MaintainVariable(self::ACT_SEAT_HEAT_PASSENGER, $this->t('Passenger seat heater'), VARIABLETYPE_INTEGER, $this->presFor('Tessie.SeatHeatLevel', true), $pos(self::ACT_SEAT_HEAT_PASSENGER), true);
        if ($keep(self::ACT_SEAT_HEAT_PASSENGER)) $this->EnableAction(self::ACT_SEAT_HEAT_PASSENGER);

        $this->MaintainVariable(self::ACT_OPEN_CHARGE_PORT, $this->t('Open/unlock charge port'), VARIABLETYPE_BOOLEAN, $this->presFor('~Switch', true), $pos(self::ACT_OPEN_CHARGE_PORT), true);
        if ($keep(self::ACT_OPEN_CHARGE_PORT)) $this->EnableAction(self::ACT_OPEN_CHARGE_PORT);

        $this->MaintainVariable(self::ACT_CLOSE_CHARGE_PORT, $this->t('Close charge port'), VARIABLETYPE_BOOLEAN, $this->presFor('~Switch', true), $pos(self::ACT_CLOSE_CHARGE_PORT), true);
        if ($keep(self::ACT_CLOSE_CHARGE_PORT)) $this->EnableAction(self::ACT_CLOSE_CHARGE_PORT);


        $this->MaintainVariable(self::STAT_CHARGING_AMPS_ACTUAL, $this->t('Actual charge current (A)'), VARIABLETYPE_FLOAT, $this->presFor('Tessie.AmpsFloat', false), $pos(self::STAT_CHARGING_AMPS_ACTUAL), true);
        $this->MaintainVariable(self::STAT_CHARGING_AMPS_MAX, $this->t('Maximum charge current (A)'), VARIABLETYPE_INTEGER, $this->presFor('Tessie.Amps', false), $pos(self::STAT_CHARGING_AMPS_MAX), true);
        $this->MaintainVariable(self::STAT_AC_CHARGING_POWER, $this->t('AC charging power (kW)'), VARIABLETYPE_FLOAT, $this->presFor('Tessie.kW', false), $pos(self::STAT_AC_CHARGING_POWER), true);

        // Standort-Erkennung (Geofence): Status-Variablen nur anlegen/einblenden, wenn aktiviert.
        // Nicht Teil der VisibleVars-Liste – wird komplett über die Eigenschaften gesteuert.
        $geoActiveIdents = [];
        if ($this->ReadPropertyBoolean('HomeDetection')) {
            $geoPos = (count($posMap) ? max($posMap) : 0) + 10;

            // Textvariable "Aktueller Standort" (Name des Geofence bzw. "Unterwegs")
            $this->MaintainVariable(self::STAT_LOCATION_NAME, $this->t('Current location'), VARIABLETYPE_STRING, $this->fitPresentationToType($this->presValue(), VARIABLETYPE_STRING), $geoPos, true);
            $geoActiveIdents[self::STAT_LOCATION_NAME] = true;
            $geoPos += 10;

            // Je Standort eine Boolean-Variable ("Zu Hause" = fester Zuhause-Eintrag)
            foreach ($this->getGeofences() as $f) {
                if ($f['ident'] === self::STAT_AT_HOME) {
                    $name = $this->t('At home');
                    $pres = $this->presFor('Tessie.AtHome', false);
                } else {
                    $name = $f['name'];
                    $pres = $this->presSwitch();
                }
                $this->MaintainVariable($f['ident'], $name, VARIABLETYPE_BOOLEAN, $pres, $geoPos, true);
                $geoActiveIdents[$f['ident']] = true;
                $geoPos += 10;
            }
        }

        // Nicht (mehr) konfigurierte Geofence-Variablen ausblenden statt löschen
        // (Objekt-ID und Archivdaten bleiben erhalten; greift auch bei Deaktivierung/Umbenennung)
        foreach (IPS_GetChildrenIDs($this->InstanceID) as $cid) {
            $obj = IPS_GetObject($cid);
            $ident = (string)($obj['ObjectIdent'] ?? '');
            $isGeo = ($ident === self::STAT_AT_HOME || $ident === self::STAT_LOCATION_NAME
                || strpos($ident, self::GEO_IDENT_PREFIX) === 0);
            if (!$isGeo) continue;
            $hide = !isset($geoActiveIdents[$ident]);
            if (($obj['ObjectIsHidden'] ?? false) != $hide) {
                IPS_SetHidden($cid, $hide);
            }
        }

        // Telemetrie-Variablen aus Registry (nur wenn User aktiviert)
        $registry = $this->getTelemetryRegistry();
        foreach ($registry as $ident => $meta) {
            if (!is_string($ident) || $ident === '') continue;
            if (!is_array($meta)) continue;

            $isEnabled = isset($enabled[$ident]) ? (bool)$enabled[$ident] : false;
            $name = (string)($meta['name'] ?? $ident);
            $type = (int)($meta['type'] ?? VARIABLETYPE_STRING);
            $profile = (string)($meta['profile'] ?? '');
            $position = $posMap[$ident] ?? 0;

            // Über Aktions-Variablen abgebildete Keys nicht als Telemetrie-Duplikat pflegen
            if ($this->isSupersededTelemetryIdent($ident, $registry)) continue;

            // Neu nur anlegen, solange aktiviert; bereits vorhandene bleiben erhalten
            // und werden unten ggf. ausgeblendet (so bleiben Objekt-ID und Archivdaten erhalten)
            $exists = @IPS_GetObjectIDByIdent($ident, $this->InstanceID) > 0;
            if (!$exists && !$isEnabled) continue;

            // GPS-Koordinaten (Lat/Lon) brauchen genug Nachkommastellen (~1 m -> 6 Stellen)
            $isCoord = (substr($ident, -4) === '_lat' || substr($ident, -4) === '_lon');
            $presentation = $isCoord ? $this->presValue('', 6) : $this->presFor($profile, false);
            $this->MaintainVariable($ident, $name, $type, $this->fitPresentationToType($presentation, $type), $position, true);
        }

        // Abgewählte Variablen ausblenden statt löschen (Objekt-ID und Archivdaten bleiben erhalten);
        // über Aktions-Variablen abgebildete Telemetrie-Duplikate werden immer ausgeblendet
        foreach ($posMap as $ident => $pos) {
            $vid = @IPS_GetObjectIDByIdent($ident, $this->InstanceID);
            if ($vid <= 0) continue;
            $hidden = $this->isSupersededTelemetryIdent($ident, $registry) ? true : !($enabled[$ident] ?? true);
            $obj = IPS_GetObject($vid);
            if (($obj['ObjectIsHidden'] ?? false) != $hidden) {
                IPS_SetHidden($vid, $hidden);
            }
            // Reihenfolge der Liste auf die Variablen-Position übertragen. MaintainVariable
            // setzt die Position nur bei der Neuanlage, daher hier explizit nachführen
            // (nur bei Abweichung, sonst Update-Sturm).
            if (($obj['ObjectPosition'] ?? 0) != $pos) {
                IPS_SetPosition($vid, $pos);
            }
        }

        // Bestehende Variablen mit altem englischen Namen umbenennen (vom Nutzer
        // angepasste Namen bleiben erhalten, da nur exakte alte Defaults ersetzt werden)
        $renames = [
            self::ACT_CLIMATE_KEEPER_MODE => ['Climate Keeper Mode' => $this->t('Climate keeper')],
            self::ACT_FRONT_TRUNK         => ['Front-Trunk öffnen' => $this->t('Open front trunk')],
            self::ACT_REAR_TRUNK          => ['Rear-Trunk öffnen/schließen' => $this->t('Open/close rear trunk')],
            // Bezeichnungen analog Tesla-Bedienungsanleitung der jeweiligen Sprache
            self::ACT_SENTRY_MODE         => ['Sentry Mode' => $this->t('Sentry mode')],
            self::ACT_DEFROST             => ['Max Defrost' => $this->t('Max defrost')],
            self::ACT_BIO_DEFENSE         => ['Bio Defense Mode' => $this->t('Bioweapon defense mode')]
        ];
        foreach ($renames as $ident => $map) {
            $vid = @IPS_GetObjectIDByIdent($ident, $this->InstanceID);
            if ($vid <= 0) continue;
            $cur = IPS_GetName($vid);
            if (isset($map[$cur])) {
                IPS_SetName($vid, $map[$cur]);
            }
        }
    }

    // Linktree (deine vorhandene Logik, nur Strings sind bereits DE)
    private function ensureLinkTree(bool $forceRename = false): void
    {
        if (!(bool)$this->ReadPropertyBoolean('CreateLinks')) return;

        $linksParent = (int)$this->ReadPropertyInteger('LinksLocation');
        if ($linksParent <= 0 || !IPS_ObjectExists($linksParent)) return;

        if ((bool)$this->ReadPropertyBoolean('CleanupLinks')) {
            $this->cleanupOldRootIfNeeded($linksParent);
        }

        $enabled = $this->getEnabledMap();
        $posMap = $this->getOrderPosMap(10);

        $vehicleName = trim((string)$this->ReadAttributeString(self::ATTR_VEHICLE_NAME));
        $rootName = $vehicleName !== '' ? $vehicleName : IPS_GetName($this->InstanceID);

        $rootIdent = self::IDENT_ROOT_PREFIX . $this->InstanceID;
        $rootId = @IPS_GetObjectIDByIdent($rootIdent, $linksParent);
        if ($rootId <= 0) {
            $rootId = IPS_CreateCategory();
            IPS_SetParent($rootId, $linksParent);
            IPS_SetIdent($rootId, $rootIdent);
        }

        if ($forceRename || IPS_GetName($rootId) !== $rootName) {
            IPS_SetName($rootId, $rootName);
        }

        // Reine Domänen-Gruppierung: jede Variable genau einmal.
        // Kategorien werden erst angelegt, wenn sie wirklich einen Link bekommen.
        $purposes = [self::PURPOSE_CHARGING, self::PURPOSE_CLIMATE, self::PURPOSE_SECURITY, self::PURPOSE_OTHER];
        $validPurposeIdents = [];
        foreach ($purposes as $p) {
            $validPurposeIdents[self::IDENT_PURP_PREFIX . $this->makeIdent($p)] = true;
        }

        // Veraltete Purpose-Kategorien aus früheren Versionen entfernen (z.B. Aktionen/Status)
        if ((bool)$this->ReadPropertyBoolean('CleanupLinks')) {
            foreach (IPS_GetChildrenIDs($rootId) as $cid) {
                $obj = IPS_GetObject($cid);
                if (($obj['ObjectType'] ?? 0) !== OBJECTTYPE_CATEGORY) continue;
                $cident = (string)($obj['ObjectIdent'] ?? '');
                if (strpos($cident, self::IDENT_PURP_PREFIX) !== 0) continue;
                if (isset($validPurposeIdents[$cident])) continue;
                foreach (IPS_GetChildrenIDs($cid) as $sub) {
                    $this->deleteObjectSafe($sub);
                }
                $this->deleteObjectSafe($cid);
            }
        }

        $desired = [];
        $purposeIds = [];

        $createLink = function(string $purpose, string $varIdent) use (&$desired, &$purposeIds, $enabled, $posMap, $rootId) {
            if (isset($enabled[$varIdent]) && !$enabled[$varIdent]) return;
            $varId = @IPS_GetObjectIDByIdent($varIdent, $this->InstanceID);
            if ($varId <= 0) return;
            if (!isset($purposeIds[$purpose])) {
                $purposeIds[$purpose] = $this->ensureCategoryUnder($rootId, $this->purposeLabel($purpose), self::IDENT_PURP_PREFIX . $this->makeIdent($purpose));
            }
            $pid = $purposeIds[$purpose];
            $linkIdent = self::IDENT_LINK_PREFIX . $this->makeIdent($varIdent);
            $pos = $posMap[$varIdent] ?? 999999;
            $this->ensureLinkUnder($pid, $varId, $linkIdent, IPS_GetName($varId), $pos);
            $desired[$pid][] = $linkIdent;
        };

        // Jede sichtbare Variable genau einer Domäne zuordnen (Duplikate überspringen)
        $registry = $this->getTelemetryRegistry();
        foreach ($posMap as $ident => $pos) {
            if ($this->isSupersededTelemetryIdent($ident, $registry)) continue;
            $createLink($this->purposeForIdent($ident, $registry), $ident);
        }

        if ((bool)$this->ReadPropertyBoolean('CleanupLinks')) {
            foreach ($purposes as $p) {
                $pid = @IPS_GetObjectIDByIdent(self::IDENT_PURP_PREFIX . $this->makeIdent($p), $rootId);
                if ($pid <= 0) continue;
                $this->cleanupLinksUnder($pid, $desired[$pid] ?? []);
                // leer gewordene Domänen-Kategorie entfernen
                if (count(IPS_GetChildrenIDs($pid)) === 0) {
                    $this->deleteObjectSafe($pid);
                }
            }
        }

        $this->WriteAttributeInteger(self::ATTR_LAST_LINKS_LOCATION, $linksParent);
    }

    /** Anzeigename einer Kategorie (die Konstanten PURPOSE_* bleiben als Kennung unverändert). */
    private function purposeLabel(string $purpose): string
    {
        switch ($purpose) {
            case self::PURPOSE_CHARGING: return $this->t('Charging');
            case self::PURPOSE_CLIMATE:  return $this->t('Climate');
            case self::PURPOSE_SECURITY: return $this->t('Security');
            case self::PURPOSE_OTHER:    return $this->t('Other');
        }
        return $purpose;
    }

    // Domäne einer Variable für die Linkbaum-Gruppierung (genau eine pro Variable)
    private function purposeForIdent(string $ident, array $registry): string
    {
        static $coreMap = null;
        if ($coreMap === null) {
            $coreMap = [
                self::ACT_START_CHARGING        => self::PURPOSE_CHARGING,
                self::ACT_CHARGE_LIMIT          => self::PURPOSE_CHARGING,
                self::ACT_CHARGING_AMPS_REQUEST => self::PURPOSE_CHARGING,
                self::ACT_OPEN_CHARGE_PORT      => self::PURPOSE_CHARGING,
                self::ACT_CLOSE_CHARGE_PORT     => self::PURPOSE_CHARGING,
                self::STAT_CHARGING_AMPS_ACTUAL => self::PURPOSE_CHARGING,
                self::STAT_CHARGING_AMPS_MAX    => self::PURPOSE_CHARGING,
                self::STAT_AC_CHARGING_POWER    => self::PURPOSE_CHARGING,
                self::ACT_CLIMATE               => self::PURPOSE_CLIMATE,
                self::ACT_CLIMATE_KEEPER_MODE   => self::PURPOSE_CLIMATE,
                self::ACT_COP_ENABLED           => self::PURPOSE_CLIMATE,
                self::ACT_COP_FAN_ONLY          => self::PURPOSE_CLIMATE,
                self::ACT_COP_TEMP              => self::PURPOSE_CLIMATE,
                self::ACT_BIO_DEFENSE           => self::PURPOSE_CLIMATE,
                self::ACT_TEMP_DRIVER           => self::PURPOSE_CLIMATE,
                self::ACT_TEMP_PASSENGER        => self::PURPOSE_CLIMATE,
                self::ACT_DEFROST               => self::PURPOSE_CLIMATE,
                self::ACT_STEERING_WHEEL_HEATER => self::PURPOSE_CLIMATE,
                self::ACT_SEAT_HEAT_DRIVER      => self::PURPOSE_CLIMATE,
                self::ACT_SEAT_HEAT_PASSENGER   => self::PURPOSE_CLIMATE,
                self::ACT_LOCKED                => self::PURPOSE_SECURITY,
                self::ACT_SENTRY_MODE           => self::PURPOSE_SECURITY,
                self::ACT_VALET_MODE            => self::PURPOSE_SECURITY,
                self::ACT_FLASH                 => self::PURPOSE_SECURITY,
                self::ACT_HONK                  => self::PURPOSE_SECURITY,
                self::ACT_VENT_WINDOWS          => self::PURPOSE_SECURITY,
                self::ACT_CLOSE_WINDOWS         => self::PURPOSE_SECURITY
            ];
        }
        if (isset($coreMap[$ident])) {
            return $coreMap[$ident];
        }
        if (strpos($ident, 'stat_tel_') === 0) {
            $meta = $registry[$ident] ?? null;
            $key = is_array($meta) ? (string)($meta['key'] ?? $meta['name'] ?? $ident) : $ident;
            return $this->classifyTelemetryKeyToPurpose($key);
        }
        return self::PURPOSE_OTHER;
    }

    // Telemetrie-Keys, die bereits über eigene (Aktions-)Variablen abgebildet sind:
    // ihre auto-entdeckten stat_tel_-Duplikate werden ausgeblendet und nicht verlinkt.
    private function isSupersededTelemetryIdent(string $ident, array $registry): bool
    {
        static $handled = [
            'Locked', 'ChargeLimitSoc', 'ChargeCurrentRequest', 'ChargeAmps',
            'ChargeCurrentRequestMax', 'ACChargingPower', 'VehicleName',
            'ClimateKeeperMode', 'CabinOverheatProtectionTemperatureLimit',
            'ValetModeEnabled', 'SentryMode'
        ];
        $meta = $registry[$ident] ?? null;
        if (!is_array($meta)) return false;
        return in_array((string)($meta['key'] ?? ''), $handled, true);
    }

    private function classifyTelemetryKeyToPurpose(string $key): string
    {
        $k = strtolower($key);
        if (strpos($k, 'charge') !== false || strpos($k, 'charging') !== false || strpos($k, 'battery') !== false || strpos($k, 'soc') !== false || strpos($k, 'energy') !== false || strpos($k, 'range') !== false || strpos($k, 'pack') !== false) {
            return self::PURPOSE_CHARGING;
        }
        if (strpos($k, 'hvac') !== false || strpos($k, 'temp') !== false || strpos($k, 'climate') !== false || strpos($k, 'cabin') !== false || strpos($k, 'seat') !== false || strpos($k, 'defrost') !== false) {
            return self::PURPOSE_CLIMATE;
        }
        if (strpos($k, 'lock') !== false || strpos($k, 'door') !== false || strpos($k, 'window') !== false || strpos($k, 'sentry') !== false || strpos($k, 'pin') !== false || strpos($k, 'valet') !== false || strpos($k, 'alarm') !== false) {
            return self::PURPOSE_SECURITY;
        }
        return self::PURPOSE_OTHER;
    }


    private function deleteObjectSafe(int $objectId): void
    {
        if ($objectId <= 0 || !IPS_ObjectExists($objectId)) {
            return;
        }
        if (function_exists('IPS_DeleteObject')) {
            IPS_DeleteObject($objectId);
            return;
        }
        // Fallback nur falls vorhanden
        if (function_exists('IPS_Delete')) {
            IPS_Delete($objectId);
        }
    }

    private function cleanupOldRootIfNeeded(int $currentLinksParent): void
    {
        $last = (int)$this->ReadAttributeInteger(self::ATTR_LAST_LINKS_LOCATION);
        if ($last <= 0 || $last === $currentLinksParent) return;
        if (!IPS_ObjectExists($last)) return;
        $rootIdent = self::IDENT_ROOT_PREFIX . $this->InstanceID;
        $oldRootId = @IPS_GetObjectIDByIdent($rootIdent, $last);
        if ($oldRootId > 0) {
            $obj = IPS_GetObject($oldRootId);
            if (($obj['ObjectType'] ?? 0) === OBJECTTYPE_CATEGORY) {
                $this->deleteObjectSafe($oldRootId);
            }
        }
    }

    private function cleanupLinksUnder(int $parentId, array $keepIdents): void
    {
        $keep = array_flip($keepIdents);
        foreach (IPS_GetChildrenIDs($parentId) as $cid) {
            $obj = IPS_GetObject($cid);
            if (($obj['ObjectType'] ?? 0) !== OBJECTTYPE_LINK) continue;
            $ident = (string)($obj['ObjectIdent'] ?? '');
            if (strpos($ident, self::IDENT_LINK_PREFIX) !== 0) continue;
            if (!isset($keep[$ident])) {
                $this->deleteObjectSafe($cid);
            }
        }
    }

    private function ensureCategoryUnder(int $parentId, string $name, string $ident): int
    {
        $id = @IPS_GetObjectIDByIdent($ident, $parentId);
        if ($id <= 0) {
            $id = IPS_CreateCategory();
            IPS_SetParent($id, $parentId);
            IPS_SetIdent($id, $ident);
        }
        if (IPS_GetName($id) !== $name) {
            IPS_SetName($id, $name);
        }
        return $id;
    }

    private function ensureLinkUnder(int $parentId, int $targetId, string $ident, string $name, int $pos): void
    {
        if ($targetId <= 0 || !IPS_ObjectExists($targetId)) return;
        $id = @IPS_GetObjectIDByIdent($ident, $parentId);
        if ($id <= 0) {
            $id = IPS_CreateLink();
            IPS_SetParent($id, $parentId);
            IPS_SetIdent($id, $ident);
        }
        IPS_SetName($id, $name);
        IPS_SetLinkTargetID($id, $targetId);
        IPS_SetPosition($id, $pos);
    }

    private function makeIdent(string $s): string
    {
        $s = preg_replace('/[^a-zA-Z0-9_]/', '_', $s);
        $s = preg_replace('/_+/', '_', (string)$s);
        $s = trim((string)$s, '_');
        if ($s === '') $s = 'X';
        return substr($s, 0, 64);
    }

    private function deleteManagedLinksForIdent(string $varIdent): void
    {
        // minimaler Delete (wie bisher)
        if (!(bool)$this->ReadPropertyBoolean('CreateLinks')) return;
        $linksParent = (int)$this->ReadPropertyInteger('LinksLocation');
        if ($linksParent <= 0 || !IPS_ObjectExists($linksParent)) return;
        $rootIdent = self::IDENT_ROOT_PREFIX . $this->InstanceID;
        $rootId = @IPS_GetObjectIDByIdent($rootIdent, $linksParent);
        if ($rootId <= 0 || !IPS_ObjectExists($rootId)) return;

        $linkIdent = self::IDENT_LINK_PREFIX . $this->makeIdent($varIdent);
        $purposeNames = [self::PURPOSE_CHARGING, self::PURPOSE_CLIMATE, self::PURPOSE_SECURITY, self::PURPOSE_OTHER];
        foreach ($purposeNames as $p) {
            $pid = @IPS_GetObjectIDByIdent(self::IDENT_PURP_PREFIX . $this->makeIdent($p), $rootId);
            if ($pid <= 0) continue;

            $lid = @IPS_GetObjectIDByIdent($linkIdent, $pid);
            if ($lid > 0 && IPS_ObjectExists($lid)) {
                $obj = IPS_GetObject($lid);
                if (($obj['ObjectType'] ?? 0) === OBJECTTYPE_LINK) {
                    $this->deleteObjectSafe($lid);
                }
            }
        }
    }

    /**
     * Fahrtenliste für Fahrtenbuch-Module (Vertrag drives 1.0, rein lesend).
     * $From/$To sind Unix-Sekunden. Strecke in km, Zeiten in Unix-Sekunden.
     */
    public function GetDrives(int $From, int $To): string
    {
        $vin = trim((string)$this->ReadPropertyString('VIN'));
        $out = [
            'contractType' => 'drives', 'contractVersion' => '1.0', 'instanceID' => $this->InstanceID,
            'provider' => 'TESSIE', 'vin' => $vin, 'ok' => false, 'error' => null, 'drives' => []
        ];
        $token = $this->getApiToken();
        if ($token === '' || $vin === '') {
            $out['error'] = $this->t('Access token or VIN is missing.');
            return json_encode($out);
        }
        $query = http_build_query(['from' => $From, 'to' => $To, 'distance_format' => 'km', 'format' => 'json']);
        $resp = $this->apiRequest($token, 'GET', '/' . rawurlencode($vin) . '/drives?' . $query, null);
        if (!isset($resp['results']) || !is_array($resp['results'])) {
            $out['error'] = $this->t('No response from Tessie.');
            return json_encode($out);
        }
        foreach ($resp['results'] as $d) {
            if (!isset($d['id'], $d['started_at'], $d['ended_at'])) {
                continue;
            }
            $num = static fn(string $k) => isset($d[$k]) && is_numeric($d[$k]) ? (float)$d[$k] : null;
            $out['drives'][] = [
                'id'           => (string)$d['id'],
                'startedAt'    => (int)$d['started_at'],
                'endedAt'      => (int)$d['ended_at'],
                'startAddress' => (string)($d['starting_location'] ?? ''),
                'endAddress'   => (string)($d['ending_location'] ?? ''),
                'distanceKm'   => $num('odometer_distance'),
                'sourceTag'    => (string)($d['tag'] ?? '')
            ];
        }
        $out['ok'] = true;
        return json_encode($out);
    }

    /**
     * Kilometerstand zu Beginn und Ende einer Fahrt aus Tessies Fahrweg (rein lesend).
     * Die Einheit des Fahrwegs ist nicht dokumentiert: sie wird an der Fahrtstrecke
     * erkannt und gemerkt. Nicht erkennbar -> null statt Schätzwert.
     */
    public function GetDriveOdometer(int $From, int $To, float $DistanceKm): string
    {
        $out = ['ok' => false, 'startKm' => null, 'endKm' => null];
        $vin = trim((string)$this->ReadPropertyString('VIN'));
        $token = $this->getApiToken();
        if ($token === '' || $vin === '') {
            return json_encode($out);
        }
        $query = http_build_query(['from' => $From, 'to' => $To, 'details' => 'true', 'simplify' => 'false']);
        $resp = $this->apiRequest($token, 'GET', '/' . rawurlencode($vin) . '/path?' . $query, null);
        $values = [];
        foreach ((array)($resp['results'] ?? []) as $p) {
            if (is_array($p) && isset($p['odometer']) && is_numeric($p['odometer']) && (float)$p['odometer'] > 0) {
                $values[] = (float)$p['odometer'];
            }
        }
        if (count($values) < 2) {
            return json_encode($out);
        }
        $start = min($values);
        $end = max($values);
        $unit = $this->ReadAttributeString('PathOdometerUnit');
        // Unter 3 km ist das Verhältnis zu ungenau, um die Einheit daran zu erkennen.
        if ($DistanceKm >= 3.0) {
            $ratio = ($end - $start) / $DistanceKm;
            if ($ratio > 0.9 && $ratio < 1.1) {
                $unit = 'km';
            } elseif ($ratio * 1.609344 > 0.9 && $ratio * 1.609344 < 1.1) {
                $unit = 'mi';
            }
            $this->WriteAttributeString('PathOdometerUnit', $unit);
        }
        if ($unit === '') {
            return json_encode($out);
        }
        $factor = $unit === 'mi' ? 1.609344 : 1.0;
        return json_encode(['ok' => true, 'startKm' => round($start * $factor, 1), 'endKm' => round($end * $factor, 1)]);
    }

    private function apiRequest(string $token, string $method, string $path, $body): array
    {
        $base = rtrim(trim((string)$this->ReadPropertyString('ApiBase')), '/');
        if ($path === '' || $path[0] !== '/') {
            $path = '/' . $path;
        }
        $url = $base . $path;

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        $methodUpper = strtoupper($method);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $methodUpper);

        $headers = ['Accept: application/json', 'Authorization: Bearer ' . $token];
        $hasJsonBody = !($body === null || (is_array($body) && count($body) === 0));
        if ($hasJsonBody) {
            $jsonBody = json_encode($body);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonBody);
            $headers[] = 'Content-Type: application/json';
        } else {
            if ($methodUpper === 'POST') {
                curl_setopt($ch, CURLOPT_POSTFIELDS, '');
                $headers[] = 'Content-Length: 0';
            }
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        if ((bool)$this->ReadPropertyBoolean('DebugHTTP')) {
            $this->SendDebug('API URL', $methodUpper . ' ' . $url, 0);
        }

        $resp = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($resp === false) {
            $this->SendDebug('API request', 'cURL error: ' . $err, 0);
            return [];
        }

        $json = json_decode($resp, true);
        if (!is_array($json)) {
            $this->SendDebug('API request', 'HTTP ' . $code . ' – no JSON response: ' . substr($resp, 0, 500), 0);
            return [];
        }
        if ($code >= 400) {
            $this->SendDebug('API request', 'HTTP ' . $code . ' ' . $methodUpper . ' ' . $path . ': ' . substr($resp, 0, 500), 0);
            $this->LogMessage(sprintf($this->t('Tessie API HTTP %d on %s %s'), $code, $methodUpper, $path), KL_WARNING);
            return [];
        }
        return $json;
    }
}
