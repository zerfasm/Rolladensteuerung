<?php

declare(strict_types=1);

/**
 * Gemeinsame Hilfsfunktionen für Rollladen-Zentrale und Rollladen-Modul.
 */
trait RollladenHelper
{
    // GUIDs der Module dieser Bibliothek
    private static $GUID_ZENTRALE = '{49472F3D-B280-4AC3-8AD8-AEFF569916AA}';
    private static $GUID_ROLLLADEN = '{3727061D-A3D7-4C98-8EF4-FD2A0E591593}';
    private static $GUID_HOMEMATIC_DEVICE = '{EE4A81C6-5C90-4DB7-AD2F-F6BBD521412E}';
    private static $GUID_LOCATION = '{45E97A63-F870-408A-B259-2933F7EABF74}';

    /** Gültige Variable? */
    protected function VarOk(int $id): bool
    {
        return $id > 1 && @IPS_VariableExists($id);
    }

    /** Liest eine Variable als Zahl, null wenn nicht vorhanden. */
    protected function ReadNumber(int $id): ?float
    {
        if (!$this->VarOk($id)) {
            return null;
        }
        $v = GetValue($id);
        if (is_bool($v)) {
            return $v ? 1.0 : 0.0;
        }
        if (is_numeric($v)) {
            return (float) $v;
        }
        return null;
    }

    /** Liest eine Variable als Zustand (Bool oder Zahl > 0 = aktiv), null wenn nicht vorhanden. */
    protected function ReadFlag(int $id, bool $invert = false): ?bool
    {
        $n = $this->ReadNumber($id);
        if ($n === null) {
            return null;
        }
        $flag = $n > 0;
        return $invert ? !$flag : $flag;
    }

    protected function EnsureIntProfile(string $name, int $min, int $max, int $step, string $suffix, string $icon, array $assoc = []): void
    {
        if (!IPS_VariableProfileExists($name)) {
            IPS_CreateVariableProfile($name, VARIABLETYPE_INTEGER);
        }
        IPS_SetVariableProfileValues($name, $min, $max, $step);
        IPS_SetVariableProfileText($name, '', $suffix);
        IPS_SetVariableProfileIcon($name, $icon);
        foreach ($assoc as $a) {
            IPS_SetVariableProfileAssociation($name, $a[0], $a[1], $a[2] ?? '', $a[3] ?? -1);
        }
    }

    protected function EnsureBoolProfile(string $name, string $off, string $on, string $icon, int $onColor = -1): void
    {
        if (!IPS_VariableProfileExists($name)) {
            IPS_CreateVariableProfile($name, VARIABLETYPE_BOOLEAN);
        }
        IPS_SetVariableProfileIcon($name, $icon);
        IPS_SetVariableProfileAssociation($name, 0, $off, '', -1);
        IPS_SetVariableProfileAssociation($name, 1, $on, '', $onColor);
    }

    protected function EnsureFloatProfile(string $name, string $suffix, int $digits, string $icon): void
    {
        if (!IPS_VariableProfileExists($name)) {
            IPS_CreateVariableProfile($name, VARIABLETYPE_FLOAT);
        }
        IPS_SetVariableProfileText($name, '', $suffix);
        IPS_SetVariableProfileDigits($name, $digits);
        IPS_SetVariableProfileIcon($name, $icon);
    }

    /** true, wenn die Instanz fertig angelegt ist (aktiv oder mit Fehlerstatus), nicht während des Erstellens. */
    protected function InstanceReady(int $id): bool
    {
        if (!@IPS_InstanceExists($id)) {
            return false;
        }
        $status = IPS_GetInstance($id)['InstanceStatus'] ?? 102;
        return $status >= 102;
    }

