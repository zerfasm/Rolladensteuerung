<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/RollladenHelper.php';

/**
 * Rollladen-Zentrale
 *
 * Ermittelt hausweite Zustände (Wochenplan, Tag/Nacht, Sonne, Feiertag/Ferien,
 * Sturm, Alarm, Abwesenheit), führt das Protokoll und stößt die
 * Auswertung aller zugeordneten Rollläden an.
 */
class RollladenZentrale extends IPSModule
{
    /** Helligkeitssensor im aktuellen Durchlauf ausgefallen (Sensor-Wächter) */
    private $luxFailed = false;

    use RollladenHelper;

    private const STATES = [
        'BW' => 'Baden-Württemberg', 'BY' => 'Bayern', 'BE' => 'Berlin', 'BB' => 'Brandenburg',
        'HB' => 'Bremen', 'HH' => 'Hamburg', 'HE' => 'Hessen', 'MV' => 'Mecklenburg-Vorpommern',
        'NI' => 'Niedersachsen', 'NW' => 'Nordrhein-Westfalen', 'RP' => 'Rheinland-Pfalz',
        'SL' => 'Saarland', 'SN' => 'Sachsen', 'ST' => 'Sachsen-Anhalt', 'SH' => 'Schleswig-Holstein',
        'TH' => 'Thüringen'
    ];

    /** Höchstzahl gespeicherter Absender mit Fehlversuchen */
    private const MAX_HOOK_FAILS = 200;

    /** Gescheiterte Benachrichtigungen: Zahl der Wiederholungen und Abstand in Sekunden (1.46) */
    private const NOTIFY_RETRIES = 3;
    private const NOTIFY_RETRY_SECONDS = 60;

    public function Create()
    {
        parent::Create();

        // Tag/Nacht
        $this->RegisterPropertyInteger('DayMode', 1);
        $this->RegisterPropertyInteger('BrightnessVariable', 0);
        $this->RegisterPropertyFloat('DayLux', 300);
        $this->RegisterPropertyFloat('NightLux', 30);
        $this->RegisterPropertyFloat('DayElevation', 2);
        $this->RegisterPropertyFloat('NightElevation', -3);
        $this->RegisterPropertyInteger('IsDayVariable', 0);
        $this->RegisterPropertyInteger('DayNightDelay', 5);
        $this->RegisterPropertyInteger('RandomMax', 20);

        // Sonne
        $this->RegisterPropertyInteger('AzimuthVariable', 0);
        $this->RegisterPropertyInteger('ElevationVariable', 0);
        $this->RegisterPropertyFloat('Latitude', 0);
        $this->RegisterPropertyFloat('Longitude', 0);

        // Beschattung, Hitze, Frost
        $this->RegisterPropertyFloat('ShadeLuxOn', 25000);
        $this->RegisterPropertyFloat('ShadeLuxOff', 15000);
        $this->RegisterPropertyInteger('ShadeDelayOn', 3);
        $this->RegisterPropertyInteger('ShadeDelayOff', 15);
        $this->RegisterPropertyInteger('TemperatureVariable', 0);
        $this->RegisterPropertyFloat('HeatThreshold', 26);
        $this->RegisterPropertyFloat('TempHysteresis', 1.0);
        $this->RegisterPropertyBoolean('FrostEnabled', true);
        $this->RegisterPropertyFloat('FrostThreshold', 0);

        // Anwesenheit und Alarm
        $this->RegisterPropertyInteger('PresenceVariable', 0);
        $this->RegisterPropertyBoolean('PresenceInvert', false);
        $this->RegisterPropertyInteger('AlarmArmedVariable', 0);
        $this->RegisterPropertyBoolean('AlarmArmedInvert', false);
        $this->RegisterPropertyInteger('AlarmTriggeredVariable', 0);
        $this->RegisterPropertyBoolean('AlarmTriggeredInvert', false);
        // ab 1.37: Einbruchalarm-Reaktion 0 nichts tun, 1 alle schließen, 2 alle hoch; Feueralarm fährt immer alle hoch
        $this->RegisterPropertyInteger('BurglarAction', 0);
        $this->RegisterPropertyInteger('FireAlarmVariable', 0);
        $this->RegisterPropertyBoolean('FireAlarmInvert', false);
        $this->RegisterAttributeBoolean('FrostMigrated', false);
        $this->RegisterAttributeInteger('CloseSince', 0);

        // Sturm
        $this->RegisterPropertyInteger('StormVariable', 0);
        $this->RegisterPropertyFloat('StormThreshold', 2);
        $this->RegisterPropertyInteger('WindVariable', 0);
        $this->RegisterPropertyFloat('WindThreshold', 90);
        $this->RegisterPropertyInteger('StormHold', 30);

        // Kalender
        $this->RegisterPropertyString('State', 'RP');
        $this->RegisterPropertyString('ExtraHolidays', '');
        $this->RegisterPropertyInteger('HolidayVariable', 0);
        $this->RegisterPropertyBoolean('VacationOnline', true);
        $this->RegisterPropertyInteger('VacationVariable', 0);
        $this->RegisterPropertyString('VacationList', '[]');
        $this->RegisterPropertyBoolean('HOAutoReset', true); // „manuellen Feiertag um Mitternacht zurücksetzen“

        // Weihnachtsbeleuchtung (1.36): 0 Manuell, 1 Automatisch im Zeitraum
        $this->RegisterPropertyInteger('XmasMode', 0);
        $this->RegisterPropertyString('XmasFrom', '01.12.');
        $this->RegisterPropertyString('XmasTo', '06.01.');
        $this->RegisterAttributeInteger('XmasAutoLast', -1);

        // Funk, Protokoll, Meldungen
        $this->RegisterPropertyInteger('StaggerSeconds', 3);
        $this->RegisterPropertyInteger('DutyCycleVariable', 0);
        $this->RegisterPropertyFloat('DutyCycleLimit', 70);
        $this->RegisterPropertyInteger('LogSize', 500);
        $this->RegisterPropertyBoolean('LogFile', false);
        $this->RegisterPropertyInteger('NotifyInstance', 0);
        $this->RegisterPropertyBoolean('NotifyStorm', true);
        $this->RegisterPropertyBoolean('NotifyAlarm', true);
        $this->RegisterPropertyBoolean('NotifyLockout', true);
        $this->RegisterPropertyBoolean('NotifyError', true);
        // ab 1.38: Meldeweg (0 Push, 1 Telegram, 2 Push und Telegram) und Sensor-Wächter
        $this->RegisterPropertyInteger('NotifyChannel', 0);
        $this->RegisterPropertyString('TelegramToken', '');
        $this->RegisterPropertyString('TelegramChatID', '');
        $this->RegisterPropertyBoolean('NotifySensor', true);
        $this->RegisterPropertyInteger('SensorMaxAge', 60);
        $this->RegisterPropertyInteger('UnreachDelay', 60); // 1.41: Minuten „nicht erreichbar“ bis zur Meldung
        $this->RegisterPropertyInteger('WindUnreachVariable', 0);
        $this->RegisterPropertyInteger('TemperatureUnreachVariable', 0);
        $this->RegisterPropertyInteger('BrightnessUnreachVariable', 0);
        $this->RegisterAttributeString('SensorFails', '{}');
        $this->RegisterAttributeBoolean('SensorWatchInit', false);
        $this->RegisterAttributeInteger('StartedAt', 0);

        // Laufzeitdaten
        $this->RegisterAttributeString('State', '{}');
        $this->RegisterAttributeString('DayState', '{}');
        $this->RegisterAttributeString('Log', '[]');
        $this->RegisterAttributeString('OnlineVacations', '[]');
        $this->RegisterAttributeInteger('OnlineVacationsFetched', 0); // letzter erfolgreicher Abruf
        $this->RegisterAttributeInteger('VacationsNext', 0); // 1.44: nächster Abruf frühestens (0 = sofort)
        $this->RegisterAttributeString('VacationsState', ''); // 1.44: Bundesland der geladenen Ferien
        $this->RegisterAttributeString('VacationsError', ''); // 1.44: letzter Abruffehler, leer = in Ordnung
        $this->RegisterAttributeInteger('StormUntil', 0);
        $this->RegisterAttributeString('LastDate', '');
        $this->RegisterAttributeInteger('PhaseId', 1);
        $this->RegisterAttributeInteger('PhaseIdNormal', 1);
        $this->RegisterAttributeString('LastBroadcast', '');
        $this->RegisterAttributeString('HookKey', '');
        $this->RegisterPropertyBoolean('WebVisu', true);
        $this->RegisterPropertyBoolean('WebLocalOnly', false);
        $this->RegisterPropertyInteger('WebTheme', 1);
        $this->RegisterPropertyInteger('VisuSort', 0); // 0 alphabetisch, 1 Reihenfolge im Objektbaum // 0 dunkel, 1 hell, 2 automatisch
        $this->RegisterPropertyString('WebUser', '');
        $this->RegisterPropertyString('WebPassword', '');
        $this->RegisterAttributeString('HookFails', '{}');
        // 1.45: gespeicherte Zertifikate der CCU, "host:port" => {fp, at, bad}
        $this->RegisterAttributeString('CCUCerts', '{}');

        $this->RegisterAttributeString('NotifyQueue', '[]'); // 1.46: gescheiterte Benachrichtigungen

        $this->RegisterTimer('Update', 0, 'ROLZ_Update($_IPS[\'TARGET\']);');
        $this->RegisterTimer('NotifyRetry', 0, 'ROLZ_RetryNotifications($_IPS[\'TARGET\']);');

        if (method_exists($this, 'SetVisualizationType')) {
            $this->SetVisualizationType(1);
        }
    }

    public function ApplyChanges()
    {
        parent::ApplyChanges();

        $this->RegisterAllProfiles();
        $this->SetTimerInterval('NotifyRetry', $this->ReadAttributeString('NotifyQueue') !== '[]' ? self::NOTIFY_RETRY_SECONDS * 1000 : 0);

        $this->RegisterVariableBoolean('Automatik', 'Automatik', 'ROL.Switch', 10);
        $this->RegisterVariableInteger('Zentral', 'Alle Rollläden', 'ROL.Central', 20);
        $this->RegisterVariableBoolean('Beschattung', 'Beschattung aktiv', 'ROL.Switch', 30);
        $this->RegisterVariableBoolean('AlarmAlleHoch', 'Bei Alarm Rollläden fahren', 'ROL.Switch', 40);
        $alarmVar = $this->GetIDForIdent('AlarmAlleHoch');
        if (IPS_GetName($alarmVar) === 'Bei Alarm alle hoch') {
            IPS_SetName($alarmVar, 'Bei Alarm Rollläden fahren'); // 1.37: Feuer- und Einbruchalarm getrennt
        }
        $this->RegisterVariableBoolean('AbwesenheitSchliessen', 'Abwesenheit/Scharf schließen', 'ROL.Switch', 50);
        $this->RegisterVariableBoolean('Sturmschutz', 'Sturmschutz aktiv', 'ROL.Switch', 60);
        $this->RegisterVariableBoolean('Sommerlueften', 'Sommerlüften', 'ROL.Switch', 70);
        $this->RegisterVariableBoolean('Urlaubsmodus', 'Urlaubsmodus (Zufall)', 'ROL.Switch', 80);
        $this->RegisterVariableBoolean('Weihnachtsbeleuchtung', 'Weihnachtsbeleuchtung', 'ROL.Switch', 90);
        $this->RegisterVariableBoolean('Frostschutz', 'Frostschutz', 'ROL.Switch', 95);
        if (!$this->ReadAttributeBoolean('FrostMigrated')) {
            // 1.37: Frostschutz ist jetzt ein Schalter, Startwert aus der bisherigen Einstellung
            $this->SetValue('Frostschutz', $this->ReadPropertyBoolean('FrostEnabled'));
            $this->WriteAttributeBoolean('FrostMigrated', true);
        }
        $this->RegisterVariableBoolean('Sensorwaechter', 'Sensor-Wächter', 'ROL.Switch', 96);
        if (!$this->ReadAttributeBoolean('SensorWatchInit')) {
            $this->SetValue('Sensorwaechter', true); // 1.38: Standard an
            $this->WriteAttributeBoolean('SensorWatchInit', true);
        }
        $this->UnregisterVariable('HomeofficeHeute'); // Homeoffice entfernt (1.34)
        $this->RegisterVariableBoolean('FeiertagManuell', 'Heute Feiertag (manuell)', 'ROL.Switch', 100);
        $this->RegisterVariableBoolean('FerienManuell', 'Ferien (manuell)', 'ROL.Switch', 110);
        $this->RegisterVariableBoolean('Tag', 'Tag/Nacht', 'ROL.DayNight', 200);
        $this->RegisterVariableString('AktiverPlan', 'Aktiver Wochenplan', '', 210);
        $this->RegisterVariableString('Kalender', 'Kalender heute', '', 220);
        $this->RegisterVariableFloat('Azimut', 'Sonne Azimut', 'ROL.Degree', 230);
        $this->RegisterVariableFloat('Elevation', 'Sonne Höhe', 'ROL.Degree', 240);
        $this->RegisterVariableBoolean('SturmAktiv', 'Sturm', 'ROL.Warning', 250);
        $this->RegisterVariableBoolean('AlarmAktiv', 'Alarm', 'ROL.Warning', 260);
        $this->RegisterVariableString('Status', 'Status', '', 270);
        if ($this->ReadPropertyBoolean('WebVisu')) {
            $this->RegisterVariableString('Visualisierung', 'Rollladen-Übersicht', '~HTMLBox', 5);
            $this->RegisterVariableString('ProtokollAnsicht', 'Rollladen-Protokoll', '~HTMLBox', 6);
        } else {
            $this->UnregisterVariable('Visualisierung');
            $this->UnregisterVariable('ProtokollAnsicht');
        }

        foreach (['Automatik', 'Zentral', 'Beschattung', 'AlarmAlleHoch', 'AbwesenheitSchliessen', 'Sturmschutz',
            'Sommerlueften', 'Urlaubsmodus', 'Weihnachtsbeleuchtung', 'Frostschutz', 'Sensorwaechter', 'FeiertagManuell', 'FerienManuell'] as $ident) {
            $this->EnableAction($ident);
        }

        // Standardwerte beim ersten Anlegen
        if ($this->ReadAttributeString('LastDate') === '') {
            foreach (['Automatik', 'Beschattung', 'AlarmAlleHoch', 'AbwesenheitSchliessen', 'Sturmschutz'] as $ident) {
                $this->SetValue($ident, true);
            }
        }

        // Nachrichten
        foreach ($this->GetMessageList() as $senderID => $messages) {
            foreach ($messages as $message) {
                $this->UnregisterMessage($senderID, $message);
            }
        }
        $this->RegisterMessage(0, IPS_KERNELSTARTED);
        foreach (['PresenceVariable', 'AlarmArmedVariable', 'AlarmTriggeredVariable', 'FireAlarmVariable', 'StormVariable', 'WindVariable', 'HolidayVariable', 'VacationVariable'] as $prop) {
            $id = $this->ReadPropertyInteger($prop);
            if ($this->VarOk($id)) {
                $this->RegisterMessage($id, VM_UPDATE);
            }
        }

        if (IPS_GetKernelRunlevel() !== KR_READY) {
            return;
        }

        if ($this->ReadPropertyInteger('XmasMode') !== 1) {
            $this->WriteAttributeInteger('XmasAutoLast', -1);
        }
        // Startzeit merken: Sensor-Wächter wartet nach dem Start, bis Sensoren wieder senden konnten
        if ($this->ReadAttributeInteger('StartedAt') === 0) {
            $this->WriteAttributeInteger('StartedAt', time());
        }
        $this->EnsurePlans();
        $this->SetupWebVisu();
        $this->SetTimerInterval('Update', 60 * 1000);
        $this->Update();
    }

