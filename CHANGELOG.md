# Changelog

Alle nennenswerten Änderungen an diesem Modul. Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/).

## [2.41.0] - 2026-12-12
### Hinzugefuegt
- `TESSIE_GetDrives($id, $From, $To)`: rein lesende Fahrtenliste (Vertrag `drives` 1.0) für Fahrtenbuch-Module: Beginn, Ende, Start- und Zieladresse, Strecke in km. Keine Koordinaten. Der Zugangsschlüssel bleibt im Modul.
- `TESSIE_GetDriveOdometer($id, $From, $To, $DistanceKm)`: Kilometerstand zu Beginn und Ende einer Fahrt aus Tessies Fahrweg. Die Einheit ist bei Tessie nicht dokumentiert und wird an der Fahrtstrecke erkannt; nicht erkennbar = kein Wert.
- Prüfstand `tests/drives_test.php` (lokaler Testserver). Noch nicht an echten Fahrten geprüft, deshalb zuerst nur Beta.
- Neu-Banner: keine Änderung (keine sichtbare Änderung in der Bedienung, bewusst geprüft).

## [2.40.1] - 2026-11-15
### Behoben
- `TESSIE_GetVehicleData`: steht das Fahrzeug zu Hause (`atHome` true), ist `headingHome` jetzt immer `false` und `expectedHomeArrivalSocPercent` `null`. Live-Fund bei Dietmars Fahrzeug #41537: zu Hause (0 km), aber noch ein altes Navigationsziel "Zuhause" gespeichert - das ergab `headingHome: true` mit Ankunfts-SoC 55 % und hätte beim Konsumenten (EMS) eine Heimkehr-Reserve für ein Auto ausgelöst, das schon da steht. Anregung EMS: das Feld soll für jeden Konsumenten dasselbe bedeuten. `TESSIE_GetVehicleState` (Vertrag 1.6, eingefroren) bleibt unverändert; der Vertrag `vehicle` bleibt 1.0 (nur sauberere Befüllung).
### Hinzugefuegt
- Prüfstand: 5 Prüfungen (zu Hause + Ziel Zuhause, unterwegs + Ziel Zuhause, unterwegs + anderes Ziel, `GetVehicleState` unverändert, ohne Heimdaten). Gegenprobe ohne die Änderung schlägt an.
- Neu-Banner: keine Änderung (für den Nutzer nicht sichtbar, bewusst geprüft).

## [2.40.0] - 2026-11-15
### Hinzugefuegt
- **`TESSIE_GetVehicleData($id)`: herstellerneutraler Fahrzeug-Vertrag `vehicle` 1.0** (NRG-Stack, SUITE.md "Kanonisches Feldregister: vehicle-Vertrag 1.0", von Dietmar am 15.11.2026 freigegeben, Erstentwurf Tessie, geprüft EMS). Anlass: BMW CarData (Dirk) und Fahrzeugdaten aus Home Assistant (Tessie-Thread im Symcon-Forum). Gleiche Funktion und gleiches Format bei jedem Fahrzeugmodul, nur das Präfix unterscheidet sich - ein Konsument findet jeden Anbieter über `IPS_GetModule()['Prefix']` + `function_exists('<PREFIX>_GetVehicleData')` (nur ModuleType 3, nur Instanzstatus 102) statt über feste GUIDs. Pflichtfelder (Schlüssel immer da, null = unbekannt): `soc`, `connected`, `charging`, `chargeLimit` (Ganzzahl), `atHome`, `batteryCapacityKwh`, `lastSeenAt` (neu, aus `LastTelemetryAt`). Neue optionale Felder: `chargeState` (normalisiert; Unbekanntes null, sprachunabhängig aus dem gespeicherten Telemetrie-Text), `chargePowerW` (AC/DC, kW -> W, 0 bei sicher nicht ladend), `chargeTimeRemainingMin` (nur beim Laden), `scheduledDepartureAt` (Unix, aus dem gespeicherten Datumstext zurückgerechnet), `manufacturer`/`powertrain`; Bidirektional-Felder dauerhaft null. Keine Rohkoordinaten, kein `wallboxID`. Rein lesend/additiv: Migrationsvergleich ohne Bruch.
- Prüfstand: 25 Prüfungen zu `GetVehicleData` (Kopf, Pflichtfelder auch ohne Daten, Einheiten/Ganzzahlen, DC/AC, "nicht ladend", Datumsformate, unbekannte Texte, Konfigurator ohne die Funktion) und 14 Prüfungen zu `chargeState` für alle 7 Tesla-Zustände in Deutsch UND Englisch mit den echt angezeigten Texten. Gegenprobe mit absichtlich falscher Zuordnung/Einheit schlägt an.
### Geaendert
- `TESSIE_GetVehicleState` (Vertrag 1.6) ist ab sofort eingefroren (nur noch Fehlerbehebungen); das EMS liest ihn nur noch, solange kein `GetVehicleData` vorhanden ist.
- Neu-Banner: keine Änderung - der Vertrag betrifft Fremdmodule, nicht die Bedienung (bewusst geprüft).

## [2.39.1] - 2026-11-11
### Behoben
- Symcon-Review-Ablehnung von 2.39.0 (Stable): `module.php` Zeile 3163 registrierte die String-Variable "Aktueller Standort" mit einer Wertanzeige samt `DIGITS` - Nachkommastellen gibt es nur bei Zahlen-Variablen, an String-Variablen lehnt Symcon den Parameter ab. Neuer Helfer `fitPresentationToType()` entfernt `DIGITS` bei String- und Boolean-Variablen; er gilt auch für die Telemetrie-Variablen aus der Registry (deren Typ erst zur Laufzeit feststeht und die über das Standardprofil dieselbe Anzeige bekamen). Bestandsvariablen bekommen die Korrektur beim nächsten "Übernehmen" (Presentation wird bei jedem Lauf neu gesetzt).
### Geaendert
- `AdoptDismissFromSibling()` (neue Instanz übernimmt den Ausblenden-Stand einer Geschwister-Instanz) läuft in allen drei Modulen jetzt beim Öffnen des Formulars (`GetConfigurationForm()`) statt in `ApplyChanges()`: beim Neuladen der Module (Update, Symcon-Start) sind die anderen Instanzen in `ApplyChanges()` evtl. noch nicht geladen, beim Öffnen des Formulars ist definitiv Normalbetrieb. Offener Hinweis aus dem Review von 2.38.3 (kosmetisch). Das Ergebnis für den Nutzer ist unverändert.
### Hinzugefuegt
- Prüfstand: prüft `fitPresentationToType()` je Variablentyp und dass jede String-`MaintainVariable()` sowie der Telemetrie-Aufruf durch den Helfer laufen; außerdem dass `AdoptDismissFromSibling()` in jedem Modul genau einmal und innerhalb von `GetConfigurationForm()` aufgerufen wird.

## [2.39.0] - 2026-11-10
### Hinzugefuegt
- **Zweisprachig (Deutsch/Englisch)** in allen drei Modulen (TessieVehicle, TessieVehicleTile, TessieConfigurator), nach der Verbund-Konvention SUITE.md "Zweisprachigkeit": Formular, Meldungen, Variablennamen und Darstellungs-Beschriftungen, Statuszeilen, "Was ist neu"-Banner und die komplette Kachel (inkl. Editoren) folgen der Sprache der Symcon-Installation. Quelltexte sind Englisch, die deutsche Fassung steht in je einer `locale.json` je Modul - die deutsche Ausgabe ist gegenueber 2.38.3 unveraendert (per Vergleich mit den Ausgaben des alten Stands geprueft). Neue Datei `TessieVehicle/libs/TessieTelemetryNamesEn.php` liefert englische Anzeigenamen fuer die Telemetrie-Datenpunkte. README.en.md ergaenzt.
- Kachel: die Texte der Oberflaeche werden einmalig beim Aufbau als Textliste (`KACHEL_TEXTE`) samt Zahlenformat-Sprache an das HTML uebergeben statt je Aktualisierung neu uebersetzt.
- Pruefstand: `tests/sprache_test.php` (Sprachpruefung: kein Deutsch im Quelltext, Locale-Vollstaendigkeit und Platzhalter-Paritaet, deutsche Ausgabe == Referenzstand `tests/golden`, englische Ausgabe ohne deutsche Reste, Erkennung "laedt"/"geplant" in beiden Sprachen) und gemeinsame Stubs `tests/stubs.php`.
### Geaendert
- Bezeichner bleiben unveraendert (Idents, Properties, Funktionsnamen, Schluessel des `TESSIE_GetVehicleState`-Vertrags, Spaltenbezeichner der Listen) - der Migrationsvergleich zeigt keinen Bruch. Bestehende Variablen behalten ihre Namen; neue Variablen werden in der jeweils aktiven Sprache benannt.
- `NEWS_VERSIONS`-Eintraege (Vehicle/Tile) auf Englisch als Quelltext umgestellt, deutsche Texte in `locale.json`.

## [2.38.3] - 2026-10-23
### Behoben
- Symcon-Review-Ablehnung von 2.38.2: Beim Anlegen kam durch die Validierung der Darstellung "Der Parameter MAX hat einen falschen Typ" (Ladelimit, Ladestrom Soll). Die Slider-Grenzen MIN/MAX/STEP_SIZE waren fest als float typisiert (100.0), muessen an einer Integer-Variable aber ein Integer sein (100). `presSlider()` wandelt jetzt nichts mehr um (`int|float`), die Profile geben die Grenzen passend zur Variable an: Ladelimit (%) und Ladestrom (A) als int, die Solltemperaturen (Float-Variablen) als float. Bestandsvariablen bekommen die Korrektur beim naechsten "Uebernehmen" (Presentation wird per `MaintainVariable()` bei jedem Lauf neu gesetzt).
### Hinzugefuegt
- Pruefstand: liest die Zuordnung Profil -> Variablentyp aus den `MaintainVariable()`-Aufrufen und prueft, dass MIN/MAX/STEP_SIZE zum Typ passen (int an Integer-, float an Float-Variablen) und DIGITS ein int ist. Gegenprobe mit den alten Float-Grenzen schlaegt an.

