# Rollladensteuerung für IP-Symcon (Version 1.50)

Autor: Zerfasm

Neu in 1.2: HomeMatic/HmIP-Aktoren werden direkt per HM_WriteValueFloat angesteuert; Fehlertexte des Aktors erscheinen im Status, im Protokoll und im Debug-Fenster der Instanz.

Neu in 1.2.1: Eigenes Schalterprofil ROL.Switch statt des Systemprofils ~Switch. Fehlt ~Switch im System, wurden bisher nur Position und Steuerung angelegt und die Instanz blieb unvollständig.

Neu in 1.2.2: Behebt die Meldung „InstanceInterface is not available“ beim Anlegen eines Rollladens. Die Zentrale spricht Rollläden erst an, wenn sie fertig erstellt sind.

Neu in 1.2.3: UNREACH sperrt keine Fahrt mehr. Meldet die CCU den Aktor als nicht erreichbar, wird der Befehl trotzdem gesendet und nur eine Warnung ins Protokoll geschrieben. Ob der Rollladen wirklich angekommen ist, prüft weiterhin die Fahrtüberwachung. Wichtig: UNREACH wählen, nicht STICKY_UNREACH (bleibt bis zur Bestätigung in der CCU auf true).

Neu in 1.3: Volle Protokollansicht in der Kachel der Zentrale (Link „Protokoll öffnen“) mit Filtern nach Art, Rollladen und Zeitraum. Zusätzlich Protokoll-Liste im Konfigurationsformular der Zentrale (unten).

Neu in 1.4: Die komplette Übersicht (Hausübersicht, Bedienfeld, Protokoll) gibt es zusätzlich als Webseite. Die Zentrale legt dafür die Variable **„Rollladen-Übersicht“** an. Sie funktioniert im WebFront, in der Kachel-Visualisierung und in der App, auch wenn die HTML-Kachel nicht angezeigt wird.

Neu in 1.4.1: Knopf „Neuen Schlüssel erzeugen“ in der Zentrale; das Formular zeigt die fertige Browser-Adresse mit IP an. Die Adresse muss man nie eintippen: die Variable „Rollladen-Übersicht“ enthält sie bereits.

Neu in 1.5: Web-Übersicht abgesichert für den Zugriff von unterwegs (siehe Abschnitt „Sicherheit der Web-Übersicht“).

Neu in 1.5.1: Die Web-Übersicht füllt die volle Höhe aus (kein weißer Rand unten), die Ereignisliste nutzt den freien Platz.

Neu in 1.5.2: Behebt „Verbindung abgelehnt“ in der Kachel-Visualisierung (Einbettungssperre aus 1.5 entfernt).

Neu in 1.5.3: Geräte im Heimnetz werden nie mehr wegen Fehlversuchen gesperrt; Knopf „Web-Sperren aufheben“ in der Zentrale; die Seite hört bei abgelaufenem Schlüssel auf, nachzufragen, und zeigt „bitte Seite neu laden“.

Neu in 1.5.4: „Letzte Ereignisse“ zeigt nur noch die letzten 5 Einträge (alles Weitere unter „Protokoll öffnen“); Rollladenname einzeilig.

Neu in 1.5.5: „Letzte Ereignisse“ sitzt direkt unter den Schaltern und reicht bis zur Unterkante des Bedienfelds.

Neu in 1.6: Eigene Variable **„Rollladen-Protokoll“** unter der Zentrale. Sie zeigt nur die Protokolltabelle mit allen Filtern und lässt sich getrennt von der Übersicht in der Visualisierung anzeigen.

Neu in 1.7: Design der Übersicht wählbar (Zentrale › Funk, Protokoll, Meldungen): **Hell** (Standard, weißer Hintergrund), **Dunkel** oder **Automatisch** nach Einstellung des Geräts.

Neu in 1.8: Fahrzeit getrennt für hoch und runter, umbenannt in „Fahrzeiten für Anzeige und Überwachung“ (nur Richtwerte, die echte Fahrzeit bleibt im Aktor). Der bisherige Wert wird für beide Richtungen übernommen.

Neu in 1.9: Sommer/Winter wahlweise automatisch nach Sommerzeit (Standard) oder nach eigenem Zeitraum.

Neu in 1.10: Fahrzeiten hoch/runter mit Kommazahl (z. B. 28,5 s). Bisherige Werte werden übernommen.

Neu in 1.11: Darstellung pro Rollladen wählbar (Rollladen › Gerät › „Darstellung in der Übersicht“): Fenster normal, Fenster groß (1,5-fach breit), Fenstertür (hoch, schmal), Schiebetür (Flügel, hoch mit Griff und Schiebepfeil), Festverglasung hoch (neben der Schiebetür) und Haustür (hoch, grau). Kacheln oben bündig, lange Namen werden gekürzt (voller Name beim Darüberfahren).

Neu in 1.12: Rollladenpanzer hellgrau/weiß gestreift statt blaugrau (Übersicht, Bedienfeld und Einzelkachel).

Neu in 1.13: Fahrzeiten hoch/runter werden beim Auswählen des Aktors automatisch aus der CCU gelesen (Geräteparameter REFERENCE_RUNNING_TIME_BOTTOM_TOP / _TOP_BOTTOM, HomeMatic und HomeMatic IP). Die Felder bleiben von Hand änderbar; ein eigener Wert hat immer Vorrang. Knopf „Fahrzeiten erneut aus der CCU lesen“ zum Nachladen. Zugangsdaten kommen aus dem HomeMatic Socket.