    public function MessageSink($TimeStamp, $SenderID, $Message, $Data)
    {
        if ($Message === IPS_KERNELSTARTED) {
            $this->WriteAttributeInteger('StartedAt', time());
            $this->ApplyChanges();
            return;
        }
        if ($Message === VM_UPDATE && !empty($Data[1])) {
            // Sicherheitsrelevante Änderung: sofort auswerten (nur bei echter Wertänderung)
            $this->UpdateState(false);
        }
    }

    public function RequestAction($Ident, $Value)
    {
        switch ($Ident) {
            case 'Zentral':
                $this->SetValue('Zentral', (int) $Value);
                $this->CentralCommand((int) $Value);
                return;
            case 'Automatik':
            case 'Beschattung':
            case 'AlarmAlleHoch':
            case 'AbwesenheitSchliessen':
            case 'Sturmschutz':
            case 'Sommerlueften':
            case 'Urlaubsmodus':
            case 'Weihnachtsbeleuchtung':
            case 'Frostschutz':
            case 'Sensorwaechter':
            case 'FeiertagManuell':
            case 'FerienManuell':
                $this->SetValue($Ident, (bool) $Value);
                $this->AddLog('Zentrale', IPS_GetName($this->GetIDForIdent($Ident)) . ($Value ? ' ein' : ' aus'), 'Schalter', 'Bedienung', 'erreicht', 'Planwechsel');
                $this->UpdateState(true);
                return;
            case 'VisuToggle':
                $ident = (string) $Value;
                $allowed = ['Automatik', 'Beschattung', 'AlarmAlleHoch', 'AbwesenheitSchliessen', 'Sturmschutz',
                    'Sommerlueften', 'Urlaubsmodus', 'Weihnachtsbeleuchtung', 'Frostschutz', 'Sensorwaechter', 'FeiertagManuell', 'FerienManuell'];
                if (in_array($ident, $allowed, true)) {
                    $this->RequestAction($ident, !$this->GetValue($ident));
                }
                return;
            case 'VisuShutter':
                $cmd = json_decode((string) $Value, true);
                if (!is_array($cmd) || !isset($cmd['id']) || !in_array((int) $cmd['id'], $this->GetShutters(), true)) {
                    return;
                }
                ROL_VisuCommand((int) $cmd['id'], (string) ($cmd['cmd'] ?? ''), (int) ($cmd['value'] ?? 0));
                return;
            case 'VisuReady':
                $this->PushFullVisu();
                return;
        }
        throw new Exception('Ungültiger Ident: ' . $Ident);
    }

    // ------------------------------------------------------------------
    // Öffentliche Funktionen
    // ------------------------------------------------------------------

    /** Zyklische Auswertung (Timer, jede Minute). */
    public function Update()
    {
        $today = date('Y-m-d');
        if ($this->ReadAttributeString('LastDate') !== $today) {
            $first = $this->ReadAttributeString('LastDate') === '';
            $this->WriteAttributeString('LastDate', $today);
            if (!$first && $this->ReadPropertyBoolean('HOAutoReset')) {
                $this->SetValue('FeiertagManuell', false);
            }
        }
        $this->XmasAuto();
        if ($this->ReadPropertyBoolean('VacationOnline')
            && (time() >= $this->ReadAttributeInteger('VacationsNext') || $this->ReadAttributeString('VacationsState') !== $this->ReadPropertyString('State'))) {
            $this->FetchVacations();
        }
        $this->UpdateState(true);
    }

    public function AllUp()
    {
        $this->CentralCommand(0);
    }

    public function AllStop()
    {
        $this->CentralCommand(1);
    }

    public function AllDown()
    {
        $this->CentralCommand(2);
    }

    public function AllVentilate()
    {
        $this->CentralCommand(3);
    }

    /** Alle Rollläden auf die jetzt gültige Position laut Plan und Automatik fahren (beendet den Handbetrieb). */
    public function AllToPlan()
    {
        $this->CentralCommand(4);
    }

    /** Liefert den aktuellen Zustand als JSON (für die Rollläden). */
    public function GetState(): string
    {
        return $this->ReadAttributeString('State');
    }

    /** Phase (true = Tag) eines Wochenplans zu einem Zeitpunkt. */
    public function GetPlanPhaseAt(string $Plan, int $Timestamp): bool
    {
        $eid = $this->PlanEvent($this->InstanceID, $Plan);
        if ($eid === false) {
            return true;
        }
        return $this->SchedulePhase($eid, $Timestamp);
    }

    /** Heutige Planzeiten als JSON [Beginn Tag, Beginn Nacht] (Zeitstempel oder null). */
    /** Kalender- und Sonnendaten eines Tages für die Vorschau der nächsten Fahrten (JSON). */
    public function GetDayInfo(int $Timestamp): string
    {
        $today = date('Y-m-d', $Timestamp) === date('Y-m-d');
        $holiday = $this->HolidayName($Timestamp, $today) !== '' || $this->VacationName($Timestamp) !== '';
        [$rise, $set, $noon] = $this->SunTimes($Timestamp);
        return json_encode([
            'holiday'     => $holiday,
            'weekendLike' => (int) date('N', $Timestamp) >= 6 || $holiday,
            'sunrise'     => $rise,
            'sunset'      => $set,
            'solarNoon'   => $noon,
            'xmas'        => $this->XmasOn($Timestamp),
            'sensor'      => $this->ReadPropertyInteger('DayMode') !== 0
        ]);
    }

    public function GetPlanTimes(string $Plan, int $Timestamp): string
    {
        $eid = $this->PlanEvent($this->InstanceID, $Plan);
        return json_encode($eid === false ? [null, null] : $this->PlanTimes($eid, $Timestamp));
    }

    /** Liefert das Protokoll als JSON (neueste zuerst). */
    public function GetLog(): string
    {
        return $this->ReadAttributeString('Log');
    }

    /** Neuer Protokolleintrag. Art: Fahrten, Fenster, Sicherheit, Fehler, Planwechsel. */
    public function AddLog(string $Shutter, string $Action, string $Reason, string $Source, string $Result, string $Kind)
    {
        $this->WriteLog(0, $Shutter, $Action, $Reason, $Source, $Result, $Kind);
    }

    /** Protokolleintrag eines Rollladens, zugeordnet über die ID (Umbenennen ändert den Verlauf nicht). */
    public function AddShutterLog(int $ShutterID, string $Action, string $Reason, string $Source, string $Result, string $Kind)
    {
        $this->WriteLog($ShutterID, @IPS_ObjectExists($ShutterID) ? IPS_GetName($ShutterID) : (string) $ShutterID, $Action, $Reason, $Source, $Result, $Kind);
    }

    private function WriteLog(int $id, string $Shutter, string $Action, string $Reason, string $Source, string $Result, string $Kind)
    {
        $entry = [
            't'      => time(),
            'id'     => $id,
            'name'   => $Shutter,
            'action' => $Action,
            'reason' => $Reason,
            'src'    => $Source,
            'result' => $Result,
            'kind'   => $Kind
        ];
        // Lesen-Ändern-Schreiben unter Sperre: mehrere Rollläden schreiben gleichzeitig ins Protokoll
        $sem = 'ROLZ_Log_' . $this->InstanceID;
        $got = IPS_SemaphoreEnter($sem, 5000);
        try {
            $log = json_decode($this->ReadAttributeString('Log'), true);
            if (!is_array($log)) {
                $log = [];
            }
            array_unshift($log, $entry);
            $max = max(10, $this->ReadPropertyInteger('LogSize'));
            if (count($log) > $max) {
                $log = array_slice($log, 0, $max);
            }
            $this->WriteAttributeString('Log', json_encode($log));
        } finally {
            if ($got) {
                IPS_SemaphoreLeave($sem);
            }
        }

        if ($this->ReadPropertyBoolean('LogFile')) {
            $dir = IPS_GetLogDir();
            $line = date('d.m.Y H:i:s', $entry['t']) . "\t" . $Shutter . "\t" . $Action . "\t" . $Reason . "\t" . $Source . "\t" . $Result . PHP_EOL;
            @file_put_contents($dir . 'rollladen-' . date('Y-m') . '.log', $line, FILE_APPEND);
        }
        $this->PushVisu(['type' => 'log', 'entry' => $this->FormatLogEntry($entry)]);
    }

    /** Push-Nachricht. Art: storm, alarm, lockout, error. */
    public function Notify(string $Kind, string $Title, string $Text)
    {
        $map = ['storm' => 'NotifyStorm', 'alarm' => 'NotifyAlarm', 'fire' => 'NotifyAlarm', 'lockout' => 'NotifyLockout', 'error' => 'NotifyError', 'sensor' => 'NotifySensor'];
        if (!isset($map[$Kind]) || !$this->ReadPropertyBoolean($map[$Kind])) {
            return;
        }
        $this->SendNotification($Title, $Text);
    }

    /** Testnachricht über den gewählten Meldeweg (Knopf im Formular). Wird nicht wiederholt. */
    public function TestNotify(): string
    {
        $r = $this->SendNotification('Rollladensteuerung', 'Testnachricht: Benachrichtigung funktioniert.', false);
        return $r === '' ? 'Testnachricht gesendet.' : 'Fehler: ' . $r;
    }

    /** Sendet über Push, Telegram oder beides. Liefert '' oder Fehlertext. Gescheiterte Meldungen werden wiederholt (1.46). */
    private function SendNotification(string $Title, string $Text, bool $Retry = true): string
    {
        $channel = $this->ReadPropertyInteger('NotifyChannel');
        return $this->Deliver([
            'title' => $Title,
            'text'  => $Text,
            'push'  => $channel === 0 || $channel === 2,
            'tg'    => $channel === 1 || $channel === 2,
            'chats' => null, // null = alle eingetragenen Chat-IDs
            'try'   => 0,
            'at'    => time()
        ], $Retry);
    }

