<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/RollladenHelper.php';

/**
 * Rollladen (HomeMatic / HomeMatic IP)
 *
 * Eine Instanz pro Rollladen. Wertet die Prioritätenlogik aus, steuert den Aktor
 * und bietet ein Bedienfeld als Kachel. Positionen: 100 % = offen, 0 % = geschlossen.
 */
class Rollladen extends IPSModule
{
    /** Wartezeit „nicht erreichbar“ aus der Zentrale (Sekunden), pro Aufruf zwischengespeichert */
    private $unreachDelay = null;

    use RollladenHelper;

    public function Create()
    {
        parent::Create();

        $this->RegisterPropertyInteger('ControllerID', 0);

        // Gerät
        $this->RegisterPropertyInteger('DeviceType', 1);
        $this->RegisterPropertyInteger('LevelVariable', 0);
        $this->RegisterPropertyInteger('StatusVariable', 0);
        $this->RegisterPropertyInteger('StopVariable', 0);
        $this->RegisterPropertyInteger('ActivityVariable', 0);
        $this->RegisterPropertyInteger('UnreachVariable', 0);
        $this->RegisterPropertyFloat('RawOpen', 1.0);
        $this->RegisterPropertyFloat('RawClosed', 0.0);
        $this->RegisterPropertyInteger('TravelTime', 25); // alt, nur noch zur Übernahme in die beiden neuen Felder
        $this->RegisterPropertyInteger('TravelTimeUp', 0);   // 1.8, nur noch zur Übernahme
        $this->RegisterPropertyInteger('TravelTimeDown', 0); // 1.8, nur noch zur Übernahme
        $this->RegisterPropertyInteger('Shape', 0); // Darstellung: 0 Fenster, 1 Fenster groß, 2 Fenstertür, 3 Schiebetür, 4 Festverglasung, 5 Haustür
        $this->RegisterPropertyFloat('TravelUp', 0.0);       // ab 1.10, Kommazahl
        $this->RegisterPropertyFloat('TravelDown', 0.0);

        // Positionen (100 = offen)
        $this->RegisterPropertyInteger('DayPosition', 100);
        $this->RegisterPropertyInteger('NightPosition', 0);
        $this->RegisterPropertyInteger('ShadePosition', 60);
        $this->RegisterPropertyInteger('HeatPosition', 30);
        $this->RegisterPropertyInteger('VentPosition', 20);
        $this->RegisterPropertyInteger('StormPosition', 0);
        $this->RegisterPropertyInteger('AbsencePosition', 0);

        // Fenster / Tür
        $this->RegisterPropertyInteger('WindowVariable', 0);
        $this->RegisterPropertyInteger('WindowType', 1);
        $this->RegisterPropertyInteger('WindowOpenAction', 0);
        $this->RegisterPropertyInteger('WindowTiltAction', 0);
        $this->RegisterPropertyInteger('WindowCloseAction', 0);

        // Beschattung
        $this->RegisterPropertyFloat('AzimuthFrom', 90);
        $this->RegisterPropertyFloat('AzimuthTo', 270);
        $this->RegisterPropertyInteger('Orientation', 0);
        $this->RegisterPropertyFloat('ElevationMin', 5);
        $this->RegisterPropertyFloat('ElevationMax', 90);
        $this->RegisterPropertyInteger('BrightnessVariable', 0);

        // Fahrzeiten
        $this->RegisterPropertyBoolean('OwnPlan', false);
        $this->RegisterPropertyInteger('OpenMode', 0);
        $this->RegisterPropertyInteger('CloseMode', 0);
        $this->RegisterPropertyInteger('OpenOffset', 0);
        $this->RegisterPropertyInteger('CloseOffset', 0);
        $this->RegisterPropertyString('OpenLatest', '09:00');
        $this->RegisterPropertyString('CloseEarliest', '17:00');
        $this->RegisterPropertyBoolean('SeasonSwitch', false);
        $this->RegisterPropertyInteger('SeasonMode', 0); // 0 Sommerzeit automatisch, 1 eigener Zeitraum
        $this->RegisterPropertyString('SummerFrom', '01.04.');
        $this->RegisterPropertyString('SummerTo', '30.09.');
        $this->RegisterPropertyInteger('OpenModeWinter', 0);
        $this->RegisterPropertyInteger('CloseModeWinter', 1);

        // Zeiten, Schutz
        $this->RegisterPropertyInteger('WeekendOffset', 0);
        // Weihnachtsbeleuchtung (1.36)
        $this->RegisterPropertyBoolean('XmasEnabled', false);
        $this->RegisterPropertyString('XmasCloseTime', '22:00');
        $this->RegisterPropertyInteger('ManualLock', 120);
        $this->RegisterPropertyBoolean('ManualDetect', true);
        $this->RegisterPropertyBoolean('StormProtection', true);
        $this->RegisterPropertyBoolean('SummerVent', false);
        $this->RegisterPropertyInteger('StaggerOrder', 1);
        $this->RegisterPropertyBoolean('NotifyEnabled', true);
        // ab 1.37: Frost und Alarm pro Rollladen
        $this->RegisterPropertyBoolean('FrostProtect', true);
        $this->RegisterPropertyInteger('FrostPosition', 5);
        $this->RegisterPropertyBoolean('AlarmFollow', true);
        // ab 1.38: Ausfall des Fensterkontakts
        $this->RegisterPropertyInteger('WindowUnreachVariable', 0);
        $this->RegisterPropertyInteger('WindowBatteryVariable', 0);
        $this->RegisterPropertyBoolean('WindowFailSafe', true);

        // Laufzeit
        $this->RegisterAttributeInteger('LastTarget', -1);
        $this->RegisterAttributeString('LastReason', '');
        $this->RegisterAttributeInteger('CommandTime', 0);
        $this->RegisterAttributeInteger('CommandTarget', -1);
        $this->RegisterAttributeInteger('CommandDuration', 0);
        // Anzeige-Bewegung (gemeinsame Quelle für Übersicht, Bedienfeld und Kachel)
        $this->RegisterAttributeString('Motion', '');
        $this->RegisterAttributeFloat('FeedbackAt', 0.0);
        $this->RegisterAttributeInteger('AutoStatus', 0);
        $this->RegisterAttributeBoolean('StopRefresh', false);
        $this->RegisterAttributeString('CCULevel', '');
        $this->RegisterAttributeInteger('WindowLast', 0);
        $this->RegisterAttributeInteger('WindowPrevPos', -1);
        $this->RegisterAttributeBoolean('WindowMoved', false);
        $this->RegisterAttributeInteger('LockPos', -1);
        $this->RegisterAttributeString('LockHow', '');
        $this->RegisterAttributeString('NextCache', '');
        $this->RegisterAttributeInteger('CCUFor', 0);
        $this->RegisterAttributeFloat('CCUUp', 0.0);
        $this->RegisterAttributeFloat('CCUDown', 0.0);
        $this->RegisterAttributeInteger('ManualUntil', 0);
        $this->RegisterAttributeInteger('ManualPhase', 0);
        $this->RegisterAttributeString('Shade', '{"active":false,"since":0}');
        $this->RegisterAttributeString('Pending', '');
        $this->RegisterAttributeBoolean('Error', false);
        $this->RegisterAttributeBoolean('LockoutActive', false);
        $this->RegisterAttributeInteger('OwnPhase', 1);
        $this->RegisterAttributeInteger('LastDay', -1);
        // ab 1.37
        $this->RegisterAttributeString('LastCommand', '');   // letzte eigene Fahrt {t, from, to, dur, src}
        $this->RegisterAttributeInteger('Retries', 0);
        $this->RegisterAttributeInteger('RetryTarget', -1);
        $this->RegisterAttributeInteger('ManualStart', 0);
        $this->RegisterAttributeInteger('MoveChecks', 0);
        // ab 1.38
        $this->RegisterAttributeBoolean('WindowFail', false);
        $this->RegisterAttributeBoolean('WindowBatLow', false);
        $this->RegisterAttributeBoolean('FireUnlocked', false);
        // ab 1.39: Grund, aus dem das Modul den Rollladen zuletzt ganz geschlossen hat
        $this->RegisterAttributeString('ClosedFor', '');

        $this->RegisterTimer('MoveCheck', 0, 'ROL_MoveCheck($_IPS[\'TARGET\']);');
        $this->RegisterTimer('Pending', 0, 'ROL_RunPending($_IPS[\'TARGET\']);');

        if (method_exists($this, 'SetVisualizationType')) {
            $this->SetVisualizationType(1);
        }
    }

    public function ApplyChanges()
    {
        parent::ApplyChanges();

        $this->RegisterAllProfiles();

        $this->RegisterVariableInteger('Position', 'Position', 'ROL.Position', 10);
        $this->RegisterVariableInteger('Steuerung', 'Steuerung', 'ROL.Control', 20);
        $this->RegisterVariableBoolean('Automatik', 'Automatik aktiv', 'ROL.Switch', 30);
        $this->RegisterVariableBoolean('AbwesenheitSchliessen', 'Bei Abwesenheit schließen', 'ROL.Switch', 40);
        $this->RegisterVariableBoolean('AlarmScharfSchliessen', 'Bei Alarm scharf schließen', 'ROL.Switch', 50);
        $this->RegisterVariableBoolean('Beschattung', 'Beschattung', 'ROL.Switch', 60);
        $this->UnregisterVariable('HomeofficePlan'); // Homeoffice entfernt (1.34)
        $this->RegisterVariableBoolean('Handbetrieb', 'Handbetrieb (Sperrzeit)', 'ROL.Switch', 80);
        $this->RegisterVariableBoolean('SperreLokal', 'Bedienung am Rollladen sperren', 'ROL.Switch', 82);
        $this->RegisterVariableBoolean('SperreSymcon', 'Bedienung über Symcon sperren', 'ROL.Switch', 84);
        $this->RegisterVariableInteger('Fahrstatus', 'Fahrstatus', 'ROL.Motion', 90);
        $this->RegisterVariableString('Status', 'Status', '', 100);
        $this->RegisterVariableString('Zeiten', 'Fahrzeiten heute', '', 110);

        foreach (['Position', 'Steuerung', 'Automatik', 'AbwesenheitSchliessen', 'AlarmScharfSchliessen', 'Beschattung', 'Handbetrieb', 'SperreLokal', 'SperreSymcon'] as $ident) {
            $this->EnableAction($ident);
        }

        if ($this->ReadAttributeString('LastReason') === '' && $this->ReadAttributeInteger('LastTarget') === -1 && !$this->GetValue('Automatik')) {
            // Erstes Anlegen: sinnvolle Vorgaben
            foreach (['Automatik', 'AbwesenheitSchliessen', 'AlarmScharfSchliessen', 'Beschattung'] as $ident) {
                $this->SetValue($ident, true);
            }
            $this->WriteAttributeString('LastReason', 'neu');
        }

        foreach ($this->GetMessageList() as $senderID => $messages) {
            foreach ($messages as $message) {
                $this->UnregisterMessage($senderID, $message);
            }
        }
        $this->RegisterMessage(0, IPS_KERNELSTARTED);
        foreach (['LevelVariable', 'StatusVariable', 'ActivityVariable', 'WindowVariable', 'UnreachVariable', 'WindowUnreachVariable', 'WindowBatteryVariable'] as $prop) {
            $id = $this->ReadPropertyInteger($prop);
            if ($this->VarOk($id)) {
                $this->RegisterMessage($id, VM_UPDATE);
            }
        }
        // HmIP: Kanal 4 enthält nur das Ziel. Ist keine Rückmeldung gewählt, die Ist-Position aus Kanal 3 automatisch nehmen.
        $auto = $this->ReadPropertyInteger('StatusVariable') > 0 ? 0 : $this->FindHmIPStatusLevel($this->ReadPropertyInteger('LevelVariable'));
        $this->WriteAttributeInteger('AutoStatus', $auto);
        if ($auto > 0) {
            $this->SendDebug('Rückmeldung', 'Ist-Position automatisch aus Variable ' . $auto . ' (HmIP Kanal davor)', 0);
            $this->RegisterMessage($auto, VM_UPDATE);
        }

        if (IPS_GetKernelRunlevel() !== KR_READY) {
            return;
        }

        $oldHO = @IPS_GetObjectIDByIdent('PlanHomeoffice', $this->InstanceID);
        if ($oldHO !== false && IPS_EventExists($oldHO)) {
            IPS_DeleteEvent($oldHO); // Homeoffice entfernt (1.34)
        }
        if ($this->ReadPropertyBoolean('OwnPlan')) {
            $this->CreatePlans($this->InstanceID, 'ROL_Evaluate(' . $this->InstanceID . ');', 200);
        }

        // Fahrzeiten automatisch aus der CCU, wenn der Aktor neu hinterlegt/gewechselt wurde
        $levelID = $this->ReadPropertyInteger('LevelVariable');
        if ($this->VarOk($levelID) && $this->ReadAttributeInteger('CCUFor') !== $levelID) {
            $this->WriteAttributeInteger('CCUFor', $levelID);
            $this->WriteAttributeFloat('CCUUp', 0.0);
            $this->WriteAttributeFloat('CCUDown', 0.0);
            if ($this->IsHomeMatic(IPS_GetParent($levelID))) {
                $r = $this->FetchTravelTimes($levelID);
                if (isset($r['up'])) {
                    $this->WriteAttributeFloat('CCUUp', round($r['up'], 1));
                    $this->WriteAttributeFloat('CCUDown', round($r['down'], 1));
                    $this->SendDebug('CCU', 'Fahrzeiten automatisch gelesen: hoch ' . $r['up'] . ' s, runter ' . $r['down'] . ' s', 0);
                } else {
                    $this->SendDebug('CCU', 'Fahrzeiten nicht gelesen: ' . $r['error'], 0);
                }
            }
        }

        if (!$this->VarOk($this->ReadPropertyInteger('LevelVariable'))) {
            $this->SetStatus(201);
        } elseif (!$this->ControllerOk()) {
            $this->SetStatus(202);
        } else {
            $this->SetStatus(102);
        }

        $pos = $this->CurrentPosition();
        if ($pos !== null) {
            $this->SetValue('Position', $pos);
        }
        $this->WriteAttributeInteger('LastTarget', -1);
        $this->WriteAttributeString('NextCache', '');
        $this->Evaluate();
    }

    public function MessageSink($TimeStamp, $SenderID, $Message, $Data)
    {
        if ($Message === IPS_KERNELSTARTED) {
            $this->ApplyChanges();
            return;
        }
        if ($Message !== VM_UPDATE) {
            return;
        }
        $this->Locked('ROL', function () use ($SenderID, $Data) {
            $this->OnVariableUpdate($SenderID, !empty($Data[1]));
        });
    }

    private function OnVariableUpdate(int $SenderID, bool $changed)
    {
        $feedback = $this->FeedbackVariable();
        if ($SenderID === $feedback) {
            $this->OnPositionFeedback($changed);
        }
        if ($SenderID === $this->ReadPropertyInteger('ActivityVariable') && $changed) {
            $a = (int) $this->ReadNumber($SenderID);
            $this->SetValue('Fahrstatus', in_array($a, [1, 2], true) ? $a : 0);
            $this->OnActivity($a);
            $this->NotifyChange();
        }
        if (in_array($SenderID, [$this->ReadPropertyInteger('WindowVariable'), $this->ReadPropertyInteger('WindowUnreachVariable'),
            $this->ReadPropertyInteger('WindowBatteryVariable')], true)) {
            $this->CheckWindowSensor(true);
        }
        if ($SenderID === $this->ReadPropertyInteger('WindowVariable') && $changed) {
            $this->OnWindowChange();
        }
        if ($SenderID === $this->ReadPropertyInteger('UnreachVariable') && $changed && $this->ReadFlag($SenderID) === true) {
            $this->SendDebug('Erreichbarkeit', 'UNREACH = true', 0);
            $this->Log('Warnung', 'CCU meldet Aktor nicht erreichbar (UNREACH)', 'CCU', 'Warnung', 'Fehler');
        }
    }

    public function RequestAction($Ident, $Value)
    {
        $this->Locked('ROL', function () use ($Ident, $Value) {
            $this->HandleAction((string) $Ident, $Value);
        });
    }