## [2.38.2] - 2026-10-13
### Behoben
- Auswahl-Darstellungen (Sitzheizung, Klimahaltung, Überhitzeschutz-Limit) gaben je Eintrag den Schlüssel `Icon` statt `IconValue` an die Presentation weiter. Laut offizieller Symcon-Doku heißt der Icon-Schlüssel in OPTIONS `IconValue`; neuere Symcon-Versionen brechen bei unbekannten Unterschlüsseln bereits das Anlegen der Instanz ab ("Entry in parameter OPTIONS includes unknown sub-parameters", Code -32603), ältere haben es still toleriert. Bestandsvariablen bekommen die Korrektur automatisch beim nächsten "Übernehmen", da die Presentation per `MaintainVariable()` bei jedem Lauf neu gesetzt wird. Fund aus dem RoboHub-Forum-Review, verbundweit in SUITE.md Stolperfalle 9 korrigiert; die Icon-Spalte der Standortliste ist davon nicht betroffen (eigene Nutzereingabe, keine Presentation).
### Hinzugefuegt
- Pruefstand: prueft je Auswahl-Profil, dass nur die erlaubten OPTIONS-Schluessel (`Value`, `Caption`, `IconActive`, `IconValue`, `Color`) vorkommen, und dass im Quelltext kein `ColorValue`/`ColorActive` auftaucht. Gegenprobe mit dem alten Schluessel schlaegt wie vorgesehen an.

## [2.38.1] - 2026-09-28
### Behoben
- Die Datenpunktliste setzte bei JEDEM "Übernehmen" die Variablen-Position auf die zuletzt gespeicherte Listen-Reihenfolge zurück, auch wenn nur ein voellig anderes Feld geaendert wurde - eine manuelle Umsortierung direkt im Objektbaum der Konsole (oder in der optionalen Linkstruktur, die dieselbe Reihenfolge uebernimmt) wurde dadurch beim naechsten Uebernehmen automatisch wieder ueberschrieben. Ursache: `GetConfigurationForm()` zeigte immer nur die zuletzt gespeicherte Reihenfolge, Symcon persistiert beim Uebernehmen aber die gesamte offene Liste. Fix: die Maske zeigt jetzt beim Oeffnen die tatsaechliche Reihenfolge der Variablen im Objektbaum (`reconcileOrderWithLivePositions()`); nur eine Umsortierung IN der offenen Maske selbst loest danach noch eine aktive Positionsaenderung aus. Fund verbundweit dokumentiert (Symcon-Review-Ablehnung HeishaMon v1.33.0, SUITE.md 9m), hier bestaetigt und mit demselben, an HeishaMon verifizierten Muster behoben. Pruefstand um 4 Faelle erweitert.

## [2.38.0] - 2026-09-24
### Hinzugefuegt
- `TESSIE_GetVehicleState()`: Vertrag 1.5 -> 1.6, neues Feld `vehicleStatus` (roher Schlaf-/Wachzustand laut Tessie: `asleep`/`waiting_for_sleep`/`awake`, gegen die offizielle Tessie-API-Doku verifiziert). Anlass: EMS_FederationHealth konnte den Instanzstatus 203 ("Telemetrie veraltet") nicht von einem echten Problem unterscheiden - 203 bedeutet nur "seit 15 Minuten kein Telemetrie-Paket", unabhaengig vom Grund (schlafendes Fahrzeug harmlos, getrennter Telemetrie-Stream trotz erreichbarem Fahrzeug nicht). `vehicleStatus` liefert dafuer den zuletzt bekannten Wert der eigenen REST-Statusabfrage, rein additiv/lesend, `null` vor der ersten Antwort. Doku-Hinweis im Formular ("Status & Fehlerdiagnose") ergaenzt.

## [2.37.0] - 2026-09-23
### Geaendert
- "Was ist neu"-Banner (TessieVehicle, TessieVehicleTile) auf ein `NEWS_VERSIONS`-Array umgestellt statt einem einzelnen `NEWS_VERSION`/`NEWS_ITEMS`: der Banner zeigt jetzt IMMER genau die Neuerungen zwischen der zuletzt bestaetigten und der aktuell installierten Version (gruppiert nach Version, Caption "🆕 Neu bis Version X"), nie mehr und nie weniger - unabhaengig davon, wie oft `NEWS_VERSION` frueher hochgezaehlt wurde. `AckNews()` merkt sich dazu die tatsaechlich installierte Bibliotheksversion (`IPS_GetLibrary()`, Beta-/Build-Suffix entfernt) statt eines Versions-Strings. Verbundkonvention (SUITE.md, Dashboard/Dietmar 23.09.2026). Dabei nachgeholt: mehrere seit 2.33.0 tatsaechlich banner-wuerdige Aenderungen (Kachel-/Standort-Statuszeilen, automatisches Einklappen, Configurator-Statuszeile), die beim jeweiligen Release nicht ins Banner aufgenommen wurden.
### Hinzugefuegt
- Pruefstand um 6 Faelle fuer das Was-ist-Neu-Banner erweitert (Gruppierung, "kein Banner mehr" bei aktuellem Stand, Version aus IPS_GetLibrary vs. Fallback).

## [2.36.1] - 2026-09-21
### Geaendert
- Automatisch uebernommene Werte (🔗-Statuszeilen der Kachel-Datenquelle und von "Standort Zuhause") werden gruen dargestellt (0x2E8B3D), alle anderen Zeilen (✏️/ℹ️/⚠️) in Standardfarbe. Verbundkonvention "Wert kommt automatisch" (SUITE.md). Pruefstand um vier Farbfaelle erweitert.

## [2.36.0] - 2026-09-21
### Hinzugefuegt
- Configurator: Unter dem Zugangsschluessel steht jetzt eine Statuszeile, ob es geklappt hat - das Feld ist nach dem Uebernehmen absichtlich leer (Schluessel liegt aus Sicherheitsgruenden im Attribut), das liess bisher offen, ob der Schluessel ankam und gueltig ist. ✅ gespeichert und von Tessie akzeptiert (mit Zeitpunkt der letzten erfolgreichen Pruefung), ⚠️ gespeichert, aber abgelehnt bzw. keine Verbindung bzw. Konto ohne Fahrzeuge (mit Grund, z. B. "von Tessie abgelehnt (HTTP 401)"), ℹ️ kein Schluessel gespeichert. Der Schluessel selbst wird nie angezeigt. Die Zeile aktualisiert sich auch beim Klick auf "Fahrzeuge jetzt suchen". Verbundkonvention "Verbund-Verbindungen im Formular sichtbar machen" (SUITE.md, 21.09.2026). Pruefstand um 7 Configurator-Faelle erweitert.

## [2.35.0] - 2026-09-21
### Geaendert
- Kommt ein Wert automatisch, steht im Formular kein leeres Eingabefeld mehr daneben: Kachel ("Datenquelle", wenn genau eine TessieVehicle-Instanz automatisch erkannt wurde) und TessieVehicle ("Standort Zuhause", wenn der Systemstandort gilt) zeigen stattdessen eine Zeile "🔗 ... (automatisch ...)" mit Wert und Quelle; das Feld liegt eingeklappt im Panel "✏️ ... stattdessen verwenden" (eigene Angabe bleibt moeglich und hat Vorrang, dann zeigt die Zeile "✏️ ... (eigene Angabe)"). Bei nichts gefunden bzw. mehrdeutig bleibt das Feld sichtbar (ℹ️/⚠️). Es wird nie ein automatischer Wert in das Feld geschrieben. Verbundkonvention "Wert kommt automatisch: Eingabefeld ersetzen" (SUITE.md, 21.09.2026).
### Hinzugefuegt
- Pruefstand `tests/formular_status_test.php` (php tests/formular_status_test.php): prueft an den ausgelieferten Formular-JSONs von Kachel und Fahrzeug jeden Zustand (🔗, ✏️, ⚠️, ℹ️), dass das Feld nur bei Automatik eingeklappt ist und der statische Erkennungssatz fehlt.

## [2.34.1] - 2026-09-21
### Hinzugefuegt
- Instanzformular (TessieVehicle): Unter "Standort Zuhause" steht jetzt live, welche Koordinaten tatsaechlich gelten und woher sie stammen - ✅ eigene Angabe bzw. Systemstandort aus der Kern-Instanz "Location" (mit Koordinaten und Radius), ℹ️ nichts ermittelbar (mit Folge: Standort-Erkennung "Zuhause" und Heimfahrt-/Entfernungswerte bleiben leer). Bisher wurde der stille Fallback auf den Systemstandort nur im Hilfetext erklaert. Weiterer Baustein der Formular-Konvention "Verbund-Verbindungen sichtbar machen". Intern: Koordinaten-Auswertung in eine gemeinsame Hilfsfunktion ausgelagert, Verhalten unveraendert.