    protected function RegisterAllProfiles(): void
    {
        $this->EnsureIntProfile('ROL.Position', 0, 100, 5, ' %', 'Jalousie');
        $this->EnsureIntProfile('ROL.Control', 0, 4, 0, '', 'Jalousie', [
            [0, 'Auf', 'HollowArrowUp'],
            [1, 'Stopp', 'Close'],
            [2, 'Ab', 'HollowArrowDown'],
            [3, 'Lüften', 'Ventilation'],
            [4, 'Nach Plan', 'Clock']
        ]);
        $this->EnsureIntProfile('ROL.Central', 0, 4, 0, '', 'Jalousie', [
            [0, 'Alle auf', 'HollowArrowUp'],
            [1, 'Stopp', 'Close'],
            [2, 'Alle ab', 'HollowArrowDown'],
            [3, 'Lüften', 'Ventilation'],
            [4, 'Alle nach Plan', 'Clock']
        ]);
        $this->EnsureIntProfile('ROL.Motion', 0, 2, 0, '', 'Move', [
            [0, 'Stillstand', ''],
            [1, 'fährt auf', 'HollowArrowUp'],
            [2, 'fährt ab', 'HollowArrowDown']
        ]);
        $this->EnsureBoolProfile('ROL.Switch', 'Aus', 'An', 'Power', 0x40C040);
        $this->EnsureBoolProfile('ROL.DayNight', 'Nacht', 'Tag', 'Sun', 0xF5C542);
        $this->EnsureBoolProfile('ROL.Warning', 'aus', 'aktiv', 'Warning', 0xFF4040);
        $this->EnsureFloatProfile('ROL.Degree', '°', 1, 'Sun');
    }

    /** Legt fehlende Wochenpläne (Normal, Feiertag) unter $parent an und entfernt den alten Homeoffice-Plan. */
    protected function CreatePlans(int $parent, string $script, int $pos): void
    {
        $defaults = [
            'Normal'     => [[31, [[0, 0, 0], [6, 30, 1], [21, 30, 0]]], [96, [[0, 0, 0], [8, 0, 1], [22, 0, 0]]]],
            'Feiertag'   => [[127, [[0, 0, 0], [8, 0, 1], [22, 0, 0]]]]
        ];
        // Homeoffice gibt es nicht mehr (ab 1.34): alten Plan löschen
        $old = @IPS_GetObjectIDByIdent('PlanHomeoffice', $parent);
        if ($old !== false && IPS_EventExists($old)) {
            IPS_DeleteEvent($old);
        }
        foreach (['Normal' => 'PlanNormal', 'Feiertag' => 'PlanFeiertag'] as $plan => $ident) {
            $eid = @IPS_GetObjectIDByIdent($ident, $parent);
            if ($eid !== false) {
                continue;
            }
            $eid = IPS_CreateEvent(2);
            IPS_SetParent($eid, $parent);
            IPS_SetIdent($eid, $ident);
            IPS_SetName($eid, 'Wochenplan ' . $plan);
            IPS_SetPosition($eid, $pos++);
            IPS_SetEventScheduleAction($eid, 0, 'Nacht', 0x1F3A5F, $script);
            IPS_SetEventScheduleAction($eid, 1, 'Tag', 0xF5C542, $script);
            foreach ($defaults[$plan] as $gid => $group) {
                IPS_SetEventScheduleGroup($eid, $gid, $group[0]);
                foreach ($group[1] as $pid => $pt) {
                    IPS_SetEventScheduleGroupPoint($eid, $gid, $pid, $pt[0], $pt[1], 0, $pt[2]);
                }
            }
            IPS_SetEventActive($eid, true);
        }
    }

    /** Wochenplan-Ereignis unter $parent, false wenn nicht vorhanden. */
    protected function PlanEvent(int $parent, string $plan)
    {
        $ident = ['Normal' => 'PlanNormal', 'Feiertag' => 'PlanFeiertag'][$plan] ?? 'PlanNormal';
        return @IPS_GetObjectIDByIdent($ident, $parent);
    }

    /** Schaltpunkte eines Wochentags: Liste [Sekunde seit Mitternacht, ActionID], sortiert. */
    private function PlanPointsOfDay(array $groups, int $ts): array
    {
        $bit = 1 << ((int) date('N', $ts) - 1);
        $points = [];
        foreach ($groups as $g) {
            if (($g['Days'] & $bit) === 0) {
                continue;
            }
            foreach ($g['Points'] as $p) {
                $points[] = [$p['Start']['Hour'] * 3600 + $p['Start']['Minute'] * 60 + $p['Start']['Second'], (int) $p['ActionID']];
            }
        }
        usort($points, function ($a, $b) {
            return $a[0] <=> $b[0];
        });
        return $points;
    }