Neu in 1.14: Rollläden in der Übersicht alphabetisch sortiert (Standard); umschaltbar auf „wie im Objektbaum“ (Zentrale › Funk, Protokoll, Meldungen).

Neu in 1.15: Das Bedienfeld rechts zeigt die gewählte Form des Rollladens (Fenster, Fenster groß, Fenstertür, Schiebetür, Festverglasung, Haustür).

Neu in 1.16: Fahrzeiten-Lesen für HomeMatic IP verbessert: sucht alle Kanäle des Aktors ab und versteht auch das HmIP-Format Einheit/Wert (*_UNIT / *_VALUE). Wird nichts gefunden, nennt die Meldung die vorhandenen Zeitparameter; alle Werte stehen zusätzlich im Debug-Fenster.

Neu in 1.18: Rollladenpanzer in Mikes gewohnter Optik: weißer Grund mit grauen Lamellen (rgba(130,130,130,0.8), Raster 3 × 5 px).

Neu in 1.45: Sicherheit verbessert. „Nur im Heimnetz erlauben“ und die Sperre nach Fehlversuchen werten Zugriffe über Symcon Connect jetzt immer als Zugriff von außen. Das Zertifikat der CCU lässt sich in der Zentrale unter „Verbindung zur CCU“ per Knopf speichern und wird dann bei jeder verschlüsselten Verbindung des Moduls geprüft. Die Formulare warnen, solange kein Zertifikat gespeichert ist oder Zugangsdaten unverschlüsselt an die CCU gehen.

Neu in 1.46: Sturmschutz und Meldungen. Neue Vorgaben: „Sturm ab Wert“ 2, Wind ab 90 km/h (bestehende Einstellungen bitte prüfen). Eine Ja/Nein-Variable löst immer bei „Ja“ aus. Protokoll und Meldung nennen den Auslöser. Scheitert eine Benachrichtigung, steht das im Protokoll und sie wird bis zu dreimal im Abstand von 1 Minute wiederholt; die Testnachricht zeigt den Fehler an. Nach einem Sturm fahren die Rollläden auch bei Frost wieder hoch.

Neu in 1.47: Kachel der Zentrale aufgeräumt. Lange Schalternamen wie „Weihnachtsbeleuchtung“ überlappen nicht mehr. Die Rollläden nutzen die freie Breite, und Kacheln mit langem Namen werden automatisch breiter. Der Status in der Kachel darf umbrechen und wird nicht mehr nach einer Zeile abgeschnitten.

Neu in 1.50: „Letzte Ereignisse“ in der Zentrale reicht jetzt bis zur Unterkante des Bedienfelds rechts und füllt den Platz mit weiteren Einträgen (mindestens 5). Auf schmalen Bildschirmen bleibt es bei 5 Einträgen.

Neu in 1.49: Knöpfe **„Nach Plan“** (je Rollladen, im Bedienfeld der Zentrale und in der Einzelkachel) und **„Alle nach Plan“** (Zentrale). Sie beenden den Handbetrieb und fahren auf die Position, die nach Wochenplan und Automatik jetzt gilt. Beschattung, Abwesenheit, Frostschutz und offene Fenster werden weiter berücksichtigt. Ein einzelner Rollladen fährt sofort, „Alle nach Plan“ fährt gestaffelt. Geht es nicht (Automatik aus, Bedienung über Symcon gesperrt), ist der Knopf grau und nennt den Grund; welche Rollläden bei „Alle nach Plan“ ausgelassen wurden, steht im Protokoll. Beides gibt es auch über die Variablen „Steuerung“ und „Alle Rollläden“.

Neu in 1.48: Die Rollladen-Kacheln in der Zentrale sehen wieder aus wie in 1.46 (gleiche Breite, einzeiliger Status). Aus 1.47 bleibt nur die behobene Überlappung bei den Schaltern.

Neu in 1.44: Abruf der Schulferien repariert. Das Modul hat Symcon bisher eine nicht dokumentierte Option übergeben, der Abruf konnte deshalb still fehlschlagen. Klappt der Abruf über Symcon nicht, versucht das Modul einen zweiten Weg. Fehler stehen jetzt unter „Feiertage und Ferien“ und im Protokoll, bereits geladene Ferien bleiben dabei erhalten. „Ferien neu laden“ zeigt das Ergebnis sofort an. Nach dem Update und beim Wechsel des Bundeslands werden die Ferien gleich neu geladen.

Neu in 1.43: Die Ereignisliste in der Kachel des einzelnen Rollladens zeigt die Uhrzeit jetzt auch mit Sekunden, wie alle anderen Protokollansichten.

Neu in 1.42: Das Protokoll zeigt, wann ein Fenster geöffnet, gekippt oder geschlossen wurde (Auslöser „Fensterkontakt“), mit eigenem Filter „Fenster“. Gilt für jeden Rollladen, bei dem ein Fensterkontakt gewählt ist.

Neu in 1.41: Wartezeit für „nicht erreichbar“ selbst einstellbar (Zentrale › Sensor-Wächter, Standard 60 min). Gilt für Wind-, Temperatur- und Helligkeitssensor und für die Fensterkontakte.

Neu in 1.40: Sensor-Wächter und Fensterkontakt reagieren nicht mehr auf kurzes Umspringen von UNREACH. „Nicht erreichbar“ zählt erst, wenn es 10 Minuten durchgehend ansteht und seitdem kein neuer Wert vom Sensor kam. Kommen trotz UNREACH weiter Werte, gilt der Sensor als in Ordnung.