    private function HandleAction(string $Ident, $Value)
    {
        switch ($Ident) {
            case 'Position':
                $this->ManualMove((int) $Value, 'Bedienung', 'Visualisierung');
                return;
            case 'Steuerung':
                $this->SetValue('Steuerung', (int) $Value);
                $this->VisuCommand(['up', 'stop', 'down', 'vent', 'plan'][(int) $Value] ?? '', 0);
                return;
            case 'Automatik':
            case 'AbwesenheitSchliessen':
            case 'AlarmScharfSchliessen':
            case 'Beschattung':
                $this->SetValue($Ident, (bool) $Value);
                $this->WriteAttributeInteger('LastTarget', -1);
                $this->Evaluate();
                return;
            case 'Handbetrieb':
                if (!$Value) {
                    $this->ClearManual();
                }
                return;
            case 'SperreLokal':
                $this->WriteAttributeBoolean('FireUnlocked', false); // Entscheidung des Benutzers gilt
                $this->SetLocalLock((bool) $Value);
                return;
            case 'SperreSymcon':
                $this->SetValue('SperreSymcon', (bool) $Value);
                $this->Log($Value ? 'Bedienung über Symcon gesperrt' : 'Bedienung über Symcon freigegeben', 'Schalter', 'Bedienung', 'erreicht', 'Planwechsel');
                if ($Value) {
                    $this->ClearPending();
                    $this->SetStatusText('Bedienung über Symcon gesperrt');
                } else {
                    $this->WriteAttributeInteger('LastTarget', -1);
                    $this->Evaluate();
                }
                $this->NotifyChange();
                return;
            case 'Visu':
                $cmd = json_decode((string) $Value, true);
                if (is_array($cmd)) {
                    $this->VisuCommand((string) ($cmd['cmd'] ?? ''), (int) ($cmd['value'] ?? 0));
                }
                return;
            case 'VisuReady':
                $this->PushVisu($this->VisuData(true));
                return;
        }
        throw new Exception('Ungültiger Ident: ' . $Ident);
    }

    // ------------------------------------------------------------------
    // Öffentliche Funktionen
    // ------------------------------------------------------------------

    /** Fensterausrichtung gewählt: Azimut von/bis (±45°) und Sonnenhöhe min/max im Formular vorbelegen, danach von Hand änderbar. */
    public function ApplyOrientation(int $Orientation)
    {
        // 1 Nord, 2 Nord-Ost, 3 Ost, 4 Süd-Ost, 5 Süd, 6 Süd-West, 7 West, 8 Nord-West
        $ranges = [1 => [315, 45], 2 => [0, 90], 3 => [45, 135], 4 => [90, 180], 5 => [135, 225], 6 => [180, 270], 7 => [225, 315], 8 => [270, 360]];
        if (!isset($ranges[$Orientation])) {
            return; // Manuell: eigene Werte bleiben
        }
        $this->UpdateFormField('AzimuthFrom', 'value', $ranges[$Orientation][0]);
        $this->UpdateFormField('AzimuthTo', 'value', $ranges[$Orientation][1]);
        // Sonnenhöhe je Richtung (Deutschland, ca. 50° Nord):
        // min: Ost/West bekommen die tiefe Sonne frontal ab (ab 5°), Süd-Ost/-West ab 10°, Süd ab 15° (Wintersonne darf wärmen)
        // max: höchster Sonnenstand, den die Sonne in diesem Azimutbereich im Jahr erreicht (gerundet)
        $elev = [1 => [0, 10], 2 => [5, 35], 3 => [5, 60], 4 => [10, 65], 5 => [15, 65], 6 => [10, 65], 7 => [5, 60], 8 => [5, 35]][$Orientation];
        $this->UpdateFormField('ElevationMin', 'value', $elev[0]);
        $this->UpdateFormField('ElevationMax', 'value', $elev[1]);
    }

    public function MoveTo(int $Position)
    {
        $this->ManualMove($Position, 'Bedienung', 'Skript');
    }

    public function Up()
    {
        $this->ManualMove(100, 'Bedienung', 'Skript');
    }

    public function Down()
    {
        $this->ManualMove(0, 'Bedienung', 'Skript');
    }

    public function Ventilate()
    {
        $this->ManualMove($this->ReadPropertyInteger('VentPosition'), 'Lüften', 'Skript');
    }

    public function Stop()
    {
        $this->StopMotor('Skript');
    }

    /**
     * Liest die Fahrzeiten (REFERENCE_RUNNING_TIME_*) aus den Geräteeinstellungen des Aktors in der CCU
     * und trägt sie in die Formularfelder ein. Gespeichert wird erst mit "Übernehmen", die Werte bleiben änderbar.
     */
    public function ReadTravelTimesFromCCU(int $LevelVariable)
    {
        $result = $this->FetchTravelTimes($LevelVariable);
        if (isset($result['error'])) {
            $this->SendDebug('CCU', $result['error'], 0);
            if (!empty($result['silent'])) {
                // kein HomeMatic-Gerät gewählt: still bleiben, Werte von Hand eintragen
                if (method_exists($this, 'UpdateFormField')) {
                    $this->UpdateFormField('CCUInfo', 'caption', 'Kein HomeMatic-Aktor gewählt: Fahrzeiten bitte von Hand eintragen.');
                }
                return false;
            }
            $this->ShowFormMessage('Fahrzeiten konnten nicht gelesen werden: ' . $result['error'] . '. Bitte von Hand eintragen.');
            return false;
        }
        $up = round($result['up'], 1);
        $down = round($result['down'], 1);
        $this->SendDebug('CCU', 'Fahrzeiten gelesen: hoch ' . $up . ' s, runter ' . $down . ' s (' . $result['address'] . ')', 0);
        if (method_exists($this, 'UpdateFormField')) {
            $this->UpdateFormField('TravelUp', 'value', $up);
            $this->UpdateFormField('TravelDown', 'value', $down);
        }
        $this->ShowFormMessage('Aus der CCU gelesen: hoch ' . str_replace('.', ',', (string) $up) . ' s, runter ' . str_replace('.', ',', (string) $down) . ' s. Zum Speichern auf „Übernehmen“ klicken – du kannst die Werte vorher noch ändern.');
        return json_encode(['up' => $up, 'down' => $down]);
    }

    private function ShowFormMessage(string $text)
    {
        if (method_exists($this, 'UpdateFormField')) {
            $this->UpdateFormField('CCUInfo', 'caption', $text);
        }
        echo $text;
    }

    /** @return array{up:float,down:float,address:string}|array{error:string} */
    private function FetchTravelTimes(int $levelID): array
    {
        if (!$this->VarOk($levelID)) {
            return ['error' => 'keine Positionsvariable ausgewählt', 'silent' => true];
        }
        $device = IPS_GetParent($levelID);
        if (!$this->IsHomeMatic($device)) {
            return ['error' => 'die Positionsvariable gehört zu keinem HomeMatic-Gerät', 'silent' => true];
        }
        $dev = json_decode(IPS_GetConfiguration($device), true) ?: [];
        $address = (string) $this->ConfigValue($dev, ['Address']);
        $protocol = (int) $this->ConfigValue($dev, ['Protocol']);
        if ($address === '') {
            return ['error' => 'Geräteadresse nicht gefunden'];
        }
        $socket = IPS_GetInstance($device)['ConnectionID'] ?? 0;
        if ($socket <= 0) {
            return ['error' => 'kein HomeMatic Socket verbunden'];
        }
        $sock = json_decode(IPS_GetConfiguration($socket), true) ?: [];
        $host = (string) $this->ConfigValue($sock, ['Host', 'IPAddress', 'IP']);
        $user = (string) $this->ConfigValue($sock, ['Username', 'User']);
        $pass = (string) $this->ConfigValue($sock, ['Password']);
        $ssl = (bool) $this->ConfigValue($sock, ['UseSSL', 'SSL']);
        if ($host === '') {
            return ['error' => 'CCU-Adresse im HomeMatic Socket nicht gefunden'];
        }
        $ports = [0 => [2001, 42001], 1 => [2000, 42000], 2 => [2010, 42010]][$protocol] ?? [2001, 42001];
        $url = ($ssl ? 'https' : 'http') . '://' . $host . ':' . ($ssl ? $ports[1] : $ports[0]) . '/';

        // Kandidaten: eigener Kanal, dann die übrigen Kanäle des Geräts
        $serial = explode(':', $address)[0];
        $candidates = [$address];
        for ($c = 0; $c <= 10; $c++) {
            $a = $serial . ':' . $c;
            if (!in_array($a, $candidates, true)) {
                $candidates[] = $a;
            }
        }
        $lastError = 'Parameter REFERENCE_RUNNING_TIME_* nicht gefunden';
        $seen = [];
        foreach ($candidates as $a) {
            $set = $this->XmlRpc($url, $user, $pass, 'getParamset', [$a, 'MASTER']);
            if (isset($set['__error'])) {
                $lastError = $set['__error'];
                if (strpos($lastError, 'Verbindung') !== false || strpos($lastError, 'HTTP 401') !== false) {
                    break; // CCU nicht erreichbar oder Anmeldung falsch: weitere Kanäle zwecklos
                }
                continue;
            }
            $timeKeys = array_values(array_filter(array_keys($set), function ($k) {
                return stripos($k, 'TIME') !== false || stripos($k, 'BOTTOM') !== false || stripos($k, 'TOP') !== false;
            }));
            foreach ($timeKeys as $tk) {
                $seen[] = explode(':', $a)[1] . ':' . $tk;
            }
            if ($timeKeys) {
                $this->SendDebug('CCU', $a . ' MASTER: ' . implode(', ', array_map(function ($k) use ($set) {
                    return $k . '=' . (is_scalar($set[$k]) ? (string) $set[$k] : '?');
                }, $timeKeys)), 0);
            }
            // HmIP: Einheit ist eine Auswahlliste (z. B. 10 ms, 100 ms, 1 s ...). Die Liste selbst aus der CCU holen.
            $this->unitLists = [];
            if (preg_grep('/_UNIT$/', array_keys($set))) {
                $desc = $this->XmlRpcCall($url, $user, $pass, 'getParamsetDescription', [$a, 'MASTER']);
                if (is_array($desc)) {
                    foreach ($desc as $k => $d) {
                        if (preg_match('/_UNIT$/', (string) $k) && is_array($d) && isset($d['VALUE_LIST']) && is_array($d['VALUE_LIST'])) {
                            $this->unitLists[$k] = $d['VALUE_LIST'];
                            $this->SendDebug('CCU', $a . ' ' . $k . ': ' . implode(', ', $d['VALUE_LIST']), 0);
                        }
                    }
                }
            }
            $up = $this->RunningTime($set, 'BOTTOM_TOP');
            $down = $this->RunningTime($set, 'TOP_BOTTOM');
            if ($up > 0 && $down > 0) {
                return ['up' => $up, 'down' => $down, 'address' => $a];
            }
        }
        if ($seen && strpos($lastError, 'nicht gefunden') !== false) {
            $lastError .= ' (gefunden: Kanal ' . implode(', ', array_slice($seen, 0, 8)) . ')';
        }
        return ['error' => $lastError];
    }

    /**
     * Sucht die Fahrzeit einer Richtung im MASTER-Paramset. HomeMatic: REFERENCE_RUNNING_TIME_BOTTOM_TOP (Sekunden).
     * HomeMatic IP legt Zeiten teils als Paar *_UNIT / *_VALUE ab (Einheit 0 = 100 ms, 1 = s, 2 = min, 3 = h).
     */
    private function RunningTime(array $set, string $dir): float
    {
        $preferred = ['REFERENCE_RUNNING_TIME_' . $dir, 'REFERENCE_RUN_TIME_' . $dir, 'RUNNING_TIME_' . $dir];
        foreach ($preferred as $k) {
            if (isset($set[$k]) && is_numeric($set[$k]) && $set[$k] > 0) {
                return (float) $set[$k];
            }
            if (isset($set[$k . '_VALUE'], $set[$k . '_UNIT']) && is_numeric($set[$k . '_VALUE'])) {
                return $this->UnitSeconds((float) $set[$k . '_VALUE'], (int) $set[$k . '_UNIT'], $k . '_UNIT');
            }
        }
        // allgemeiner: irgendein Zeitparameter mit der Richtung im Namen
        foreach ($set as $k => $v) {
            if (stripos($k, $dir) === false || stripos($k, 'TIME') === false) {
                continue;
            }
            if (preg_match('/_VALUE$/', $k)) {
                $base = substr($k, 0, -6);
                if (isset($set[$base . '_UNIT']) && is_numeric($v)) {
                    return $this->UnitSeconds((float) $v, (int) $set[$base . '_UNIT'], $base . '_UNIT');
                }
            } elseif (!preg_match('/_UNIT$/', $k) && is_numeric($v) && $v > 0) {
                return (float) $v;
            }
        }
        return 0.0;
    }

    /** Auswahllisten der *_UNIT-Parameter aus getParamsetDescription (nur während des Lesens). */
    private $unitLists = [];

    /** Rechnet Wert + Einheit in Sekunden um. Die Einheit kommt als Index in die Auswahlliste der CCU. */
    private function UnitSeconds(float $value, int $unit, string $unitKey = ''): float
    {
        $list = $this->unitLists[$unitKey] ?? null;
        if (is_array($list) && isset($list[$unit])) {
            $f = $this->UnitFactor((string) $list[$unit]);
            if ($f > 0) {
                return round($value * $f, 2);
            }
        }
        // keine Liste von der CCU: übliche HmIP-Liste für Fahrzeiten (10 ms, 100 ms, 1 s, 10 s, 1 min, 10 min ...)
        // und als Sicherheitsnetz eine plausible Fahrzeit (3 bis 300 s) wählen
        $map = stripos($unitKey, 'RUNNING_TIME') !== false
            ? [0 => 0.01, 1 => 0.1, 2 => 1, 3 => 10, 4 => 60, 5 => 600]   // HmIP-Fahrzeit: 10 ms, 100 ms, 1 s, 10 s, 1 min, 10 min
            : [0 => 0.1, 1 => 1, 2 => 5, 3 => 10, 4 => 60, 5 => 300, 6 => 600, 7 => 3600];
        $sec = $value * ($map[$unit] ?? 1);
        if ($sec < 3 || $sec > 300) {
            foreach ([0.01, 0.1, 1, 10, 60] as $f) {
                if ($value * $f >= 3 && $value * $f <= 300) {
                    return round($value * $f, 2);
                }
            }
        }
        return round($sec, 2);
    }

    /** "10MS", "100 ms", "1S", "5 s", "1M", "1MIN", "10 min", "1H" → Sekunden je Einheit. */
    private function UnitFactor(string $name): float
    {
        if (!preg_match('/^\s*(\d+(?:[.,]\d+)?)?\s*(MS|S|SEC|M|MIN|H|HOUR)S?\s*$/i', str_replace('_', '', $name), $m)) {
            return 0.0;
        }
        $n = isset($m[1]) && $m[1] !== '' ? (float) str_replace(',', '.', $m[1]) : 1.0;
        $u = strtoupper($m[2]);
        $mul = ['MS' => 0.001, 'S' => 1, 'SEC' => 1, 'M' => 60, 'MIN' => 60, 'H' => 3600, 'HOUR' => 3600][$u];
        return $n * $mul;
    }

    /** Vollständiger XML-RPC-Aufruf mit verschachtelten Antworten (struct/array). */
    private function XmlRpcCall(string $url, string $user, string $pass, string $method, array $params)
    {
        $xml = '<?xml version="1.0"?><methodCall><methodName>' . htmlspecialchars($method) . '</methodName><params>';
        foreach ($params as $p) {
            $xml .= '<param><value><string>' . htmlspecialchars((string) $p) . '</string></value></param>';
        }
        $xml .= '</params></methodCall>';
        $headers = "Content-Type: text/xml\r\n";
        if ($user !== '' || $pass !== '') {
            $headers .= 'Authorization: Basic ' . base64_encode($user . ':' . $pass) . "\r\n";
        }
        $resp = $this->PostCCU($url, $headers, $xml)['body'];
        if ($resp === null) {
            return null;
        }
        $prev = libxml_use_internal_errors(true);
        $doc = simplexml_load_string($resp);
        libxml_use_internal_errors($prev);
        if ($doc === false || isset($doc->fault) || !isset($doc->params->param->value)) {
            return null;
        }
        return $this->XmlRpcValue($doc->params->param->value);
    }