    /** Aktive Aktion (1 = Tag) eines Wochenplans zu einem Zeitpunkt. */
    protected function SchedulePhase(int $eid, int $ts): bool
    {
        $groups = IPS_GetEvent($eid)['ScheduleGroups'] ?? [];
        $seconds = (int) date('G', $ts) * 3600 + (int) date('i', $ts) * 60 + (int) date('s', $ts);
        for ($back = 0; $back < 8; $back++) {
            $points = $this->PlanPointsOfDay($groups, $ts - $back * 86400);
            $best = null;
            foreach ($points as $pt) {
                if ($back > 0 || $pt[0] <= $seconds) {
                    $best = $pt;
                }
            }
            if ($best !== null) {
                return $best[1] === 1;
            }
        }
        return true;
    }

    /** Heutiger Beginn der Tag-Phase und Beginn der folgenden Nacht-Phase (Zeitstempel oder null). */
    protected function PlanTimes(int $eid, int $ts): array
    {
        $points = $this->PlanPointsOfDay(IPS_GetEvent($eid)['ScheduleGroups'] ?? [], $ts);
        [$n, $j, $y] = [(int) date('n', $ts), (int) date('j', $ts), (int) date('Y', $ts)];
        $midnight = mktime(0, 0, 0, $n, $j, $y);
        // Uhrzeit über mktime bilden (nicht Mitternacht + Sekunden), sonst an den Tagen der Zeitumstellung 1 h daneben
        $at = function (int $sec) use ($n, $j, $y): int {
            return mktime(intdiv($sec, 3600), intdiv($sec % 3600, 60), $sec % 60, $n, $j, $y);
        };
        $dayStart = null;
        $nightStart = null;
        $phase = $this->SchedulePhase($eid, $midnight - 1);
        if ($phase) {
            $dayStart = $midnight;
        }
        foreach ($points as $pt) {
            if ($pt[1] === 1 && !$phase) {
                $phase = true;
                if ($dayStart === null) {
                    $dayStart = $at($pt[0]);
                }
            } elseif ($pt[1] === 0 && $phase) {
                $phase = false;
                if ($dayStart !== null && $nightStart === null) {
                    $nightStart = $at($pt[0]);
                }
            }
        }
        if ($dayStart !== null && $nightStart === null) {
            $nightStart = mktime(0, 0, 0, $n, $j + 1, $y);
        }
        return [$dayStart, $nightStart];
    }

    /** Uhrzeit "HH:MM" heute als Zeitstempel, null wenn ungültig. */
    protected function TimeToday(string $hhmm, int $ts): ?int
    {
        if (!preg_match('/^(\d{1,2}):(\d{2})$/', trim($hhmm), $m)) {
            return null;
        }
        return mktime((int) $m[1], (int) $m[2], 0, (int) date('n', $ts), (int) date('j', $ts), (int) date('Y', $ts));
    }

    /** @var int Verschachtelungstiefe der Instanzsperre innerhalb eines Aufrufs */
    private $lockDepth = 0;

    /**
     * Führt $fn unter einer Instanzsperre aus, damit Minutentakt, Sensorereignisse und Bedienung
     * nicht gleichzeitig dieselben Daten ändern. Verschachtelte Aufrufe im selben Ablauf sperren nicht erneut.
     */
    protected function Locked(string $name, callable $fn)
    {
        if ($this->lockDepth > 0) {
            return $fn();
        }
        $sem = $name . '_' . $this->InstanceID;
        $got = IPS_SemaphoreEnter($sem, 10000);
        if (!$got) {
            $this->SendDebug('Sperre', $sem . ' nach 10 s nicht frei, fahre trotzdem fort', 0);
        }
        $this->lockDepth++;
        try {
            return $fn();
        } finally {
            $this->lockDepth--;
            if ($got) {
                IPS_SemaphoreLeave($sem);
            }
        }
    }

    /** Attribut nur schreiben, wenn sich der Wert geändert hat. */
    protected function WriteAttrString(string $name, string $value): void
    {
        if ($this->ReadAttributeString($name) !== $value) {
            $this->WriteAttributeString($name, $value);
        }
    }

    protected function WriteAttrInt(string $name, int $value): void
    {
        if ($this->ReadAttributeInteger($name) !== $value) {
            $this->WriteAttributeInteger($name, $value);
        }
    }

    /** Formatiert eine Position für Texte. */
    protected function PosText(int $pos): string
    {
        return $pos . ' %';
    }
}