Neu in 1.39: Frostschutz-Ausnahme nach Abwesenheit. Hat das Modul einen Rollladen wegen Abwesenheit, „Alarmanlage scharf“ oder Einbruchalarm ganz geschlossen, fährt er nach der Rückkehr auch bei Frost wieder normal hoch. Ein Rollladen, der aus einem anderen Grund (Nacht vor dem Frost, Wandtaster) ganz unten steht, bleibt bei Frost weiter unten.

Neu in 1.38 (Sicherheit):
- **Aussperrschutz ohne Lücke:** Jede Automatik- und Zentralfahrt prüft direkt vor dem Senden noch einmal das Fenster. Geht eine Tür während der Wartezeit beim gestaffelten Fahren oder bei „Alle ab“ auf, fährt der Rollladen nicht zu. Geht sie während einer Abwärtsfahrt auf, fährt er sofort zurück (bei „Lüften“ auf die Lüftungsposition, bei „Ganz öffnen“ auf 100 %).
- **Ausfall des Fensterkontakts:** Pro Rollladen unter „Fenster und Tür“ optional die Erreichbarkeit (UNREACH aus Kanal 0) und „Batterie schwach“ (LOW_BAT bzw. LOWBAT) wählen. Ist der Kontakt nicht erreichbar oder seine Variable gelöscht, fährt der Rollladen vorsichtshalber nicht zu (abschaltbar: „Bei Ausfall des Kontakts nicht zufahren“). Ausfall, Wiederkehr und schwache Batterie stehen im Protokoll und kommen als Benachrichtigung.
- **Feueralarm hebt die Tastersperre auf:** Ist „Bedienung am Rollladen sperren“ an, wird sie bei Feueralarm aufgehoben, damit der Wandtaster wieder geht. Nach dem Alarm wird sie wieder eingeschaltet, außer du hast sie in der Zwischenzeit selbst umgeschaltet.
- **Sensor-Wächter (Zentrale, Schalter „Sensor-Wächter“, Standard an):** prüft Wind, Außentemperatur und Helligkeit. Ausgefallen, wenn so lange kein neuer Wert kommt (Standard 60 min, nach einem Neustart wird erst so lange gewartet), die Variable fehlt oder die optionale Erreichbarkeit „nicht erreichbar“ meldet. Folgen: Temperatur fehlt → kein Hitzeschutz, Frostschutz von November bis März vorsichtshalber an. Helligkeit fehlt → Tag/Nacht ersatzweise nach Sonnenhöhe, keine Beschattung nach Helligkeit. Wind fehlt → nur Meldung. Ausfall und Wiederkehr im Protokoll, als Benachrichtigung und als Warnung in der Übersicht.
- **Meldung bei endgültigem Fehler:** Erreicht eine Automatikfahrt ihr Ziel auch nach 3 Versuchen nicht, kommt eine Benachrichtigung.
- **Benachrichtigung über Push, Telegram oder beides** (Zentrale › Funk, Protokoll und Meldungen › „Benachrichtigung über“). Für Telegram Bot-Token (von @BotFather) und Chat-ID eintragen, mehrere Chat-IDs mit Komma. Knopf „Testnachricht senden“. Neue Auswahl „Sensorausfall“ bei den Meldungsarten.

Neu in 1.37 (Prüfung und Verbesserungen):
- **Fehlgeschlagene Automatikfahrten** (Befehl abgelehnt oder Position nicht erreicht) werden nach 1 Minute wiederholt, höchstens 3 Mal pro Ziel. Handbedienung wird nicht wiederholt.
- **Keine falsche Tastererkennung mehr bei zu kurz eingestellter Fahrzeit:** Meldet der Aktor noch Fahrt, verlängert sich die Überwachung (bis 60 s). Späte Rückmeldungen einer eigenen Fahrt gelten nicht als „Hand am Taster“, auch die Software-Tastersperre fährt eigene Fahrten nicht mehr zurück. Ausgewertet werden nur echte Wertänderungen.
- **Frostschutz neu:** Schalter „Frostschutz“ in der Zentrale (Variable und Übersicht, Startwert aus der bisherigen Einstellung). Bei Frost fährt der Rollladen beim Schließen nur bis zur Frost-Position (Standard 5 %), damit er nicht festfriert. Steht er schon unten, fährt die Automatik ihn nicht hoch. Alle anderen Fahrten laufen normal. Abwesenheit, Alarm scharf und Einbruchalarm schließen trotzdem ganz. Pro Rollladen abschaltbar (Schutz › Frostschutz, Frost-Position).
- **Abwesenheit und Alarmanlage scharf vor Handbetrieb:** Beim Gehen bzw. Scharfschalten wird eine Handbedienung von davor aufgehoben und der Rollladen schließt. Wer während der Abwesenheit von Hand fährt, behält seinen Handbetrieb.
- **Alarm getrennt:** Feueralarm / Rauchmelder (neue Variable in der Zentrale) fährt alle Rollläden hoch, auch bei „Bedienung über Symcon sperren“. Einbruchalarm: Auswahl „nichts tun“ (Standard), „alle schließen“ oder „alle hoch“. Der Schalter heißt jetzt „Bei Alarm Rollläden fahren“ und schaltet beides ab. Pro Rollladen: „Bei Feuer- und Einbruchalarm mitfahren“.
- Wochenend-Versatz verschiebt nur noch das Öffnen, nicht mehr das Schließen; „Nächste Fahrten“ zeigt die richtige Schließzeit.
- „Verzögerung bei Sensorwechsel“ gilt nur noch, wenn der Sensor umschaltet, nicht bei „nur nach Wochenplan“ oder beim Planwechsel.
- Gestaffeltes Fahren automatisch nach der Reihenfolge der Rollläden (Reihenfolge 1 = automatisch, ab 2 = eigene Reihenfolge).
- Sperre gegen gleichzeitige Abläufe (Minutentakt, Sensoren, Bedienung) und für das Protokoll.
- Planzeiten an den Tagen der Zeitumstellung richtig.
- Protokoll pro Rollladen über die ID (Umbenennen behält den Verlauf), Ferienabruf bei Fehler nach 1 Stunde erneut, Anführungszeichen in Namen sicher, Beschattungs-Verzögerung beginnt nach Handbetrieb neu, weniger unnötige Schreibvorgänge, ungenutzte Einstellung „Aussperrposition“ entfernt.