    /** Ein Sendeversuch. Was scheitert und wiederholbar ist, kommt in die Warteschlange. Liefert '' oder Fehlertext. */
    private function Deliver(array $m, bool $retry): string
    {
        $errors = [];
        $open = ['push' => false, 'tg' => false, 'chats' => null];
        if ($m['push']) {
            [$e, $again] = $this->SendPush($m['title'], $m['text']);
            if ($e !== '') {
                $errors[] = 'Push: ' . $e;
                $open['push'] = $again;
            }
        }
        if ($m['tg']) {
            [$e, $chats] = $this->SendTelegram($m['title'], $m['text'], $m['chats']);
            if ($e !== '') {
                $errors[] = 'Telegram: ' . $e;
                $open['tg'] = $chats !== [];
                $open['chats'] = $chats;
            }
        }
        $name = '„' . $m['title'] . '“';
        if (!$errors) {
            if ($m['try'] > 0) {
                $this->WriteLog(0, 'Zentrale', 'Benachrichtigung gesendet', $name . ' nach ' . $m['try'] . '. Wiederholung', 'Zentrale', 'erreicht', 'Fehler');
            }
            return '';
        }
        $msg = implode('; ', $errors);
        $again = $retry && ($open['push'] || $open['tg']) && $m['try'] < self::NOTIFY_RETRIES;
        $this->SendDebug('Benachrichtigung', $msg, 0);
        $this->WriteLog(0, 'Zentrale', 'Benachrichtigung fehlgeschlagen', $name . ': ' . $msg . ($again ? ' (neuer Versuch in 1 min)' : ''), 'Zentrale', 'Fehler', 'Fehler');
        if ($again) {
            $m = array_merge($m, $open);
            $m['try']++;
            $this->ChangeNotifyQueue(function (array $q) use ($m): array {
                $q[] = $m;
                return array_slice($q, -20);
            });
            $this->SetTimerInterval('NotifyRetry', self::NOTIFY_RETRY_SECONDS * 1000);
        }
        return $msg;
    }

    /** Timer: gescheiterte Benachrichtigungen erneut senden. */
    public function RetryNotifications()
    {
        $this->SetTimerInterval('NotifyRetry', 0);
        $due = [];
        $this->ChangeNotifyQueue(function (array $q) use (&$due): array {
            $due = $q;
            return [];
        });
        foreach ($due as $m) {
            if (time() - (int) $m['at'] > 900) {
                // z. B. nach einem längeren Neustart: veraltete Meldungen nicht mehr senden
                $this->WriteLog(0, 'Zentrale', 'Benachrichtigung verworfen', '„' . $m['title'] . '“ ist älter als 15 min', 'Zentrale', 'Fehler', 'Fehler');
                continue;
            }
            $this->Deliver($m, true);
        }
    }

    /** Warteschlange unter eigener Sperre ändern (Meldungen entstehen auch parallel in mehreren Rollläden). */
    private function ChangeNotifyQueue(callable $fn): void
    {
        $sem = 'ROLZ_Notify_' . $this->InstanceID;
        $got = IPS_SemaphoreEnter($sem, 5000);
        try {
            $q = json_decode($this->ReadAttributeString('NotifyQueue'), true);
            $this->WriteAttributeString('NotifyQueue', json_encode($fn(is_array($q) ? $q : [])));
        } finally {
            if ($got) {
                IPS_SemaphoreLeave($sem);
            }
        }
    }

    /**
     * Telegram-Bot: Nachricht an eine oder mehrere Chat-IDs (durch Komma getrennt).
     * @return array [string Fehlertext, array Chat-IDs, bei denen ein neuer Versuch sinnvoll ist]
     */
    private function SendTelegram(string $Title, string $Text, ?array $only = null): array
    {
        $token = trim($this->ReadPropertyString('TelegramToken'));
        $chats = $only ?? (preg_split('/[\s,;]+/', trim($this->ReadPropertyString('TelegramChatID')), -1, PREG_SPLIT_NO_EMPTY) ?: []);
        if ($token === '' || !$chats) {
            return ['Bot-Token oder Chat-ID fehlt', []];
        }
        if (!preg_match('/^\d+:[A-Za-z0-9_-]{20,}$/', $token)) {
            return ['Bot-Token hat ein ungültiges Format', []];
        }
        $errors = [];
        $again = [];
        foreach ($chats as $chat) {
            if (!preg_match('/^-?\d+$/', $chat) && !preg_match('/^@[A-Za-z0-9_]{5,}$/', $chat)) {
                $errors[] = 'ungültige Chat-ID ' . $chat;
                continue;
            }
            $body = http_build_query(['chat_id' => $chat, 'text' => $Title . "\n" . $Text, 'disable_web_page_preview' => 'true']);
            $ctx = stream_context_create(['http' => [
                'method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $body, 'timeout' => 5, 'ignore_errors' => true
            ]]);
            // Token steht nur in der Adresse, wird nie protokolliert
            $resp = @file_get_contents('https://api.telegram.org/bot' . $token . '/sendMessage', false, $ctx);
            $j = is_string($resp) ? json_decode($resp, true) : null;
            if (!is_array($j)) {
                $errors[] = 'keine Verbindung zu api.telegram.org';
                $again[] = $chat;
            } elseif (empty($j['ok'])) {
                $errors[] = 'Chat ' . $chat . ': ' . ($j['description'] ?? 'abgelehnt');
                $code = (int) ($j['error_code'] ?? 0);
                if ($code === 429 || $code >= 500) {
                    $again[] = $chat;
                }
            }
        }
        return [implode('; ', $errors), $again];
    }

    /**
     * Push über die Visualisierung (Kachel-Visu oder WebFront).
     * @return array [string Fehlertext, bool neuer Versuch sinnvoll]
     */
    private function SendPush(string $Title, string $Text): array
    {
        $id = $this->ReadPropertyInteger('NotifyInstance');
        if ($id <= 1 || !@IPS_InstanceExists($id)) {
            return ['keine Visualisierung gewählt', false];
        }
        // Symcon erlaubt höchstens 32 Zeichen im Titel und 256 im Text
        $Title = mb_substr($Title, 0, 32);
        $Text = mb_substr($Text, 0, 256);
        try {
            error_clear_last();
            if (function_exists('VISU_PostNotification')) {
                $r = @VISU_PostNotification($id, $Title, $Text, 'Warning', $this->InstanceID);
            } elseif (function_exists('WFC_PushNotification')) {
                $r = @WFC_PushNotification($id, $Title, $Text, '', 0);
            } else {
                return ['keine Push-Funktion verfügbar', false];
            }
            if ($r === false) {
                // bis 1.45 wurde dieser Fehler verschwiegen
                $why = trim(strip_tags(error_get_last()['message'] ?? ''));
                return ['von Symcon nicht gesendet' . ($why !== '' ? ' (' . $why . ')' : ''), true];
            }
            return ['', false];
        } catch (Throwable $e) {
            return [$e->getMessage(), true];
        }
    }

    /**
     * Sensor-Wächter (1.38): Wind, Temperatur und Helligkeit. Ausgefallen, wenn die Variable fehlt, die
     * Erreichbarkeit „nicht erreichbar“ meldet oder seit der eingestellten Zeit kein neuer Wert kam.
     * @return array Schlüssel wind/temp/lux => Grund, nur für ausgefallene Sensoren
     */
    private function CheckSensors(int $now): array
    {
        $old = json_decode($this->ReadAttributeString('SensorFails'), true) ?: [];
        if (!$this->GetValue('Sensorwaechter')) {
            if ($old) {
                $this->WriteAttributeString('SensorFails', '{}');
            }
            return [];
        }
        $sensors = [
            'wind' => ['Windsensor', 'WindVariable', 'WindUnreachVariable'],
            'temp' => ['Temperatursensor', 'TemperatureVariable', 'TemperatureUnreachVariable'],
            'lux'  => ['Helligkeitssensor', 'BrightnessVariable', 'BrightnessUnreachVariable']
        ];
        $maxAge = max(0, $this->ReadPropertyInteger('SensorMaxAge')) * 60;
        $started = $this->ReadAttributeInteger('StartedAt');
        $fails = [];
        foreach ($sensors as $key => [$label, $prop, $unreachProp]) {
            $id = $this->ReadPropertyInteger($prop);
            if ($id <= 1) {
                continue; // nicht eingerichtet
            }
            if (!$this->VarOk($id)) {
                $fails[$key] = 'Variable fehlt';
                continue;
            }
            $updated = max((int) IPS_GetVariable($id)['VariableUpdated'], $started);
            // 1.40/1.41: UNREACH springt bei Funk oft kurz um. Erst ausgefallen, wenn es die eingestellte Zeit durchgehend ansteht
            // und seitdem kein neuer Wert vom Sensor kam.
            $unreachID = $this->ReadPropertyInteger($unreachProp);
            if ($this->ReadFlag($unreachID) === true) {
                $since = (int) IPS_GetVariable($unreachID)['VariableChanged'];
                $wait = max(1, $this->ReadPropertyInteger('UnreachDelay')) * 60;
                if ($now - $since >= $wait && $updated <= $since && $now - $started >= $wait) {
                    $fails[$key] = 'seit ' . round(($now - $since) / 60) . ' min nicht erreichbar';
                    continue;
                }
            }
            if ($maxAge > 0 && $now - $updated > $maxAge) {
                $fails[$key] = 'seit ' . round(($now - $updated) / 60) . ' min kein neuer Wert';
            }
        }
        foreach ($sensors as $key => [$label]) {
            if (isset($fails[$key]) && !isset($old[$key])) {
                $effect = ['wind' => 'Sturmschutz über Wind wirkt nicht', 'temp' => 'Hitzeschutz aus, Frostschutz Nov–März vorsichtshalber an',
                    'lux' => 'Tag/Nacht ersatzweise nach Sonnenhöhe, keine Beschattung nach Helligkeit'][$key];
                $this->AddLog('Zentrale', $label . ' ausgefallen', $fails[$key] . '; ' . $effect, 'Sensor-Wächter', 'Fehler', 'Fehler');
                $this->Notify('sensor', $label . ' ausgefallen', $label . ': ' . $fails[$key] . '. ' . $effect . '.');
            } elseif (!isset($fails[$key]) && isset($old[$key])) {
                $this->AddLog('Zentrale', $label . ' wieder in Ordnung', 'Werte kommen wieder', 'Sensor-Wächter', 'erreicht', 'Fehler');
                $this->Notify('sensor', $label . ' wieder in Ordnung', $label . ' liefert wieder Werte.');
            }
        }
        $this->WriteAttrString('SensorFails', json_encode((object) $fails));
        return $fails;
    }

    /** Wird von einem Rollladen aufgerufen, wenn sich seine Anzeige geändert hat. */
    public function ShutterChanged(int $ShutterID)
    {
        $data = json_decode(ROL_GetVisuData($ShutterID), true);
        if (is_array($data)) {
            $this->PushVisu(['type' => 'shutter', 'shutter' => $data]);
        }
    }

    /** Ferientermine sofort neu abrufen. Liefert eine Meldung für das Formular. */
    public function FetchVacations(): string
    {
        $state = $this->ReadPropertyString('State');
        if (!in_array($this->ReadAttributeString('VacationsState'), ['', $state], true)) {
            // Ferien eines anderen Bundeslands nicht weiterverwenden
            $this->WriteAttributeString('OnlineVacations', '[]');
        }
        $this->WriteAttributeString('VacationsState', $state);
        // vor dem Abruf setzen, damit ein Abbruch nicht jede Minute wiederholt wird
        $this->WriteAttributeInteger('VacationsNext', time() + 3600);
        $url = 'https://openholidaysapi.org/SchoolHolidays?countryIsoCode=DE&subdivisionCode=DE-' . urlencode($state)
            . '&languageIsoCode=DE&validFrom=' . date('Y') . '-01-01&validTo=' . (date('Y') + 1) . '-12-31';

        [$raw, $error] = $this->DownloadVacations($url);
        $list = $raw !== null ? $this->ParseVacations($raw) : [];
        if ($raw !== null && !$list) {
            $error = 'Antwort ohne Ferientermine: ' . substr(trim(strip_tags($raw)), 0, 120);
        }

        $error = mb_convert_encoding($error, 'UTF-8', 'UTF-8'); // abgeschnittene Zeichen dürfen das Protokoll nicht beschädigen
        $before = $this->ReadAttributeString('VacationsError');
        if (!$list) {
            // bisher geladene Ferien behalten, in 1 Stunde erneut versuchen
            $this->WriteAttributeString('VacationsError', $error);
            $this->SendDebug('Ferien', 'Abruf fehlgeschlagen, neuer Versuch in 1 Stunde: ' . $error, 0);
            if ($before === '') {
                $this->AddLog('Zentrale', 'Schulferien nicht geladen', $error, 'Zentrale', 'Fehler', 'Fehler');
            }
        } else {
            $this->WriteAttributeString('OnlineVacations', json_encode($list));
            $this->WriteAttributeInteger('OnlineVacationsFetched', time());
            $this->WriteAttributeInteger('VacationsNext', time() + 86400);
            $this->WriteAttributeString('VacationsError', '');
            $this->SendDebug('Ferien', count($list) . ' Zeiträume geladen', 0);
            if ($before !== '') {
                $this->AddLog('Zentrale', 'Schulferien wieder geladen', count($list) . ' Zeiträume', 'Zentrale', 'erreicht', 'Fehler');
            }
        }
        $text = $this->VacationInfoText();
        $this->UpdateFormField('VacationInfo', 'caption', $text);
        return $text;
    }