    private function XmlRpcValue(SimpleXMLElement $v)
    {
        if (isset($v->struct)) {
            $o = [];
            foreach ($v->struct->member as $m) {
                $o[(string) $m->name] = $this->XmlRpcValue($m->value);
            }
            return $o;
        }
        if (isset($v->array)) {
            $o = [];
            foreach ($v->array->data->value as $x) {
                $o[] = $this->XmlRpcValue($x);
            }
            return $o;
        }
        if (isset($v->double)) {
            return (float) $v->double;
        }
        if (isset($v->i4)) {
            return (int) $v->i4;
        }
        if (isset($v->int)) {
            return (int) $v->int;
        }
        if (isset($v->boolean)) {
            return ((string) $v->boolean) === '1';
        }
        if (isset($v->string)) {
            return (string) $v->string;
        }
        return (string) $v;
    }

    /**
     * Sendet eine Anfrage an die CCU. Ist für die CCU ein Zertifikat gespeichert (Zentrale), wird es bei HTTPS schon
     * beim Verbindungsaufbau verglichen. Passt es nicht, werden keine Zugangsdaten gesendet.
     *
     * @return array{body:?string,status:int,error:string}
     */
    private function PostCCU(string $url, string $headers, string $xml): array
    {
        // CCU nutzt ein selbst signiertes Zertifikat, deshalb Vergleich mit dem gespeicherten Fingerabdruck
        $ssl = ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true];
        $u = parse_url($url);
        $host = (string) ($u['host'] ?? '');
        $port = (int) ($u['port'] ?? 0);
        $controller = $this->ReadPropertyInteger('ControllerID');
        $fp = ($u['scheme'] ?? '') === 'https' && $this->ControllerOk() ? ROLZ_GetCCUFingerprint($controller, $host, $port) : '';
        if ($fp !== '') {
            $ssl['peer_fingerprint'] = ['sha256' => $fp];
        }
        $ctx = stream_context_create([
            'http' => ['method' => 'POST', 'header' => $headers, 'content' => $xml, 'timeout' => 5, 'ignore_errors' => true],
            'ssl'  => $ssl
        ]);
        $warnings = '';
        set_error_handler(function ($no, $str) use (&$warnings) {
            $warnings .= $str . "\n";
            return true;
        });
        try {
            $resp = file_get_contents($url, false, $ctx);
        } finally {
            restore_error_handler();
        }
        if ($resp === false) {
            if ($fp !== '' && stripos($warnings, 'fingerprint') !== false) {
                ROLZ_ReportCCUCertificate($controller, $host, $port);
                return ['body' => null, 'status' => 0, 'error' => 'Verbindung zur CCU abgelehnt, das Zertifikat passt nicht zum gespeicherten (siehe Zentrale, „Verbindung zur CCU“)'];
            }
            return ['body' => null, 'status' => 0, 'error' => 'Verbindung zur CCU fehlgeschlagen (' . $url . ')'];
        }
        $status = isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m) ? (int) $m[1] : 200;
        return ['body' => $resp, 'status' => $status, 'error' => ''];
    }

    /** CCU-Verbindung dieses Rollladens als JSON {host, port, ssl, auth}, '' ohne HomeMatic-Aktor. Ohne Zugangsdaten. */
    public function GetCCUEndpoint(): string
    {
        $levelID = $this->ReadPropertyInteger('LevelVariable');
        $device = $this->VarOk($levelID) ? IPS_GetParent($levelID) : 0;
        if (!$this->IsHomeMatic($device)) {
            return '';
        }
        $socket = IPS_GetInstance($device)['ConnectionID'] ?? 0;
        if ($socket <= 0) {
            return '';
        }
        $protocol = (int) $this->ConfigValue(json_decode(IPS_GetConfiguration($device), true) ?: [], ['Protocol']);
        $sock = json_decode(IPS_GetConfiguration($socket), true) ?: [];
        $host = (string) $this->ConfigValue($sock, ['Host', 'IPAddress', 'IP']);
        if ($host === '') {
            return '';
        }
        $ssl = (bool) $this->ConfigValue($sock, ['UseSSL', 'SSL']);
        $ports = [0 => [2001, 42001], 1 => [2000, 42000], 2 => [2010, 42010]][$protocol] ?? [2001, 42001];
        return (string) json_encode([
            'host' => $host,
            'port' => $ports[$ssl ? 1 : 0],
            'ssl'  => $ssl,
            'auth' => (string) $this->ConfigValue($sock, ['Username', 'User']) !== '' || (string) $this->ConfigValue($sock, ['Password']) !== ''
        ]);
    }

    /** Warnung zur CCU-Verbindung für das Formular, '' wenn alles in Ordnung ist. */
    private function CCUWarning(): string
    {
        $e = json_decode($this->GetCCUEndpoint(), true);
        if (!is_array($e)) {
            return '';
        }
        if (!$e['ssl']) {
            return $e['auth'] ? 'Warnung: Benutzer und Passwort der CCU werden unverschlüsselt (HTTP) gesendet. Bitte im HomeMatic Socket SSL einschalten.' : '';
        }
        if ($this->ControllerOk() && ROLZ_GetCCUFingerprint($this->ReadPropertyInteger('ControllerID'), $e['host'], $e['port']) !== '') {
            return '';
        }
        return 'Warnung: Das Zertifikat der CCU wird nicht geprüft. In der Rollladen-Zentrale unter „Verbindung zur CCU“ auf „Zertifikat der CCU speichern“ klicken.';
    }

    private function ConfigValue(array $conf, array $names)
    {
        foreach ($names as $n) {
            foreach ($conf as $k => $v) {
                if (strcasecmp($k, $n) === 0) {
                    return $v;
                }
            }
        }
        return '';
    }

    /** Einfache XML-RPC-Abfrage an die CCU. Liefert die Struktur als Array oder ['__error' => Text]. */
    private function XmlRpc(string $url, string $user, string $pass, string $method, array $params): array
    {
        $xml = '<?xml version="1.0"?><methodCall><methodName>' . htmlspecialchars($method) . '</methodName><params>';
        foreach ($params as $p) {
            $xml .= '<param><value><string>' . htmlspecialchars((string) $p) . '</string></value></param>';
        }
        $xml .= '</params></methodCall>';
        $headers = "Content-Type: text/xml\r\n";
        if ($user !== '' || $pass !== '') {
            $headers .= 'Authorization: Basic ' . base64_encode($user . ':' . $pass) . "\r\n";
        }
        $answer = $this->PostCCU($url, $headers, $xml);
        $resp = $answer['body'];
        if ($resp === null) {
            return ['__error' => $answer['error']];
        }
        $status = $answer['status'];
        if ($status !== 200) {
            return ['__error' => 'CCU antwortet mit HTTP ' . $status . ($status === 401 ? ' (Benutzer/Passwort im Socket prüfen)' : '')];
        }
        $prev = libxml_use_internal_errors(true);
        $doc = simplexml_load_string($resp);
        libxml_use_internal_errors($prev);
        if ($doc === false) {
            return ['__error' => 'ungültige Antwort der CCU'];
        }
        if (isset($doc->fault)) {
            return ['__error' => 'CCU meldet Fehler für diesen Kanal'];
        }
        $out = [];
        $single = $doc->xpath('//params/param/value') ?: [];
        if ($single && !isset($single[0]->struct)) {
            $v = $single[0];
            $out['__value'] = isset($v->double) ? (float) $v->double : (isset($v->i4) ? (int) $v->i4 : (isset($v->int) ? (int) $v->int : (string) $v));
            return $out;
        }
        foreach ($doc->xpath('//params/param/value/struct/member') ?: [] as $member) {
            $name = (string) $member->name;
            $val = $member->value;
            if (isset($val->double)) {
                $out[$name] = (float) $val->double;
            } elseif (isset($val->i4)) {
                $out[$name] = (int) $val->i4;
            } elseif (isset($val->int)) {
                $out[$name] = (int) $val->int;
            } elseif (isset($val->boolean)) {
                $out[$name] = ((string) $val->boolean) === '1';
            } else {
                $out[$name] = (string) $val;
            }
        }
        return $out;
    }

    /** Hebt die Sperrzeit nach Handbedienung auf. */
    public function ClearManual()
    {
        $this->Locked('ROL', function () {
            $this->ClearManualNow();
        });
    }

    private function ClearManualNow()
    {
        $this->WriteAttributeInteger('ManualUntil', 0);
        $this->SetValue('Handbetrieb', false);
        $this->WriteAttributeInteger('LastTarget', -1);
        $this->Log('Sperrzeit aufgehoben', 'Handbetrieb', 'Bedienung', 'erreicht', 'Fahrten');
        $this->Evaluate();
    }

    /** „Nach Plan“ für diesen Rollladen: Handbetrieb beenden und sofort auf die jetzt gültige Position fahren. Liefert '' oder den Hinderungsgrund. */
    public function DriveToPlan(): string
    {
        return $this->Locked('ROL', function () {
            $why = $this->DriveToPlanNow(true);
            $this->Log($why === '' ? 'Nach Plan' : 'Nach Plan nicht gefahren', $why === '' ? (string) $this->GetValue('Status') : $why,
                'Bedienung', $why === '' ? 'erreicht' : 'Warnung', 'Fahrten');
            return $why;
        });
    }

    /** „Alle nach Plan“ der Zentrale: wie DriveToPlan, aber gestaffelt. Das Ergebnis protokolliert die Zentrale gesammelt. */
    public function CentralDriveToPlan(): string
    {
        return $this->Locked('ROL', function () {
            return $this->DriveToPlanNow(false);
        });
    }

    private function DriveToPlanNow(bool $immediate): string
    {
        $why = $this->PlanBlock();
        if ($why !== '') {
            return $why; // nichts ändern, auch ein laufender Handbetrieb bleibt
        }
        $this->ClearPending();
        $this->WriteAttributeInteger('ManualUntil', 0);
        $this->SetValue('Handbetrieb', false);
        $this->WriteAttributeInteger('Retries', 0);
        $this->WriteAttributeInteger('LastTarget', -1);
        $this->EvaluateNow($immediate);
        $this->NotifyChange();
        // kein Ziel übernommen: Frostschutz hält unten, Duty Cycle hoch oder Befehl fehlgeschlagen
        if ($this->ReadAttributeInteger('LastTarget') === -1) {
            return (string) $this->GetValue('Status');
        }
        return $this->ReadAttributeString('LastReason') === 'Aussperrschutz' ? 'Aussperrschutz' : '';
    }

    /** Warum „Nach Plan“ gerade nicht möglich ist, sonst ''. */
    private function PlanBlock(): string
    {
        if ($this->GetValue('SperreSymcon')) {
            return 'Bedienung über Symcon gesperrt';
        }
        if (!$this->GetValue('Automatik')) {
            return 'Automatik ist aus';
        }
        $state = $this->ControllerState();
        if ($state === null) {
            return $this->ControllerOk() ? 'Warte auf Zentrale' : 'Keine Zentrale zugeordnet';
        }
        return empty($state['auto']) ? 'Automatik in der Zentrale ist aus' : '';
    }

    /** Befehl aus Kachel oder Steuerungsvariable: up, stop, down, vent, plan, pos, toggle:<Ident>. */
    public function VisuCommand(string $Cmd, int $Value)
    {
        $this->Locked('ROL', function () use ($Cmd, $Value) {
            $this->VisuCommandNow($Cmd, $Value);
        });
    }

    private function VisuCommandNow(string $Cmd, int $Value)
    {
        switch ($Cmd) {
            case 'up':
                $this->ManualMove(100, 'Bedienung', 'Visualisierung');
                break;
            case 'down':
                $this->ManualMove(0, 'Bedienung', 'Visualisierung');
                break;
            case 'vent':
                $this->ManualMove($this->ReadPropertyInteger('VentPosition'), 'Lüften', 'Visualisierung');
                break;
            case 'stop':
                $this->StopMotor('Visualisierung');
                break;
            case 'pos':
                $this->ManualMove(max(0, min(100, $Value)), 'Bedienung', 'Visualisierung');
                break;
            case 'plan':
                $this->DriveToPlan();
                break;
            case 'clearManual':
                $this->ClearManual();
                break;
            default:
                if (strpos($Cmd, 'toggle:') === 0) {
                    $ident = substr($Cmd, 7);
                    if (in_array($ident, ['Automatik', 'AbwesenheitSchliessen', 'AlarmScharfSchliessen', 'Beschattung', 'SperreLokal', 'SperreSymcon'], true)) {
                        $this->RequestAction($ident, !$this->GetValue($ident));
                    }
                }
        }
    }

    /** Zentralbefehl: up, down, stop, vent. */
    public function CentralCommand(string $Cmd)
    {
        $this->Locked('ROL', function () use ($Cmd) {
            $this->CentralCommandNow($Cmd);
        });
    }

    private function CentralCommandNow(string $Cmd)
    {
        if ($Cmd === 'stop') {
            $this->ClearPending();
            $this->StopMotor('Zentralbefehl');
            return;
        }
        $target = ['up' => 100, 'down' => 0, 'vent' => $this->ReadPropertyInteger('VentPosition')][$Cmd] ?? null;
        if ($target === null || $this->GetValue('SperreSymcon')) {
            return;
        }
        $reason = ['up' => 'Alle auf', 'down' => 'Alle ab', 'vent' => 'Alle lüften'][$Cmd];
        // Fenster-Regel gilt auch für Zentralbefehle
        [$target, $reason] = $this->ApplyWindowRule($target, $reason, false);
        $this->StartManual();
        $this->WriteAttributeInteger('LastTarget', $target);
        $this->WriteAttributeString('LastReason', $reason);
        $this->Schedule($target, $reason, 'Zentralbefehl', $this->StaggerDelay($this->ControllerState()));
    }

    /** Prioritätenlogik auswerten (wird von der Zentrale jede Minute aufgerufen). */
    public function Evaluate()
    {
        $this->Locked('ROL', function () {
            $this->EvaluateNow();
        });
    }

    /** Verzögerung beim gestaffelten Fahren: eigene Reihenfolge (ab 2) oder automatisch nach Position in der Liste der Zentrale. */
    private function StaggerDelay(?array $state): int
    {
        if ($state === null) {
            return 0;
        }
        $order = $this->ReadPropertyInteger('StaggerOrder');
        if ($order > 1) {
            $index = $order - 1;
        } else {
            $map = is_array($state['order'] ?? null) ? $state['order'] : [];
            $index = (int) ($map[$this->InstanceID] ?? ($map[(string) $this->InstanceID] ?? 0));
        }
        return (int) ($state['stagger'] ?? 0) * max(0, $index);
    }

    /** $immediate: „Nach Plan“ an einem einzelnen Rollladen, ohne Staffelung und ohne Zurückstellen bei hohem Duty Cycle. */
    private function EvaluateNow(bool $immediate = false)
    {
        if (IPS_GetKernelRunlevel() !== KR_READY) {
            return;
        }
        $state = $this->ControllerState();
        if ($state === null) {
            $this->SetStatusText($this->ControllerOk() ? 'Warte auf Zentrale' : 'Keine Zentrale zugeordnet');
            return;
        }

        // 1.38: bei Feueralarm Tastersperre aufheben (Flucht per Wandtaster), danach wiederherstellen
        $this->FireUnlock(!empty($state['fireRaw']) || !empty($state['fire']));
        // 1.38: Fensterkontakt auf Ausfall prüfen (z. B. Variable gelöscht)
        $this->CheckWindowSensor(false);

        $dayInfo = $this->DayFor($state);
        $last = $this->ReadAttributeInteger('LastDay');
        if ($last !== -1 && $last !== (int) $dayInfo[0]) {
            $this->WriteAttributeInteger('OwnPhase', $this->ReadAttributeInteger('OwnPhase') + 1);
        }
        $this->WriteAttrInt('LastDay', (int) $dayInfo[0]);
        if ($this->GetValue('Zeiten') !== $dayInfo[2]) {
            $this->SetValue('Zeiten', $dayInfo[2]);
        }

        $this->CheckManualExpiry();
        [$target, $reason, $safety] = $this->Decide($state, $dayInfo);
        $this->SendDebug('Auswertung', 'Ziel ' . ($target === null ? '-' : $target . ' %') . ', Grund: ' . $reason . ', letztes Ziel ' . $this->ReadAttributeInteger('LastTarget') . ', Ist ' . json_encode($this->CurrentPosition()), 0);

        $pos = $this->CurrentPosition();
        if ($target === null) {
            $this->SetStatusText($reason);
            return;
        }

        $lastTarget = $this->ReadAttributeInteger('LastTarget');
        $lastReason = $this->ReadAttributeString('LastReason');
        if ($target === $lastTarget) {
            if ($reason !== $lastReason) {
                $this->WriteAttributeString('LastReason', $reason);
            }
            $this->SetStatusText($reason);
            return;
        }
        if (!$safety && !$immediate && !empty($state['dutyHigh'])) {
            $this->SetStatusText($reason . ' (zurückgestellt: Duty Cycle hoch)');
            return;
        }

        $this->WriteAttributeInteger('LastTarget', $target);
        $this->WriteAttributeString('LastReason', $reason);

        if ($reason === 'Aussperrschutz' && !$this->ReadAttributeBoolean('LockoutActive')) {
            $this->WriteAttributeBoolean('LockoutActive', true);
            $this->Notify('lockout', 'Aussperrschutz', IPS_GetName($this->InstanceID) . ($this->WindowFailedSafe()
                ? ': Fensterkontakt ausgefallen, Rollladen fährt vorsichtshalber nicht zu.'
                : ': Tür/Fenster offen, Rollladen bleibt oben.'));
        } elseif ($reason !== 'Aussperrschutz') {
            $this->WriteAttributeBoolean('LockoutActive', false);
        }

        $head = $this->HeadingPosition();
        if ($head !== null && abs($head - $target) <= 1) {
            // schon dort (bzw. fährt schon dorthin): eine noch wartende gestaffelte Fahrt verwerfen (1.38)
            $this->ClearPending();
            $this->SetStatusText($reason);
            $this->NotifyChange();
            return;
        }
        $this->Schedule($target, $reason, 'Automatik', $safety || $immediate ? 0 : $this->StaggerDelay($state));
    }

    /** Timer: verzögerte (gestaffelte) Fahrt ausführen. */
    public function RunPending()
    {
        $this->Locked('ROL', function () {
            $this->RunPendingNow();
        });
    }

    private function RunPendingNow()
    {
        $this->SetTimerInterval('Pending', 0);
        $p = json_decode($this->ReadAttributeString('Pending'), true);
        $this->WriteAttributeString('Pending', '');
        if (is_array($p)) {
            $this->Drive((int) $p['target'], (string) $p['reason'], (string) $p['source']);
        }
    }

    /** Timer: nach der Fahrzeit prüfen, ob die Position erreicht wurde. */
    public function MoveCheck()
    {
        $this->Locked('ROL', function () {
            $this->MoveCheckNow();
        });
    }

    private function MoveCheckNow()
    {
        $this->SetTimerInterval('MoveCheck', 0);
        // Aktor meldet noch Fahrt (Fahrzeit zu kurz eingestellt): Überwachung verlängern statt Fehler/Handbetrieb
        $act = $this->ReadNumber($this->ReadPropertyInteger('ActivityVariable'));
        if ($act !== null && in_array((int) $act, [1, 2], true) && $this->ReadAttributeInteger('MoveChecks') < 6) {
            $this->WriteAttributeInteger('MoveChecks', $this->ReadAttributeInteger('MoveChecks') + 1);
            $this->SendDebug('Fahrüberwachung', 'Aktor fährt noch, prüfe in 10 s erneut', 0);
            $this->SetTimerInterval('MoveCheck', 10000);
            return;
        }
        $this->WriteAttributeInteger('MoveChecks', 0);
        // nach Stopp und am Ende jeder Fahrt die echte Stellung aus der CCU holen
        $this->WriteAttributeBoolean('StopRefresh', false);
        $this->RefreshFeedback();
        if (!$this->VarOk($this->ReadPropertyInteger('ActivityVariable'))) {
            $this->SetValue('Fahrstatus', 0);
        }
        $target = $this->ReadAttributeInteger('CommandTarget');
        $pos = $this->CurrentPosition();
        if ($target >= 0 && $pos !== null && abs($pos - $target) > 4) {
            $this->ReportError('Position nicht erreicht (' . $pos . ' % statt ' . $target . ' %)', 'Fahrüberwachung');
            $this->RetryLater();
        } else {
            if ($target >= 0) {
                $this->WriteAttributeInteger('Retries', 0);
            }
            if ($this->ReadAttributeBoolean('Error')) {
                $this->WriteAttributeBoolean('Error', false);
            }
        }
        $this->WriteAttributeInteger('CommandTarget', -1);
        $this->NotifyChange();
    }

    /** Daten für Kachel (eigene und Hausübersicht) als JSON. */
    public function GetVisuData(): string
    {
        return json_encode($this->VisuData(false));
    }

    public function GetConfigurationForm()
    {
        $json = file_get_contents(__DIR__ . '/form.json');
        // Noch nicht gesetzte Fahrzeiten mit dem bisherigen Einzelwert vorbelegen
        $form = json_decode($json, true);
        if (!is_array($form)) {
            return $json;
        }
        $fill = function (array &$items) use (&$fill) {
            foreach ($items as &$el) {
                $n = $el['name'] ?? '';
                if (($n === 'TravelUp' || $n === 'TravelDown') && $this->ReadPropertyFloat($n) <= 0) {
                    $el['value'] = $this->TravelSeconds($n === 'TravelUp');
                }
                if ($n === 'CCUWarning') {
                    $el['caption'] = $this->CCUWarning();
                    $el['visible'] = $el['caption'] !== '';
                }
                foreach (['items'] as $k) {
                    if (isset($el[$k]) && is_array($el[$k])) {
                        $fill($el[$k]);
                    }
                }
            }
        };
        $fill($form['elements']);
        return json_encode($form);
    }

    public function GetVisualizationTile()
    {
        $html = file_get_contents(__DIR__ . '/module.html');
        return $html . '<script>handleMessage(' . json_encode(json_encode($this->VisuData(true))) . ');</script>';
    }

    // ------------------------------------------------------------------
    // Entscheidung
    // ------------------------------------------------------------------

    /** @return array [?int Ziel, string Grund, bool Sicherheitsfahrt] */
    private function Decide(array $s, array $dayInfo): array
    {
        [$t, $r, $safe] = $this->DecideBase($s, $dayInfo);
        return $this->ApplyFrost($s, $t, $r, $safe);
    }

    /**
     * Frostschutz (1.37): Bei Frost nicht ganz schließen (Frost-Position), damit der Panzer nicht festfriert.
     * Steht der Rollladen schon unten, fährt die Automatik ihn nicht hoch. Alle anderen Fahrten laufen normal.
     * Abwesenheit, Alarmanlage scharf und Einbruchalarm schließen trotzdem ganz. Feueralarm und Sturm haben Vorrang.
     */
    private function ApplyFrost(array $s, ?int $t, string $r, bool $safe): array
    {
        if ($t === null || empty($s['frost']) || !$this->ReadPropertyBoolean('FrostProtect')) {
            return [$t, $r, $safe];
        }
        if (in_array($r, ['Feueralarm', 'Einbruchalarm: alle hoch', 'Sturm'], true)) {
            return [$t, $r, $safe];
        }
        $pos = $this->CurrentPosition();
        // Ausnahme (1.39, Sturm ab 1.46): hat das Modul ihn wegen Abwesenheit, Alarm oder Sturm selbst ganz geschlossen, fährt er danach wieder hoch
        $byModule = in_array($this->ReadAttributeString('ClosedFor'), ['Abwesenheit', 'Alarmanlage scharf', 'Einbruchalarm: alle schließen', 'Sturm'], true);
        if ($pos !== null && $pos <= 2 && $t > $pos + 1 && !$byModule) {
            return [null, 'Frostschutz: bleibt unten (könnte festgefroren sein)', false];
        }
        $fp = max(0, min(100, $this->ReadPropertyInteger('FrostPosition')));
        $full = in_array($r, ['Abwesenheit', 'Alarmanlage scharf', 'Einbruchalarm: alle schließen'], true);
        if (!$full && $t < $fp) {
            return [$fp, $r . ' (Frost: nur bis ' . $fp . ' %)', $safe];
        }
        return [$t, $r, $safe];
    }

    /** @return array [?int Ziel, string Grund, bool Sicherheitsfahrt] */
    private function DecideBase(array $s, array $dayInfo): array
    {
        // Alarm (1.37): Feueralarm fährt hoch, Einbruchalarm je nach Einstellung der Zentrale; pro Rollladen abschaltbar
        if ($this->ReadPropertyBoolean('AlarmFollow')) {
            if (!empty($s['fire'])) {
                return [100, 'Feueralarm', true];
            }
            $burglar = (int) ($s['burglar'] ?? 0);
            if ($burglar === 2) {
                return [100, 'Einbruchalarm: alle hoch', true];
            }
            if ($burglar === 1) {
                // nicht vor einer offenen Tür schließen (Aussperrschutz gilt weiter)
                [$t, $r] = $this->ApplyWindowRule(0, 'Einbruchalarm: alle schließen', true);
                return [$t, $r, true];
            }
        }
        if (!$this->GetValue('Automatik')) {
            return [null, 'Automatik inaktiv', false];
        }
        if (empty($s['auto'])) {
            return [null, 'Automatik zentral aus', false];
        }
        $target = null;
        $reason = '';
        $safety = false;
        $noVent = false;

        // Abwesenheit/Alarm scharf hat Vorrang vor einer Handbedienung von davor (1.37).
        // Wer während der Abwesenheit von Hand fährt, behält seinen Handbetrieb.
        $closeWanted = (!empty($s['absent']) && $this->GetValue('AbwesenheitSchliessen'))
            || (!empty($s['armed']) && $this->GetValue('AlarmScharfSchliessen'));
        if ($closeWanted && $this->ManualActive() && $this->ReadAttributeInteger('ManualStart') < (int) ($s['closeSince'] ?? 0)) {
            $this->EndManual(!empty($s['absent']) ? 'Abwesenheit beginnt' : 'Alarmanlage scharf');
        }

        if (!empty($s['storm']) && $this->ReadPropertyBoolean('StormProtection')) {
            $target = $this->ReadPropertyInteger('StormPosition');
            $reason = 'Sturm';
            $safety = true;
            $noVent = true;
        } elseif ($this->ManualActive()) {
            $reason = $this->ManualText();
            // Fenster offen/gekippt gilt auch im Handbetrieb (Lüften bzw. ganz öffnen, nur nach oben)
            $mode = $this->WindowMode();
            $pos = $this->CurrentPosition();
            if ($pos !== null && in_array($mode, ['vent', 'open'], true)) {
                [$t, $r] = $this->ApplyWindowRule($pos, $reason, false);
                if ($t > $pos + 1) {
                    return [$t, $r, true];
                }
            }
            return [null, $reason, false];
        } elseif (!empty($s['absent']) && $this->GetValue('AbwesenheitSchliessen')) {
            $target = $this->ReadPropertyInteger('AbsencePosition');
            $reason = 'Abwesenheit';
            $noVent = true;
        } elseif (!empty($s['armed']) && $this->GetValue('AlarmScharfSchliessen')) {
            $target = 0;
            $reason = 'Alarmanlage scharf';
            $noVent = true;
        } else {
            [$day, $label] = $dayInfo;

            $xmas = $day ? null : $this->XmasHold($s, time());
            if ($xmas !== null) {
                // Weihnachtsbeleuchtung: abends offen bleiben bis zur eingestellten Uhrzeit
                $target = $this->ReadPropertyInteger('DayPosition');
                $reason = 'Weihnachtsbeleuchtung bis ' . date('H:i', $xmas);
            } elseif (!$day) {
                $target = $this->ReadPropertyInteger('NightPosition');
                $reason = 'Nacht (' . $label . ')';
                if (!empty($s['summerVent']) && $this->ReadPropertyBoolean('SummerVent')) {
                    $target = max($target, $this->ReadPropertyInteger('VentPosition'));
                    $reason = 'Nacht, Sommerlüften';
                }
            } else {
                $shade = $this->ShadeState($s);
                if ($shade === 'heat') {
                    $target = $this->ReadPropertyInteger('HeatPosition');
                    $reason = 'Hitzeschutz';
                } elseif ($shade === 'shade') {
                    $target = $this->ReadPropertyInteger('ShadePosition');
                    $reason = 'Beschattung';
                } else {
                    $target = $this->ReadPropertyInteger('DayPosition');
                    $reason = 'Tag (' . $label . ')';
                }
            }
        }

        // Fenster-Regel immer zuletzt
        [$t2, $r2] = $this->ApplyWindowRule($target, $reason, $noVent);
        if ($t2 !== $target || $r2 !== $reason) {
            $safety = $safety || $r2 === 'Aussperrschutz' || $r2 === 'Fenster offen: ganz öffnen';
        }
        return [$t2, $r2, $safety];
    }

    /** Beschattung mit Verzögerung: '' | 'shade' | 'heat'. */
    private function ShadeState(array $s): string
    {
        $st = json_decode($this->ReadAttributeString('Shade'), true) ?: ['active' => false, 'since' => 0, 'heat' => false];
        $az = $s['azimuth'];
        $el = $s['elevation'];
        $inSun = false;
        if ($az !== null && $el !== null) {
            $from = $this->ReadPropertyFloat('AzimuthFrom');
            $to = $this->ReadPropertyFloat('AzimuthTo');
            $inAz = $from <= $to ? ($az >= $from && $az <= $to) : ($az >= $from || $az <= $to);
            $inSun = $inAz && $el >= $this->ReadPropertyFloat('ElevationMin') && $el <= $this->ReadPropertyFloat('ElevationMax');
        }
        $lux = $this->ReadNumber($this->ReadPropertyInteger('BrightnessVariable'));
        if ($lux === null) {
            $lux = $s['brightness'];
        }
        $active = (bool) $st['active'];
        // ohne Helligkeitswert: Beschattung nach Sonnenstand; ist der Sensor ausgefallen, keine Beschattung nach Helligkeit (1.38)
        $bright = $lux === null ? empty($s['luxFail']) : ($lux >= ($active ? $s['shadeLuxOff'] : $s['shadeLuxOn']));
        $heat = !empty($s['heat']) && $inSun && ($lux === null || $lux >= $s['shadeLuxOff']);
        $want = !empty($s['shadeEnabled']) && $this->GetValue('Beschattung') && $inSun && ($bright || $heat);

        $now = time();
        // Wartezeit neu beginnen, wenn die Beschattung länger nicht geprüft wurde (z. B. Handbetrieb, Nacht)
        if (!empty($st['since']) && $now - (int) ($st['at'] ?? 0) > 300) {
            $st['since'] = 0;
        }
        $st['at'] = $now;
        if ($want !== $active) {
            if (empty($st['since'])) {
                $st['since'] = $now;
            }
            $delay = ($want ? (int) $s['shadeDelayOn'] : (int) $s['shadeDelayOff']) * 60;
            if ($now - $st['since'] >= $delay) {
                $active = $want;
                $st['since'] = 0;
            }
        } else {
            $st['since'] = 0;
        }
        $st['active'] = $active;
        $this->WriteAttributeString('Shade', json_encode($st));
        if (!$active) {
            return '';
        }
        return $heat ? 'heat' : 'shade';
    }

    // ------------------------------------------------------------------
    // Tag/Nacht dieses Rollladens
    // ------------------------------------------------------------------

    private const MODE_NAMES = ['Zentrale', 'Wochenplan', 'Sonne', 'Sonne + Wochenplan'];

    /** Aktive Modi [Öffnen, Schließen], je nach Sommer/Winter. */
    private function Modes(): array
    {
        if ($this->ReadPropertyBoolean('SeasonSwitch') && !$this->IsSummer(time())) {
            return [$this->ReadPropertyInteger('OpenModeWinter'), $this->ReadPropertyInteger('CloseModeWinter'), 'Winter'];
        }
        return [$this->ReadPropertyInteger('OpenMode'), $this->ReadPropertyInteger('CloseMode'), $this->ReadPropertyBoolean('SeasonSwitch') ? 'Sommer' : ''];
    }

    private function IsSummer(int $ts): bool
    {
        if ($this->ReadPropertyInteger('SeasonMode') === 0) {
            // Sommerzeit: letzter Sonntag im März bis letzter Sonntag im Oktober (selbst berechnet)
            $y = (int) date('Y', $ts);
            $start = strtotime('last sunday of march ' . $y);
            $end = strtotime('last sunday of october ' . $y);
            $day = strtotime(date('Y-m-d', $ts));
            return $day >= $start && $day < $end;
        }
        $md = function (string $s): ?string {
            return preg_match('/^(\d{1,2})\.(\d{1,2})\.?$/', trim($s), $m) ? sprintf('%02d-%02d', (int) $m[2], (int) $m[1]) : null;
        };
        $from = $md($this->ReadPropertyString('SummerFrom'));
        $to = $md($this->ReadPropertyString('SummerTo'));
        if ($from === null || $to === null) {
            return true;
        }
        $today = date('m-d', $ts);
        return $from <= $to ? ($today >= $from && $today <= $to) : ($today >= $from || $today <= $to);
    }

    /** Planphase (true = Tag) zum Zeitpunkt: eigener oder zentraler Wochenplan. */
    private function PlanPhase(string $plan, int $ts): bool
    {
        if ($this->ReadPropertyBoolean('OwnPlan')) {
            $eid = $this->PlanEvent($this->InstanceID, $plan);
            if ($eid !== false) {
                return $this->SchedulePhase($eid, $ts);
            }
        }
        return ROLZ_GetPlanPhaseAt($this->ReadPropertyInteger('ControllerID'), $plan, $ts);
    }

    /** Heutige Planzeiten [Beginn Tag, Beginn Nacht]. */
    private function PlanTimesToday(string $plan, int $ts): array
    {
        if ($this->ReadPropertyBoolean('OwnPlan')) {
            $eid = $this->PlanEvent($this->InstanceID, $plan);
            if ($eid !== false) {
                return $this->PlanTimes($eid, $ts);
            }
        }
        $t = json_decode(ROLZ_GetPlanTimes($this->ReadPropertyInteger('ControllerID'), $plan, $ts), true);
        return is_array($t) ? $t : [null, null];
    }

    /** @return array [bool Tag, string Grundtext, string Fahrzeiten-Text] */
    private function DayFor(array $s, ?int $now = null): array
    {
        $now = $now ?? time();
        $holiday = !empty($s['holiday']);
        $plan = $holiday ? 'Feiertag' : 'Normal';
        $own = $this->ReadPropertyBoolean('OwnPlan');
        $planLabel = ($own ? 'eigener Plan ' : 'Plan ') . $plan;
        $wo = !empty($s['weekendLike']) ? max(0, $this->ReadPropertyInteger('WeekendOffset')) * 60 : 0;
        [$openMode, $closeMode, $season] = $this->Modes();

        $noon = $s['solarNoon'] ?? mktime(13, 0, 0);
        // Wochenend-Versatz nur morgens (später öffnen), das Schließen am Abend bleibt unverändert (1.37)
        $shift = $now < $noon ? $wo : 0;

        // Modus 0: wie Zentrale (Wochenplan + Helligkeit/Sonnenhöhe)
        if ($own) {
            $centralDay = !empty($s['sensorDay']) && $this->PlanPhase($plan, $now - $shift);
        } else {
            $centralDay = !empty($s['dayActive']);
            if ($centralDay && $shift > 0) {
                $centralDay = $this->PlanPhase($plan, $now - $shift);
            }
        }

        [$dayStart, $nightStart] = $this->PlanTimesToday($plan, $now);
        $rise = $s['sunrise'] ?? null;
        $set = $s['sunset'] ?? null;

        $openTime = null;
        switch ($openMode) {
            case 1:
                $openTime = $dayStart;
                break;
            case 2:
                $openTime = $rise !== null ? $rise + $this->ReadPropertyInteger('OpenOffset') * 60 : $dayStart;
                break;
            case 3:
                $sun = $rise !== null ? $rise + $this->ReadPropertyInteger('OpenOffset') * 60 : null;
                $openTime = $dayStart === null ? null : max($dayStart, $sun ?? $dayStart);
                $latest = $this->TimeToday($this->ReadPropertyString('OpenLatest'), $now);
                if ($openTime !== null && $latest !== null && $openTime > $latest && $latest >= $dayStart) {
                    $openTime = $latest;
                }
                break;
        }
        if ($openTime !== null && $openMode !== 0) {
            $openTime += $wo;
        }

        $closeTime = null;
        switch ($closeMode) {
            case 1:
                $closeTime = $nightStart;
                break;
            case 2:
                $closeTime = $set !== null ? $set + $this->ReadPropertyInteger('CloseOffset') * 60 : $nightStart;
                break;
            case 3:
                $sun = $set !== null ? $set + $this->ReadPropertyInteger('CloseOffset') * 60 : null;
                $closeTime = $nightStart === null ? null : min($nightStart, $sun ?? $nightStart);
                $earliest = $this->TimeToday($this->ReadPropertyString('CloseEarliest'), $now);
                if ($closeTime !== null && $earliest !== null && $closeTime < $earliest && $earliest <= $nightStart) {
                    $closeTime = $earliest;
                }
                break;
        }

        if ($now < $noon) {
            $day = $openMode === 0 ? $centralDay : ($openTime !== null && $now >= $openTime && ($closeTime === null || $now < $closeTime || $closeMode === 0));
            $mode = $openMode;
        } else {
            $day = $closeMode === 0 ? $centralDay : ($closeTime !== null && $now < $closeTime && ($openTime === null || $now >= $openTime || $openMode === 0));
            $mode = $closeMode;
        }

        $label = $mode === 0 ? $planLabel : self::MODE_NAMES[$mode] . ($mode !== 2 ? ', ' . $planLabel : '');
        if ($season !== '') {
            $label .= ', ' . $season;
        }

        $fmt = function (?int $t, int $m, string $word) use ($planLabel) {
            if ($m === 0) {
                return $word . ' laut Zentrale';
            }
            return $word . ' ' . ($t !== null ? date('H:i', $t) : '–');
        };
        $times = 'Heute ' . $fmt($openTime, $openMode, 'auf') . ' · ' . $fmt($closeTime, $closeMode, 'zu') . ' (' . $planLabel . ($season !== '' ? ', ' . $season : '') . ')';
        return [$day, $label, $times];
    }

    // ------------------------------------------------------------------
    // Nächste Fahrten (Vorschau im Bedienfeld)
    // ------------------------------------------------------------------

    /** Nächstes Öffnen und Schließen: Liste [dir, when, time, reason, pos], nach Zeit sortiert. 60 s zwischengespeichert. */
    private function NextMoves(): array
    {
        $cache = json_decode($this->ReadAttributeString('NextCache'), true);
        $st = $this->ControllerState();
        $x = !empty($st['xmas']);
        if (is_array($cache) && isset($cache['at'], $cache['data']) && time() - (int) $cache['at'] < 60 && date('H:i', (int) $cache['at']) !== '00:00'
            && (bool) ($cache['x'] ?? false) === $x) {
            return $cache['data'];
        }
        $out = [];
        try {
            $out = $this->ComputeNextMoves(time());
        } catch (Throwable $e) {
            $this->SendDebug('Nächste Fahrten', $e->getMessage(), 0);
        }
        $this->WriteAttributeString('NextCache', json_encode(['at' => time(), 'x' => $x, 'data' => $out]));
        return $out;
    }

    private function ComputeNextMoves(int $now): array
    {
        if (!$this->ControllerOk() || !$this->GetValue('Automatik')) {
            return [];
        }
        $ctrl = $this->ReadPropertyInteger('ControllerID');
        $next = ['open' => null, 'close' => null];
        for ($d = 0; $d <= 2 && ($next['open'] === null || $next['close'] === null); $d++) {
            $ts = mktime(12, 0, 0, (int) date('n', $now), (int) date('j', $now) + $d, (int) date('Y', $now));
            $info = json_decode(ROLZ_GetDayInfo($ctrl, $ts), true);
            if (!is_array($info)) {
                return [];
            }
            foreach ($this->TimesForDay($info, $ts) as $dir => [$t, $reason]) {
                if ($t !== null && $t > $now && $next[$dir] === null) {
                    $next[$dir] = [$t, $reason];
                }
            }
        }
        $out = [];
        foreach ($next as $dir => $n) {
            if ($n === null) {
                continue;
            }
            $days = (int) round((mktime(0, 0, 0, (int) date('n', $n[0]), (int) date('j', $n[0]), (int) date('Y', $n[0]))
                - mktime(0, 0, 0, (int) date('n', $now), (int) date('j', $now), (int) date('Y', $now))) / 86400);
            $word = [0 => 'heute', 1 => 'morgen', 2 => 'übermorgen'][$days] ?? date('d.m.', $n[0]);
            $out[] = [
                'dir'    => $dir,
                'time'   => $n[0],
                'when'   => $word . ' ' . date('H:i', $n[0]),
                'reason' => $n[1],
                'pos'    => $this->ReadPropertyInteger($dir === 'open' ? 'DayPosition' : 'NightPosition')
            ];
        }
        usort($out, function ($a, $b) {
            return $a['time'] <=> $b['time'];
        });
        return $out;
    }

    /** Öffnungs- und Schließzeit eines Tages nach denselben Regeln wie DayFor. */
    private function TimesForDay(array $info, int $ts): array
    {
        $holiday = !empty($info['holiday']);
        $plan = $holiday ? 'Feiertag' : 'Normal';
        $planLabel = ($this->ReadPropertyBoolean('OwnPlan') ? 'eigener Plan ' : 'Plan ') . $plan;
        $wo = !empty($info['weekendLike']) ? max(0, $this->ReadPropertyInteger('WeekendOffset')) * 60 : 0;
        [$openMode, $closeMode] = $this->Modes();
        [$dayStart, $nightStart] = $this->PlanTimesToday($plan, $ts);
        $rise = $info['sunrise'] ?? null;
        $set = $info['sunset'] ?? null;
        $sensor = !empty($info['sensor']) || $this->ReadPropertyBoolean('OwnPlan');
        $offs = function (int $min): string {
            return $min === 0 ? '' : ($min > 0 ? ' + ' : ' − ') . abs($min) . ' min';
        };

        $oOff = $this->ReadPropertyInteger('OpenOffset');
        switch ($openMode) {
            case 1:
                $open = [$dayStart, $planLabel];
                break;
            case 2:
                $open = [$rise !== null ? $rise + $oOff * 60 : $dayStart, 'Sonnenaufgang' . $offs($oOff)];
                break;
            case 3:
                $sun = $rise !== null ? $rise + $oOff * 60 : null;
                $t = $dayStart === null ? null : max($dayStart, $sun ?? $dayStart);
                $latest = $this->TimeToday($this->ReadPropertyString('OpenLatest'), $ts);
                $why = 'Sonnenaufgang' . $offs($oOff) . ', frühestens laut ' . $planLabel;
                if ($t !== null && $latest !== null && $t > $latest && $latest >= $dayStart) {
                    $t = $latest;
                    $why = 'spätestens ' . $this->ReadPropertyString('OpenLatest') . ' Uhr';
                }
                $open = [$t, $why];
                break;
            default:
                $open = [$dayStart, $planLabel . ($sensor ? ', frühestens' : '')];
        }
        $cOff = $this->ReadPropertyInteger('CloseOffset');
        switch ($closeMode) {
            case 1:
                $close = [$nightStart, $planLabel];
                break;
            case 2:
                $close = [$set !== null ? $set + $cOff * 60 : $nightStart, 'Sonnenuntergang' . $offs($cOff)];
                break;
            case 3:
                $sun = $set !== null ? $set + $cOff * 60 : null;
                $t = $nightStart === null ? null : min($nightStart, $sun ?? $nightStart);
                $earliest = $this->TimeToday($this->ReadPropertyString('CloseEarliest'), $ts);
                $why = 'Sonnenuntergang' . $offs($cOff) . ', spätestens laut ' . $planLabel;
                if ($t !== null && $earliest !== null && $t < $earliest && $earliest <= $nightStart) {
                    $t = $earliest;
                    $why = 'frühestens ' . $this->ReadPropertyString('CloseEarliest') . ' Uhr';
                }
                $close = [$t, $why];
                break;
            default:
                $close = [$nightStart, $planLabel . ($sensor ? ', spätestens' : '')];
        }
        if ($open[0] !== null) {
            $open[0] += $wo;
        }
        if (!empty($info['xmas'])) {
            $x = $this->XmasCloseAt($ts);
            if ($x !== null && ($close[0] === null || $close[0] < $x)) {
                $close = [$x, 'Weihnachtsbeleuchtung'];
            }
        }
        return ['open' => $open, 'close' => $close];
    }

    /** Uhrzeit „Schließen erst um“ für den Abend dieses Tages (00:00–05:59 zählt als nach Mitternacht), null wenn aus. */
    private function XmasCloseAt(int $ts): ?int
    {
        if (!$this->ReadPropertyBoolean('XmasEnabled')) {
            return null;
        }
        $t = $this->TimeToday($this->ReadPropertyString('XmasCloseTime'), $ts);
        if ($t === null) {
            return null;
        }
        // nach Mitternacht: Uhrzeit des Folgetags (über das Datum gerechnet, nicht + 86400 s)
        return (int) date('G', $t) < 6 ? $this->TimeToday($this->ReadPropertyString('XmasCloseTime'), strtotime('+1 day', $ts)) : $t;
    }

    /** Liefert die Schließzeit, wenn der Rollladen jetzt wegen Weihnachtsbeleuchtung noch offen bleiben soll, sonst null. */
    private function XmasHold(array $s, int $now): ?int
    {
        if (empty($s['xmas'])) {
            return null;
        }
        $noon = mktime(12, 0, 0, (int) date('n', $now), (int) date('j', $now), (int) date('Y', $now));
        if ($now >= $noon) {
            $t = $this->XmasCloseAt($now);
            return ($t !== null && $now < $t) ? $t : null;
        }
        // nach Mitternacht: Uhrzeit vom Vortag (nur 00:00–05:59)
        $t = $this->XmasCloseAt($now - 86400);
        return ($t !== null && $now < $t) ? $t : null;
    }

    // ------------------------------------------------------------------
    // Handbetrieb
    // ------------------------------------------------------------------

    private function ManualMove(int $target, string $reason, string $source)
    {
        $this->Locked('ROL', function () use ($target, $reason, $source) {
            $this->ManualMoveNow($target, $reason, $source);
        });
    }

    private function ManualMoveNow(int $target, string $reason, string $source)
    {
        if ($this->GetValue('SperreSymcon')) {
            $this->SetStatusText('Bedienung über Symcon gesperrt');
            $this->NotifyChange();
            return;
        }
        $target = max(0, min(100, $target));
        $this->ClearPending();
        $this->StartManual();
        $this->WriteAttributeInteger('LastTarget', $target);
        $this->WriteAttributeString('LastReason', 'Handbetrieb');
        $this->Drive($target, $reason, $source);
        $this->SetStatusText($this->ManualText());
    }

    private function ManualText(): string
    {
        $until = $this->ReadAttributeInteger('ManualUntil');
        return $until > 0 ? 'Handbetrieb bis ' . date('H:i', $until) : 'Handbetrieb bis Tag/Nacht-Wechsel';
    }

    private function StartManual()
    {
        $minutes = $this->ReadPropertyInteger('ManualLock');
        $this->WriteAttributeInteger('ManualUntil', $minutes > 0 ? time() + $minutes * 60 : -1);
        $this->WriteAttributeInteger('ManualPhase', $this->ReadAttributeInteger('OwnPhase'));
        $this->WriteAttributeInteger('ManualStart', time());
        $this->SetValue('Handbetrieb', true);
    }

    /** Handbetrieb vorzeitig beenden (z. B. Abwesenheit beginnt). */
    private function EndManual(string $why)
    {
        $this->WriteAttributeInteger('ManualUntil', 0);
        $this->SetValue('Handbetrieb', false);
        $this->WriteAttributeInteger('LastTarget', -1);
        $this->Log('Handbetrieb beendet', $why, 'Automatik', 'erreicht', 'Fahrten');
    }

    private function ManualActive(): bool
    {
        $until = $this->ReadAttributeInteger('ManualUntil');
        return $until === -1 || $until > time();
    }

    private function CheckManualExpiry()
    {
        $until = $this->ReadAttributeInteger('ManualUntil');
        $expired = ($until > 0 && $until <= time())
            || ($until === -1 && $this->ReadAttributeInteger('OwnPhase') !== $this->ReadAttributeInteger('ManualPhase'));
        if ($expired) {
            $this->WriteAttributeInteger('ManualUntil', 0);
            $this->SetValue('Handbetrieb', false);
            $this->WriteAttributeInteger('LastTarget', -1);
            $this->Log('Sperrzeit beendet', 'Handbetrieb', 'Automatik', 'erreicht', 'Fahrten');
        }
    }

    // ------------------------------------------------------------------
    // Aktor
    // ------------------------------------------------------------------

    private function Schedule(int $target, string $reason, string $source, int $delay)
    {
        if ($delay <= 0) {
            $this->ClearPending();
            $this->Drive($target, $reason, $source);
            return;
        }
        $this->WriteAttributeString('Pending', json_encode(['target' => $target, 'reason' => $reason, 'source' => $source]));
        $this->SetTimerInterval('Pending', $delay * 1000);
        $this->SetStatusText($reason . ' (startet in ' . $delay . ' s)');
    }

    private function ClearPending()
    {
        $this->SetTimerInterval('Pending', 0);
        $this->WriteAttributeString('Pending', '');
    }

    /** Richtwert der Fahrzeit für eine komplette Fahrt in der jeweiligen Richtung (Sekunden). */
    private function TravelSeconds(bool $up): float
    {
        $f = $this->ReadPropertyFloat($up ? 'TravelUp' : 'TravelDown');
        if ($f > 0) {
            return $f;
        }
        $c = $this->ReadAttributeFloat($up ? 'CCUUp' : 'CCUDown');
        if ($c > 0) {
            return $c;
        }
        $v = $this->ReadPropertyInteger($up ? 'TravelTimeUp' : 'TravelTimeDown');
        return (float) ($v > 0 ? $v : max(3, $this->ReadPropertyInteger('TravelTime')));
    }

    private function Drive(int $target, string $reason, string $source, bool $internal = false)
    {
        if ($reason === 'Feueralarm') {
            $internal = true; // Feueralarm fährt auch bei „Bedienung über Symcon sperren“
        }
        if (!$internal && $this->GetValue('SperreSymcon')) {
            $this->SendDebug('Fahrt', 'Bedienung über Symcon gesperrt, keine Fahrt auf ' . $target . ' % (' . $reason . ')', 0);
            $this->SetStatusText('Bedienung über Symcon gesperrt');
            return;
        }
        // 1.38: Fensterregel direkt vor dem Senden erneut prüfen. Eine Tür kann während der Wartezeit
        // (gestaffeltes Fahren, „Alle ab“, Wiederholung) geöffnet worden sein.
        if (in_array($source, ['Automatik', 'Zentralbefehl'], true) && !in_array($reason, ['Feueralarm', 'Einbruchalarm: alle hoch'], true)) {
            [$t2, $r2] = $this->ApplyWindowRule($target, $reason, true);
            if ($t2 > $target) {
                $this->Log('Fahrt auf ' . $target . ' % verhindert', $r2, $source, 'erreicht', 'Sicherheit');
                $target = $t2;
                $reason = $r2;
                $this->WriteAttributeInteger('LastTarget', $t2);
                $this->WriteAttributeString('LastReason', $r2);
                $head = $this->HeadingPosition();
                if ($head !== null && abs($head - $t2) <= 1) {
                    $this->SetStatusText($r2);
                    $this->NotifyChange();
                    return;
                }
            }
        }
        // Fahrt wegen offenem Fenster merken (für „nach dem Schließen zurück“)
        $winReason = in_array($reason, ['Aussperrschutz', 'Fenster offen: ganz öffnen'], true) || strpos($reason, 'Lüften (Fenster') === 0;
        if ($winReason && $this->WindowState() > 0) {
            $this->WriteAttributeBoolean('WindowMoved', true);
        }
        if (!$winReason && $source !== 'Lokale Sperre') {
            $this->WriteAttributeInteger('LockPos', $target);
        }
        $levelID = $this->ReadPropertyInteger('LevelVariable');
        if (!$this->VarOk($levelID)) {
            $this->SetStatusText('Keine Positionsvariable');
            return;
        }
        // UNREACH sperrt nicht mehr: die CCU meldet es oft verzögert oder zu Unrecht.
        // Es wird trotzdem gefahren; scheitert die Fahrt wirklich, meldet das die Fahrtüberwachung.
        $unreach = $this->ReadFlag($this->ReadPropertyInteger('UnreachVariable')) === true;
        if ($unreach) {
            $this->SendDebug('Fahrt', 'UNREACH steht auf true, Befehl wird trotzdem gesendet', 0);
            $this->Log('Warnung', 'CCU meldet Aktor nicht erreichbar (UNREACH), Befehl trotzdem gesendet', $source, 'Warnung', 'Fehler');
        }
        // Start der Anzeige ist die aktuell angezeigte (ggf. noch laufende) Position, nicht der letzte CCU-Wert
        $fromF = $this->EstimatedPosition();
        $from = (int) round($fromF);
        $durF = $this->TravelSeconds($target >= $fromF) * abs($target - $fromF) / 100;
        $duration = (int) ceil($durF);
        $this->SetMotion($fromF, $target, $durF, false);
        $this->WriteAttributeString('CCULevel', ''); // neue Fahrt: alte CCU-Ist-Position gilt nicht mehr
        // vor dem Senden merken, damit eine schnelle Rückmeldung nicht als Handbedienung gilt
        $this->WriteAttributeInteger('CommandTime', time());
        $this->WriteAttributeInteger('CommandTarget', $target);
        $this->WriteAttributeInteger('CommandDuration', $duration);
        $this->WriteAttributeInteger('MoveChecks', 0);
        // eigene Fahrt merken: Rückmeldungen dieser Fahrt gelten nicht als Handbedienung, auch wenn sie spät kommen
        $this->WriteAttributeString('LastCommand', json_encode(['t' => time(), 'from' => $from, 'to' => $target, 'dur' => $duration, 'src' => $source]));
        $err = $this->WriteLevel($levelID, $this->ToRaw($target));
        if ($err !== '') {
            $this->WriteAttributeInteger('CommandTarget', -1);
            $this->SetMotion($fromF, $from, 0.0, false);
            $this->ReportError('Befehl an Aktor fehlgeschlagen: ' . $err, $reason);
            $this->RetryLater();
            return;
        }
        if (!$this->VarOk($this->ReadPropertyInteger('ActivityVariable'))) {
            $this->SetValue('Fahrstatus', $target > $from ? 1 : ($target < $from ? 2 : 0));
        }
        $this->SetTimerInterval('MoveCheck', ($duration + 10) * 1000);
        $this->SetStatusText($reason);

        // merken, warum das Modul ganz geschlossen hat (Frostschutz-Ausnahme nach Abwesenheit, Alarm, Sturm)
        $this->WriteAttributeString('ClosedFor', $target <= 2 ? $reason : '');
        $kind = in_array($reason, ['Feueralarm', 'Einbruchalarm: alle hoch', 'Einbruchalarm: alle schließen', 'Sturm', 'Aussperrschutz'], true) ? 'Sicherheit' : 'Fahrten';
        $this->Log('fährt auf ' . $target . ' %', $reason, $source, 'gesendet', $kind);
        $this->NotifyChange();
    }

    /**
     * Automatikfahrt fehlgeschlagen: beim nächsten Minutentakt erneut versuchen, höchstens 3 Mal pro Ziel (1.37).
     * Handbedienung wird nicht wiederholt.
     */
    private function RetryLater()
    {
        $lc = json_decode($this->ReadAttributeString('LastCommand'), true);
        if (!is_array($lc) || !in_array($lc['src'] ?? '', ['Automatik', 'Fenster'], true)) {
            return;
        }
        $to = (int) $lc['to'];
        if ($this->ReadAttributeInteger('RetryTarget') !== $to) {
            $this->WriteAttributeInteger('RetryTarget', $to);
            $this->WriteAttributeInteger('Retries', 0);
        }
        $n = $this->ReadAttributeInteger('Retries');
        if ($n >= 3) {
            if ($n === 3) {
                // nur einmal melden (1.38)
                $this->WriteAttributeInteger('Retries', 4);
                $this->Log('Keine weiteren Versuche', 'Ziel ' . $to . ' % nach 3 Wiederholungen nicht erreicht', 'Überwachung', 'Fehler', 'Fehler');
                $this->Notify('error', 'Rollladen ' . IPS_GetName($this->InstanceID),
                    'Ziel ' . $to . ' % auch nach 3 Versuchen nicht erreicht. Bitte Aktor, Funk und CCU prüfen.');
            }
            return;
        }
        $this->WriteAttributeInteger('Retries', $n + 1);
        $this->WriteAttributeInteger('LastTarget', -1); // nächste Auswertung (spätestens in 1 min) fährt erneut
        $this->Log('Neuer Versuch ' . ($n + 1) . '/3 in 1 min', 'Ziel ' . $to . ' %', 'Überwachung', 'Warnung', 'Fehler');
    }

    /** Liegt die Position im Bereich einer eigenen Fahrt, die noch nicht lange zurückliegt? Dann ist es keine Handbedienung. */
    private function OwnMoveRecent(?int $pos): bool
    {
        $lc = json_decode($this->ReadAttributeString('LastCommand'), true);
        if (!is_array($lc) || !isset($lc['t'], $lc['to'], $lc['from'])) {
            return false;
        }
        // großzügiges Fenster: doppelte Richtwert-Fahrzeit + 60 s (Fahrzeit evtl. zu kurz eingestellt, CCU meldet spät)
        if (time() > (int) $lc['t'] + 2 * (int) ($lc['dur'] ?? 0) + 60) {
            return false;
        }
        if ($pos === null) {
            return true;
        }
        $lo = min((int) $lc['from'], (int) $lc['to']) - 3;
        $hi = max((int) $lc['from'], (int) $lc['to']) + 3;
        return $pos >= $lo && $pos <= $hi;
    }

    private function StopMotor(string $source)
    {
        $this->Locked('ROL', function () use ($source) {
            $this->StopMotorNow($source);
        });
    }

    private function StopMotorNow(string $source)
    {
        $this->ClearPending();
        // Anzeige sofort an der geschätzten Stelle anhalten, die CCU meldet die echte Position danach
        $est = $this->EstimatedPosition();
        $this->SetMotion($est, (int) round($est), 0.0, false);
        // Rückmeldewert beim Stopp merken: ein Update mit genau diesem (alten) Wert ist noch nicht die neue Stellung
        $m = $this->Motion();
        $m['fb0'] = $this->CurrentPosition() ?? -100;
        $this->WriteAttributeString('Motion', json_encode($m));
        $stopID = $this->ReadPropertyInteger('StopVariable');
        $levelID = $this->ReadPropertyInteger('LevelVariable');
        if ($this->VarOk($stopID)) {
            @RequestAction($stopID, true);
        } elseif ($this->VarOk($levelID)) {
            $parent = IPS_GetParent($levelID);
            if ($this->IsHomeMatic($parent) && function_exists('HM_WriteValueBoolean')) {
                $this->SendDebug('Stopp', 'HM_WriteValueBoolean(' . $parent . ', STOP, true)', 0);
                $err = $this->Capture(function () use ($parent) {
                    return HM_WriteValueBoolean($parent, 'STOP', true);
                });
                if ($err !== '') {
                    $this->ReportError('Stopp fehlgeschlagen: ' . $err, 'Bedienung');
                }
            } else {
                $pos = $this->CurrentPosition();
                if ($pos !== null) {
                    $this->WriteLevel($levelID, $this->ToRaw($pos));
                }
            }
        }
        $this->StartManual();
        $this->WriteAttributeInteger('LastTarget', (int) round($est));
        $this->WriteAttributeInteger('CommandTarget', -1);
        $this->WriteAttributeBoolean('StopRefresh', true);
        $this->SetTimerInterval('MoveCheck', 3000);
        if (!$this->VarOk($this->ReadPropertyInteger('ActivityVariable'))) {
            $this->SetValue('Fahrstatus', 0);
        }
        $this->Log('Stopp', 'Bedienung', $source, 'erreicht', 'Fahrten');
        $this->SetStatusText('Gestoppt, ' . $this->ManualText());
        $this->NotifyChange();
    }

    private function OnPositionFeedback(bool $changed = true)
    {
        $pos = $this->CurrentPosition();
        if ($pos === null) {
            return;
        }
        $old = $this->GetValue('Position');
        $this->SetValue('Position', $pos);
        $this->WriteAttributeFloat('FeedbackAt', microtime(true));
        $m = $this->Motion();
        if ($m['ext'] && $this->MotionRunning($m)) {
            // Fahrt per Wandtaster: echte Position ist da, Schätzung beenden
            $this->SetMotion((float) $pos, $pos, 0.0, true);
        }

        $target = $this->ReadAttributeInteger('CommandTarget');
        $since = time() - $this->ReadAttributeInteger('CommandTime');
        $window = $this->ReadAttributeInteger('CommandDuration') + 15;
        if ($target >= 0 && abs($pos - $target) <= 2) {
            if (!$this->VarOk($this->ReadPropertyInteger('ActivityVariable'))) {
                $this->SetValue('Fahrstatus', 0);
            }
            $this->SetTimerInterval('MoveCheck', 0);
            $this->WriteAttributeInteger('CommandTarget', -1);
            $this->WriteAttributeInteger('Retries', 0);
            if ($this->ReadAttributeBoolean('Error')) {
                $this->WriteAttributeBoolean('Error', false);
            }
        } elseif ($changed && $target < 0 && $since > $window && abs($pos - $old) >= 3 && $this->ReadPropertyBoolean('ManualDetect')
            && !$this->OwnMoveRecent($pos)) {
            // Bewegung ohne Befehl des Moduls: Hand am Taster
            if ($this->LocalLockRevert()) {
                $this->NotifyChange();
                return;
            }
            $this->StartManual();
            $this->WriteAttributeString('ClosedFor', '');
            $this->WriteAttributeInteger('LastTarget', $pos);
            $this->Log('auf ' . $pos . ' % gefahren', 'Hand am Taster', 'Wandtaster', 'erreicht', 'Fahrten');
            $this->SetStatusText('Taster, ' . $this->ManualText());
        }
        $this->NotifyChange();
    }



    // ------------------------------------------------------------------
    // Fenster offen / gekippt
    // ------------------------------------------------------------------

    /**
     * Was bei offenem/gekipptem Fenster gilt: 'none', 'hold' (nicht schließen), 'vent' (auf Lüften), 'open' (ganz öffnen).
     * WindowOpenAction: 0 nicht schließen, 1 Lüften, 2 ganz öffnen, 3 nichts tun.
     * WindowTiltAction: 0 Lüften, 1 nichts tun, 2 nicht schließen, 3 ganz öffnen.
     */
    private function WindowMode(): string
    {
        if ($this->WindowFailedSafe()) {
            return 'hold'; // Kontakt ausgefallen: vorsichtshalber nicht zufahren (1.38)
        }
        $w = $this->WindowState();
        if ($w === 2) {
            return ['hold', 'vent', 'open', 'none'][$this->ReadPropertyInteger('WindowOpenAction')] ?? 'hold';
        }
        if ($w === 1) {
            return ['vent', 'none', 'hold', 'open'][$this->ReadPropertyInteger('WindowTiltAction')] ?? 'none';
        }
        return 'none';
    }

    /** Wendet die Fenster-Regel auf ein Ziel an. @return array [Ziel, Grund] */
    private function ApplyWindowRule(int $target, string $reason, bool $noVent): array
    {
        $mode = $this->WindowMode();
        $label = $this->WindowState() === 1 ? 'gekippt' : 'offen';
        if ($mode === 'open' && $target < 100) {
            return [100, 'Fenster offen: ganz öffnen'];
        }
        if ($mode === 'vent' && !$noVent) {
            $vp = $this->ReadPropertyInteger('VentPosition');
            if ($target < $vp) {
                return [$vp, 'Lüften (Fenster ' . $label . ')'];
            }
        }
        if ($mode === 'hold') {
            // nicht schließen: keine Fahrt nach unten, Position halten
            $pos = $this->CurrentPosition();
            $m = $this->Motion();
            if ($pos !== null && $this->OwnMotionRunning($m)) {
                // eigene Fahrt läuft: Rückmeldung ist noch die alte. Fährt er hoch, nicht anhalten;
                // fährt er runter, zurück auf die Stellung vor der Fahrt (1.38)
                $pos = max($pos, (int) round(max($m['from'], (float) $m['to'])));
            }
            if ($pos !== null && $target < $pos) {
                return [$pos, 'Aussperrschutz'];
            }
        }
        return [$target, $reason];
    }

    /** Öffnen, Kippen und Schließen des Fensters ins Protokoll schreiben (1.42), immer vor der Fahrt, die daraus folgt. */
    private function LogWindow(int $before, int $now)
    {
        if ($now === $before && $now > 0) {
            return; // Rohwert geändert, Fenster aber unverändert offen bzw. gekippt
        }
        $names = ['geschlossen', 'gekippt', 'offen'];
        $actions = ['Fenster geschlossen', 'Fenster gekippt', 'Fenster geöffnet'];
        $reason = $now === $before ? 'Kontakt meldet geschlossen' : 'vorher ' . $names[$before];
        $this->Log($actions[$now], $reason, 'Fensterkontakt', 'erreicht', 'Fenster');
    }

    private function OnWindowChange()
    {
        $now = $this->WindowState();
        $before = $this->ReadAttributeInteger('WindowLast');
        $this->WriteAttributeInteger('WindowLast', $now);
        $this->LogWindow($before, $now);
        if ($before === 0 && $now > 0) {
            // Fenster wird geöffnet: Stellung davor merken
            $this->WriteAttributeInteger('WindowPrevPos', $this->CurrentPosition() ?? -1);
            $this->WriteAttributeBoolean('WindowMoved', false);
            // 1.38: läuft gerade eine eigene Fahrt nach unten (Automatik, Zentrale, Visualisierung), sofort umkehren
            $m = $this->Motion();
            $mode = $this->WindowMode();
            if ($this->OwnMotionRunning($m) && $m['to'] < $m['from'] - 1 && $mode !== 'none') {
                $back = (int) round($m['from']);
                if ($mode === 'open') {
                    $back = 100;
                } elseif ($mode === 'vent') {
                    $back = max($m['to'], $this->ReadPropertyInteger('VentPosition'));
                }
                if ($back > $m['to']) {
                    $this->ClearPending();
                    $this->WriteAttributeInteger('LastTarget', $back);
                    $this->WriteAttributeString('LastReason', 'Aussperrschutz');
                    $this->Log('Abwärtsfahrt abgebrochen', 'Fenster/Tür während der Fahrt geöffnet', 'Fenster', 'erreicht', 'Sicherheit');
                    $this->Drive($back, 'Aussperrschutz', 'Fenster', true);
                    return;
                }
            }
        }
        if ($before > 0 && $now === 0) {
            $moved = $this->ReadAttributeBoolean('WindowMoved');
            $prev = $this->ReadAttributeInteger('WindowPrevPos');
            $this->WriteAttributeBoolean('WindowMoved', false);
            $this->WriteAttributeInteger('WindowPrevPos', -1);
            if ($this->ReadPropertyInteger('WindowCloseAction') === 1) {
                // bleiben: aktuelles Ziel als erledigt merken, erst der nächste Wechsel fährt wieder
                $state = $this->ControllerState();
                if ($state !== null) {
                    [$t, $r] = $this->Decide($state, $this->DayFor($state));
                    if ($t !== null) {
                        $this->WriteAttributeInteger('LastTarget', $t);
                        $this->WriteAttributeString('LastReason', $r);
                    }
                }
                $this->SetStatusText('Fenster geschlossen, Rollladen bleibt');
                return;
            }
            // zurück: Automatik bestimmt die jetzt gültige Position; ohne Automatik-Ziel auf die Stellung vor dem Öffnen
            $this->WriteAttributeInteger('LastTarget', -1);
            $this->Evaluate();
            $pos = $this->CurrentPosition();
            if ($moved && $prev >= 0 && $this->ReadAttributeInteger('LastTarget') === -1 && $pos !== null && abs($pos - $prev) > 1) {
                $this->Drive($prev, 'Fenster geschlossen: zurück', 'Fenster');
            }
            return;
        }
        $this->WriteAttributeInteger('LastTarget', -1);
        $this->Evaluate();
    }

    /** Fensterkontakt ausgefallen? (Variable gelöscht oder Erreichbarkeit meldet nicht erreichbar) */
    private function WindowFailed(): bool
    {
        $wid = $this->ReadPropertyInteger('WindowVariable');
        if ($wid <= 1) {
            return false; // kein Kontakt eingerichtet
        }
        if (!$this->VarOk($wid)) {
            return true;
        }
        // 1.40/1.41: kurzes Umspringen von UNREACH ignorieren, erst nach der in der Zentrale eingestellten Zeit (Standard 60 min)
        $u = $this->ReadPropertyInteger('WindowUnreachVariable');
        if ($this->ReadFlag($u) !== true) {
            return false;
        }
        $since = (int) IPS_GetVariable($u)['VariableChanged'];
        if ($this->unreachDelay === null) {
            $st = $this->ControllerState();
            $this->unreachDelay = (int) ($st['unreachDelay'] ?? 3600);
        }
        return time() - $since >= $this->unreachDelay && (int) IPS_GetVariable($wid)['VariableUpdated'] <= $since;
    }

    /** Ausfall, und „bei Ausfall als offen behandeln“ ist eingeschaltet. */
    private function WindowFailedSafe(): bool
    {
        return $this->ReadPropertyBoolean('WindowFailSafe') && $this->WindowFailed();
    }

    /** Ausfall und schwache Batterie des Fensterkontakts melden; bei Änderung neu auswerten. */
    private function CheckWindowSensor(bool $evaluate)
    {
        $name = IPS_GetName($this->InstanceID);
        $fail = $this->WindowFailed();
        if ($fail !== $this->ReadAttributeBoolean('WindowFail')) {
            $this->WriteAttributeBoolean('WindowFail', $fail);
            if ($fail) {
                $how = $this->ReadPropertyBoolean('WindowFailSafe') ? 'Rollladen fährt vorsichtshalber nicht zu' : 'Fenster gilt als geschlossen';
                $this->Log('Fensterkontakt ausgefallen', $how, 'Überwachung', 'Fehler', 'Fehler');
                $this->Notify('sensor', 'Fensterkontakt ' . $name, 'Fensterkontakt nicht erreichbar: ' . $how . '.');
            } else {
                $this->Log('Fensterkontakt wieder erreichbar', 'Fensterregel gilt wieder normal', 'Überwachung', 'erreicht', 'Fehler');
                $this->Notify('sensor', 'Fensterkontakt ' . $name, 'Fensterkontakt wieder erreichbar.');
            }
            if ($evaluate) {
                $this->WriteAttributeInteger('LastTarget', -1);
                $this->Evaluate();
            }
        }
        $low = $this->ReadFlag($this->ReadPropertyInteger('WindowBatteryVariable')) === true;
        if ($low !== $this->ReadAttributeBoolean('WindowBatLow')) {
            $this->WriteAttributeBoolean('WindowBatLow', $low);
            if ($low) {
                $this->Log('Batterie Fensterkontakt schwach', 'bitte wechseln', 'Überwachung', 'Warnung', 'Fehler');
                $this->Notify('sensor', 'Fensterkontakt ' . $name, 'Batterie des Fensterkontakts ist schwach, bitte wechseln.');
            }
        }
    }

    /** Feueralarm: Bedienung am Rollladen freigeben, nach dem Alarm die Sperre wiederherstellen. */
    private function FireUnlock(bool $fire)
    {
        if ($fire && $this->GetValue('SperreLokal')) {
            $this->WriteAttributeBoolean('FireUnlocked', true);
            $this->SetLocalLock(false);
            $this->Log('Tastersperre aufgehoben', 'Feueralarm: Bedienung am Rollladen wieder möglich', 'Sicherheit', 'erreicht', 'Sicherheit');
        } elseif (!$fire && $this->ReadAttributeBoolean('FireUnlocked')) {
            $this->WriteAttributeBoolean('FireUnlocked', false);
            if (!$this->GetValue('SperreLokal')) {
                $this->SetLocalLock(true);
                $this->Log('Tastersperre wieder aktiv', 'Feueralarm beendet', 'Sicherheit', 'erreicht', 'Sicherheit');
            }
        }
    }

    /** Wohin der Rollladen gerade fährt (eigene Fahrt), sonst die Ist-Position. */
    private function HeadingPosition(): ?int
    {
        $m = $this->Motion();
        if ($this->OwnMotionRunning($m)) {
            return (int) $m['to'];
        }
        return $this->CurrentPosition();
    }

    /** Läuft eine eigene Fahrt des Moduls? Mit Fahrstatus-Variable (DIRECTION/ACTIVITY_STATE) zählt deren Meldung. */
    private function OwnMotionRunning(array $m): bool
    {
        if ($m['ext'] || !$this->MotionRunning($m)) {
            return false;
        }
        $act = $this->ReadNumber($this->ReadPropertyInteger('ActivityVariable'));
        // Fahrstatus noch nicht umgesprungen (erste Sekunden) oder fährt: als laufend werten
        return $act === null || in_array((int) $act, [1, 2], true) || microtime(true) - $m['start'] < 3;
    }

    // ------------------------------------------------------------------
    // Sperren
    // ------------------------------------------------------------------

    /**
     * Bedienung am Rollladen sperren. HomeMatic klassisch: Datenpunkt INHIBIT im Aktor (sperrt Taster und direkte
     * Verknüpfungen, die CCU darf weiter fahren). HmIP kennt kein INHIBIT: dann sperrt das Modul in Software und fährt
     * nach einer Tasterbedienung sofort zurück.
     */
    private function SetLocalLock(bool $on)
    {
        $this->SetValue('SperreLokal', $on);
        $levelID = $this->ReadPropertyInteger('LevelVariable');
        $how = 'Software (fährt nach Tasterbedienung zurück)';
        if ($this->VarOk($levelID)) {
            $parent = IPS_GetParent($levelID);
            $conf = $this->IsHomeMatic($parent) ? (json_decode(IPS_GetConfiguration($parent), true) ?: []) : [];
            if ($conf && (int) $this->ConfigValue($conf, ['Protocol']) !== 2 && function_exists('HM_WriteValueBoolean')) {
                $err = $this->Capture(function () use ($parent, $on) {
                    return HM_WriteValueBoolean($parent, 'INHIBIT', $on);
                });
                if ($err === '') {
                    $how = 'im Aktor (INHIBIT)';
                } else {
                    $this->SendDebug('Sperre', 'INHIBIT nicht möglich: ' . $err, 0);
                }
            }
        }
        if ($on) {
            $this->WriteAttributeInteger('LockPos', $this->CurrentPosition() ?? -1);
        }
        $this->WriteAttributeString('LockHow', $how);
        $this->Log($on ? 'Bedienung am Rollladen gesperrt' : 'Bedienung am Rollladen freigegeben', $how, 'Bedienung', 'erreicht', 'Planwechsel');
        $this->NotifyChange();
    }

    /** Software-Sperre: Bewegung ohne Befehl des Moduls rückgängig machen. */
    private function LocalLockRevert()
    {
        if (!$this->GetValue('SperreLokal') || strpos($this->ReadAttributeString('LockHow'), 'INHIBIT') !== false) {
            return false;
        }
        $back = $this->ReadAttributeInteger('LockPos');
        if ($back >= 0) {
            $this->Drive($back, 'Tastersperre: zurück', 'Lokale Sperre', true);
        }
        $this->Log('Tasterbedienung verhindert', 'Bedienung am Rollladen gesperrt', 'Wandtaster', 'erreicht', 'Fahrten');
        return true;
    }

    // ------------------------------------------------------------------
    // Anzeige-Bewegung
    // Eine einzige Quelle für alle Ansichten: Start, Ziel, Startzeit und Dauer der Fahrt.
    // Die Seiten rechnen daraus selbst die Zwischenstellung, damit Übersicht und Bedienfeld
    // immer dieselbe Position zeigen und nicht auf das nächste Abfrageintervall warten.
    // ------------------------------------------------------------------

    private function Motion(): array
    {
        $m = json_decode($this->ReadAttributeString('Motion'), true);
        if (!is_array($m) || !isset($m['to'])) {
            return ['from' => -1.0, 'to' => -1, 'start' => 0.0, 'dur' => 0.0, 'ext' => false, 'fb0' => null];
        }
        return ['from' => (float) $m['from'], 'to' => (int) $m['to'], 'start' => (float) $m['start'], 'dur' => (float) $m['dur'], 'ext' => !empty($m['ext']), 'fb0' => isset($m['fb0']) ? (int) $m['fb0'] : null];
    }

    private function SetMotion(float $from, int $to, float $dur, bool $ext)
    {
        $from = max(0.0, min(100.0, $from));
        $this->WriteAttributeString('Motion', json_encode([
            'from' => round($from, 2), 'to' => max(0, min(100, $to)), 'start' => microtime(true), 'dur' => max(0.0, round($dur, 2)), 'ext' => $ext
        ]));
    }

    private function MotionRunning(array $m): bool
    {
        return $m['to'] >= 0 && $m['dur'] > 0 && microtime(true) < $m['start'] + $m['dur'];
    }

    /** Ruhende Anzeigeposition (Ziel bzw. echte Rückmeldung), ohne laufende Interpolation. */
    private function DisplayPosition(): int
    {
        $fb = $this->CurrentPosition();
        $m = $this->Motion();
        if ($m['to'] < 0) {
            return $fb ?? 0;
        }
        $now = microtime(true);
        $end = $m['start'] + $m['dur'];
        if ($fb !== null) {
            // nach Stopp: alter Wert (Ziel aus Status-Emulation bzw. Stand vor der Fahrt) zählt noch nicht
            if ($m['fb0'] !== null && abs($fb - $m['fb0']) <= 1 && $now <= $end + 20) {
                return $m['to'];
            }
            // Rückmeldung der CCU nach dem Befehl ist maßgeblich (nach dem Fahrtende)
            if ($now >= $end && $this->ReadAttributeFloat('FeedbackAt') > $m['start'] + 0.5) {
                return $fb;
            }
            // CCU hat sich innerhalb der Wartezeit nicht gemeldet: Aktor-Wert anzeigen
            if ($now > $end + 20) {
                return $fb;
            }
        }
        return $m['to'];
    }

    /** Aktuell angezeigte Position inklusive laufender Fahrt (Kommazahl). */
    private function EstimatedPosition(): float
    {
        $m = $this->Motion();
        if ($this->MotionRunning($m)) {
            $k = (microtime(true) - $m['start']) / $m['dur'];
            return $m['from'] + ($m['to'] - $m['from']) * $k;
        }
        return (float) $this->DisplayPosition();
    }

    private function MotionForVisu(): ?array
    {
        $m = $this->Motion();
        if (!$this->MotionRunning($m)) {
            return null;
        }
        return [
            'id'      => sprintf('%.3f', $m['start']),
            'from'    => $m['from'],
            'to'      => $m['to'],
            'elapsed' => round(microtime(true) - $m['start'], 3),
            'dur'     => $m['dur']
        ];
    }

    /** Fahrstatus vom Aktor (HmIP ACTIVITY_STATE bzw. DIRECTION): 1 = auf, 2 = ab, sonst steht. */
    private function OnActivity(int $a)
    {
        $m = $this->Motion();
        $running = $this->MotionRunning($m);
        if (in_array($a, [1, 2], true)) {
            if (!$running && $this->OwnMoveRecent(null)) {
                return; // eigene Fahrt läuft länger als der Richtwert: weder Tastersperre noch Schätzung
            }
            if (!$running && $this->LocalLockRevert()) {
                return;
            }
            if (!$running) {
                // Fahrt ohne Befehl des Moduls (Wandtaster): Bewegung schätzen, bis die CCU die Position meldet
                $from = $this->EstimatedPosition();
                $to = $a === 1 ? 100 : 0;
                $this->SetMotion($from, $to, $this->TravelSeconds($a === 1) * abs($to - $from) / 100, true);
            }
            return;
        }
        if (microtime(true) - $m['start'] < 600) {
            // Aktor steht: in 2 s die echte Stellung aus der CCU holen
            $this->SetTimerInterval('MoveCheck', 2000);
        }
        if ($running && microtime(true) - $m['start'] > 2) {
            // Aktor steht schon: Anzeige anhalten (echte Rückmeldung, falls schon da, sonst Schätzung)
            $fb = $this->CurrentPosition();
            if ($fb !== null && $this->ReadAttributeFloat('FeedbackAt') > $m['start'] + 0.5) {
                $this->SetMotion((float) $fb, $fb, 0.0, $m['ext']);
            } else {
                $est = $this->EstimatedPosition();
                $this->SetMotion($est, (int) round($est), 0.0, $m['ext']);
            }
        }
    }

    /** Ist die Instanz ein HomeMatic-/HmIP-Gerät des Symcon-HomeMatic-Moduls? */
    private function IsHomeMatic(int $instanceID): bool
    {
        if ($instanceID <= 0 || !@IPS_InstanceExists($instanceID)) {
            return false;
        }
        $info = IPS_GetInstance($instanceID)['ModuleInfo'];
        return $info['ModuleID'] === self::$GUID_HOMEMATIC_DEVICE || stripos((string) ($info['ModuleName'] ?? ''), 'HomeMatic') !== false;
    }

    /** Führt einen Befehl aus und liefert Warnung/Fehlertext ('' = ok). */
    private function Capture(callable $fn): string
    {
        $warn = '';
        set_error_handler(function ($no, $str) use (&$warn) {
            $warn = $str;
            return true;
        });
        try {
            $ok = $fn();
        } catch (Throwable $e) {
            $warn = $e->getMessage();
            $ok = false;
        } finally {
            restore_error_handler();
        }
        if ($warn !== '') {
            return $warn;
        }
        return $ok === false ? 'Gerät hat den Befehl abgelehnt' : '';
    }

    /** Schreibt die Position: bei HomeMatic direkt per HM_WriteValueFloat, sonst per RequestAction. */
    private function WriteLevel(int $levelID, $raw): string
    {
        $parent = IPS_GetParent($levelID);
        if ($this->IsHomeMatic($parent) && function_exists('HM_WriteValueFloat')) {
            $ident = IPS_GetObject($levelID)['ObjectIdent'] ?? '';
            if ($ident === '') {
                $ident = 'LEVEL';
            }
            $this->SendDebug('Fahrt', 'HM_WriteValueFloat(' . $parent . ', ' . $ident . ', ' . $raw . ')', 0);
            return $this->Capture(function () use ($parent, $ident, $raw) {
                return HM_WriteValueFloat($parent, $ident, (float) $raw);
            });
        }
        $this->SendDebug('Fahrt', 'RequestAction(' . $levelID . ', ' . $raw . ')', 0);
        return $this->Capture(function () use ($levelID, $raw) {
            return RequestAction($levelID, $raw);
        });
    }

    private function FeedbackVariable(): int
    {
        $status = $this->ReadPropertyInteger('StatusVariable');
        if ($this->VarOk($status)) {
            return $status;
        }
        $auto = $this->ReadAttributeInteger('AutoStatus');
        return $this->VarOk($auto) ? $auto : $this->ReadPropertyInteger('LevelVariable');
    }

    /**
     * HmIP-Rollladenaktoren: geschrieben wird LEVEL im Kanal 4 (virtueller Empfänger, enthält nur das Ziel),
     * die echte Stellung meldet LEVEL im Kanal davor (z. B. 3). Liefert dessen Variable oder 0.
     */
    private function FindHmIPStatusLevel(int $levelID): int
    {
        if (!$this->VarOk($levelID)) {
            return 0;
        }
        $device = IPS_GetParent($levelID);
        if (!$this->IsHomeMatic($device)) {
            return 0;
        }
        $conf = json_decode(IPS_GetConfiguration($device), true) ?: [];
        $address = (string) $this->ConfigValue($conf, ['Address']);
        $protocol = (int) $this->ConfigValue($conf, ['Protocol']);
        if (!preg_match('/^(.+):(\d+)$/', $address, $m) || $protocol !== 2 || (int) $m[2] < 2) {
            return 0; // nur HmIP (Protokoll 2) mit Kanalnummer
        }
        $want = $m[1] . ':' . ((int) $m[2] - 1);
        foreach (IPS_GetInstanceListByModuleID(self::$GUID_HOMEMATIC_DEVICE) as $id) {
            $c = json_decode(IPS_GetConfiguration($id), true) ?: [];
            if (strcasecmp((string) $this->ConfigValue($c, ['Address']), $want) === 0) {
                $v = @IPS_GetObjectIDByIdent('LEVEL', $id);
                return ($v !== false && $this->VarOk((int) $v)) ? (int) $v : 0;
            }
        }
        return 0;
    }

    /**
     * Ist-Position direkt per XML-RPC aus der CCU lesen (HmIP: Kanal 3 bzw. Kanal davor, sonst eigener Kanal).
     * Nötig, weil Symcon bei HmIP im Kanal 4 nur das Ziel hält und nach einem Stopp nicht aktualisiert.
     */
    private function ReadCCUPosition(): ?int
    {
        $levelID = $this->ReadPropertyInteger('LevelVariable');
        if (!$this->VarOk($levelID) || $this->ReadPropertyInteger('DeviceType') === 2) {
            return null;
        }
        $device = IPS_GetParent($levelID);
        if (!$this->IsHomeMatic($device)) {
            return null;
        }
        $dev = json_decode(IPS_GetConfiguration($device), true) ?: [];
        $address = (string) $this->ConfigValue($dev, ['Address']);
        $protocol = (int) $this->ConfigValue($dev, ['Protocol']);
        $socket = IPS_GetInstance($device)['ConnectionID'] ?? 0;
        if ($address === '' || $socket <= 0) {
            return null;
        }
        $sock = json_decode(IPS_GetConfiguration($socket), true) ?: [];
        $host = (string) $this->ConfigValue($sock, ['Host', 'IPAddress', 'IP']);
        if ($host === '') {
            return null;
        }
        $user = (string) $this->ConfigValue($sock, ['Username', 'User']);
        $pass = (string) $this->ConfigValue($sock, ['Password']);
        $ssl = (bool) $this->ConfigValue($sock, ['UseSSL', 'SSL']);
        $ports = [0 => [2001, 42001], 1 => [2000, 42000], 2 => [2010, 42010]][$protocol] ?? [2001, 42001];
        $url = ($ssl ? 'https' : 'http') . '://' . $host . ':' . ($ssl ? $ports[1] : $ports[0]) . '/';
        $candidates = [];
        if ($protocol === 2 && preg_match('/^(.+):(\d+)$/', $address, $m) && (int) $m[2] >= 2) {
            $candidates[] = $m[1] . ':' . ((int) $m[2] - 1);
        }
        $candidates[] = $address;
        foreach ($candidates as $a) {
            $r = $this->XmlRpc($url, $user, $pass, 'getValue', [$a, 'LEVEL']);
            if (isset($r['__value']) && is_numeric($r['__value'])) {
                $pos = (int) round(max(0, min(100, (float) $r['__value'] * 100)));
                $this->SendDebug('CCU', 'Ist-Position ' . $a . ' LEVEL = ' . $r['__value'] . ' → ' . $pos . ' %', 0);
                return $pos;
            }
            $this->SendDebug('CCU', 'getValue ' . $a . ' LEVEL: ' . ($r['__error'] ?? 'keine Zahl'), 0);
        }
        return null;
    }

    /** Ist-Position bei der CCU nachfragen (nach Stopp und am Fahrtende). */
    private function RefreshFeedback()
    {
        $pos = $this->ReadCCUPosition();
        if ($pos !== null) {
            $raw = $this->ReadNumber($this->FeedbackVariable());
            $this->WriteAttributeString('CCULevel', json_encode(['pos' => $pos, 'raw' => $raw, 'at' => time()]));
            $this->WriteAttributeFloat('FeedbackAt', microtime(true));
            $this->SetValue('Position', $pos);
            $this->NotifyChange();
            return;
        }
        $fb = $this->FeedbackVariable();
        if (!$this->VarOk($fb)) {
            return;
        }
        $parent = IPS_GetParent($fb);
        if ($this->IsHomeMatic($parent) && function_exists('HM_RequestStatus')) {
            $ident = IPS_GetObject($fb)['ObjectIdent'] ?: 'LEVEL';
            $err = $this->Capture(function () use ($parent, $ident) {
                return HM_RequestStatus($parent, $ident);
            });
            $this->SendDebug('Stopp', 'Ist-Position abgefragt: HM_RequestStatus(' . $parent . ', ' . $ident . ')' . ($err !== '' ? ' Fehler: ' . $err : ''), 0);
        }
    }

    private function RawRange(): array
    {
        if ($this->ReadPropertyInteger('DeviceType') === 2) {
            return [$this->ReadPropertyFloat('RawOpen'), $this->ReadPropertyFloat('RawClosed')];
        }
        return [1.0, 0.0]; // HomeMatic und HomeMatic IP: LEVEL 1.0 = offen
    }

    private function CurrentPosition(): ?int
    {
        $raw = $this->ReadNumber($this->FeedbackVariable());
        if ($raw === null) {
            return null;
        }
        // direkt aus der CCU gelesene Ist-Position gilt, solange sich die Symcon-Variable nicht geändert hat
        $ccu = json_decode($this->ReadAttributeString('CCULevel'), true);
        if (is_array($ccu) && isset($ccu['pos'], $ccu['raw']) && abs((float) $ccu['raw'] - $raw) < 0.001) {
            return (int) $ccu['pos'];
        }
        [$open, $closed] = $this->RawRange();
        if ($open == $closed) {
            return null;
        }
        $pos = ($raw - $closed) / ($open - $closed) * 100;
        return (int) round(max(0, min(100, $pos)));
    }

    private function ToRaw(int $pos)
    {
        [$open, $closed] = $this->RawRange();
        $raw = $closed + ($open - $closed) * $pos / 100;
        $levelID = $this->ReadPropertyInteger('LevelVariable');
        if (IPS_GetVariable($levelID)['VariableType'] === VARIABLETYPE_INTEGER) {
            return (int) round($raw);
        }
        return round($raw, 3);
    }

    /** 0 = zu, 1 = gekippt, 2 = offen. */
    private function WindowState(): int
    {
        $v = $this->ReadNumber($this->ReadPropertyInteger('WindowVariable'));
        if ($v === null) {
            return 0;
        }
        if ($this->ReadPropertyInteger('WindowType') === 1) {
            $v = (int) $v;
            return in_array($v, [1, 2], true) ? $v : 0;
        }
        return $v > 0 ? 2 : 0;
    }

    // ------------------------------------------------------------------
    // Zentrale, Protokoll, Visualisierung
    // ------------------------------------------------------------------

    private function ControllerOk(): bool
    {
        $id = $this->ReadPropertyInteger('ControllerID');
        return $id > 1 && @IPS_InstanceExists($id) && IPS_GetInstance($id)['ModuleInfo']['ModuleID'] === self::$GUID_ZENTRALE && $this->InstanceReady($id);
    }

    private function ControllerState(): ?array
    {
        if (!$this->ControllerOk()) {
            return null;
        }
        $s = json_decode(ROLZ_GetState($this->ReadPropertyInteger('ControllerID')), true);
        return is_array($s) && isset($s['phaseId']) ? $s : null;
    }

    private function Log(string $action, string $reason, string $source, string $result, string $kind)
    {
        if ($this->ControllerOk()) {
            ROLZ_AddShutterLog($this->ReadPropertyInteger('ControllerID'), $this->InstanceID, $action, $reason, $source, $result, $kind);
        }
    }

    private function Notify(string $kind, string $title, string $text)
    {
        if ($this->ReadPropertyBoolean('NotifyEnabled') && $this->ControllerOk()) {
            ROLZ_Notify($this->ReadPropertyInteger('ControllerID'), $kind, $title, $text);
        }
    }

    private function ReportError(string $text, string $reason)
    {
        $first = !$this->ReadAttributeBoolean('Error');
        $this->WriteAttributeBoolean('Error', true);
        $this->SetStatusText('Fehler: ' . $text);
        $this->Log($text, $reason, 'Überwachung', 'Fehler', 'Fehler');
        if ($first) {
            $this->Notify('error', 'Rollladen ' . IPS_GetName($this->InstanceID), $text);
        }
        $this->NotifyChange();
    }

    private function SetStatusText(string $text)
    {
        if ($this->GetValue('Status') !== $text) {
            $this->SetValue('Status', $text);
            $this->NotifyChange();
        }
    }

    private function VisuData(bool $withLog): array
    {
        $pos = $this->CurrentPosition();
        $data = [
            'type'     => 'full',
            'id'       => $this->InstanceID,
            'name'     => IPS_GetName($this->InstanceID),
            'shape'    => ['normal', 'gross', 'tuer', 'schiebe', 'fest', 'haustuer'][$this->ReadPropertyInteger('Shape')] ?? 'normal',
            'pos'      => $this->DisplayPosition(),
            'real'     => $pos ?? 0,
            'mv'       => $this->MotionForVisu(),
            'tUp'      => round($this->TravelSeconds(true), 1),
            'tDown'    => round($this->TravelSeconds(false), 1),
            'vent'     => $this->ReadPropertyInteger('VentPosition'),
            'next'     => $this->NextMoves(),
            'moving'   => (int) $this->GetValue('Fahrstatus'),
            'target'   => $this->ReadAttributeInteger('CommandTarget'),
            'remaining' => max(0, $this->ReadAttributeInteger('CommandTime') + $this->ReadAttributeInteger('CommandDuration') - time()),
            'auto'     => (bool) $this->GetValue('Automatik'),
            'manual'   => (bool) $this->GetValue('Handbetrieb'),
            'planBlock' => $this->PlanBlock(),
            'status'   => (string) $this->GetValue('Status'),
            'window'   => $this->WindowState(),
            'error'    => $this->ReadAttributeBoolean('Error'),
            'toggles'  => [
                ['key' => 'Automatik', 'label' => 'Automatik aktiv', 'on' => (bool) $this->GetValue('Automatik')],
                ['key' => 'AbwesenheitSchliessen', 'label' => 'Bei Abwesenheit schließen', 'on' => (bool) $this->GetValue('AbwesenheitSchliessen')],
                ['key' => 'AlarmScharfSchliessen', 'label' => 'Bei Alarm scharf schließen', 'on' => (bool) $this->GetValue('AlarmScharfSchliessen')],
                ['key' => 'Beschattung', 'label' => 'Beschattung', 'on' => (bool) $this->GetValue('Beschattung')],
                ['key' => 'SperreLokal', 'label' => 'Bedienung am Rollladen sperren', 'on' => (bool) $this->GetValue('SperreLokal')],
                ['key' => 'SperreSymcon', 'label' => 'Bedienung über Symcon sperren', 'on' => (bool) $this->GetValue('SperreSymcon')]
            ]
        ];
        if ($withLog) {
            $data['log'] = [];
            if ($this->ControllerOk()) {
                $name = IPS_GetName($this->InstanceID);
                foreach (json_decode(ROLZ_GetLog($this->ReadPropertyInteger('ControllerID')), true) ?: [] as $e) {
                    $eid = (int) ($e['id'] ?? 0);
                    if ($eid === $this->InstanceID || ($eid === 0 && $e['name'] === $name)) {
                        $data['log'][] = ['t' => date('d.m. H:i:s', (int) $e['t']), 'action' => $e['action'], 'reason' => $e['reason']];
                        if (count($data['log']) >= 10) {
                            break;
                        }
                    }
                }
            }
        }
        return $data;
    }

    private function PushVisu(array $data)
    {
        if (method_exists($this, 'UpdateVisualizationValue')) {
            $this->UpdateVisualizationValue(json_encode($data));
        }
    }

    /** Eigene Kachel aktualisieren und Zentrale informieren. */
    private function NotifyChange()
    {
        $data = $this->VisuData(false);
        $data['type'] = 'state';
        $this->PushVisu($data);
        if ($this->ControllerOk()) {
            ROLZ_ShutterChanged($this->ReadPropertyInteger('ControllerID'), $this->InstanceID);
        }
    }
}