Neu in 1.36: Weihnachtsbeleuchtung. In der Zentrale gibt es den Schalter „Weihnachtsbeleuchtung“ und die Betriebsart „Manuell“ (Schalter selbst schalten) oder „Automatisch“ (Zeitraum von/bis, z. B. 01.12. bis 06.01.; Schalter geht am Anfang an und am Ende aus, dazwischen jederzeit von Hand umschaltbar). Beim Rollladen „Weihnachtsbeleuchtung beachten“ anhaken und „Schließen erst um“ eintragen (00:00–05:59 zählt als nach Mitternacht). Solange der Schalter an ist, bleibt der Rollladen abends bis zu dieser Uhrzeit offen (Tag-Position). Abwesenheit und „Alarmanlage scharf“ haben Vorrang; nach der Rückkehr vor der Uhrzeit fährt er wieder hoch. „Nächste Fahrten“ zeigt die Uhrzeit mit Grund „Weihnachtsbeleuchtung“, die Übersicht einen 🎄-Hinweis.

Neu in 1.35: Bedienfeld rechts zeigt „Nächste Fahrten“ (nächstes Schließen und Öffnen mit Tag, Uhrzeit, Grund und Zielposition), berechnet nach denselben Regeln wie die Automatik (Wochenplan, Sonne ± Versatz, Wochenende, Feiertage/Ferien). Bei Helligkeit/Sonnenhöhe steht „frühestens“ bzw. „spätestens“ dabei. Bei ausgeschalteter Automatik wird der Block nicht angezeigt.

Neu in 1.34: Homeoffice komplett entfernt (Wochenplan Homeoffice, Schalter „Homeoffice heute“, feste Homeoffice-Tage, „Homeoffice-Plan nutzen“). Beim Update werden die alten Homeoffice-Pläne und -Variablen gelöscht. Es gibt nur noch die Pläne Normal und Feiertag (Ferien = Feiertag).

Neu in 1.33: Fensterausrichtung in Kompass-Reihenfolge (Manuell, Nord, Nord-Ost, Ost, Süd-Ost, Süd, Süd-West, West, Nord-West), übrige Listen alphabetisch.

Neu in 1.32: Alle Auswahlfelder in den Formularen alphabetisch sortiert („Manuell“ bei der Fensterausrichtung bleibt oben). Gespeicherte Einstellungen bleiben unverändert.

Neu in 1.31: Fensterausrichtung trägt Sonnenhöhe min UND max je Richtung ein (Nord 0–10°, Nord-Ost/Nord-West 5–35°, Ost/West 5–60°, Süd-Ost/Süd-West 10–65°, Süd 15–65°; max = höchster Sonnenstand in diesem Azimutbereich bei ca. 50° Nord). Werte bleiben änderbar. 1.29 und 1.30 verworfen.

Neu in 1.28: Fensterausrichtung setzt auch die Sonnenhöhe: min 5° (Nord, Nord-Ost, Ost, West, Nord-West), 10° (Süd-Ost, Süd-West), 15° (Süd), max 90°. Werte bleiben änderbar.

Neu in 1.27: Fensterausrichtung je Rollladen (Manuell, Nord … Nord-West) füllt Azimut von/bis mit ±45° (z. B. Süd 135–225), Werte bleiben änderbar. Temperatur-Hysterese in der Zentrale (Standard 1 °C): Hitzeschutz endet erst unter Grenze − Hysterese, Frostschutz erst über Grenze + Hysterese.

Neu in 1.26:
- Fenster offen / gekippt, pro Rollladen wählbar: „Nicht schließen“ (Position halten, keine Fahrt nach unten), „Auf Lüftungsposition fahren“ (nur wenn weiter zu), „Ganz öffnen“, „Nichts tun“. Bisherige Einstellungen bleiben gültig (Aussperrschutz → Nicht schließen, Lüftungsposition → Lüften).
- Nach dem Schließen des Fensters: „Zurück auf die jetzt gültige Position“ (ohne Automatik-Ziel auf die Stellung vor dem Öffnen) oder „Bleiben bis zum nächsten Wechsel“.
- Neue Schalter je Rollladen: „Bedienung am Rollladen sperren“ (HomeMatic klassisch über INHIBIT im Aktor, HmIP in Software: nach einer Tasterbedienung fährt der Rollladen sofort zurück) und „Bedienung über Symcon sperren“ (keine Fahrt durch Automatik, Visualisierung, Zentralbefehle; Stopp bleibt möglich).
- Feld „Aussperrschutz-Position“ entfällt.