    /** @return array [?string Antwort, string Fehlertext] */
    private function DownloadVacations(string $url): array
    {
        $errors = [];
        if (function_exists('Sys_GetURLContentEx')) {
            error_clear_last();
            // Nur dokumentierte Optionen: „Headers“ kennt die Funktion nicht (Fehler bis 1.43)
            $raw = @Sys_GetURLContentEx($url, ['Timeout' => 8000]);
            if (is_string($raw) && $raw !== '') {
                return [$raw, ''];
            }
            $errors[] = 'Symcon: ' . trim(strip_tags(error_get_last()['message'] ?? 'keine Antwort'));
        }
        if (function_exists('curl_init')) {
            // zweiter Weg, falls der Abruf über Symcon scheitert
            $ch = curl_init($url);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 8]);
            $raw = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            unset($ch);
            if (is_string($raw) && $raw !== '' && $code === 200) {
                return [$raw, ''];
            }
            $errors[] = 'cURL: ' . ($err !== '' ? $err : 'HTTP ' . $code);
        }
        return [null, $errors ? implode(' · ', $errors) : 'keine Abruffunktion verfügbar'];
    }

    /** Wertet die Antwort aus. Fehlerantworten und unvollständige Einträge ergeben keine Zeiträume. */
    private function ParseVacations(string $raw): array
    {
        $data = json_decode($raw, true);
        $list = [];
        foreach (is_array($data) ? $data : [] as $item) {
            if (!is_array($item) || !isset($item['startDate'], $item['endDate'])) {
                continue;
            }
            $list[] = [
                'from' => substr((string) $item['startDate'], 0, 10),
                'to'   => substr((string) $item['endDate'], 0, 10),
                'name' => (string) ($item['name'][0]['text'] ?? 'Ferien')
            ];
        }
        return $list;
    }

    private function VacationInfoText(): string
    {
        $texts = [];
        foreach (json_decode($this->ReadAttributeString('OnlineVacations'), true) ?: [] as $v) {
            if ($v['to'] >= date('Y-m-d')) {
                $texts[] = $v['name'] . ' ' . date('d.m.', strtotime($v['from'])) . '–' . date('d.m.Y', strtotime($v['to']));
            }
        }
        $info = $texts ? 'Geladene Ferien: ' . implode(', ', array_slice($texts, 0, 6)) : 'Noch keine Ferien geladen.';
        $error = $this->ReadAttributeString('VacationsError');
        if ($error !== '') {
            $info .= "\nLetzter Abruf fehlgeschlagen (" . $error . '). Neuer Versuch ab ' . date('d.m. H:i', $this->ReadAttributeInteger('VacationsNext')) . ' Uhr.';
        } elseif ($texts && $this->ReadAttributeInteger('OnlineVacationsFetched') > 0) {
            $info .= ' (Stand ' . date('d.m.Y H:i', $this->ReadAttributeInteger('OnlineVacationsFetched')) . ')';
        }
        return $info;
    }

    public function GetConfigurationForm()
    {
        $form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        $rows = [];
        foreach ($this->GetShutters() as $id) {
            $pos = @IPS_GetObjectIDByIdent('Position', $id);
            $st = @IPS_GetObjectIDByIdent('Status', $id);
            $rows[] = [
                'name'     => IPS_GetName($id),
                'position' => $pos ? GetValueInteger($pos) . ' %' : '-',
                'status'   => $st ? GetValueString($st) : ''
            ];
        }
        $this->PatchForm($form['actions'], 'ShutterList', 'values', $rows);
        $logRows = [];
        foreach (array_slice(json_decode($this->ReadAttributeString('Log'), true) ?: [], 0, 200) as $e) {
            $row = $this->FormatLogEntry($e);
            unset($row['ts'], $row['id']);
            if ($row['result'] === 'Fehler') {
                $row['rowColor'] = '#FFC0C0';
            }
            $logRows[] = $row;
        }
        $this->PatchForm($form['actions'], 'LogList', 'values', $logRows);
        $this->PatchForm($form['elements'], 'WebVisuInfo', 'caption', $this->ReadPropertyBoolean('WebVisu') && $this->ReadAttributeString('HookKey') !== ''
            ? 'Die Übersicht steckt fertig in der Variable „Rollladen-Übersicht“ (unter dieser Instanz). Im Heimnetz: ' . $this->HookAddress()
              . ($this->ConnectAddress() !== '' ? '  ·  Von unterwegs (verschlüsselt über Symcon Connect): ' . $this->ConnectAddress() : '  ·  Für unterwegs Symcon Connect aktivieren, Port 3777 nicht im Router freigeben.')
            : '');
        [$ccuText, $ccuWarn] = $this->CCUCertInfo();
        $this->PatchForm($form['elements'], 'CCUCertInfo', 'caption', $ccuText);
        if ($ccuWarn) {
            $this->PatchForm($form['elements'], 'CCUCertPanel', 'caption', 'Verbindung zur CCU (Warnung)');
            $this->PatchForm($form['elements'], 'CCUCertPanel', 'expanded', true);
        }
        $this->PatchForm($form['elements'], 'VacationInfo', 'caption', $this->VacationInfoText());
        $this->PatchForm($form['elements'], 'HolidayInfo', 'caption', 'Feiertage ' . date('Y') . ': ' . implode(', ', array_map(function ($d, $n) {
            return date('d.m.', strtotime($d)) . ' ' . $n;
        }, array_keys($this->Holidays((int) date('Y'))), $this->Holidays((int) date('Y')))));
        return json_encode($form);
    }

    // ------------------------------------------------------------------
    // Zertifikat der CCU (1.45)
    // ------------------------------------------------------------------

    private function CCUCerts(): array
    {
        $c = json_decode($this->ReadAttributeString('CCUCerts'), true);
        return is_array($c) ? $c : [];
    }

    /** CCU-Verbindungen aller Rollläden, "host:port" => {host, port, ssl, auth}. */
    private function CCUEndpoints(): array
    {
        $out = [];
        foreach ($this->GetShutters() as $id) {
            $e = json_decode(ROL_GetCCUEndpoint($id), true);
            if (is_array($e) && isset($e['host'], $e['port'])) {
                $out[$e['host'] . ':' . $e['port']] = $e;
            }
        }
        ksort($out);
        return $out;
    }

    /** Gespeicherter SHA-256-Fingerabdruck einer CCU-Verbindung, '' wenn keiner gespeichert ist. */
    public function GetCCUFingerprint(string $Host, int $Port): string
    {
        return (string) ($this->CCUCerts()[$Host . ':' . $Port]['fp'] ?? '');
    }

    /** Speichert die aktuellen Zertifikate der CCU. Dabei werden keine Zugangsdaten gesendet. */
    public function SaveCCUCertificate(): string
    {
        $msg = [];
        $new = [];
        foreach ($this->CCUEndpoints() as $key => $e) {
            if (!$e['ssl']) {
                continue;
            }
            $fp = $this->FetchFingerprint($e['host'], $e['port']);
            if ($fp === '') {
                $msg[] = $key . ': Zertifikat konnte nicht gelesen werden, nichts geändert.';
                continue;
            }
            $old = $this->GetCCUFingerprint($e['host'], $e['port']);
            $new[$key] = ['fp' => $fp, 'at' => time(), 'bad' => 0];
            $msg[] = $key . ': ' . ($old === '' ? 'gespeichert' : ($old === $fp ? 'unverändert' : 'ERSETZT, das Zertifikat ist anders als bisher')) . ', ' . $this->FingerprintText($fp);
        }
        if ($new) {
            $this->Locked('ROLZ_CCU', function () use ($new) {
                $this->WriteAttributeString('CCUCerts', json_encode(array_merge($this->CCUCerts(), $new)));
            });
            $this->AddLog('Zentrale', 'Zertifikat der CCU gespeichert', implode(', ', array_keys($new)), 'Konsole', 'erreicht', 'Sicherheit');
            $this->RefreshCCUCertInfo();
        }
        return $msg ? implode("\n", $msg) : 'Keine verschlüsselte Verbindung (SSL) zur CCU gefunden.';
    }

    /** Löscht die gespeicherten Zertifikate. Danach wird wieder ohne Prüfung verbunden. */
    public function ClearCCUCertificate(): string
    {
        $this->Locked('ROLZ_CCU', function () {
            $this->WriteAttributeString('CCUCerts', '{}');
        });
        $this->AddLog('Zentrale', 'Zertifikat der CCU gelöscht', 'Bedienung', 'Konsole', 'erreicht', 'Sicherheit');
        $this->RefreshCCUCertInfo();
        return 'Gespeichertes Zertifikat gelöscht. Die Verbindung zur CCU wird nicht mehr geprüft.';
    }

    /** Meldung eines Rollladens: Zertifikat passt nicht. Protokoll und Benachrichtigung höchstens einmal am Tag. */
    public function ReportCCUCertificate(string $Host, int $Port)
    {
        $key = $Host . ':' . $Port;
        $report = $this->Locked('ROLZ_CCU', function () use ($key) {
            $certs = $this->CCUCerts();
            if (!isset($certs[$key]) || time() - (int) $certs[$key]['bad'] < 86400) {
                return false;
            }
            $certs[$key]['bad'] = time();
            $this->WriteAttributeString('CCUCerts', json_encode($certs));
            return true;
        });
        if ($report) {
            $this->AddLog('Zentrale', 'Verbindung zur CCU abgelehnt', 'Zertifikat von ' . $key . ' passt nicht zum gespeicherten', 'Überwachung', 'Fehler', 'Sicherheit');
            $this->Notify('error', 'Rollladensteuerung', 'Das Zertifikat der CCU (' . $key . ') hat sich geändert. Verbindung abgelehnt, bitte prüfen.');
        }
    }

    private function FetchFingerprint(string $host, int $port): string
    {
        $ctx = stream_context_create(['ssl' => [
            'capture_peer_cert' => true, 'verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true
        ]]);
        $s = @stream_socket_client('ssl://' . $host . ':' . $port, $errno, $error, 5, STREAM_CLIENT_CONNECT, $ctx);
        if ($s === false) {
            $this->SendDebug('CCU', 'Zertifikat ' . $host . ':' . $port . ': ' . $error, 0);
            return '';
        }
        $cert = stream_context_get_params($s)['options']['ssl']['peer_certificate'] ?? null;
        fclose($s);
        return $cert ? (string) openssl_x509_fingerprint($cert, 'sha256') : '';
    }

    private function FingerprintText(string $fp): string
    {
        return 'SHA-256 ' . strtoupper(implode(':', str_split($fp, 2)));
    }

    /** @return array{0:string,1:bool} [Text für das Formular, Warnung nötig] */
    private function CCUCertInfo(): array
    {
        $certs = $this->CCUCerts();
        $lines = [];
        $warn = false;
        foreach ($this->CCUEndpoints() as $key => $e) {
            $c = $certs[$key] ?? null;
            if (!$e['ssl']) {
                $warn = $warn || $e['auth'];
                $lines[] = $key . ': ' . ($e['auth']
                    ? 'WARNUNG: Benutzer und Passwort werden unverschlüsselt (HTTP) gesendet. Bitte im HomeMatic Socket SSL einschalten.'
                    : 'unverschlüsselt (HTTP), ohne Zugangsdaten.');
            } elseif ($c === null) {
                $warn = true;
                $lines[] = $key . ': WARNUNG: Das Zertifikat der CCU wird nicht geprüft. Bitte „Zertifikat der CCU speichern“ anklicken.';
            } elseif ($c['bad'] > 0) {
                $warn = true;
                $lines[] = $key . ': WARNUNG: Verbindung am ' . date('d.m.Y H:i', $c['bad']) . ' abgelehnt, das Zertifikat passte nicht. Nur neu speichern, wenn du die CCU oder ihr Zertifikat selbst geändert hast. Gespeichert: ' . $this->FingerprintText($c['fp']);
            } else {
                $lines[] = $key . ': Zertifikat wird geprüft, gespeichert am ' . date('d.m.Y H:i', $c['at']) . '. ' . $this->FingerprintText($c['fp']);
            }
        }
        return [$lines ? implode("\n", $lines) : 'Noch kein Rollladen mit HomeMatic-Aktor zugeordnet.', $warn];
    }

    private function RefreshCCUCertInfo()
    {
        if (method_exists($this, 'UpdateFormField')) {
            $this->UpdateFormField('CCUCertInfo', 'caption', $this->CCUCertInfo()[0]);
        }
    }

    // ------------------------------------------------------------------
    // Web-Visualisierung über WebHook (funktioniert in WebFront, Kachel-Visu und App)
    // ------------------------------------------------------------------

    private function HookPath(): string
    {
        return '/hook/rollladen' . $this->InstanceID;
    }

    private function SetupWebVisu()
    {
        if (!$this->ReadPropertyBoolean('WebVisu')) {
            return;
        }
        $key = $this->ReadAttributeString('HookKey');
        if (strlen($key) < 64) {
            $key = bin2hex(random_bytes(32));
            $this->WriteAttributeString('HookKey', $key);
        }
        $ids = IPS_GetInstanceListByModuleID('{015A6EB8-D6E5-4B93-B496-0D3F77AE9FE1}');
        if (count($ids) > 0) {
            $hooks = json_decode(IPS_GetProperty($ids[0], 'Hooks'), true) ?: [];
            $found = false;
            foreach ($hooks as $i => $h) {
                if ($h['Hook'] === $this->HookPath()) {
                    $found = true;
                    if ($h['TargetID'] !== $this->InstanceID) {
                        $hooks[$i]['TargetID'] = $this->InstanceID;
                        $found = false;
                    }
                }
            }
            if (!$found) {
                $hooks = array_values(array_filter($hooks, function ($h) {
                    return $h['Hook'] !== $this->HookPath();
                }));
                $hooks[] = ['Hook' => $this->HookPath(), 'TargetID' => $this->InstanceID];
                IPS_SetProperty($ids[0], 'Hooks', json_encode($hooks));
                IPS_ApplyChanges($ids[0]);
            }
        }
        $url = $this->HookPath() . '?key=' . $key;
        $box = '<iframe src="' . $url . '" style="display:block;width:100%;height:calc(100vh - 16px);min-height:600px;border:0;border-radius:12px;background:' . ($this->ReadPropertyInteger('WebTheme') === 1 ? '#ffffff' : '#151a26') . ';"></iframe>';
        if ($this->GetValue('Visualisierung') !== $box) {
            $this->SetValue('Visualisierung', $box);
        }
        $logBox = str_replace('?key=' . $key . '"', '?key=' . $key . '&amp;view=log"', $box);
        if ($this->GetValue('ProtokollAnsicht') !== $logBox) {
            $this->SetValue('ProtokollAnsicht', $logBox);
        }
    }

    /** Erzeugt einen neuen Schlüssel für die Web-Übersicht (alte Adresse wird ungültig). */
    public function NewVisuKey()
    {
        $this->WriteAttributeString('HookKey', '');
        $this->SetupWebVisu();
        $this->AddLog('Zentrale', 'Neuer Schlüssel für die Übersicht', 'Bedienung', 'Konsole', 'erreicht', 'Planwechsel');
        if (method_exists($this, 'ReloadForm')) {
            $this->ReloadForm();
        }
    }

    private function ConnectAddress(): string
    {
        if (!function_exists('CC_GetUrl')) {
            return '';
        }
        $ids = IPS_GetInstanceListByModuleID('{9486D575-BE8C-4ED8-B5B5-20930E26DE6F}');
        if (count($ids) === 0) {
            return '';
        }
        $url = (string) @CC_GetUrl($ids[0]);
        if ($url === '') {
            return '';
        }
        return rtrim($url, '/') . $this->HookPath() . '?key=' . $this->ReadAttributeString('HookKey');
    }

    private function HookAddress(): string
    {
        $ip = '<IP von Symcon>';
        if (function_exists('Sys_GetNetworkInfo')) {
            foreach (@Sys_GetNetworkInfo() ?: [] as $n) {
                if (!empty($n['IP']) && $n['IP'] !== '127.0.0.1' && $n['IP'] !== '0.0.0.0') {
                    $ip = $n['IP'];
                    break;
                }
            }
        }
        return 'http://' . $ip . ':3777' . $this->HookPath() . '?key=' . $this->ReadAttributeString('HookKey');
    }

    protected function ProcessHookData()
    {
        // Sicherheits-Header für jede Antwort
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: no-referrer');
        // Kein X-Frame-Options/frame-ancestors: die Kachel-Visualisierung bettet HTMLBoxen in eigene
        // (teils sandboxed) Frames ein, das würde die eigene Übersicht blockieren. Schutz erfolgt über den Schlüssel.

        [$ip, $local] = $this->RequestSource();
        $this->SendDebug('Webzugriff', 'Absender ' . $ip . ($local ? ' (Heimnetz)' : ' (extern)')
            . (isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? ', weitergeleitet' : ', direkt'), 0);
        if (!$this->ReadPropertyBoolean('WebVisu')) {
            $this->HookDeny(404, 'Nicht verfügbar');
            return;
        }
        if ($this->ReadPropertyBoolean('WebLocalOnly') && !$local) {
            $this->HookDeny(403, 'Nur im Heimnetz erlaubt');
            return;
        }
        if (!$local && $this->HookLocked($ip)) {
            $this->HookDeny(429, 'Zu viele Fehlversuche, bitte später erneut versuchen');
            return;
        }

        // optional zusätzlich Benutzer/Passwort (HTTP Basic)
        $user = $this->ReadPropertyString('WebUser');
        $pass = $this->ReadPropertyString('WebPassword');
        if ($user !== '' || $pass !== '') {
            $u = (string) ($_SERVER['PHP_AUTH_USER'] ?? '');
            $p = (string) ($_SERVER['PHP_AUTH_PW'] ?? '');
            if (!hash_equals($user, $u) || !hash_equals($pass, $p)) {
                if ($u !== '' || $p !== '') {
                    $this->HookFailed($ip, $local, 'falsches Passwort');
                }
                header('WWW-Authenticate: Basic realm="Rollladensteuerung", charset="UTF-8"');
                $this->HookDeny(401, 'Anmeldung erforderlich');
                return;
            }
        }

        $key = $this->ReadAttributeString('HookKey');
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

        // Daten und Befehle nur per POST mit JSON-Body (Schlüssel nicht in der URL, Schutz vor fremden Seiten/CSRF)
        if ($method === 'POST') {
            $body = json_decode((string) file_get_contents('php://input'), true);
            if (!is_array($body) || strlen($key) < 32 || !hash_equals($key, (string) ($body['key'] ?? ''))) {
                $this->HookFailed($ip, $local, 'falscher Schlüssel');
                $this->HookDeny(403, 'Zugriff verweigert');
                return;
            }
            $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
            $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
            if ($origin !== '' && $host !== '' && parse_url($origin, PHP_URL_HOST) !== parse_url('http://' . $host, PHP_URL_HOST)) {
                $this->HookDeny(403, 'Fremde Herkunft');
                return;
            }
            $this->HookSuccess($ip, $local);
            if (($body['do'] ?? '') === 'action') {
                $ident = (string) ($body['ident'] ?? '');
                $value = $body['value'] ?? '';
                if (in_array($ident, ['Zentral', 'VisuToggle', 'VisuShutter'], true)) {
                    $this->RequestAction($ident, $ident === 'Zentral' ? (int) $value : (string) $value);
                }
            }
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($this->FullVisuData((string) ($body['logRev'] ?? '')));
            return;
        }

        // Seite selbst: Schlüssel einmalig im Aufruf (steckt in der Variable), danach nur noch im Speicher der Seite
        if (strlen($key) < 32 || !hash_equals($key, (string) ($_GET['key'] ?? ''))) {
            $this->HookFailed($ip, $local, 'falscher Schlüssel');
            $this->HookDeny(403, 'Zugriff verweigert');
            return;
        }
        $this->HookSuccess($ip, $local);
        header('Content-Type: text/html; charset=utf-8');
        $html = file_get_contents(__DIR__ . '/module.html');
        echo '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<meta name="referrer" content="no-referrer"><meta name="robots" content="noindex,nofollow">'
            . '<title>Rollladensteuerung</title><style>'
            . ':root{--accent-color:#3d8bfd;--on-accent-color:#fff;--error-color:#e5484d;--card-color:#1c2233;color-scheme:dark;}'
            . 'html,body{height:100%;}body{margin:0;padding:14px;box-sizing:border-box;background:#151a26;color:#e8ecf4;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;}'
            . '.z-root{min-height:100%;}.z-short{flex:1 1 auto;display:flex;flex-direction:column;min-height:0;}.z-short .z-log{flex:1 1 auto;max-height:none;overflow:hidden;}'
            . '.z-root.full .z-full{flex:1 1 auto;}.z-root.logonly #closeLog,.z-root.logonly .z-chips{display:none;}.z-root.full .z-tablewrap{flex:1 1 auto;max-height:none;}'
            . $this->ThemeCss()
            . '</style></head><body>' . $html
            . '<script>(function(){'
            . 'var K=' . json_encode($key) . ';'
            . 'try{history.replaceState(null,"",location.pathname);}catch(e){}'
            . 'var T=null;function post(b){b.key=K;b.logRev=(typeof logRev==="string")?logRev:"";return fetch(location.pathname,{method:"POST",cache:"no-store",credentials:"same-origin",headers:{"Content-Type":"application/json"},body:JSON.stringify(b)}).then(function(r){if(r.status===403||r.status===429||r.status===404){if(T){clearTimeout(T);}T=false;document.body.insertAdjacentHTML("afterbegin","<p style=\\"padding:8px 12px;border-radius:8px;background:#8a2a2a;color:#fff\\">Verbindung abgelaufen – bitte Seite neu laden.</p>");throw new Error(r.status);}if(!r.ok){throw new Error(r.status);}return r.json();}).then(handleMessage).catch(function(){});}'
            . 'window.requestAction=function(ident,value){post({do:"action",ident:ident,value:value});};'
            . 'handleMessage(' . json_encode($this->FullVisuData()) . ');'
            . (($_GET['view'] ?? '') === 'log' ? 'document.querySelector(".z-root").classList.add("full","logonly");' : '')
            // Abfrage: jede Sekunde während einer Fahrt, sonst alle 3 s; nie zwei Abfragen gleichzeitig
            . 'var busy=false;function poll(){if(T===false){return;}if(busy){T=setTimeout(poll,500);return;}busy=true;post({do:"data"}).then(function(){busy=false;},function(){busy=false;}).then(function(){if(T!==false){T=setTimeout(poll,(typeof visuBusy==="function"&&visuBusy())?1000:3000);}});}'
            . 'T=setTimeout(poll,1000);'
            . '})();</script></body></html>';
    }

    private function ThemeCss(): string
    {
        $light = ':root{--accent-color:#2f6fe4;--on-accent-color:#fff;--error-color:#d93036;--card-color:#ffffff;color-scheme:light;}'
            . 'body{background:#ffffff !important;color:#1d2330 !important;}'
            . '.z-card,.z-right,.z-short,.z-tog,.z-btn{background:#f2f4f8 !important;}'
            . '.z-btn{border-color:#d5dae3 !important;}.z-btn:active{background:var(--accent-color) !important;color:#fff !important;}'
            . '.z-chip{background:#eef1f6 !important;}.z-chip.warn{background:var(--error-color) !important;color:#fff !important;}'
            . '.z-win{border-color:#b9c1cf !important;}[data-shape="haustuer"] .z-win{border-color:#555c68 !important;}'
            . '.z-tog[aria-pressed="false"] .z-track{background:#c9cfd9;}'
            . '.z-log div,.z-table td{border-color:#e4e8ee !important;}.z-table th{background:#ffffff !important;}'
            . '.z-sel{background:#fff !important;border-color:#cfd5df !important;}';
        switch ($this->ReadPropertyInteger('WebTheme')) {
            case 1:
                return $light;
            case 2:
                return '@media (prefers-color-scheme: light){' . $light . '}';
        }
        return '';
    }

    private function HookDeny(int $code, string $text)
    {
        http_response_code($code);
        header('Content-Type: text/plain; charset=utf-8');
        echo $text;
    }

    /**
     * Echte Absenderadresse der aktuellen Anfrage und ob sie aus dem Heimnetz kommt.
     * Weitergeleitete Anfragen (z. B. Symcon Connect) gelten immer als extern. Die weitergeleitete Adresse zählt
     * nur, wenn die Anfrage vom Symcon-Rechner selbst kommt, und davon nur der letzte Eintrag.
     *
     * @return array{0:string,1:bool} [Adresse, Heimnetz]
     */
    private function RequestSource(): array
    {
        $ip = $this->NormalizeAddress((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        if (!isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return [$ip === '' ? 'unbekannt' : $ip, $this->IsLocalAddress($ip)];
        }
        if ($ip === '::1' || strpos($ip, '127.') === 0) {
            $list = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip = $this->NormalizeAddress((string) end($list));
        }
        return [$ip === '' ? 'unbekannt' : $ip, false];
    }

    /** Einheitliche Schreibweise einer IP-Adresse (ohne Port und Zone, IPv4 in IPv6 als IPv4), '' wenn ungültig. */
    private function NormalizeAddress(string $ip): string
    {
        $ip = trim($ip);
        if (preg_match('/^\[([^\]]+)\](?::\d+)?$/', $ip, $m) || preg_match('/^(\d+\.\d+\.\d+\.\d+):\d+$/', $ip, $m)) {
            $ip = $m[1];
        }
        $ip = explode('%', $ip)[0];
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return '';
        }
        $bin = inet_pton($ip);
        if (strlen($bin) === 16 && substr($bin, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
            $bin = substr($bin, 12);
        }
        return (string) inet_ntop($bin);
    }

    /** Erwartet eine Adresse aus NormalizeAddress(). */
    private function IsLocalAddress(string $ip): bool
    {
        if ($ip === '') {
            return false;
        }
        if ($ip === '::1' || strpos($ip, '127.') === 0 || stripos($ip, 'fe80:') === 0 || preg_match('/^f[cd][0-9a-f]{2}:/i', $ip)) {
            return true;
        }
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }

    private function HookFails(): array
    {
        $f = json_decode($this->ReadAttributeString('HookFails'), true);
        $now = time();
        $out = [];
        foreach (is_array($f) ? $f : [] as $ip => $e) {
            if (($e['until'] ?? 0) > $now || ($e['last'] ?? 0) > $now - 900) {
                $out[$ip] = $e;
            }
        }
        return $out;
    }

    private function HookLocked(string $ip): bool
    {
        $f = $this->HookFails();
        return isset($f[$ip]) && ($f[$ip]['until'] ?? 0) > time();
    }

    /** Hebt alle Web-Sperren nach Fehlversuchen auf. */
    public function ClearWebLocks()
    {
        $this->WriteAttributeString('HookFails', '{}');
        $this->AddLog('Zentrale', 'Web-Sperren aufgehoben', 'Bedienung', 'Konsole', 'erreicht', 'Sicherheit');
    }

    private function HookFailed(string $ip, bool $local, string $why)
    {
        // Geräte im Heimnetz (und Symcon selbst) werden nie gesperrt, sonst sperrt man sich nach
        // einem Schlüsselwechsel mit noch offenen alten Seiten selbst aus.
        if ($local) {
            usleep(200000);
            return;
        }
        // Zählen unter Sperre, damit gleichzeitige Versuche alle mitzählen
        $locked = $this->Locked('ROLZ_Hook', function () use ($ip) {
            $now = time();
            $f = $this->HookFails();
            $e = $f[$ip] ?? ['count' => 0, 'last' => 0, 'until' => 0];
            $e['count']++;
            $e['last'] = $now;
            $lock = $e['count'] >= 5;
            if ($lock) {
                $e['until'] = $now + 15 * 60;
                $e['count'] = 0;
            }
            $f[$ip] = $e;
            if (count($f) > self::MAX_HOOK_FAILS) {
                // älteste Einträge zuerst verwerfen, laufende Sperren zuletzt
                uasort($f, function ($a, $b) use ($now) {
                    return [$a['until'] > $now, $a['last']] <=> [$b['until'] > $now, $b['last']];
                });
                $f = array_slice($f, -self::MAX_HOOK_FAILS, null, true);
            }
            $this->WriteAttributeString('HookFails', json_encode($f));
            return $lock;
        });
        if ($locked) {
            $this->AddLog('Zentrale', 'Web-Zugriff gesperrt', '5 Fehlversuche von ' . $ip . ' (' . $why . '), Sperre 15 min', 'Webseite', 'Fehler', 'Sicherheit');
            $this->Notify('error', 'Rollladensteuerung', 'Web-Zugriff von ' . $ip . ' nach 5 Fehlversuchen gesperrt');
        }
        usleep(500000);
    }

    private function HookSuccess(string $ip, bool $local)
    {
        if ($local || !isset($this->HookFails()[$ip])) {
            return;
        }
        $this->Locked('ROLZ_Hook', function () use ($ip) {
            $f = $this->HookFails();
            unset($f[$ip]);
            $this->WriteAttributeString('HookFails', json_encode($f));
        });
    }

    public function GetVisualizationTile()
    {
        $html = file_get_contents(__DIR__ . '/module.html');
        return $html . '<script>handleMessage(' . json_encode(json_encode($this->FullVisuData())) . ');</script>';
    }

    // ------------------------------------------------------------------
    // Zustand
    // ------------------------------------------------------------------

    private function UpdateState(bool $fromTimer)
    {
        $this->Locked('ROLZ_State', function () use ($fromTimer) {
            $this->UpdateStateLocked($fromTimer);
        });
    }

    private function UpdateStateLocked(bool $fromTimer)
    {
        $now = time();
        $old = json_decode($this->ReadAttributeString('State'), true) ?: [];

        // Sonne
        [$azimuth, $elevation] = $this->SunPosition($now);
        [$sunrise, $sunset, $solarNoon] = $this->SunTimes($now);

        // Sensoren
        $brightness = $this->ReadNumber($this->ReadPropertyInteger('BrightnessVariable'));
        $temperature = $this->ReadNumber($this->ReadPropertyInteger('TemperatureVariable'));
        // 1.38: Sensor-Wächter. Ausgefallene Werte nicht verwenden.
        $fails = $this->CheckSensors($now);
        if (isset($fails['lux'])) {
            $brightness = null;
            $this->luxFailed = true;
        }
        if (isset($fails['temp'])) {
            $temperature = null;
        }

        // Kalender und Plan
        $holidayName = $this->HolidayName($now);
        $vacationName = $this->VacationName($now);
        $holiday = $holidayName !== '' || $vacationName !== '';
        $plan = $holiday ? 'Feiertag' : 'Normal';
        $dow = (int) date('N', $now);
        $weekendLike = $dow >= 6 || $holiday;

        // Tag/Nacht für aktiven Plan und Normalplan
        $dayActive = $this->ComputeDay('active', $plan, $now, $brightness, $elevation);
        $dayNormal = $dayActive;
        // Sensor allein (für Rollläden mit eigenem Wochenplan)
        $sensorDay = $this->ComputeDay('sensor', '', $now, $brightness, $elevation);

        $phaseId = $this->ReadAttributeInteger('PhaseId');
        if (isset($old['dayActive']) && $old['dayActive'] !== $dayActive) {
            $phaseId++;
            $this->WriteAttributeInteger('PhaseId', $phaseId);
            $this->AddLog('Zentrale', $dayActive ? 'Tag beginnt' : 'Nacht beginnt', 'Plan ' . $plan . $this->SensorText($brightness, $elevation), 'Wochenplan', 'erreicht', 'Planwechsel');
        }
        $phaseIdNormal = $this->ReadAttributeInteger('PhaseIdNormal');
        if (isset($old['dayNormal']) && $old['dayNormal'] !== $dayNormal) {
            $phaseIdNormal++;
            $this->WriteAttributeInteger('PhaseIdNormal', $phaseIdNormal);
        }
        if (isset($old['plan']) && $old['plan'] !== $plan) {
            $this->AddLog('Zentrale', 'Wochenplan ' . $plan . ' aktiv', $holidayName ?: ($vacationName ?: 'Werktag'), 'Zentrale', 'erreicht', 'Planwechsel');
        }

        // Anwesenheit, Alarm
        $presence = $this->ReadFlag($this->ReadPropertyInteger('PresenceVariable'), $this->ReadPropertyBoolean('PresenceInvert'));
        $armed = $this->ReadFlag($this->ReadPropertyInteger('AlarmArmedVariable'), $this->ReadPropertyBoolean('AlarmArmedInvert'));
        $triggered = $this->ReadFlag($this->ReadPropertyInteger('AlarmTriggeredVariable'), $this->ReadPropertyBoolean('AlarmTriggeredInvert'));
        $fireRaw = $this->ReadFlag($this->ReadPropertyInteger('FireAlarmVariable'), $this->ReadPropertyBoolean('FireAlarmInvert'));
        $closeEnabled = $this->GetValue('AbwesenheitSchliessen');
        $react = (bool) $this->GetValue('AlarmAlleHoch');
        // Feueralarm: alle hoch (Fluchtwege). Einbruchalarm: wählbar nichts tun / alle schließen / alle hoch.
        $fire = $react && $fireRaw === true;
        $burglarAction = $this->ReadPropertyInteger('BurglarAction');
        $burglar = ($react && $triggered === true && in_array($burglarAction, [1, 2], true)) ? $burglarAction : 0;
        $alarm = $fire || $burglar > 0;
        if ($fire && empty($old['fire'])) {
            $this->AddLog('Zentrale', 'Feueralarm: alle Rollläden auf', 'Feueralarm ausgelöst', 'Zentrale', 'erreicht', 'Sicherheit');
            $this->Notify('fire', 'Feueralarm', 'Feueralarm ausgelöst: alle Rollläden fahren hoch.');
        }
        if ($burglar > 0 && (int) ($old['burglar'] ?? 0) !== $burglar) {
            $txt = $burglar === 1 ? 'alle Rollläden schließen' : 'alle Rollläden auf';
            $this->AddLog('Zentrale', 'Einbruchalarm: ' . $txt, 'Alarmanlage ausgelöst', 'Zentrale', 'erreicht', 'Sicherheit');
            $this->Notify('alarm', 'Einbruchalarm', 'Alarm ausgelöst: ' . $txt . '.');
        }
        // Beginn von Abwesenheit/Scharf merken: Handbedienung von davor wird dann aufgehoben
        $closeNow = $closeEnabled && ($presence === false || $armed === true);
        $closeSince = $this->ReadAttributeInteger('CloseSince');
        if ($closeNow && $closeSince === 0) {
            $closeSince = $now;
            $this->WriteAttributeInteger('CloseSince', $now);
        } elseif (!$closeNow && $closeSince !== 0) {
            $closeSince = 0;
            $this->WriteAttributeInteger('CloseSince', 0);
        }

        // Sturm
        $storm = $this->ComputeStorm($now, $old);

        // Duty Cycle
        $duty = $this->ReadNumber($this->ReadPropertyInteger('DutyCycleVariable'));
        $dutyHigh = $duty !== null && $duty >= $this->ReadPropertyFloat('DutyCycleLimit');

        $state = [
            'ts'            => $now,
            'auto'          => (bool) $this->GetValue('Automatik'),
            'alarm'         => $alarm,
            'fire'          => $fire,
            'fireRaw'       => $fireRaw === true,
            'burglar'       => $burglar,
            'closeSince'    => $closeSince,
            'armed'         => $closeEnabled && $armed === true,
            'absent'        => $closeEnabled && $presence === false,
            'storm'         => $storm && $this->GetValue('Sturmschutz'),
            'stormRaw'      => $storm,
            // Temperatur mit Hysterese: Hitze aus erst unter Grenze − Hysterese, Frost aus erst über Grenze + Hysterese
            // Temperatur ausgefallen: von November bis März vorsichtshalber Frost annehmen (1.38)
            'frost'         => (bool) $this->GetValue('Frostschutz') && ($temperature !== null
                ? $temperature <= $this->ReadPropertyFloat('FrostThreshold') + (!empty($old['frost']) ? $this->ReadPropertyFloat('TempHysteresis') : 0)
                : (isset($fails['temp']) && in_array((int) date('n', $now), [11, 12, 1, 2, 3], true))),
            'sensorFail'    => array_keys($fails),
            'luxFail'       => isset($fails['lux']),
            'unreachDelay'  => max(1, $this->ReadPropertyInteger('UnreachDelay')) * 60,
            'heat'          => $temperature !== null
                && $temperature >= $this->ReadPropertyFloat('HeatThreshold') - (!empty($old['heat']) ? $this->ReadPropertyFloat('TempHysteresis') : 0),
            'shadeEnabled'  => (bool) $this->GetValue('Beschattung'),
            'summerVent'    => (bool) $this->GetValue('Sommerlueften'),
            'brightness'    => $brightness,
            'temperature'   => $temperature,
            'azimuth'       => $azimuth,
            'elevation'     => $elevation,
            'shadeLuxOn'    => $this->ReadPropertyFloat('ShadeLuxOn'),
            'shadeLuxOff'   => $this->ReadPropertyFloat('ShadeLuxOff'),
            'shadeDelayOn'  => $this->ReadPropertyInteger('ShadeDelayOn'),
            'shadeDelayOff' => $this->ReadPropertyInteger('ShadeDelayOff'),
            'plan'          => $plan,
            'holiday'       => $holiday,
            'weekendLike'   => $weekendLike,
            'sunrise'       => $sunrise,
            'sunset'        => $sunset,
            'solarNoon'     => $solarNoon,
            'sensorDay'     => $sensorDay,
            'dayActive'     => $dayActive,
            'dayNormal'     => $dayNormal,
            'phaseId'       => $phaseId,
            'phaseIdNormal' => $phaseIdNormal,
            'stagger'       => max(0, $this->ReadPropertyInteger('StaggerSeconds')),
            'dutyHigh'      => $dutyHigh,
            'xmas'          => (bool) $this->GetValue('Weihnachtsbeleuchtung'),
            // automatische Reihenfolge beim gestaffelten Fahren (Position in der Liste, ab 0)
            'order'         => array_flip($this->GetShutters())
        ];
        $this->WriteAttributeString('State', json_encode($state));

        // Variablen
        $this->SetValueIfChanged('Tag', $dayActive);
        $this->SetValueIfChanged('AktiverPlan', $plan);
        $this->SetValueIfChanged('Kalender', $holidayName !== '' ? 'Feiertag: ' . $holidayName : ($vacationName !== '' ? 'Ferien: ' . $vacationName : ($dow >= 6 ? 'Wochenende' : 'Werktag')));
        if ($azimuth !== null) {
            $this->SetValueIfChanged('Azimut', round($azimuth, 1));
        }
        if ($elevation !== null) {
            $this->SetValueIfChanged('Elevation', round($elevation, 1));
        }
        $this->SetValueIfChanged('SturmAktiv', $storm);
        $this->SetValueIfChanged('AlarmAktiv', $triggered === true || $fireRaw === true);
        $statusParts = [$dayActive ? 'Tag' : 'Nacht', 'Plan ' . $plan];
        if ($state['storm']) {
            $statusParts[] = 'Sturm';
        }
        if ($fire) {
            $statusParts[] = 'Feueralarm';
        } elseif ($burglar > 0) {
            $statusParts[] = 'Einbruchalarm';
        }
        if ($state['frost']) {
            $statusParts[] = 'Frostschutz';
        }
        if ($dutyHigh) {
            $statusParts[] = 'Duty Cycle hoch';
        }
        if ($fails) {
            $statusParts[] = 'Sensor gestört';
        }
        if ($state['xmas']) {
            $statusParts[] = 'Weihnachtsbeleuchtung';
        }
        $this->SetValueIfChanged('Status', implode(' · ', $statusParts));

        // Rollläden anstoßen: jede Minute oder bei relevanter Änderung
        $key = json_encode([$state['auto'], $fire, $state['fireRaw'], $state['luxFail'], $burglar, $state['armed'], $state['absent'], $state['storm'], $state['frost'], $dayActive, $dayNormal, $plan, $state['summerVent'], $state['shadeEnabled'], $dutyHigh, $state['xmas']]);
        if ($fromTimer || $key !== $this->ReadAttributeString('LastBroadcast')) {
            $this->WriteAttrString('LastBroadcast', $key);
            foreach ($this->GetShutters() as $id) {
                ROL_Evaluate($id);
            }
        }
        $this->PushVisu(['type' => 'info', 'info' => $this->InfoData($state)]);
    }

    private function SetValueIfChanged(string $ident, $value)
    {
        if ($this->GetValue($ident) !== $value) {
            $this->SetValue($ident, $value);
        }
    }

    private function SensorText(?float $brightness, ?float $elevation): string
    {
        switch ($this->ReadPropertyInteger('DayMode')) {
            case 1:
                return $brightness !== null ? ', ' . round($brightness) . ' lx' : '';
            case 2:
                return $elevation !== null ? ', Sonne ' . round($elevation, 1) . '°' : '';
        }
        return '';
    }

    /** Tag/Nacht mit Hysterese, Verzögerung und Zufallsversatz. */
    private function ComputeDay(string $key, string $plan, int $now, ?float $brightness, ?float $elevation): bool
    {
        $all = json_decode($this->ReadAttributeString('DayState'), true) ?: [];
        $st = $all[$key] ?? ['day' => null, 'pendVal' => null, 'pendAt' => 0];

        $planDay = $plan === '' ? true : $this->GetPlanPhaseAt($plan, $now);
        $current = $st['day'];
        $wasDay = $current === true;

        $sensor = true;
        switch ($this->ReadPropertyInteger('DayMode')) {
            case 1:
                if ($brightness !== null) {
                    $sensor = $brightness >= ($wasDay ? $this->ReadPropertyFloat('NightLux') : $this->ReadPropertyFloat('DayLux'));
                } elseif ($this->luxFailed && $elevation !== null) {
                    // Helligkeitssensor ausgefallen: ersatzweise nach Sonnenhöhe (1.38)
                    $sensor = $elevation >= ($wasDay ? $this->ReadPropertyFloat('NightElevation') : $this->ReadPropertyFloat('DayElevation'));
                }
                break;
            case 2:
                if ($elevation !== null) {
                    $sensor = $elevation >= ($wasDay ? $this->ReadPropertyFloat('NightElevation') : $this->ReadPropertyFloat('DayElevation'));
                }
                break;
            case 3:
                $f = $this->ReadFlag($this->ReadPropertyInteger('IsDayVariable'));
                if ($f !== null) {
                    $sensor = $f;
                }
                break;
        }
        $raw = $planDay && $sensor;
        // Plan hat gerade umgeschaltet? Dann gilt die Planzeit ohne Sensor-Verzögerung.
        $planChanged = array_key_exists('plan', $st) && $st['plan'] !== null && $st['plan'] !== $planDay;

        if ($current === null) {
            $st = ['day' => $raw, 'pendVal' => null, 'pendAt' => 0];
        } elseif ($raw !== $current) {
            if ($st['pendVal'] !== $raw) {
                // Verzögerung nur, wenn der Sensor den Wechsel auslöst (nicht bei „nur nach Wochenplan“ oder Planwechsel)
                $bySensor = $this->ReadPropertyInteger('DayMode') !== 0 && $planDay && !$planChanged;
                $delay = ($bySensor ? $this->ReadPropertyInteger('DayNightDelay') : 0) * 60;
                if ($this->GetValue('Urlaubsmodus')) {
                    $delay += random_int(0, max(0, $this->ReadPropertyInteger('RandomMax')) * 60);
                }
                $st['pendVal'] = $raw;
                $st['pendAt'] = $now + $delay;
            }
            if ($now >= $st['pendAt']) {
                $st = ['day' => $raw, 'pendVal' => null, 'pendAt' => 0];
            }
        } else {
            $st['pendVal'] = null;
            $st['pendAt'] = 0;
        }
        $st['plan'] = $planDay;
        $all[$key] = $st;
        $this->WriteAttrString('DayState', json_encode($all));
        return (bool) $st['day'];
    }

    private function ComputeStorm(int $now, array $old): bool
    {
        $warnID = $this->ReadPropertyInteger('StormVariable');
        $warn = $this->ReadNumber($warnID);
        $wind = $this->ReadNumber($this->ReadPropertyInteger('WindVariable'));
        // 1.46: Ja/Nein-Variable löst bei „Ja“ aus, der Schwellwert gilt nur für Warnstufen
        $warnBool = $warn !== null && IPS_GetVariable($warnID)['VariableType'] === 0;
        $byWarn = $warn !== null && ($warnBool ? $warn > 0 : $warn >= $this->ReadPropertyFloat('StormThreshold'));
        $byWind = $wind !== null && $wind >= $this->ReadPropertyFloat('WindThreshold');
        $active = $byWarn || $byWind;
        $until = $this->ReadAttributeInteger('StormUntil');
        if ($active) {
            $this->WriteAttrInt('StormUntil', $now + $this->ReadPropertyInteger('StormHold') * 60);
            if (empty($old['stormRaw'])) {
                $txt = [];
                if ($warn !== null) {
                    $txt[] = $warnBool ? 'Warnung ' . ($warn > 0 ? 'ja' : 'nein') : 'DWD-Stufe ' . $warn;
                }
                if ($wind !== null) {
                    $txt[] = 'Wind ' . round($wind) . ' km/h';
                }
                $by = $byWarn && $byWind ? 'Warnung und Wind' : ($byWarn ? 'Warnung' : 'Wind');
                $info = implode(', ', $txt) . ' (Auslöser: ' . $by . ')';
                $this->AddLog('Zentrale', 'Sturmwarnung', $info, 'Zentrale', 'erreicht', 'Sicherheit');
                $this->Notify('storm', 'Sturm', 'Sturmwarnung: ' . $info . '. '
                    . ($this->GetValue('Sturmschutz') ? 'Rollläden fahren in Sturmposition.' : 'Sturmschutz ist aus, Rollläden fahren nicht.'));
            }
            return true;
        }
        if ($until > $now) {
            return true;
        }
        if (!empty($old['stormRaw'])) {
            $this->AddLog('Zentrale', 'Sturmwarnung beendet', 'Haltezeit ' . $this->ReadPropertyInteger('StormHold') . ' min abgelaufen', 'Zentrale', 'erreicht', 'Sicherheit');
        }
        return false;
    }

    private function CentralToPlan()
    {
        if (!$this->GetValue('Automatik')) {
            $this->AddLog('Zentrale', 'Alle nach Plan nicht möglich', 'Automatik in der Zentrale ist aus', 'Bedienung', 'Warnung', 'Fahrten');
            return;
        }
        $ok = 0;
        $skipped = [];
        foreach ($this->GetShutters() as $id) {
            $why = ROL_CentralDriveToPlan($id);
            if ($why === '') {
                $ok++;
            } else {
                $skipped[] = IPS_GetName($id) . ' (' . $why . ')';
            }
        }
        $this->AddLog('Zentrale', 'Alle nach Plan', $ok . ' von ' . ($ok + count($skipped)) . ' Rollläden'
            . ($skipped ? ', nicht gefahren: ' . implode(', ', $skipped) : ''), 'Bedienung', $skipped ? 'Warnung' : 'erreicht', 'Fahrten');
    }

    private function CentralCommand(int $cmd)
    {
        if ($cmd === 4) {
            $this->CentralToPlan();
            return;
        }
        $names = ['up', 'stop', 'down', 'vent'];
        $labels = ['Alle auf', 'Stopp alle', 'Alle ab', 'Alle lüften'];
        if (!isset($names[$cmd])) {
            return;
        }
        $this->AddLog('Zentrale', $labels[$cmd], 'Zentralbefehl', 'Bedienung', 'erreicht', 'Fahrten');
        foreach ($this->GetShutters() as $id) {
            ROL_CentralCommand($id, $names[$cmd]);
        }
    }

    /** IDs aller Rollläden, die dieser Zentrale zugeordnet sind. */
    private function GetShutters(): array
    {
        $result = [];
        foreach (IPS_GetInstanceListByModuleID(self::$GUID_ROLLLADEN) as $id) {
            // Instanzen, die gerade erst angelegt werden, noch nicht ansprechen
            if (!$this->InstanceReady($id)) {
                continue;
            }
            if (@IPS_GetProperty($id, 'ControllerID') === $this->InstanceID) {
                $result[] = $id;
            }
        }
        usort($result, function ($a, $b) {
            $pa = IPS_GetObject($a)['ObjectPosition'];
            $pb = IPS_GetObject($b)['ObjectPosition'];
            return $pa === $pb ? strcmp(IPS_GetName($a), IPS_GetName($b)) : $pa <=> $pb;
        });
        return $result;
    }

    // ------------------------------------------------------------------
    // Wochenpläne
    // ------------------------------------------------------------------

    private function EnsurePlans()
    {
        $this->CreatePlans($this->InstanceID, 'ROLZ_Update(' . $this->InstanceID . ');', 300);
    }

    // ------------------------------------------------------------------
    // Kalender
    // ------------------------------------------------------------------


    private function HolidayName(int $ts, bool $manual = true): string
    {
        // manueller Schalter und externe Variable gelten nur für heute
        if ($manual && $this->GetValue('FeiertagManuell')) {
            return 'manuell';
        }
        $ext = $manual ? $this->ReadFlag($this->ReadPropertyInteger('HolidayVariable')) : null;
        if ($ext === true) {
            return 'Feiertag';
        }
        $date = date('Y-m-d', $ts);
        $list = $this->Holidays((int) date('Y', $ts));
        if (isset($list[$date])) {
            return $list[$date];
        }
        foreach (preg_split('/[,;\s]+/', $this->ReadPropertyString('ExtraHolidays')) as $d) {
            if (preg_match('/^(\d{1,2})\.(\d{1,2})\.?(\d{4})?$/', trim($d), $m)) {
                $y = isset($m[3]) && $m[3] !== '' ? (int) $m[3] : (int) date('Y', $ts);
                if (sprintf('%04d-%02d-%02d', $y, (int) $m[2], (int) $m[1]) === $date) {
                    return 'Zusatztag';
                }
            }
        }
        return '';
    }

    private function VacationName(int $ts): string
    {
        if ($this->GetValue('FerienManuell')) {
            return 'manuell';
        }
        if ($this->ReadFlag($this->ReadPropertyInteger('VacationVariable')) === true) {
            return 'Ferien';
        }
        $date = date('Y-m-d', $ts);
        $list = json_decode($this->ReadPropertyString('VacationList'), true) ?: [];
        foreach ($list as $v) {
            $from = $this->ParseDate((string) ($v['From'] ?? ''));
            $to = $this->ParseDate((string) ($v['To'] ?? ''));
            if ($from !== '' && $to !== '' && $date >= $from && $date <= $to) {
                return (string) ($v['Name'] ?? '') ?: 'Ferien';
            }
        }
        if ($this->ReadPropertyBoolean('VacationOnline')) {
            foreach (json_decode($this->ReadAttributeString('OnlineVacations'), true) ?: [] as $v) {
                if ($date >= $v['from'] && $date <= $v['to']) {
                    return $v['name'];
                }
            }
        }
        return '';
    }

    /** Weihnachtsbeleuchtung: liegt der Tag im eingestellten Zeitraum (TT.MM. bis TT.MM., auch über Neujahr)? */
    private function XmasInRange(int $ts): bool
    {
        $md = function (string $s): ?string {
            return preg_match('/^(\d{1,2})\.(\d{1,2})\.?$/', trim($s), $m) ? sprintf('%02d-%02d', (int) $m[2], (int) $m[1]) : null;
        };
        $from = $md($this->ReadPropertyString('XmasFrom'));
        $to = $md($this->ReadPropertyString('XmasTo'));
        if ($from === null || $to === null) {
            return false;
        }
        $d = date('m-d', $ts);
        return $from <= $to ? ($d >= $from && $d <= $to) : ($d >= $from || $d <= $to);
    }

    /** Automatik: Schalter nur beim Wechsel in den Zeitraum hinein bzw. hinaus setzen, dazwischen bleibt Handbedienung erhalten. */
    private function XmasAuto()
    {
        if ($this->ReadPropertyInteger('XmasMode') !== 1) {
            return;
        }
        $in = $this->XmasInRange(time()) ? 1 : 0;
        if ($this->ReadAttributeInteger('XmasAutoLast') === $in) {
            return;
        }
        $this->WriteAttributeInteger('XmasAutoLast', $in);
        if ((bool) $this->GetValue('Weihnachtsbeleuchtung') !== (bool) $in) {
            $this->SetValue('Weihnachtsbeleuchtung', (bool) $in);
            $this->AddLog('Zentrale', 'Weihnachtsbeleuchtung ' . ($in ? 'ein' : 'aus'), $in ? 'Zeitraum beginnt' : 'Zeitraum vorbei', 'Automatik', 'erreicht', 'Planwechsel');
        }
    }

    /** Weihnachtsbeleuchtung an einem Tag (heute: Schalter, später: Zeitraum bzw. Schalter bleibt). */
    private function XmasOn(int $ts): bool
    {
        $now = (bool) $this->GetValue('Weihnachtsbeleuchtung');
        if (date('Y-m-d', $ts) === date('Y-m-d') || $this->ReadPropertyInteger('XmasMode') !== 1) {
            return $now;
        }
        $inTs = $this->XmasInRange($ts);
        return $inTs === $this->XmasInRange(time()) ? $now : $inTs;
    }

    private function ParseDate(string $s): string
    {
        $s = trim($s);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $s, $m)) {
            return $m[1] . '-' . $m[2] . '-' . $m[3];
        }
        if (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', $s, $m)) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }
        // Datumsauswahl der Konsole liefert JSON {"year":..,"month":..,"day":..}
        $j = json_decode($s, true);
        if (is_array($j) && isset($j['year'], $j['month'], $j['day']) && $j['year'] > 0) {
            return sprintf('%04d-%02d-%02d', $j['year'], $j['month'], $j['day']);
        }
        return '';
    }

    /** Gesetzliche Feiertage eines Jahres für das eingestellte Bundesland: [Y-m-d => Name]. */
    private function Holidays(int $year): array
    {
        $state = $this->ReadPropertyString('State');
        $easter = $this->EasterSunday($year);
        $e = function (int $offset) use ($easter) {
            return date('Y-m-d', $easter + $offset * 86400 + 7200);
        };
        $d = function (int $m, int $day) use ($year) {
            return sprintf('%04d-%02d-%02d', $year, $m, $day);
        };
        $list = [
            $d(1, 1)   => 'Neujahr',
            $e(-2)     => 'Karfreitag',
            $e(1)      => 'Ostermontag',
            $d(5, 1)   => 'Tag der Arbeit',
            $e(39)     => 'Christi Himmelfahrt',
            $e(50)     => 'Pfingstmontag',
            $d(10, 3)  => 'Tag der Deutschen Einheit',
            $d(12, 25) => '1. Weihnachtstag',
            $d(12, 26) => '2. Weihnachtstag'
        ];
        if (in_array($state, ['BW', 'BY', 'ST'], true)) {
            $list[$d(1, 6)] = 'Heilige Drei Könige';
        }
        if (in_array($state, ['BE', 'MV'], true)) {
            $list[$d(3, 8)] = 'Frauentag';
        }
        if (in_array($state, ['BW', 'BY', 'HE', 'NW', 'RP', 'SL'], true)) {
            $list[$e(60)] = 'Fronleichnam';
        }
        if ($state === 'SL') {
            $list[$d(8, 15)] = 'Mariä Himmelfahrt';
        }
        if ($state === 'TH') {
            $list[$d(9, 20)] = 'Weltkindertag';
        }
        if (in_array($state, ['BB', 'HB', 'HH', 'MV', 'NI', 'SN', 'ST', 'SH', 'TH'], true)) {
            $list[$d(10, 31)] = 'Reformationstag';
        }
        if (in_array($state, ['BW', 'BY', 'NW', 'RP', 'SL'], true)) {
            $list[$d(11, 1)] = 'Allerheiligen';
        }
        if ($state === 'SN') {
            $nov22 = mktime(12, 0, 0, 11, 22, $year);
            $back = ((int) date('N', $nov22) - 3 + 7) % 7;
            $list[date('Y-m-d', $nov22 - $back * 86400)] = 'Buß- und Bettag';
        }
        ksort($list);
        return $list;
    }

    /** Ostersonntag (Gaußsche Osterformel, gregorianisch), Mitternacht lokale Zeit. */
    private function EasterSunday(int $y): int
    {
        $a = $y % 19;
        $b = intdiv($y, 100);
        $c = $y % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;
        return mktime(0, 0, 0, $month, $day, $y);
    }

    // ------------------------------------------------------------------
    // Sonne
    // ------------------------------------------------------------------

    private function SunPosition(int $ts): array
    {
        $az = $this->ReadNumber($this->ReadPropertyInteger('AzimuthVariable'));
        $el = $this->ReadNumber($this->ReadPropertyInteger('ElevationVariable'));
        if ($az !== null && $el !== null) {
            return [$az, $el];
        }
        $ll = $this->LatLon();
        if ($ll === null) {
            return [$az, $el];
        }
        [$calcAz, $calcEl] = $this->CalcSun($ts, $ll[0], $ll[1]);
        return [$az ?? $calcAz, $el ?? $calcEl];
    }

    /** Standort: Koordinaten aus dem Formular, sonst aus dem Location-Modul. */
    private function LatLon(): ?array
    {
        $lat = $this->ReadPropertyFloat('Latitude');
        $lon = $this->ReadPropertyFloat('Longitude');
        if ($lat == 0 && $lon == 0) {
            foreach (IPS_GetInstanceListByModuleID(self::$GUID_LOCATION) as $loc) {
                $l = json_decode((string) @IPS_GetProperty($loc, 'Location'), true);
                if (is_array($l) && isset($l['latitude'], $l['longitude'])) {
                    $lat = (float) $l['latitude'];
                    $lon = (float) $l['longitude'];
                    break;
                }
            }
        }
        return ($lat == 0 && $lon == 0) ? null : [$lat, $lon];
    }

    /** Sonnenaufgang, Sonnenuntergang und Mittag heute (Zeitstempel oder null). */
    private function SunTimes(int $ts): array
    {
        $ll = $this->LatLon();
        if ($ll === null) {
            return [null, null, mktime(13, 0, 0, (int) date('n', $ts), (int) date('j', $ts), (int) date('Y', $ts))];
        }
        $info = date_sun_info(mktime(12, 0, 0, (int) date('n', $ts), (int) date('j', $ts), (int) date('Y', $ts)), $ll[0], $ll[1]);
        $rise = is_int($info['sunrise']) ? $info['sunrise'] : null;
        $set = is_int($info['sunset']) ? $info['sunset'] : null;
        $noon = is_int($info['transit']) ? $info['transit'] : mktime(13, 0, 0, (int) date('n', $ts), (int) date('j', $ts), (int) date('Y', $ts));
        return [$rise, $set, $noon];
    }

    /** Sonnenstand (Azimut ab Nord im Uhrzeigersinn, Höhe in Grad). */
    private function CalcSun(int $ts, float $lat, float $lon): array
    {
        $n = $ts / 86400.0 + 2440587.5 - 2451545.0;
        $L = fmod(280.460 + 0.9856474 * $n, 360);
        $g = deg2rad(fmod(357.528 + 0.9856003 * $n, 360));
        $lambda = deg2rad($L + 1.915 * sin($g) + 0.020 * sin(2 * $g));
        $eps = deg2rad(23.439 - 0.0000004 * $n);
        $ra = atan2(cos($eps) * sin($lambda), cos($lambda));
        $dec = asin(sin($eps) * sin($lambda));
        $gmst = fmod(18.697374558 + 24.06570982441908 * $n, 24);
        $ha = deg2rad($gmst * 15 + $lon) - $ra;
        $phi = deg2rad($lat);
        $el = asin(sin($phi) * sin($dec) + cos($phi) * cos($dec) * cos($ha));
        $az = atan2(-sin($ha), tan($dec) * cos($phi) - sin($phi) * cos($ha));
        return [fmod(rad2deg($az) + 360, 360), rad2deg($el)];
    }

    // ------------------------------------------------------------------
    // Visualisierung
    // ------------------------------------------------------------------

    private function PushVisu(array $data)
    {
        if (method_exists($this, 'UpdateVisualizationValue')) {
            $this->UpdateVisualizationValue(json_encode($data));
        }
    }

    private function PushFullVisu()
    {
        $this->PushVisu($this->FullVisuData());
    }

    private function FullVisuData(string $logRev = ''): array
    {
        $state = json_decode($this->ReadAttributeString('State'), true) ?: [];
        $shutters = [];
        foreach ($this->GetShutters() as $id) {
            $d = json_decode(ROL_GetVisuData($id), true);
            if (is_array($d)) {
                $shutters[] = $d;
            }
        }
        if ($this->ReadPropertyInteger('VisuSort') === 0) {
            // alphabetisch nach Namen (Umlaute wie Grundbuchstaben)
            $key = function (string $n): string {
                return strtr(mb_strtolower($n), ['ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'ß' => 'ss']);
            };
            usort($shutters, function ($a, $b) use ($key) {
                return strnatcmp($key((string) $a['name']), $key((string) $b['name']));
            });
        }
        $raw = $this->ReadAttributeString('Log');
        $rev = dechex(crc32($raw));
        $data = [
            'type'     => 'full',
            'info'     => $this->InfoData($state),
            'shutters' => $shutters,
            'logRev'   => $rev
        ];
        // Protokoll nur mitsenden, wenn es sich geändert hat (hält die Abfrage klein und schnell)
        if ($logRev !== $rev) {
            $data['log'] = [];
            foreach (array_slice(json_decode($raw, true) ?: [], 0, 500) as $e) {
                $data['log'][] = $this->FormatLogEntry($e);
            }
        }
        return $data;
    }

    private function InfoData(array $state): array
    {
        $toggles = [];
        foreach (['Automatik' => 'Automatik', 'Beschattung' => 'Beschattung', 'AlarmAlleHoch' => 'Bei Alarm alle hoch',
            'AbwesenheitSchliessen' => 'Abwesenheit schließen', 'Sturmschutz' => 'Sturmschutz', 'Sommerlueften' => 'Sommerlüften',
            'Urlaubsmodus' => 'Urlaubsmodus', 'Weihnachtsbeleuchtung' => 'Weihnachtsbeleuchtung', 'Frostschutz' => 'Frostschutz', 'Sensorwaechter' => 'Sensor-Wächter'] as $ident => $label) {
            $toggles[] = ['key' => $ident, 'label' => $label, 'on' => (bool) $this->GetValue($ident)];
        }
        $chips = [];
        $chips[] = !empty($state['dayActive']) ? 'Tag' : 'Nacht';
        $chips[] = 'Plan ' . ($state['plan'] ?? 'Normal');
        $chips[] = $this->GetValue('Kalender');
        if (!empty($state['xmas'])) {
            $chips[] = '🎄 Weihnachtsbeleuchtung';
        }
        if (isset($state['brightness']) && $state['brightness'] !== null) {
            $chips[] = number_format((float) $state['brightness'], 0, ',', '.') . ' lx';
        }
        if (isset($state['temperature']) && $state['temperature'] !== null) {
            $chips[] = round((float) $state['temperature'], 1) . ' °C';
        }
        if (!empty($state['sunrise']) && !empty($state['sunset'])) {
            $chips[] = 'Sonne ' . date('H:i', (int) $state['sunrise']) . '–' . date('H:i', (int) $state['sunset']);
        }
        if (isset($state['azimuth'], $state['elevation']) && $state['azimuth'] !== null) {
            $chips[] = 'Sonne ' . round((float) $state['azimuth']) . '° / ' . round((float) $state['elevation']) . '°';
        }
        $warn = [];
        if (!empty($state['storm'])) {
            $warn[] = 'Sturm';
        }
        if (!empty($state['fire'])) {
            $warn[] = 'Feueralarm';
        } elseif (!empty($state['alarm'])) {
            $warn[] = 'Einbruchalarm';
        }
        if (!empty($state['frost'])) {
            $warn[] = 'Frostschutz';
        }
        if (!empty($state['dutyHigh'])) {
            $warn[] = 'Duty Cycle hoch';
        }
        foreach ($state['sensorFail'] ?? [] as $k) {
            $warn[] = ['wind' => 'Windsensor gestört', 'temp' => 'Temperatursensor gestört', 'lux' => 'Helligkeitssensor gestört'][$k] ?? 'Sensor gestört';
        }
        return ['chips' => $chips, 'warnings' => $warn, 'toggles' => $toggles];
    }

    private function FormatLogEntry(array $e): array
    {
        return [
            't'      => date('d.m. H:i:s', (int) $e['t']),
            'ts'     => (int) $e['t'],
            'id'     => (int) ($e['id'] ?? 0),
            'name'   => $e['name'],
            'action' => $e['action'],
            'reason' => $e['reason'],
            'src'    => $e['src'],
            'result' => $e['result'],
            'kind'   => $e['kind']
        ];
    }

    private function PatchForm(array &$elements, string $name, string $key, $value): bool
    {
        foreach ($elements as &$el) {
            if (($el['name'] ?? '') === $name) {
                $el[$key] = $value;
                return true;
            }
            if (isset($el['items']) && $this->PatchForm($el['items'], $name, $key, $value)) {
                return true;
            }
        }
        return false;
    }
}