## [2.34.0] - 2026-09-21
### Hinzugefuegt
- Kachel (TessieVehicleTile): Das Formular zeigt jetzt live, welche Datenquelle tatsaechlich verwendet wird, statt nur zu behaupten, sie werde "automatisch erkannt". Statuszeile mit vier Zustaenden: ✅ verbunden (Instanz, Fahrzeugname, VIN, Vertragsversion, ob manuell gewaehlt oder automatisch erkannt, uebernommene Werte mit Quelle), ⚠️ verbunden aber noch kein Ladestand bzw. mehrere Fahrzeuge ohne Auswahl bzw. gewaehlte Instanz existiert nicht mehr, ℹ️ keine TessieVehicle-Instanz gefunden. Umsetzung der verbundweiten Formular-Konvention "Verbund-Verbindungen im Formular sichtbar machen" (SUITE.md, 21.09.2026).

## [2.33.2] - 2026-09-16
### Geaendert
- "Lizenztext ansehen"-Schaltflaeche verlinkt jetzt auf die LICENSE-Datei im `main`-Branch statt im internen `ems-integration`-Branch. Seit der main-Promotion vom heutigen Tag steht dort ohnehin dieselbe, aktuelle PolyForm-Lizenz - der Link zeigt jetzt konsequent auf den fuer Nutzer relevanten Stable-Branch statt auf einen Entwicklungs-Branch.

## [2.33.1] - 2026-09-16
### Behoben
- `presSwitch()` gab die Parameter `CAPTION_ON`/`CAPTION_OFF` an `VARIABLE_PRESENTATION_SWITCH` weiter - diese existieren dort nicht (offizielle SDK-Doku: nur Icon-/Glow-Parameter). IP-Symcon hat das bisher stillschweigend ignoriert; eine von einem Symcon-Entwickler angekündigte, in Kürze aktive strengere Validierung würde das künftig hart abbrechen lassen (derselbe Fund betraf HeishaMon). Eigene Ein-/Aus-Beschriftungen waren mit dieser Presentation ohnehin nie darstellbar - die Parameter entfernt, betroffene Aufrufstellen (Verriegelung, Standort-Erkennung u. a.) angepasst, kein sichtbarer Verhaltensunterschied.

## [2.33.0] - 2026-09-14
### Hinzugefuegt
- "🧡 Über dieses Modul"-Panel (Lizenz/Spenden, SUITE.md Formular-Konvention Punkt 5) in allen drei Modulen ergaenzt - bewusst NICHT dismissible, Wortlaut verbundweit identisch ("Variante A"). LICENSE_URL zeigt auf ems-integration (main traegt noch die alte MIT-Lizenz, vor jedem beta->main-Wechsel nachziehen).
- Symcon-Forum-Hinweis auf das aktuelle Muster umgestellt (eigenes dismissibles ExpansionPanel "💬 Feedback im Symcon-Forum" statt RowLayout mit Store-Bewertungs-Framing) und bei TessieVehicleTile/TessieConfigurator neu ergaenzt (fehlte dort komplett). Bei TessieVehicle in AckForumHint() umbenannt (vorher DismissReviewHint()), bei TessieConfigurator wegen geteiltem Prefix "TESSIE" zu AckConfiguratorForumHint().
### Geaendert
- Beide neuen Panel-Typen an die bereits bestehende Geschwister-Instanz-Synchronisierung (PropagateDismiss()) angeschlossen.

## [2.32.0] - 2026-09-14
### Hinzugefuegt
- "Ausblenden über mehrere Instanzen desselben Moduls teilen" (SUITE.md, 14.09.2026, Referenz MeterHub 0.29.1-beta.1): Wer mehrere Fahrzeuge hat (mehrere TessieVehicle-/TessieVehicleTile-Instanzen), muss "Wozu dieses Modul?"/"Was ist neu?"/den Forum-Hinweis nur noch an einer Instanz bestaetigen - alle Geschwister-Instanzen desselben Modultyps uebernehmen den Stand automatisch (PropagateDismiss()/AdoptDismissState()), auch spaeter neu angelegte (AdoptDismissFromSibling() beim ersten Uebernehmen). Ping-Pong strukturell ausgeschlossen (Uebernahme- und Propagier-Schritt sind getrennte Funktionen, kein Prozessmerker noetig), Cross-Instanz-Aufrufe in try/catch statt @-Unterdrueckung, damit eine defekte Geschwister-Instanz die Bestaetigung der aufrufenden Instanz nicht mitreisst.
- Betrifft alle drei Module; bei TessieVehicle/TessieConfigurator (geteilter Prefix "TESSIE") mussten die neuen oeffentlichen Methoden bei TessieConfigurator umbenannt werden (AdoptConfiguratorDismissState()/GetConfiguratorDismissState() statt AdoptDismissState()/GetDismissState()) - selbes Namensraum-Risiko wie bei AckPurposeIntro() vorhin, diesmal von vornherein vermieden.

## [2.31.1] - 2026-09-14
### Hinzugefuegt
- "Wozu dieses Modul?"-Panel jetzt auch in TessieConfigurator (auf Rueckfrage bei EMS: Configurator ist fuer neue Nutzer der allererste Bildschirm ueberhaupt, ein bewusster Ausschluss war es nicht).
### Behoben
- Eigener Fehler beim Einbau: TessieConfigurator und TessieVehicle teilen sich den Prefix "TESSIE" (module.json), eine zweite Methode AckPurposeIntro() unter demselben Prefix haette beim Kernel-Laden "Cannot redeclare function TESSIE_AckPurposeIntro" verursacht - noch vor dem Push selbst gefunden und auf AckConfiguratorPurposeIntro() umbenannt. Analog zur bereits bekannten ModbusTcpClient-Klassenkollision (ems-integration-Branch-Konvention): globale Namen brauchen bei geteiltem Prefix Eindeutigkeit, nicht nur pro Datei.

## [2.31.0] - 2026-09-14
### Hinzugefuegt
- "Wozu dieses Modul?"-Panel ganz oben im Formular (TessieVehicle + TessieVehicleTile), noch vor dem "Was ist neu"-Banner - Verbund-Konvention SUITE.md Formular-Punkt 0, Referenzimplementierung MeterHub. Standardmaessig aufgeklappt, einmalig dismissible (bool-Attribut PurposeIntroGone, kein Versionsbezug wie beim News-Banner). Erklaert in 2-3 Saetzen WOFUER/WARUM statt WIE, mit Verweis auf die jeweils anderen Tessie-Instanzen (TessieConfigurator/TessieVehicleTile bzw. TessieVehicle/TessieConfigurator).

## [2.30.1] - 2026-09-14
### Behoben
- Store-Review Punkt 9 (Zweitpruefung, InverterHub-Anstoss zur Store-Offensive): `buildFormRows()` (Datenpunkt-Liste) wrappte bereits fertig lokalisierte Anzeigenamen (`getDefaultVisibleVars()`-Defaults, Registry-Namen aus `makeRegistryEntry()` - beide schon deutsch) nochmal in `Translate()`. Auf Dietmars deutschem Server ein folgenloser No-op (`Translate()` gibt unbekannte Strings unveraendert zurueck), auf einem nicht-deutschen Symcon-Server haette das bereits uebersetzte deutsche Woerter unuebersetzt angezeigt - genau das Gegenteil des Sinns von `Translate()`/`locale.json`. Der vorherige Store-Review-Durchgang (2.30.0) hatte Punkt 9 als "durchgaengig englisch" abgehakt, genau dieser Fall wurde uebersehen. `Translate()` gilt jetzt nur noch fuer den echten Fallback (roher Ident, wenn weder Default noch Registry noch Property einen Namen kennen).
### Geprueft (Store-Review-Checkliste, keine Aenderung noetig)
- 9f (kein Steuerhoheit-Konflikt zwischen Modulen - Tessie ist alleiniger Eigentuemer der Fahrzeugdaten), 9g (keine eigenen AC_GetLoggedValues/AC_GetAggregatedValues-Aufrufe).

## [2.30.0] - 2026-09-13
### Behoben
- Store-Review-Checkliste Punkt 9c: `ReadPropertyXXX()`/`ReadAttributeXXX()` wurden an rund 20 Stellen in allen drei Modulen ungecastet an typisierte Funktionen (`trim()`, `json_decode()`, `ColorHex()`, `FontStack()` u.a.) oder typisierte Rückgabewerte (`ResolveSource(): int`, `FontScaleValue(): float`) weitergereicht. Waehrend eines Kernel-Reloads (z.B. laufendes Modul-Update auf einer anderen Instanz) liefern diese SDK-Aufrufe `false` statt des erwarteten Typs - mit `declare(strict_types=1)` wuerde daraus ein TypeError, der die ganze Aufrufkette abreisst. Durchgaengig per `(string)`/`(int)`/`(float)`-Cast abgesichert. TessieVehicleTile::MessageSink() zusaetzlich mit `IPS_GetKernelRunlevel() === KR_READY`-Wächter und try/catch versehen.
### Geprueft (Store-Review-Checkliste, keine Aenderung noetig)
- Punkt 1 (keine Selbstpersistenz in Formular-Buttons), 2 (vendor "Tessie Technology LLC" gegen die offiziellen Tessie-AGB verifiziert), 3 (loadValuesFromConfiguration korrekt nur bei der einen Liste mit berechneten Spalten), 4 (InstanceLocation/SelectCategory-Muster bereits korrekt), 5 (keine Legacy-Variablenprofile), 6 (keine IPS/Symcon-Modulnamen), 8 (library.json nur erlaubte Felder), 9 (Translate()-Quellstrings durchgaengig englisch), 9b (deutsches Datumsformat/echte Umlaute bereits konform), 9d (keine geparkten Instanzen mit Fehlerstatus statt IS_INACTIVE), 10 (kein `$_IPS['TARGET']` in Formular-Buttons), 11a (ColorValue/ColorActive bereits gefixt), 12 (Neuinstallations-Simulation, keine eigenen IDs/Namen mehr auffindbar außer im historischen Changelog), 13 (sichtbare Rueckmeldung bei jeder Aktion bereits vollstaendig umgesetzt).