Neu in 1.25: HmIP-Fahrzeiten werden richtig in Sekunden umgerechnet. Die Einheit (z. B. 10 ms) wird aus der Auswahlliste der CCU gelesen (getParamsetDescription), z. B. 2391 × 10 ms = 23,91 s.

Neu in 1.24: Fenster im Bedienfeld hat dasselbe Seitenverhältnis wie die Kachel in der Übersicht, nur größer (für alle Formen).

Neu in 1.23: Nach Stopp, Fahrtende und wenn der Aktor „steht“ meldet (ACTIVITY_STATE), liest das Modul die Ist-Position direkt per XML-RPC aus der CCU (HmIP: LEVEL im Kanal 3, sonst eigener Kanal), weil Symcon bei HmIP im Kanal 4 nur das Ziel hält. Benötigt die CCU-Adresse im HomeMatic Socket (wie das Lesen der Fahrzeiten).

Neu in 1.22: Stopp während der Fahrt zeigt die Stelle, an der der Rollladen steht (HmIP und HomeMatic). Ein LEVEL-Update mit dem alten Wert (Ziel aus „Status emulieren“ bzw. HmIP-Kanal 4) zählt nach dem Stopp nicht mehr als Ist-Stellung; 3 s nach dem Stopp wird die Ist-Position bei der CCU abgefragt (HM_RequestStatus). Bei HmIP wird ohne eingetragene Rückmeldung automatisch LEVEL aus dem Kanal davor (Kanal 3) genommen, falls diese Instanz in Symcon angelegt ist.

Neu in 1.21: Darstellung wieder wie am Anfang (blaugrauer Panzer, Himmel hinter dem Fenster, Prozent unter dem Fenster), auf Mikes Wunsch. Die synchrone Bewegung aus 1.20 bleibt.

Neu in 1.20: Bewegung neu gebaut. Übersicht, Bedienfeld und Rollladen-Kachel rechnen die Fahrt aus einer gemeinsamen Quelle (Start, Ziel, Startzeit, Dauer im Rollladen-Modul) und zeigen deshalb immer dieselbe Stelle. Tippen reagiert sofort, die Anzeige springt nicht mehr auf die alte Position zurück, solange die CCU noch nicht gemeldet hat. Stopp hält die Anzeige an der aktuellen Stelle an, Fahrten per Wandtaster werden über den Fahrstatus (HmIP) mit angezeigt. Die Seite fragt während einer Fahrt jede Sekunde, sonst alle 3 s, und lädt das Protokoll nur noch bei Änderungen. Fensterrahmen wie im alten Bild: 3 px #333, eckig, ohne Himmel; Panzer nach Mikes Code; Prozentzahl fett in #545454 mittig im Fenster.

Neu in 1.19: Übersicht und Bedienfeld laufen synchron; die regelmäßige Aktualisierung setzt laufende Animationen nicht mehr zurück, der Schieberegler zeigt das Fahrziel.

Neu in 1.1: Öffnen und Schließen pro Rollladen nach Zentrale, Wochenplan, Sonnenaufgang/-untergang mit Versatz oder Kombination; Sommer/Winter-Umschaltung; optionale eigene Wochenpläne pro Rollladen.

Eigene Bibliothek für HomeMatic- und HomeMatic-IP-Rollläden (keine Lamellen).
Positionen: **100 % = offen, 0 % = geschlossen** (wie in der HomeMatic-App).

Die Bibliothek enthält zwei Module:

| Modul | Anzahl | Aufgabe |
| --- | --- | --- |
| Rollladen-Zentrale (`ROLZ_`) | 1 pro Haus | Wochenpläne, Feiertage/Ferien, Tag/Nacht, Sonnenstand, Sturm, Alarm, Anwesenheit, Protokoll, Push, Hausübersicht als Kachel |
| Rollladen (`ROL_`) | 1 pro Rollladen | Prioritätenlogik, Ansteuerung des Aktors, Handbetrieb mit Sperrzeit, Fehlerüberwachung, Bedienfeld als Kachel |

Voraussetzung: IP-Symcon ab 7.1 (Kachel-Visualisierung mit HTML-SDK), getestet für Version 9.

---

## 1. Installation

### Weg A: Ordner kopieren (ohne Git)

1. ZIP entpacken. Es entsteht der Ordner `Rollladensteuerung` mit `library.json`.
2. Den Ordner in das Modulverzeichnis von Symcon kopieren:
   - Windows: `C:\ProgramData\Symcon\modules\`
   - Linux/Raspberry Pi: `/var/lib/symcon/modules/`
   - SymBox: Netzwerkfreigabe `\\<SymBox-IP>\symcon\modules\` (bzw. per SFTP nach `/var/lib/symcon/modules/`)
   - macOS: `/Library/Application Support/Symcon/modules/`
3. Den Symcon-Dienst neu starten. Danach steht die Bibliothek unter **Kern-Instanzen › Modules** bzw. in der Modulverwaltung.

### Weg B: eigenes Git-Repository (empfohlen für Updates)

1. Den Inhalt des Ordners in ein eigenes (privates) Git-Repository hochladen.
2. In der Konsole **Kern-Instanzen › Module Control** öffnen, auf „Hinzufügen“ klicken und die Repository-URL eintragen.
3. Updates kommen dann per Klick in der Modulverwaltung.

---

## 2. Einrichtung

### 2.1 Zentrale anlegen

1. **Objektbaum › Instanz hinzufügen › „Rollladen-Zentrale“**.
2. Im Konfigurationsformular einstellen:
   - **Tag und Nacht:** Modus (empfohlen: „Wochenplan und Helligkeit“), Helligkeitsvariable, Lux-Schwellen.
   - **Sonne:** leer lassen, dann wird der Sonnenstand aus dem Location-Modul berechnet. Alternativ eigene Azimut-/Höhenvariablen.
   - **Beschattung, Hitze, Frost:** Lux-Schwellen, Verzögerungen, Außentemperatur, Hitzeschwelle, Frostschwelle.
   - **Anwesenheit und Alarmanlage:** frei wählbare Variablen (Bool oder Zahl, Wert > 0 = aktiv, invertierbar).
   - **Sturm:** DWD-Warnvariable mit Schwelle (Vorgabe: ab Stufe 2) und optional Windmesser in km/h (Vorgabe: ab 90).
   - **Feiertage, Ferien:** Bundesland (Standard Rheinland-Pfalz), zusätzliche freie Tage, Schulferien online, eigene Ferienliste.
   - **Funk, Protokoll, Meldungen:** Staffelung in Sekunden, Duty-Cycle-Variable der CCU, Protokollgröße, Benachrichtigung über Push, Telegram oder beides (mit Testknopf).
3. Unter der Zentrale entstehen zwei **Wochenpläne** (Normal, Feiertag). Doppelklick öffnet den Wochenplan-Editor.
   - Phase **Tag** = Zeitfenster, in dem hochgefahren werden darf.
   - Phase **Nacht** = Rollläden schließen (spätestens).
   - Vorgaben: Normal Mo–Fr 06:30–21:30, Sa–So 08:00–22:00; Feiertag täglich 08:00–22:00.

### 2.2 Rollläden anlegen (je Rollladen eine Instanz)

1. **Instanz hinzufügen › „Rollladen“**, sinnvoll benennen (z. B. „Wohnzimmer“). Der Name erscheint in Kachel und Protokoll.
2. **Zentrale** auswählen.
3. **Gerät:**

| Gerät | Positionsvariable (fahren) | Rückmeldung | Fahrstatus | Stopp |
| --- | --- | --- | --- | --- |
| HomeMatic, z. B. HM-LC-Bl1PBU-FM | Kanal 1 › LEVEL | leer lassen | Kanal 1 › DIRECTION | leer lassen (STOP der Instanz) |
| HomeMatic IP, z. B. HmIP-BROLL / HmIP-FROLL | Kanal 4 › LEVEL | Kanal 3 › LEVEL | Kanal 3 › ACTIVITY_STATE | leer lassen (STOP der Instanz) |

   - **Erreichbarkeit:** optional `UNREACH` aus Kanal 0 (Wartungskanal) für die Fehlerüberwachung.
   - **Fahrzeiten für Anzeige und Überwachung (hoch / runter):** werden beim Auswählen des Aktors aus der CCU gelesen und können danach von Hand angepasst werden. Das sind nur Richtwerte für Animation, Fehlererkennung und Tastererkennung. Die echte Fahrzeit bleibt im Aktor eingestellt und wird vom Modul nicht verändert.
   - Andere Aktoren: Gerätetyp „Benutzerdefiniert“ und Rohwert bei offen/zu eintragen (z. B. 100 / 0).
4. **Positionen:** Tag, Nacht, Beschattung, Hitzeschutz, Lüftung, Sturm, Abwesenheit (jeweils 100 % = offen).
5. **Fenster und Tür:** Kontakt (HmIP-SWDO, Wert > 0 = offen) oder Drehgriff (HmIP-SRH / HM-Sec-RHS: 0 = zu, 1 = gekippt, 2 = offen). Bei offen: Aussperrschutz oder Lüftung, bei gekippt: Lüftung oder nichts.
6. **Fahrzeiten: Öffnen und Schließen** (pro Rollladen frei wählbar):

| Modus | Öffnen | Schließen |
| --- | --- | --- |
| wie Zentrale | Wochenplan + Helligkeit/Sonnenhöhe der Zentrale | Wochenplan + Helligkeit/Sonnenhöhe der Zentrale |
| nur Wochenplan | zur Tag-Zeit im Plan | zur Nacht-Zeit im Plan |
| Sonne ± Versatz | Sonnenaufgang + Versatz (Minuten, auch negativ) | Sonnenuntergang + Versatz |
| Sonne + Wochenplan | Sonnenaufgang, aber frühestens laut Plan und spätestens um „spätestens um“ | Sonnenuntergang, aber spätestens laut Plan und frühestens um „frühestens um“ |

   - **Sommer und Winter unterscheiden:** Haken setzen und bei „Sommer ist“ wählen: **Sommerzeit (automatisch)**, das Modul berechnet die Zeitumstellung selbst (letzter Sonntag im März bis letzter Sonntag im Oktober), oder **eigener Zeitraum** (z. B. 01.04. bis 30.09.). Dann eigene Winter-Modi wählen. Beispiel: Sommer „Sonne ± Versatz“, Winter „nur Wochenplan“.
   - **Eigene Wochenpläne:** Haken setzen, dann entstehen unter diesem Rollladen eigene Pläne Normal und Feiertag (z. B. für Schlafzimmer). Ohne Haken gelten die Pläne der Zentrale.
   - **Später öffnen am Wochenende/Feiertag:** Zeitversatz in Minuten für kleine Abweichungen.
   - Die Variable **„Fahrzeiten heute“** zeigt, wann der Rollladen heute öffnet und schließt.
7. **Beschattung:** Azimut-Bereich der Fassade (Ost ≈ 90°, Süd ≈ 180°, West ≈ 270°) und Sonnenhöhe min/max.
8. **Schutz, Handbetrieb, Meldungen:** Sperrzeit nach Handbedienung, Tastererkennung, Sturmschutz, Sommerlüften, Reihenfolge beim gestaffelten Fahren, Push.

Unten im Formular gibt es Testknöpfe: Auf, Stopp, Ab, Lüften, Nach Plan, Jetzt auswerten, Handbetrieb aufheben.

### 2.3 Visualisierung

So bindest du die Kacheln ein (IP-Symcon 9):

1. Im Objektbaum unter **Visualisierungen** die **Kachel-Visualisierung** öffnen (oder über „Objekt hinzufügen › Visualisierung › Kachel Visualisierung“ eine anlegen).
2. Die Kachel-Visualisierung im Browser oder in der App öffnen, oben auf den **Stift** (Bearbeiten) tippen.
3. **Kachel hinzufügen › Objekt** wählen und die Instanz **Rollladen-Zentrale** auswählen. Kachelgröße möglichst breit (z. B. 4 × 3), damit Hausübersicht und Bedienfeld nebeneinander passen.
4. Optional jeden Rollladen genauso als eigene Kachel hinzufügen.
5. Bearbeiten beenden.

**Einfachster Weg (ab 1.4):** Unter der Instanz Rollladen-Zentrale gibt es die Variable **„Rollladen-Übersicht“**. Diese Variable (oder einen Link darauf) in die Kategorie legen, die deine Visualisierung anzeigt. Beim Antippen öffnet sich die komplette Übersicht. Die Adresse zum direkten Öffnen im Browser steht im Formular der Zentrale unter „Funk, Protokoll, Meldungen“. Sie enthält einen geheimen Schlüssel, ohne den die Seite nicht aufgeht.

- Die **Zentrale-Kachel** zeigt die Hausübersicht mit animierten Fenstern, das Bedienfeld des ausgewählten Rollladens, Zentraltasten, Schalter und die letzten Ereignisse. Über **„Protokoll öffnen“** wechselt sie in die volle Protokollansicht.
- Jeden Rollladen kann man zusätzlich einzeln als Kachel einbinden: großes Fenster, Position 0–100 %, Schieberegler, Auf/Stopp/Ab/Lüften/Nach Plan, Schalter und letzte Ereignisse.
- Alle Schalter sind zusätzlich normale Variablen und funktionieren auch im WebFront, in der App, in IPSView und in Ablaufplänen.

---

## 3. So entscheidet ein Rollladen

Die erste zutreffende Regel von oben gewinnt. Gefahren wird nur, wenn sich das Ziel ändert.

1. **Feueralarm** → 100 %, **Einbruchalarm** → je nach Einstellung nichts / 0 % / 100 % (Schalter „Bei Alarm Rollläden fahren“ an, Rollladen fährt mit), auch bei inaktiver Automatik
2. **Automatik aus** (Rollladen oder zentral) → keine automatische Fahrt
3. **Sturm** → Sturmposition
4. **Abwesenheit / Alarm scharf beginnt** → hebt eine Handbedienung von davor auf
5. **Handbetrieb mit Sperrzeit** → bleibt stehen
6. **Abwesenheit** (nur Rollläden mit Schalter „Bei Abwesenheit schließen“) → Abwesenheitsposition
7. **Alarmanlage scharf** (nur Rollläden mit Schalter „Bei Alarm scharf schließen“) → 0 %
8. **Nacht** → Nachtposition (mit Sommerlüften: Lüftungsposition, Weihnachtsbeleuchtung: offen bis zur Uhrzeit)
9. **Hitzeschutz / Beschattung** → Hitze- bzw. Beschattungsposition
10. **Tag** → Tagposition

Zum Schluss **Frostschutz** (Schalter an, Außentemperatur ≤ Frostgrenze): Schließen nur bis zur Frost-Position (außer Abwesenheit, Alarm scharf, Einbruchalarm), unten stehende Rollläden fahren nicht hoch (außer Feueralarm, Sturm oder wenn das Modul sie wegen Abwesenheit, Alarm oder Sturm selbst geschlossen hat).

Danach zwei Begrenzungen, die nur nach oben korrigieren:

- **Lüften** (gekipptes Fenster): nicht tiefer als Lüftungsposition, außer bei Sturm, Abwesenheit oder scharfer Alarmanlage.
- **Aussperrschutz** (Tür/Fenster offen): Rollladen fährt nicht weiter nach unten (bleibt stehen), immer, auch bei Sturm und „Alle ab“.

**Welcher Wochenplan gilt:** Feiertag oder Ferien → Plan Feiertag; sonst Plan Normal. Hat ein Rollladen eigene Wochenpläne, nimmt er seinen eigenen Plan dieses Typs.

**Tag oder Nacht** ergibt sich aus den Fahrzeiten des Rollladens (Abschnitt 2.2, Punkt 6). Vormittags zählt die Öffnen-Regel, nachmittags die Schließen-Regel.

---

## 4. Befehle für Skripte

```php
ROL_MoveTo($id, 40);      // auf 40 % offen (startet Sperrzeit)
ROL_Up($id); ROL_Down($id); ROL_Stop($id); ROL_Ventilate($id);
ROL_ClearManual($id);     // Sperrzeit aufheben
ROL_DriveToPlan($id);     // Handbetrieb beenden und auf die jetzt gültige Position fahren ('' = ok, sonst Grund)
ROL_Evaluate($id);        // sofort neu auswerten