## [2.29.2] - 2026-09-04
### Dokumentiert
- Semantik von `stat_tel_DoorState` (Datenpunkt „Tür-/Klappenstatus") geklärt und dokumentiert: kommagetrennte Liste der **aktuell offenen** Türen/Klappen, leerer Wert = alles geschlossen. Bislang nirgends festgehalten, obwohl der Wert seit der generischen Telemetrie-Discovery existiert. Live gegen ein echtes Fahrzeug verifiziert (Frunk geöffnet/Heckklappe umgeschaltet/Heckklappe zurückgeschaltet, jeweils mit dem erwarteten An-/Verschwinden des Eintrags). Reine Dokumentations-Ergänzung (README, Code-Kommentar) - keine Funktionsänderung, insbesondere kein automatisches Schließen auf Basis dieses Werts.

## [2.29.1] - 2026-08-31
### Behoben
- ensureLinkTree()/cleanupLinksUnder() riefen die nicht existierende Funktion IPS_GetIdent() auf (korrekt: IPS_GetObject($id)['ObjectIdent'], wie im Rest der Datei bereits verwendet) - dadurch schlug die Bereinigung veralteter Purpose-Kategorien und einzelner Links unter "Linkstruktur automatisch bereinigen" bei jedem Übernehmen fehl (per try/catch abgefangen, nur als Warnung geloggt, kein Absturz - aber die Bereinigung lief seit Einführung des Features nie erfolgreich durch). Live im Systemlog von OCPPHub entdeckt.

## [2.29.0] - 2026-08-31
### Hinzugefuegt
- Neuer Button "Fahrzeug jetzt aufwecken" (WakeUp()) - ruft gezielt die Tessie-API "/wake" auf, denselben Endpunkt, den die interne ensureAwake() bereits vor echten Befehlen nutzt. Anlass: Live-Diagnose eines OCPP-Ladeproblems (OCPPHub) zeigte, dass die Telemetrie eines Fahrzeugs ueber 2 Stunden eingeschlafen war (WebSocket-Verbindung selbst gesund, aber keine neuen Daten) - Dietmar wollte das nicht jedes Mal manuell ueber die Tesla-App erledigen muessen. Liefert einen Ergebnistext (bereits wach / aufgeweckt / Zwischenstand), Verbund-Konvention "Sichtbare Rueckmeldung bei jeder Aktion".

## [2.28.0] - 2026-08-20
### Hinzugefuegt
- GetVehicleState()-Vertrag auf 1.4 erweitert (EMS-Anfrage): `distanceToHomeKm` (Entfernung aktuelle Position -> Zuhause, generisch aus HomeLocation-Property/Systemstandort-Fallback), `headingHome` (ob das AKTUELLE Navigationsziel den Heimkoordinaten entspricht, 500m Toleranz - nicht ob ueberhaupt navigiert wird) und `expectedHomeArrivalSocPercent` (Teslas Ankunfts-SoC-Prognose, NUR uebernommen wenn headingHome=true). Anlass: EMS hatte faelschlich ein Fremdziel (Fahrt nach Philippsburg) als Heimfahrt interpretiert, weil die bisherige Datenlage das nicht unterscheiden konnte. Grundlage fuer eine EMS-Preis-Reserve bei erwarteter Heimkehr; die "ist eine Rueckfahrt noch plausibel"-Reichweitenschwelle bleibt bewusst EMS-seitige Geschaeftsregel, nicht Teil dieses Vertrags. Gegen die Live-Instanz #19532 waehrend der echten Philippsburg-Fahrt verifiziert (distanceToHomeKm 105.1, headingHome korrekt false).
- Neuer Button "Übernehmen erzwingen (ohne Formularänderung)" in TessieVehicle (Anregung EMS) - ruft IPS_ApplyChanges() direkt auf, praktisch zum Pruefen nach einem manuellen Modul-Update.
### Behoben
- "Telemetrie: Namen aktualisieren"-Button gab im offenen Formular keine Rueckmeldung (Verbund-Konvention "Sichtbare Rueckmeldung bei jeder Aktion", SUITE.md 20.08.2026) - liefert jetzt einen Ergebnistext (Anzahl umbenannter Variablen).

## [2.27.0] - 2026-08-20
### Geaendert
- TessieConfigurator: Fahrzeuge-Panel auf die Verbund-Konvention "Einheitliche Verbund-Status-Kopfzeile" (SUITE.md, 20.08.2026) umgestellt - Button "Fahrzeuge jetzt suchen" plus EINE Kopfzeile `<Icon> N Fahrzeug(e) gefunden (zuletzt HH:MM:SS Uhr)` statt stillschweigender Auto-Aktualisierung ohne sichtbaren Zeitpunkt. Referenzimplementierung: EMS' getDiscoverySummaryLine().

## [2.26.0] - 2026-08-04
### Behoben
- Presentation-OPTIONS fuer alle Aufklapp-Datenpunkte (Klimahaltung, Sitzheizung Fahrer/Beifahrer, Innenraum-Ueberhitzeschutz-Temperaturlimit) nutzten die ungueltigen Farb-Schluessel "ColorActive"/"ColorValue" statt "Color". Web-Konsole toleriert das stillschweigend, die Mobile-App stuerzt beim Oeffnen der betroffenen Variable mit "Invalid Configuration" ab (verbundweiter Fund via HeishaMon/Forum-Rueckmeldung, SUITE.md-Stolperstein 9). Kein zusaetzlicher Migrationsschritt noetig: MaintainVariable() (bereits bei jedem Uebernehmen aktiv) schreibt die Presentation korrekt neu, empirisch am Live-System gegengeprueft.

## [2.25.0] - 2026-07-29
### Behoben
- `charging` in GetVehicleState() wurde aus der Aktionsvariable ACT_START_CHARGING ('act_charging') abgeleitet - die aber NUR bei einem über IP-Symcon ausgelösten Ladebefehl aktualisiert wird, nie aus der Telemetrie. Wurde ein Ladevorgang anders gestartet (Tesla-App, geplantes Laden, direkt am Fahrzeug), blieb `charging` faelschlich `false`, obwohl `connected` (aus Telemetrie) korrekt `true` zeigte. Von Dashboard live entdeckt: Wallbox-Fahrzeug-Zuordnung schlug fehl, obwohl das Fahrzeug nachweislich lud. Jetzt aus stat_tel_DetailedChargeState (Telemetrie) abgeleitet, wie schon `connected`.
- `chargingID` (in 2.24.0 eingefuehrt) zeigte aus demselben Grund auf die falsche Variable (ACT_START_CHARGING statt stat_tel_DetailedChargeState) - deren VariableChanged-Zeitstempel haette bei extern gestarteten Ladevorgaengen ebenfalls nicht gefeuert und Dashboards Zeitkorrelation weiterhin gerissen. Korrigiert auf stat_tel_DetailedChargeState.
- locale.json: fehlende Übersetzungen für DetailedChargeState nachgetragen (Unknown/NoPower/Starting/Charging/Complete/Stopped, gegen die offizielle Tesla-Fleet-Telemetry-Proto-Definition verifiziert) - vorher griff für "Charging" der generische CamelCase-Fallback ("Detailed Charge State Charging" statt "Ladestatus: lädt"). Der bisherige Eintrag "DetailedChargeStateConnected" existiert in der echten Tesla-Enum nicht (nie ein "Connected"-Wert, nur "Disconnected") und wurde entfernt.

## [2.24.0] - 2026-07-29
### Hinzugefuegt
- GetVehicleState()-Vertrag auf 1.3 erweitert: `chargingID` liefert die Variablen-ID des Ladezustands (echte, dauerhaft geloggte IPS-Variable mit eigenem VariableChanged-Ereignis) statt nur den Momentanwert `charging` - auf Anfrage von NRGDashboardTile::AssignVehicles(), das Wallbox und Fahrzeug ueber die Aenderungs-Zeitstempel zweier Variablen korreliert und dafuer eine echte Variable statt eines Ad-hoc-Getter-Rueckgabewerts braucht.

## [2.23.0] - 2026-07-27
### Hinzugefuegt
- Sichtbarer Instanzstatus fuer Betriebsprobleme ohne Log-/Debug-Zugriff: Status 201 "API-Fehler" (Zugangsschluessel ungueltig oder Tessie-API wiederholt nicht erreichbar, erst nach zwei aufeinanderfolgenden Fehlschlaegen gesetzt, um einzelne Aussetzer nicht faelschlich zu melden) und Status 203 "Telemetrie seit ueber 15 Minuten nicht aktualisiert" (Warnung, kein harter Fehler). Beide werden automatisch wieder auf 102 (Aktiv) zurueckgesetzt, sobald sich die Lage normalisiert.
- GetVehicleState()-Vertrag auf 1.2 erweitert: `energyRemainingKwh` (direkt aus Telemetrie) und `batteryCapacityKwh` (aus Restenergie/SoC hochgerechnet, da Tesla die Kapazitaet ueber keine verfuegbare API direkt liefert) - Grundlage fuer eine EMS-Ladeplanung nach tatsaechlichem Energiebedarf statt festem SoC%.

## [2.22.0] - 2026-07-24
### Hinzugefuegt
- Einheitliche Formular-Optik nach Verbund-Konvention (Referenz InverterHub) in allen drei Modulen: dismissibles "Neu in Version X.Y.Z"-Panel (pro Version, Attribut SeenNews) ganz oben, Modulversion im Titel des Dokumentation-&-Hilfe-Panels (aus library.json gelesen, nie von Hand zu pflegen), Forum-/Feedback-Hinweis nach den Haupteinstellungen (weiterhin nur in TessieVehicle, um doppelte Nachfragen zu vermeiden).
- Kuratierte "Neu in Version 2.22.0"-Liste in TessieVehicle und TessieVehicleTile: Kachel-Verwaltung von Automationen/Standorten/Buttons, UND-Bedingungen, Standort-Icons, Profilwerte-Dropdown, Telemetrie-Fixes (Ladekabeltyp etc.), Camp-Modus-Bezeichnung, deutsche Oberflaeche.

## [2.21.0] - 2026-07-23
### Geaendert (Lizenzwechsel)
- Lizenz von MIT auf **PolyForm Noncommercial License 1.0.0** umgestellt (verbundweite Festlegung im NRG-Stack). Private und nicht-kommerzielle Nutzung bleibt frei; gewerbliche Nutzung erfordert eine gesonderte Lizenz (Kontakt DG65); Spenden sind willkommen. LICENSE enthaelt den wortgetreuen Originaltext. Aeltere, unter MIT veroeffentlichte Versionen bleiben fuer den jeweiligen Stand MIT-lizenziert; die neue Lizenz gilt ab dieser Fassung nach vorn. Betrifft alle drei Module (TessieVehicle, TessieVehicleTile, TessieConfigurator). Code, Idents und Vertraege unveraendert.

## [2.21.0] - 2026-07-23
### Geaendert (Sicherheit, NRG-Stack-Konvention Zugangsdaten)
- Der Tessie-Zugangsschluessel liegt jetzt in einem Attribut (Modul-Hoheit) statt einer Property (Nutzer-/Formular-Hoheit, landet u. a. in Konfigurations-Exports/Backups im Klartext). Betroffen: TessieConfigurator (Formularfeld 'Token') und jede TessieVehicle-Instanz (Property 'ApiToken', vom Konfigurator programmatisch gesetzt). Bestehende Installationen werden beim naechsten Uebernehmen automatisch migriert (Property wird gelesen, ins Attribut uebernommen, Property geleert) - kein manueller Schritt noetig, kein Verlust des gespeicherten Schluessels.
- Formularfeld 'Token' im Konfigurator ist jetzt ein PasswordTextBox (maskierte Eingabe) statt Freitextfeld und zeigt den gespeicherten Wert aus Sicherheitsgruenden nie an; leer lassen behaelt den bestehenden Schluessel, eine neue Eingabe ersetzt ihn.
### Behoben
- Bei der Migration wurde zunaechst ein Fehler eingebaut und im Testharnisch gefunden, bevor er auslieferte: ein bereits gespeicherter Schluessel im Attribut haette eine neue Eingabe im Formular verdeckt (Token-Wechsel waere stillschweigend fehlgeschlagen). Korrigiert - eine nicht-leere Formulareingabe hat jetzt immer Vorrang vor einem Bestandswert.

## [2.20.1] - 2026-07-23
### Geaendert
- Dachmarke des Modul-Verbunds heisst jetzt "NRG-Stack" (zuvor "DG65 Energie-Suite"); README- und CLAUDE.md-Formulierung angepasst. Reine Anzeige-/Doku-Aenderung - Idents, Vertraege und Klassennamen bleiben unveraendert.

## [2.20.0] - 2026-07-23
### Hinzugefuegt
- TESSIE_GetVehicleState liefert additiv das Feld contractVersion (Major.Minor, aktuell "1.1") - Teil der DG65-Suite-Versionierungskonvention (SUITE.md im EMS-Repo). Konsumenten pruefen die Major-Version; additive Erweiterungen erhoehen die Minor, ein Bruch die Major. Fehlt das Feld, gilt "1.0".
- README: Hinweis, dass das Modul Teil der DG65 Energie-Suite ist, mit Verweis auf das Suite-Manifest (zusammen getestete Modulstaende). Das Modul bleibt eigenstaendig voll nutzbar.

## [2.19.1] - 2026-07-23
### Behoben
- Telemetrie-Werte, die selten geliefert werden (z. B. Ladekabeltyp, Schnelllader-Typ), verschwanden rund 15 Minuten nach dem Anstecken wieder. Ursache: Tesla sendet solche Felder turnusmaessig weiter und meldet "gerade kein Messwert" als {"invalid":true}; das Modul hat daraus einen leeren Wert gemacht und den zuletzt bekannten Wert ueberschrieben. Invalide Telemetrie wird jetzt uebersprungen - der letzte bekannte Wert bleibt erhalten, und es wird auch keine leere Variable mehr neu angelegt.

## [2.19.0] - 2026-07-23
### Hinzugefuegt
- TESSIE_GetVehicleState() additiv erweitert (Verbund-Vertrag mit dem EMS): neue Felder charging, chargeLimit, chargeAmpsRequest, chargeAmpsMax, atHome (nur bei aktiver Standort-Erkennung), scheduledChargingActive und scheduledDeparture. scheduledChargingActive zeigt an, ob das Fahrzeug SELBST ein geplantes Laden/eine geplante Abfahrt aktiv hat (zweiter Regler neben einer EMS-Wallboxsteuerung) - abgeleitet aus dem Telemetrie-Datenpunkt "Geplantes Laden: Modus" (Tesla Off/StartAt/DepartBy; am Live-Fahrzeug als vorhanden verifiziert). Ziel-SoC und Abfahrtszeit bleiben bewusst Nutzereingabe im steuernden Modul - Tessie liefert nur den verlaesslichen Ist-Zustand. Alle Zusatzfelder sind null, wenn der Datenpunkt nicht aktiviert/empfangen ist. Rein lesend, keine Verhaltensaenderung.
- locale.json: Uebersetzungen fuer die aktiven Modi "Geplantes Laden: Startzeit" (StartAt) und "Geplantes Laden: nach Abfahrtszeit" (DepartBy).

## [2.18.1] - 2026-07-22
### Geaendert (Nachtrag zur Sprachregel)
- "Token" heisst in der Oberflaeche jetzt "Zugangsschluessel"; wo Tessie den englischen Begriff selbst verwendet, steht er als Suchhilfe in Klammern dahinter ("bei Tessie 'Access Token'"). Der Eigenschaftsname Token bleibt unveraendert - bestehende Konfigurationen behalten ihren eingetragenen Schluessel.
- Umstaendlichen Hilfetext der Kachel neu formuliert (statt Wort-fuer-Wort-Ersetzung), CLAUDE.md um die Fachbegriffs-Ausnahmeliste (SoC, Supercharger, API, REST, WebSocket, IP-Symcon-Begriffe, Produktnamen) und die drei Praxisfallen der Umstellung ergaenzt.

## [2.18.0] - 2026-07-22
### Geaendert (Sprachregel des Modul-Verbunds: alles Nutzersichtbare auf Deutsch)
- Variablen- und Anzeigenamen eingedeutscht: "Sentry Mode" -> "Waechtermodus", "Max Defrost" -> "Max. Entfrosten", "Bio Defense Mode" -> "Biowaffen-Schutzmodus" (Bezeichnungen der deutschen Tesla-Bedienungsanleitung). Bestehende Installationen werden automatisch umbenannt, sofern der alte Standardname unveraendert war - selbst vergebene Namen bleiben erhalten. Die Idents (act_sentry, act_defrost, act_bio_defense) bleiben unveraendert, bestehende Verknuepfungen, Archivdaten und Automationen also ebenfalls.
- Anglizismen in Formularen, Kachel und README ersetzt: "Button" -> "Schaltflaeche", "Drag & Drop" -> "Ziehen und Ablegen".
- CLAUDE.md dokumentiert die Sprachregel samt Ausnahmen (Idents/Code-Bezeichner/API-Feldnamen/Markennamen bleiben englisch; Translate() erwartet weiterhin englische Quellstrings).

## [2.17.0] - 2026-07-15
### Hinzugefuegt
- Neue oeffentliche Funktion `TESSIE_GetVehicleState($id)`: liefert Name, VIN, Ladestand-Variablen-ID/-Wert und einen "angesteckt"-Zustand als JSON - fuer die automatische Fahrzeugzuordnung in fremden Modulen (z. B. eine Wallbox-/Stromfluss-Kachel), ohne dass Nutzer Variablen-IDs manuell eintragen muessen. "Angesteckt" wird primaer aus dem Datenpunkt "Ladestatus (Detail)" ermittelt (alle Zustaende ausser "getrennt"), ersatzweise aus dem Ladestatus. Rein additiv/lesend, aendert nichts am bestehenden Verhalten.

## [2.16.1] - 2026-07-14 (Metadaten)
### Geaendert
- Autor in library.json/LICENSE/README auf "DG65" umgestellt (statt Klarname).

## [2.16.1] - 2026-07-13
### Behoben
- Klimahaltung: Bezeichnung fuer Wert 3 von "Camping" auf "Camp-Modus" korrigiert (Name aus dem Fahrzeugmenue). Der Wert selbst war bereits korrekt (Kommando set_climate_keeper_mode nutzt mode=3 fuer Camp Mode); nur die Anzeige-Beschriftung war irrefuehrend. Hintergrund: die Fahrzeug-Telemetrie meldet diesen Zustand als "ClimateKeeperModeStateParty" zurueck (laut Tesla Fleet-Telemetry-Protokoll seit dessen Einfuehrung), waehrend das Schreib-Kommando weiterhin "Camp Mode" heisst - syncFromTelemetry() erkennt beide Begriffe und mappt sie auf denselben Wert.

## [2.16.0] - 2026-07-04
### Hinzugefuegt
- Automationen-Editor der Kachel: Der Vergleichswert im "Wenn"-Bereich wird jetzt als Dropdown mit Klartext angeboten, sobald der gewaehlte Datenpunkt bekannte Profil-/Presentation-Werte hat (Sitzheizung Fahrer/Beifahrer, Klimahaltung, Innenraum-Ueberhitzeschutz-Limit) - analog zum bereits vorhandenen Dropdown fuer "Wert setzen" auf der Ziel-Seite (nach dem in StromGedachtWidget bewaehrten Muster). Zwei Verbesserungen dabei: Profilwerte werden sofort abgefragt, sobald eine Bedingungszeile aufgebaut wird (auch bei der automatischen Vorauswahl, nicht erst beim manuellen Wechsel); und wenn Profilwerte eintreffen waehrend die Bedingung noch auf "wird EIN/AUS" steht, springt sie automatisch auf "= (gleich)", da EIN/AUS bei einem mehrwertigen Datenpunkt keinen Sinn ergibt. Im klassischen Instanzformular (dort technisch nicht als Dropdown moeglich) listet ein Hilfetext die bekannten Werte zum Nachschlagen.

## [2.15.0] - 2026-07-03
### Behoben
- "Aktueller Standort" blieb nach Anlegen/Aendern eines Standorts (z. B. ueber die Kachel) bis zur naechsten GPS-Telemetriemeldung auf dem alten Wert stehen (z. B. weiterhin "Unterwegs" trotz neu eingerichtetem, zutreffendem Standort). ApplyChanges wertet die Standort-Erkennung jetzt sofort mit der zuletzt bekannten Position neu aus.
### Hinzugefuegt
- Optionales Icon/Emoji je weiterem Standort (Feld 'Icon' in der Standortliste bzw. Icon-Eingabe mit Vorschlaegen im Kachel-Editor) statt des festen Pin-Symbols - erscheint in der Standortliste und in der "Aktueller Standort"-Anzeige der Kachel. Zuhause bleibt bei 🏠.

## [2.14.0] - 2026-07-02
### Hinzugefuegt
- Buttons vollstaendig in der Kachel verwaltbar: Stift-Symbol neben "Buttons" schaltet in eine Verwaltungsansicht (Funktion/Beschriftung aendern via Editor-Overlay, Reihenfolge per Auf/Ab-Pfeile, Loeschen mit Rueckfrage, "+ Neuer Button"). Schreibt direkt die eigene Buttons-Eigenschaft der Kachel-Instanz, keine Quellen-Instanz noetig. Neue Public-API: TESSIE TILE-eigene Methoden GetButtonCatalog/SetButtonConfig/DeleteButtonConfig/MoveButtonConfig.
- Automationen: mehrere Bedingungen pro Regel, mit UND verknuepft (z. B. "Wenn Zu Hause wird EIN UND Ladestand < 30 % -> Ladeport oeffnen"). Neues Speicherformat 'Conditions' (Liste von {Source,Op,Compare}), Regel feuert erst wenn ALLE Bedingungen gleichzeitig erfuellt sind (weiterhin flankengesteuert; Durchfahrt/aendert-sich-Bedingungen bleiben momentan). Bestehende Regeln im alten flachen Format funktionieren unveraendert weiter. Der Kachel-Regeleditor erlaubt beliebig viele UND-Bedingungen ("+ Bedingung"); die klassische Formular-Liste bleibt auf eine Bedingung beschraenkt und zeigt bei Mehrfachregeln nur die erste (siehe Doku-Hinweis im Formular).

## [2.13.0] - 2026-07-01
### Hinzugefuegt
- Bedien-Buttons der Kachel sind jetzt frei konfigurierbar: neue Liste "Buttons" waehlt Anzahl, Reihenfolge (Drag & Drop) und Funktion aus einem Katalog von 19 Aktionen (Verriegeln, Klima, Laden, Sentry Mode, Valet-Modus, Max Defrost, Lenkradheizung, Innenraum-Ueberhitzeschutz, Bio Defense Mode, HomeLink, vorderer/hinterer Kofferraum, Lichthupe, Hupe, Ladeport oeffnen/schliessen, Fenster lueften/schliessen) mit optionaler eigener Beschriftung je Button. Bestehende Kacheln zeigen nach dem Update unveraendert die bisherigen drei Buttons (Verriegeln/Klima/Laden). Ein Button erscheint nur, wenn der zugehoerige Datenpunkt in der TessieVehicle-Quelle aktiviert ist.
### Geaendert
- Die Kachel beobachtet (VM_UPDATE) jetzt nur noch die tatsaechlich konfigurierten Button-Variablen statt eines festen Satzes.

## [2.12.0] - 2026-06-30
### Hinzugefuegt
- Standort-Verwaltung in der Kachel: Neuer Bereich "Standorte" unter den Automationen - Standort-Erkennung per Schalter aktivieren, Standorte anlegen/bearbeiten/loeschen (Name, Koordinaten, Umkreis). Die aktuelle Fahrzeugposition laesst sich per Knopf als Standort uebernehmen. Zuhause ist bearbeitbar (leer = Systemstandort); die Kartenauswahl bleibt im Instanzformular. Neue Public-API: TESSIE_GetGeofenceConfig, TESSIE_SetGeofenceEnabled, TESSIE_SetHomeGeofence, TESSIE_SetGeofence, TESSIE_DeleteGeofence.

## [2.11.1] - 2026-06-29
### Geaendert
- Das separate Panel "Standort-Erkennung (Geofence)" entfaellt: Die Standort-Definition (Aktivierung, Zuhause, weitere Standorte mit Umkreis) ist jetzt als Abschnitt "Standorte (Geofence)" direkt im Panel "Automationen (Wenn -> Dann)" integriert - alles Standortbezogene an einem Ort. Eigenschaften unveraendert, keine Neukonfiguration noetig.

## [2.11.0] - 2026-06-28
### Geaendert
- Standort-Aktionen in die Automationen integriert (Doppelung entfernt): Die separate Liste "Standort-Aktionen" entfaellt. Standort-Ereignisse laufen jetzt ueber die Wenn->Dann-Regeln - "wird EIN" auf einer Standort-Variable = Einfahrt, "wird AUS" = Ausfahrt, neue Bedingung "Durchfahrt (Standort)" = Ein- und Ausfahrt binnen 15 Minuten. Die Standorte selbst (Name/Position/Umkreis) werden weiterhin in der Standort-Erkennung definiert. Bestehende GeoActions-Regeln muessen einmalig als Automation neu angelegt werden.
### Korrigiert
- Kachel-Editor: Beim erneuten Oeffnen einer Regel wurde die Zielvariable nur als #ID angezeigt, wenn sie nicht unter den ersten 200 Listeneintraegen war. Jetzt wird der Name/Pfad aus der Gesamtliste nachgeschlagen; #ID erscheint nur noch bei tatsaechlich unbekannten Variablen.

## [2.10.2] - 2026-06-27
### Geaendert
- Feedback-Hinweis verlinkt jetzt direkt auf den Modulvorstellungs-Thread in der Symcon-Community statt auf die Kategorie.

## [2.10.1] - 2026-06-26
### Hinzugefuegt
- Einmaliger Feedback-Hinweis am Ende des TessieVehicle-Formulars (Bewertung im Module Store / Rueckmeldung in der Symcon-Community, mit Link). Ueber den Button "Nicht mehr anzeigen" verschwindet er dauerhaft (Attribut, kein Uebernehmen noetig).

## [2.10.0] - 2026-06-25
### Korrigiert
- Automationen/Standort-Aktionen: Die dynamischen Auswahllisten (Datenpunkt bzw. Standort) blieben im Formular leer. Ursache: Iteration per Referenz ueber ($element['columns'] ?? []) - der ??-Ausdruck liefert eine Kopie, die Optionen gingen verloren. Jetzt wird direkt ueber $element['columns'] iteriert.
### Hinzugefuegt
- Regel-Editor in der Kachel: Wenn->Dann-Regeln lassen sich komplett in der Kachel anlegen, bearbeiten und loeschen ('+ Neue Regel', Stift, Papierkorb mit Rueckfrage). Der Editor bietet alle Datenpunkte als Quelle, schaltbare Variablen (mit Aktion) als Ziel mit Suchfeld ueber Name/Pfad, und bei 'Wert setzen' die im Profil bzw. der Darstellung definierten Werte als Auswahlliste (TESSIE_GetDataActionEditor, TESSIE_GetTargetValueOptions, TESSIE_SetDataAction, TESSIE_DeleteDataAction).

## [2.9.0] - 2026-06-24
### Hinzugefuegt
- Automationen (Wenn -> Dann): generische Regeln ueber beliebige Datenpunkte des Fahrzeugs (Property DataActions). Bedingungen: wird EIN/AUS, =, !=, >, >=, <, <=, aendert sich; Aktionen: Einschalten/Ausschalten/Umschalten/Wert setzen auf eine beliebige Zielvariable (RequestAction bzw. SetValue). Flankengesteuert - eine Regel feuert beim Eintreten der Bedingung, nicht bei jeder Datenmeldung; nach Uebernehmen wird der Ausgangszustand ohne Ausloesen neu eingelesen (Attribut RuleState). Datenpunkt-Auswahl dynamisch aus der Datenpunktliste + Geofence-Variablen.
- Kachel: neuer Bereich "Automationen" - listet die Wenn->Dann-Regeln der Quelle mit menschenlesbarem Text und schaltet sie per Toggle aktiv/inaktiv (TESSIE_GetDataActions/TESSIE_SetDataActionActive). Abschaltbar ueber die neue Option "Automationen anzeigen".
### Geaendert
- Standort-Aktionen nutzen intern denselben Aktions-Executor wie die neuen Automationen (applyActionToVariable).

## [2.8.0] - 2026-06-23
### Hinzugefuegt
- Standort-Aktionen: Regelliste in der Standort-Erkennung (Property GeoActions) - beim Ein-, Aus- oder Durchfahren eines Standorts wird eine beliebige Zielvariable geschaltet (Einschalten/Ausschalten/Umschalten/Wert setzen). Durchfahrt = Einfahrt mit Ausfahrt binnen 15 Minuten. Ausfuehrung per RequestAction (Variablen mit Aktion) bzw. SetValue; ausgeloest nur beim Zonenwechsel, die erste Positionsmeldung initialisiert nur den Zustand. Die Standort-Auswahl der Liste wird dynamisch aus den konfigurierten Geofences befuellt.
- Kachel: zeigt den aktuellen Standort (Variable stat_location_name der Quelle) als Pin-Pill in der Statuszeile.

## [2.7.0] - 2026-06-22
### Hinzugefuegt
- In-Modul-Dokumentation: Aufklappbares Panel "Dokumentation & Hilfe" als erstes Formularelement in allen drei Instanzen (TessieVehicle, TessieVehicleTile, TessieConfigurator) - erklaert Funktionsweise, Datenpunkte-Liste, Standort-Erkennung, Linkstruktur, Kachel-Optionen und Token-Erstellung, inklusive erklaerender Grafiken (Datenfluss Tessie-Cloud, Geofence-Prinzip).

## [2.6.1] - 2026-06-21
### Korrigiert (Review-Anpassung)
- Translate() wird jetzt korrekt mit englischen Quellbegriffen aufgerufen ("On the road", "Away") und die deutschen Uebersetzungen ("Unterwegs", "Abwesend") stehen in der locale.json. Vorher wurden die deutschen Begriffe direkt als Quellstring uebergeben.

## [2.6.0] - 2026-06-20
### Hinzugefuegt
- Standort-Erkennung: Bleibt "Standort Zuhause" leer, wird automatisch der Systemstandort aus der Kern-Instanz "Location Control" uebernommen (dort ist das Zuhause bei der Symcon-Installation ohnehin gepflegt). Eine eigene Angabe im Modul hat weiterhin Vorrang.

## [2.5.0] - 2026-06-19
### Hinzugefuegt
- Standort-Erkennung mit mehreren Geofences: Zusaetzlich zum Zuhause-Standort koennen beliebige weitere Standorte (Name, Kartenposition, Radius) als Liste konfiguriert werden. Je Standort entsteht eine Boolean-Variable (stat_geo_*), dazu eine neue Textvariable "Aktueller Standort" (stat_location_name) mit dem Namen des naechsten passenden Standorts bzw. "Unterwegs". Bei ueberlappenden Zonen gewinnt der naechstgelegene Standort. Nicht mehr konfigurierte Geofence-Variablen werden ausgeblendet statt geloescht.
### Geaendert
- Panel "Zuhause-Erkennung" heisst jetzt "Standort-Erkennung (Geofence)"; die Variable "Zu Hause" (stat_at_home) bleibt unveraendert kompatibel.

## [2.4.0] - 2026-06-18
### Hinzugefuegt
- Zuhause-Erkennung (Geofence): Neue optionale Status-Variable "Zu Hause" (stat_at_home). Aus der GPS-Position (Telemetrie "Fahrzeugposition") und einem konfigurierbaren Standort + Radius wird per Haversine-Distanz automatisch true/false gesetzt. Konfiguration ueber neues aufklappbares Panel "Zuhause-Erkennung" (Aktivierung, Standort per Karte, Radius in Metern). Ersetzt externe Skript-/Ereignis-Loesungen (Bounding-Box). Variable bleibt bei Deaktivierung erhalten (nur ausgeblendet), Auswertung unabhaengig von der Auto-Discovery der Telemetrie.

## [2.3.5] - 2026-06-17
### Geaendert (Review-Anpassung)
- Kachel (TessieVehicleTile): Button "Stil zuruecksetzen" (ResetStyle) schreibt die Farben/Schrift-Eigenschaften nicht mehr direkt per IPS_SetProperty+IPS_ApplyChanges, sondern setzt sie nur in der offenen Konfiguration via UpdateFormField. Der Nutzer uebernimmt selbst (vom Symcon-Review empfohlenes Muster).

## [2.3.4] - 2026-06-16
### Geaendert (Review-Anpassung)
- Formular-Buttons (Reset Standardliste, Telemetrie alle/nur wichtige einblenden) schreiben nicht mehr direkt die Eigenschaft per IPS_SetProperty+IPS_ApplyChanges, sondern aktualisieren nur die offene Konfiguration via UpdateFormField. Der Nutzer bestaetigt selbst mit "Aenderungen uebernehmen" (vom Symcon-Review empfohlenes Muster). Gemeinsamer Helfer buildFormRows() fuer die Anzeigespalten.

## [2.3.3] - 2026-06-16
### Geaendert (Review-Anpassungen)
- Vendor in allen Modulen auf "Tessie Technology LLC" (Entwickler der genutzten API) gesetzt.
- Ablageort der Instanz: Die Eigenschaft InstanceLocation wurde entfernt (Eigenschaften liegen in der Hoheit des Nutzers; die Instanz wurde zuvor bei jedem Uebernehmen zurueckgeschoben). Das SelectCategory bleibt, wird in GetConfigurationForm mit dem aktuellen Parent gefuellt und verschiebt die Instanz nur einmalig per onChange (TESSIE_SetInstanceLocation). Wird die Instanz spaeter regulaer verschoben, zeigt das Feld beim naechsten Laden den tatsaechlichen Ort.
### Hinweis
- Der vom Reviewer genannte ensureVisibleVarsMerged-Punkt (Property-Schreiben in ApplyChanges) war bereits zuvor behoben: kein Property-Schreiben mehr, loadValuesFromConfiguration=false, zusaetzliche Werte werden bei GetConfigurationForm in die values der Liste eingetragen.

## [2.3.2] - 2026-06-16
### Geaendert
- Dokumentation aktualisiert: Installation jetzt ueber den Module Store (Suche "Tessie"); veralteten Beta-Branch-Hinweis entfernt; TessieVehicleTile als optionalen Schritt ergaenzt; Hinweis zum Kostenvorteil der Tessie-API gegenueber der nutzungspflichtigen Tesla Fleet API.

## [2.3.1] - 2026-06-16
### Geaendert
- Kachel (TessieVehicleTile): Fahrzeugname nicht mehr doppelt - der Name in der Karte entfaellt (er steht bereits im Kachel-Titel); die Verriegelt-Pille rueckt in die Statuszeile. Neue Option "Kachelname automatisch vom Fahrzeug uebernehmen" (Standard an) benennt die Kachel-Instanz nach dem verbundenen Fahrzeug.

## [2.3.0] - 2026-06-16
### Hinzugefuegt
- Neues Modul **TessieVehicleTile**: eigenstaendige HTML-Kachel (eigene Instanz) fuer die Kacheln-Visualisierung, nach Vorbild des TibberGridRewardTile. Zeigt Akku-Ring/Ladestand, Reichweite, Temperaturen, Verriegelungs-/Klima-/Ladestatus, Lade-Details und Standort einer TessieVehicle-Instanz; optionale Bedien-Buttons (Verriegeln/Klima/Laden) werden an die Quelle weitergereicht. Quelle wird automatisch erkannt (oder per SelectInstance gewaehlt); Live-Updates via VM_UPDATE; Farben/Schrift konfigurierbar, sonst IPS-Theme.
### Geaendert
- Der in 2.2.0 direkt in TessieVehicle integrierte Kachel-Ansatz (GetVisualizationTile im Geraet) wurde wieder entfernt und durch das separate Tile-Modul ersetzt - so bleibt die Datenlogik der Geraete-Instanz unberuehrt.

## [2.2.0] - 2026-06-16
### Hinzugefuegt
- HTML-Visualisierungskachel (HTML-SDK) direkt in TessieVehicle: Akku-Ring mit Ladestand, Reichweite, Innen-/Aussentemperatur, Verriegelungs-/Klima-/Ladestatus, Lade-Details (Leistung, Ladestrom, Limit, Zeit bis voll), Standort mit Karten-Link sowie Bedien-Buttons (Verriegeln, Klima, Laden). Aktivierung per SetVisualizationType(1); Live-Updates per UpdateVisualizationValue bei Telemetrie/Aktion; Buttons via requestAction -> RequestAction. Layout in TessieVehicle/module.html.

## [2.1.7] - 2026-06-16
### Geaendert
- Dokumentation ueberarbeitet: README mit Markenhinweis (kein Bezug zu Tesla/Tessie), Haftungsausschluss, Changelog-Verweis und genauerer Konfigurationsbeschreibung. Vollstaendige MIT-Lizenz in LICENSE (Copyright Dietmar Gureth). Dokumentations-Link (url) in library.json und module.json auf das GitHub-Repository umgestellt.

## [2.1.6] - 2026-06-16
### Geaendert
- Deutsche Namen fuer "Climate Keeper Mode" -> "Klimahaltung", "Front-Trunk oeffnen" -> "Vorderer Kofferraum oeffnen", "Rear-Trunk oeffnen/schliessen" -> "Heckklappe oeffnen/schliessen". Bestehende Variablen werden umbenannt, sofern ihr Name noch der alte englische Default ist (eigene Umbenennungen bleiben erhalten).

## [2.1.5] - 2026-06-16
### Behoben
- GPS-Koordinaten (Fahrzeug-/Zielposition, Lat/Lon) wurden ohne Nachkommastellen angezeigt, obwohl Float. Diese Variablen bekamen die Standard-Praesentation mit 0 Stellen. Jetzt 6 Nachkommastellen (~0,11 m Genauigkeit).

## [2.1.4] - 2026-06-16
### Behoben
- Die per Liste festgelegte Reihenfolge wirkte sich nicht auf die Variablen im Objektbaum aus (das eigentliche Problem hinter "laesst sich nicht verschieben"). Ursache: MaintainVariable setzt die Position nur bei der Neuanlage, nicht fuer bestehende Variablen. ensureVariables fuehrt die Position jetzt explizit per IPS_SetPosition nach (nur bei Abweichung), analog HeishaMon. Drag&Drop bzw. die Listenreihenfolge schlaegt damit auf die Objektbaum-Reihenfolge durch.

## [2.1.3] - 2026-06-14
### Behoben
- Drag & Drop der Datenpunkte ging weiterhin nicht, obwohl die Liste strukturell mit HeishaMon identisch war. Entscheidender Unterschied: HeishaMon definiert das Formular in einer statischen form.json und injiziert nur die Werte, Tessie baute das komplette Formular dynamisch in GetConfigurationForm. Die IPS-Konsole aktiviert die Sortierung offenbar nur fuer Listen aus der form.json. Tessie nutzt jetzt dasselbe Muster: Struktur in TessieVehicle/form.json, GetConfigurationForm injiziert nur values + Toggle-Status.

## [2.1.2] - 2026-06-14
### Behoben
- Datenpunkte ließen sich nicht per Drag & Drop sortieren (HeishaMon konnte es, Tessie nicht). Ursache gefunden: Tessie schrieb die Listen-Property `VisibleVars` per `IPS_SetProperty` waehrend `ApplyChanges` (Funktion `ensureVisibleVarsMerged`) - das bringt die an die Property gebundene Liste in einen Zustand, in dem IPS das Umsortieren sperrt. HeishaMon macht das nicht. Aufruf entfernt; `loadValuesFromConfiguration` wie bei HeishaMon auf `false`. Vollstaendigkeit/Positionen kommen weiter aus getEffectiveList().

## [2.1.1] - 2026-06-14
### Geaendert
- Reihenfolge wieder per Drag & Drop (editierbare Zahlenspalte aus 2.1.0 entfernt - war unpraktisch). Hinweis: Falls sich die Liste nicht verschieben laesst, liegt es an inkonsistentem gespeichertem Zustand aus aelteren Versionen - dann einmal "Reset: Standardliste wiederherstellen" druecken oder die Instanz neu anlegen.

## [2.1.0] - 2026-06-14
### Geaendert
- Reihenfolge der Datenpunkte jetzt ueber eine editierbare Spalte "Reihenfolge" (Zahl, kleinere = weiter oben) statt Drag & Drop. Drag&Drop (changeOrder) war in IPS 9.0 hier nicht zuverlaessig; die Spalte mit Sortierung nutzt nur dokumentierte, stabile List-Features. Variablen-Positionen und Links folgen der Reihenfolge.

## [2.0.5] - 2026-06-14
### Behoben
- Configurator: Fatal `json_decode(): Argument #1 must be string` beim Anlegen/Sync von Fahrzeugen, wenn `IPS_GetConfiguration()` waehrend einer Instanz-Erstellung null lieferte. Alle Konfig-Zugriffe laufen jetzt ueber einen abgesicherten Helfer (readInstanceConfig). Toter `IPS_GetProperty('InstanceInterface')`-Fallback entfernt (verursachte die Warnung "InstanceInterface is not available").

## [2.0.4] - 2026-06-14
### Behoben
- Datenpunkte ließen sich weiterhin nicht per Drag & Drop sortieren. Ursache: bei der Angleichung an HeishaMon war `loadValuesFromConfiguration: false` gesetzt, wodurch die Liste rein aus berechneten Werten statt aus der Property gefüllt wurde - die geänderte Reihenfolge konnte so nicht gespeichert werden. Jetzt `true`: die Liste ist property-gestützt (Reihenfolge wird gespeichert), die berechneten Spalten Name/Gruppe/Empfangen werden weiterhin ergänzt.

## [2.0.3] – 2026-06-14
### Behoben
- Datenpunkte ließen sich nicht per Drag & Drop sortieren und einige Variablen hatten Position 0. Ursache: die gespeicherte Liste war unvollständig (neue Kern-Variablen aus Updates fehlten). Neu: eine vollständige „effektive Liste" (Defaults + Telemetrie) als Basis für Anzeige, Position und Aktiv-Status; Spaltenkonfiguration an HeishaMon angeglichen (nur Ident wird persistiert).

## [2.0.2] – 2026-06-14
### Hinzugefügt
- Datenpunkt-Liste: Spalte **Empfangen** (zeigt „Ja", sobald die Variable einen Wert erhalten hat) — analog HeishaMon.

## [2.0.1] – 2026-06-14
### Geändert
- Instanzkonfiguration optisch an das HeishaMon-Modul angeglichen: Intro-/Erklärtexte, Datenpunkt-Liste mit Spalten **Aktiv | Name | Gruppe | Ident** (Checkbox zuerst, neue Gruppen-Spalte = Domäne) und die Link-Einstellungen gebündelt im aufklappbaren Bereich **Linkstruktur**.

## [2.0.0] – 2026-06-14
### Geändert
- **Variablendarstellung auf IPS-9.0-Presentations umgestellt** (Switch/Slider/Enumeration/Value) statt Variablenprofile. Enum-Beschriftungen deutsch (z. B. Climate Keeper, Sitzheizung, Überhitzeschutz-Limit).
- Mindest-Kompatibilität auf IP-Symcon **9.0** angehoben.
### Entfernt
- Ungenutzte Altlasten aus dem Repository (doppelte `module.php` im Wurzelverzeichnis, Referenzdateien `telemetry_maps.php` / `telemetry_profiles.json`).
- `ensureProfiles()` (durch Presentations ersetzt).

## [1.2.7] – 2026-06-14
### Hinzugefügt
- Generischer Klartext-Fallback für unbekannte Enum-/Code-Werte ohne `locale.json`-Eintrag (CamelCase → Wörter, z. B. `Apollo19CapKit` → „Apollo 19 Cap Kit").
### Geändert
- Telemetrie-Keys, die bereits über eigene Aktions-Variablen abgebildet sind (z. B. `ClimateKeeperMode`, `CabinOverheatProtectionTemperatureLimit`), werden nicht mehr als `stat_tel_`-Duplikat gepflegt, sondern automatisch ausgeblendet und nicht verlinkt.

## [1.2.6] – 2026-06-14
### Geändert
- Enum-Profilbeschriftungen auf Deutsch (`Tessie.ClimateKeeperMode`, `Tessie.COPTemp`); Assoziationen werden auch auf bestehende Profile angewendet.
- Weitere Raddesign-Codes in `locale.json` (Apollo/Gemini CapKit).

## [1.2.5] – 2026-06-14
### Hinzugefügt
- Lesbare Labels für gängige Tesla-Raddesign-Codes.
### Geändert
- Wert-Migration übersetzt jetzt auch bereits gespeicherte Klartext-Enums (z. B. `WheelType`), nicht nur Roh-JSON.

## [1.2.4] – 2026-06-14
### Hinzugefügt
- `migrateTelemetryValues()`: macht beim Übernehmen bereits gespeicherte Roh-JSON-/stale Telemetriewerte sofort lesbar (idempotent).

## [1.2.3] – 2026-06-14
### Behoben
- Sonderfälle `ClimateKeeperMode` / `CabinOverheatProtectionTemperatureLimit` setzen die Aktions-Variablen jetzt auch aus Enum-Strings (vorher blieben sie leer).

## [1.2.2] – 2026-06-14
### Behoben
- Weitere Telemetrie-Wertformen lesbar: `invalid`-Marker, `longValue`/`floatValue`, Zeitstempel als Datum, verschachtelte Bool-Objekte (z. B. Türen) als Liste.

## [1.2.1] – 2026-06-14
### Behoben
- Tesla-Enum-Wrapper (`{"…Value":"…"}`) werden ausgepackt und über `locale.json` lesbar gemacht statt als roher JSON-String gespeichert.

## [1.2.0] – 2026-06-14
### Hinzugefügt
- HTTP-Fehlererkennung (Status ≥ 400) in den API-Aufrufen.
### Geändert
- Abgewählte Variablen werden ausgeblendet statt gelöscht (Objekt-ID und Archivdaten bleiben erhalten).
- Linkbaum auf reine Domänen-Gruppierung umgestellt (jede Variable genau einmal: Laden / Klima / Sicherheit / Sonstiges).

## [1.1.4] – 2026-02-26
- Ausgangsstand (Beta): Steuerung und Telemetrie, Configurator, Auto-Variablen, Variablenprofile.