ROLZ_AllUp($id); ROLZ_AllDown($id); ROLZ_AllStop($id); ROLZ_AllVentilate($id);
ROLZ_AllToPlan($id);      // alle auf die jetzt gültige Position
ROLZ_FetchVacations($id); // Ferien neu laden
$log = json_decode(ROLZ_GetLog($id), true); // Protokoll, neueste zuerst
```

---

## 5. Protokoll

Jede Fahrt und jedes wichtige Ereignis wird mit Zeit, Rollladen, Aktion, Grund, Auslöser und Ergebnis gespeichert (Standard: letzte 500 Einträge). Arten: Fahrten, Fenster, Sicherheit, Fehler, Planwechsel. Optional zusätzlich als Textdatei `rollladen-JJJJ-MM.log` im Log-Ordner von Symcon.

Hier findest du es:

- **Kachel der Zentrale:** Link „Protokoll öffnen“, Tabelle mit Zeit, Rollladen, Aktion, Grund, Auslöser, Ergebnis und Filtern nach Art, Rollladen und Zeitraum.
- **Konsole:** Instanz der Rollladen-Zentrale öffnen, ganz unten steht die Liste „Protokoll“ (neueste 200, Fehler rot markiert).
- **Textdatei:** in der Zentrale unter „Funk, Protokoll, Meldungen“ einschalten; Ablage unter Windows in `C:\ProgramData\Symcon\logs\`.
- **Skript:** `ROLZ_GetLog(<ID der Zentrale>)` liefert alles als JSON.

---

## 5a. Sicherheit der Web-Übersicht

- **Von unterwegs nur über Symcon Connect** (HTTPS, verschlüsselt). Die Variable „Rollladen-Übersicht“ funktioniert dort automatisch. **Port 3777 nicht im Router freigeben.**
- **Langer Zufallsschlüssel** (256 Bit). Er steckt nur in der Variable; die Seite entfernt ihn nach dem Laden aus der Adresse. Daten und Befehle laufen danach per POST, der Schlüssel steht also nicht in Server- oder Proxy-Protokollen.
- **Schutz vor fremden Webseiten:** Befehle nur per POST mit JSON und Prüfung der Herkunft (CSRF-Schutz).
- **Sperre bei Fehlversuchen:** nach 5 falschen Versuchen wird eine Adresse von außerhalb des Heimnetzes für 15 Minuten gesperrt (Geräte im Heimnetz nie. Wer über Symcon Connect zugreift, gilt immer als außerhalb, auch zu Hause; Aufheben per Knopf „Web-Sperren aufheben“), mit Eintrag im Protokoll (Art „Sicherheit“) und Push-Meldung (falls „Fehler“ als Push aktiv ist).
- **Optional Benutzer und Passwort** zusätzlich zum Schlüssel (Zentrale › Funk, Protokoll, Meldungen).
- **Optional „Nur im Heimnetz erlauben“**: sperrt alle Zugriffe von außen und alle weitergeleiteten Zugriffe, also auch Symcon Connect. Zu Hause funktioniert die Übersicht dann nur über die Heimnetz-Adresse von Symcon.
- **Neuen Schlüssel erzeugen**, wenn die Adresse einmal in falsche Hände geraten sein könnte. Die Variable wird automatisch umgestellt.
- **Verbindung zur CCU:** Im HomeMatic Socket SSL einschalten, dann in der Zentrale unter „Verbindung zur CCU“ auf „Zertifikat der CCU speichern“ klicken (im Heimnetz). Das Modul vergleicht das Zertifikat ab dann bei jeder eigenen HTTPS-Verbindung. Passt es nicht, wird die Verbindung abgelehnt, es werden keine Zugangsdaten gesendet, und es gibt einen Eintrag im Protokoll. Nach einem Tausch der CCU oder ihres Zertifikats einmal neu speichern. Die Prüfung gilt für die Abfragen des Moduls (Fahrzeiten, Ist-Position), nicht für den HomeMatic Socket von Symcon selbst.

## 6. Hinweise

- **Funk-Last:** Automatik- und Zentralfahrten werden nach der eingestellten Reihenfolge gestaffelt. Ist die Duty-Cycle-Variable über dem Grenzwert, werden Komfortfahrten zurückgestellt; Alarm, Sturm und Aussperrschutz fahren immer sofort.
- **Ferien online:** Die Schulferien kommen von openholidaysapi.org (täglich, ohne Anmeldung). Ohne Internet greifen die eigene Ferienliste und der Schalter „Ferien (manuell)“.
- **Handbedienung am Taster** wird erkannt, wenn sich die Position ändert, ohne dass das Modul gerade gefahren ist. Danach gilt die Sperrzeit.
- **Fehlerüberwachung:** Nach Ablauf der Fahrzeit (je Richtung) + 10 s wird geprüft, ob die Position erreicht wurde (Toleranz 4 %). Fehler erscheinen im Status, im Protokoll und als Push.
