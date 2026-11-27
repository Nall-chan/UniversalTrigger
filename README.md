[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FUniversalTrigger%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-universaltrigger-alles-was-ein-normales-ereignis-nicht-kann/47104)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FUniversalTrigger%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#7-lizenz)
[![Check Style](https://github.com/Nall-chan/UniversalTrigger/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/UniversalTrigger/actions)
[![Run Tests](https://github.com/Nall-chan/UniversalTrigger/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/UniversalTrigger/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#3-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#3-spenden)

# Symcon-Modul: UniversalTrigger <!-- omit in toc -->

## Inhaltsverzeichnis <!-- omit in toc -->

- [1. Funktionsumfang](#1-funktionsumfang)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Enthaltende Module](#4-enthaltende-module)
  - [Universeller Trigger (single)](#universeller-trigger-single)
  - [Universeller Trigger (group)](#universeller-trigger-group)
  - [Status der Instanzen](#status-der-instanzen)
  - [Auswählbare Nachrichten](#auswählbare-nachrichten)
- [5. Variablen im Ziel-Skript](#5-variablen-im-ziel-skript)
  - [Ablaufpläne als Ziel](#ablaufpläne-als-ziel)
- [6. Anhang](#6-anhang)
  - [1. GUID der Module](#1-guid-der-module)
  - [2. Changelog](#2-changelog)
  - [3. Spenden](#3-spenden)
- [7. Lizenz](#7-lizenz)

## 1. Funktionsumfang

Startet ein Skript oder einen Ablaufplan bei Änderungen in Symcon, auf die normale Ereignisse nicht reagieren können.  
Grundlage sind die internen Nachrichten von Symcon (MessageSink), die sonst nur PHP-Modulen zur Verfügung stehen.

So kann ein Skript zum Beispiel gestartet werden, wenn:

- ein Objekt verschoben, umbenannt, ausgeblendet oder gelöscht wurde,
- einem Objekt ein untergeordnetes Objekt hinzugefügt oder entfernt wurde,
- sich der Status oder die Einstellungen einer Instanz geändert haben,
- eine Instanz mit einer übergeordneten Instanz verbunden oder von ihr getrennt wurde,
- ein Ereignis aktiviert oder deaktiviert, seine Bedingungen oder ein Wochenplan geändert wurden,
- ein Ablaufplan beendet oder abgebrochen wurde,
- ein Medienobjekt aktualisiert wurde oder sich das Ziel eines Links geändert hat.

Eine vollständige Liste steht unter [Auswählbare Nachrichten](#auswählbare-nachrichten).

## 2. Voraussetzungen

- Symcon ab Version 8.1

## 3. Software-Installation

Über den Module Store die Library „Universal Ereignis“ hinzufügen.

![Module-Store](imgs/install.png)

## 4. Enthaltende Module

Beide Module sind Geräte-Instanzen. Unter „Instanz hinzufügen“ findet man sie am einfachsten über den Schnellfilter „Trigger“.

![Instanz hinzufügen](imgs/create.png)

> [!WARNING]
> Ändert das Ziel-Skript das überwachte Objekt selbst (z. B. schreibt es in die überwachte Variable bei „Variable: Aktualisiert“), startet es sich immer wieder neu. Nachrichten, die das Ziel-Skript selbst sendet, leitet das Modul nicht weiter.

Es wird nicht geprüft, ob eine Kombination aus Objekt und Nachricht sinnvoll ist. Wird zum Beispiel bei einer Kategorie „Skript: Fehlerstatus geändert“ gewählt, wird das Ziel-Skript nie gestartet.

### Universeller Trigger (single)

Überwacht **ein** Objekt auf **eine** Nachricht.

![Konfiguration Universeller Trigger (single)](imgs/config_single.png)

| Eigenschaft |   Name    |   Typ   | Standardwert | Beschreibung                                                                                         |
| :---------- | :-------: | :-----: | :----------: | :--------------------------------------------------------------------------------------------------- |
| Skript      | ScriptID  | integer |      1       | Ziel-Skript oder Ablaufplan, der gestartet wird. `1` = keine Auswahl                                 |
| Objekt      | ObjectId  | integer |      1       | Überwachtes Objekt. `0` = Root-Objekt (gültige Auswahl), `1` = keine Auswahl                         |
| Nachricht   | MessageId | integer |    10403     | Wert der Nachricht, auf die reagiert wird, siehe [Auswählbare Nachrichten](#auswählbare-nachrichten) |

Beispiel zum Einrichten per Skript:

```php
IPS_SetProperty(12345, 'ScriptID', 23456);
IPS_SetProperty(12345, 'ObjectId', 34567);
IPS_SetProperty(12345, 'MessageId', 10603); // Variable: Aktualisiert
IPS_ApplyChanges(12345);
```

### Universeller Trigger (group)

Überwacht mehrere Objekte und Nachrichten mit einem gemeinsamen Ziel-Skript. So lassen sich für dasselbe Objekt mehrere Nachrichten oder für dieselbe Nachricht mehrere Objekte zusammenfassen. Das Ziel-Skript unterscheidet anhand von `EVENT` und `VALUE`, was passiert ist (siehe [Variablen im Ziel-Skript](#5-variablen-im-ziel-skript)).

![Konfiguration Universeller Trigger (group)](imgs/config_group.png)

| Eigenschaft |   Name   |   Typ   | Standardwert | Beschreibung                                                                                                 |
| :---------- | :------: | :-----: | :----------: | :----------------------------------------------------------------------------------------------------------- |
| Skript      | ScriptID | integer |      1       | Ziel-Skript oder Ablaufplan, der gestartet wird. `1` = keine Auswahl (ältere Instanzen können `0` enthalten) |
| Liste       | Trigger  | string  |     `[]`     | JSON-Array der Zeilen mit `ObjectId` (Objekt) und `MessageId` (Nachricht), doppelte Zeilen zählen einmal     |

Beispiel zum Einrichten per Skript:

```php
IPS_SetProperty(12345, 'ScriptID', 23456);
IPS_SetProperty(12345, 'Trigger', json_encode([
    ['ObjectId' => 34567, 'MessageId' => 10603], // Variable: Aktualisiert
    ['ObjectId' => 0, 'MessageId' => 10412]      // Root-Objekt: Untergeordnetes Objekt hinzugefügt
]));
IPS_ApplyChanges(12345);
```

### Status der Instanzen

| Status | Bedeutung                                                                                   |
| :----: | :------------------------------------------------------------------------------------------ |
|  102   | Instanz aktiv                                                                               |
|  201   | Kein Ziel-Skript ausgewählt oder das Skript existiert nicht                                 |
|  202   | Kein Objekt ausgewählt oder ein überwachtes Objekt existiert nicht (group: mindestens eins) |
|  203   | Die Liste der Auslöser ist leer (nur group)                                                 |

Wird ein überwachtes Objekt oder das Ziel-Skript gelöscht, wechselt der Status sofort auf 202 bzw. 201 und im Log erscheint einmalig eine Warnung. Die übrigen Zeilen einer Liste bleiben aktiv.

### Auswählbare Nachrichten

Der Wert steht im Ziel-Skript in `$_IPS['VALUE']`. Die Konstanten sind in Symcon nicht alle definiert (z. B. fehlt `SE_FLOWSCRIPT`), im Skript daher besser mit dem Wert vergleichen.

| Wert  | Konstante                            | Bezeichnung                                   |
| :---: | :----------------------------------- | :-------------------------------------------- |
| 10402 | `OM_UNREGISTER`                      | Objekt: Entfernt                              |
| 10403 | `OM_CHANGEPARENT`                    | Objekt: Übergeordnetes Objekt geändert        |
| 10404 | `OM_CHANGENAME`                      | Objekt: Name geändert                         |
| 10405 | `OM_CHANGEINFO`                      | Objekt: Beschreibung geändert                 |
| 10407 | `OM_CHANGESUMMARY`                   | Objekt: Zusammenfassung geändert              |
| 10408 | `OM_CHANGEPOSITION`                  | Objekt: Position geändert                     |
| 10410 | `OM_CHANGEHIDDEN`                    | Objekt: Sichtbarkeit geändert                 |
| 10411 | `OM_CHANGEICON`                      | Objekt: Symbol geändert                       |
| 10412 | `OM_CHILDADDED`                      | Objekt: Untergeordnetes Objekt hinzugefügt    |
| 10413 | `OM_CHILDREMOVED`                    | Objekt: Untergeordnetes Objekt entfernt       |
| 10414 | `OM_CHANGEIDENT`                     | Objekt: Ident geändert                        |
| 10415 | `OM_CHANGEDISABLED`                  | Objekt: Deaktivierung geändert                |
| 10602 | `VM_DELETE`                          | Variable: Gelöscht                            |
| 10603 | `VM_UPDATE`                          | Variable: Aktualisiert                        |
| 10604 | `VM_CHANGEPROFILENAME`               | Variable: Profil geändert                     |
| 10605 | `VM_CHANGEPROFILEACTION`             | Variable: Aktion geändert                     |
| 10704 | `SM_BROKEN`                          | Skript: Fehlerstatus geändert                 |
| 10705 | `SM_UPDATE`                          | Skript: Inhalt geändert                       |
| 11202 | `SE_EXECUTE`                         | Skript: Ausgeführt                            |
| 11203 | `SE_RUNNING`                         | Skript: Wird ausgeführt                       |
| 11204 | `SE_FLOWSCRIPT`                      | Ablaufplan: Beendet oder abgebrochen          |
| 10503 | `IM_CONNECT`                         | Instanz: Schnittstelle verfügbar              |
| 10504 | `IM_DISCONNECT`                      | Instanz: Schnittstelle nicht mehr verfügbar   |
| 10505 | `IM_CHANGESTATUS`                    | Instanz: Status geändert                      |
| 10506 | `IM_CHANGESETTINGS`                  | Instanz: Einstellungen geändert               |
| 11101 | `FM_CONNECT`                         | Instanz: Mit übergeordneter Instanz verbunden |
| 11102 | `FM_DISCONNECT`                      | Instanz: Von übergeordneter Instanz getrennt  |
| 11103 | `FM_CHILDADDED`                      | Instanz: Untergeordnete Instanz verbunden     |
| 11104 | `FM_CHILDREMOVED`                    | Instanz: Untergeordnete Instanz getrennt      |
| 10802 | `EM_DELETE`                          | Ereignis: Gelöscht                            |
| 10803 | `EM_UPDATE`                          | Ereignis: Aktualisiert                        |
| 10804 | `EM_CHANGEACTIVE`                    | Ereignis: Aktivierung geändert                |
| 10805 | `EM_CHANGELIMIT`                     | Ereignis: Ausführungslimit geändert           |
| 10806 | `EM_CHANGESCRIPT`                    | Ereignis: Skript geändert                     |
| 10807 | `EM_CHANGETRIGGER`                   | Ereignis: Auslöser geändert                   |
| 10808 | `EM_CHANGETRIGGERVALUE`              | Ereignis: Auslösewert geändert                |
| 10809 | `EM_CHANGETRIGGEREXECUTION`          | Ereignis: Nachfolgende Ausführung geändert    |
| 10810 | `EM_CHANGECYCLIC`                    | Ereignis: Zyklus geändert                     |
| 10811 | `EM_CHANGECYCLICDATEFROM`            | Ereignis: Startdatum geändert                 |
| 10812 | `EM_CHANGECYCLICDATETO`              | Ereignis: Enddatum geändert                   |
| 10813 | `EM_CHANGECYCLICTIMEFROM`            | Ereignis: Startzeit geändert                  |
| 10814 | `EM_CHANGECYCLICTIMETO`              | Ereignis: Endzeit geändert                    |
| 10824 | `EM_ADDCONDITION`                    | Ereignis: Bedingung hinzugefügt               |
| 10825 | `EM_REMOVECONDITION`                 | Ereignis: Bedingung entfernt                  |
| 10826 | `EM_CHANGECONDITION`                 | Ereignis: Bedingung geändert                  |
| 10827 | `EM_ADDCONDITIONVARIABLERULE`        | Ereignis: Variablenregel hinzugefügt          |
| 10828 | `EM_REMOVECONDITIONVARIABLERULE`     | Ereignis: Variablenregel entfernt             |
| 10829 | `EM_CHANGECONDITIONVARIABLERULE`     | Ereignis: Variablenregel geändert             |
| 10830 | `EM_ADDCONDITIONDATERULE`            | Ereignis: Datumsregel hinzugefügt             |
| 10831 | `EM_REMOVECONDITIONDATERULE`         | Ereignis: Datumsregel entfernt                |
| 10832 | `EM_CHANGECONDITIONDATERULE`         | Ereignis: Datumsregel geändert                |
| 10833 | `EM_ADDCONDITIONTIMERULE`            | Ereignis: Zeitregel hinzugefügt               |
| 10834 | `EM_REMOVECONDITIONTIMERULE`         | Ereignis: Zeitregel entfernt                  |
| 10835 | `EM_CHANGECONDITIONTIMERULE`         | Ereignis: Zeitregel geändert                  |
| 10836 | `EM_ADDCONDITIONDAYOFTHEWEEKRULE`    | Ereignis: Wochentagsregel hinzugefügt         |
| 10837 | `EM_REMOVECONDITIONDAYOFTHEWEEKRULE` | Ereignis: Wochentagsregel entfernt            |
| 10838 | `EM_CHANGECONDITIONDAYOFTHEWEEKRULE` | Ereignis: Wochentagsregel geändert            |
| 10815 | `EM_ADDSCHEDULEACTION`               | Wochenplan: Aktion hinzugefügt                |
| 10816 | `EM_REMOVESCHEDULEACTION`            | Wochenplan: Aktion entfernt                   |
| 10817 | `EM_CHANGESCHEDULEACTION`            | Wochenplan: Aktion geändert                   |
| 10818 | `EM_ADDSCHEDULEGROUP`                | Wochenplan: Gruppe hinzugefügt                |
| 10819 | `EM_REMOVESCHEDULEGROUP`             | Wochenplan: Gruppe entfernt                   |
| 10820 | `EM_CHANGESCHEDULEGROUP`             | Wochenplan: Gruppe geändert                   |
| 10821 | `EM_ADDSCHEDULEGROUPPOINT`           | Wochenplan: Schaltpunkt hinzugefügt           |
| 10822 | `EM_REMOVESCHEDULEGROUPPOINT`        | Wochenplan: Schaltpunkt entfernt              |
| 10823 | `EM_CHANGESCHEDULEGROUPPOINT`        | Wochenplan: Schaltpunkt geändert              |
| 10903 | `MM_CHANGEFILE`                      | Medien: Datei geändert                        |
| 10904 | `MM_AVAILABLE`                       | Medien: Verfügbarkeit geändert                |
| 10905 | `MM_UPDATE`                          | Medien: Aktualisiert                          |
| 10906 | `MM_CHANGECACHED`                    | Medien: Zwischenspeicherung geändert          |
| 11003 | `LM_CHANGETARGET`                    | Link: Ziel geändert                           |

Hinweise:

- „Variable: Profil geändert“ wird nur bei Profilen gesendet, nicht beim Ändern einer Darstellung.
- „Skript: Inhalt geändert“ hat den Wert 10705 (die Tabelle der Symcon-Dokumentation nennt 10704).
- Mehr zu den Nachrichten: [Symcon-Dokumentation → Nachrichten](https://www.symcon.de/de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/nachrichten/)

## 5. Variablen im Ziel-Skript

Im Ziel-Skript stehen in der PHP-Variable `$_IPS` folgende Felder zur Verfügung:

|   Index   |   Typ   | Beschreibung                                                                  |
| :-------: | :-----: | :---------------------------------------------------------------------------- |
|   SELF    | integer | Objekt-ID des Ziel-Skriptes                                                   |
| INSTANCE  | integer | Instanz-ID des auslösenden Universellen Triggers                              |
|   EVENT   | integer | Objekt-ID des Objekts, von dem die Nachricht stammt                           |
|   VALUE   | integer | Wert der Nachricht, siehe [Auswählbare Nachrichten](#auswählbare-nachrichten) |
|   DATA    | string  | JSON-codiertes Array mit den Daten der Nachricht                              |
| TIMESTAMP | integer | Fortlaufender Zähler der Nachrichten von Symcon (**kein** Zeitstempel)        |
|  SENDER   | string  | immer `UniTrigger`                                                            |

Zusätzlich setzt Symcon selbst `THREAD` und `LANGUAGE`.

> [!TIP]
> `$_IPS['DATA']` lässt sich mit `json_decode` in ein Array umwandeln:
>
> ```php
> $Data = json_decode($_IPS['DATA'], true);
> ```

Der Inhalt von `DATA` hängt von der Nachricht ab und ist von Symcon nicht dokumentiert. Beobachtet: Bei „Variable: Aktualisiert“ enthält es den neuen Wert, ob sich der Wert geändert hat, den alten Wert und an Index 3 den Zeitpunkt der Aktualisierung als Unix-Zeitstempel. Bei den Löschen-Nachrichten ist es leer.

Ausgaben des Ziel-Skriptes erscheinen nur im Meldungsfenster bzw. im Log, da das Skript von Symcon gestartet wird und nicht aus der Konsole.

Beispiel, um den Inhalt von `$_IPS` und `$_IPS['DATA']` anzusehen:

```php
var_dump($_IPS);
$Data = json_decode($_IPS['DATA'], true);
var_dump($Data);
```

Ausgabe für „Variable: Aktualisiert“ (Variable von 43 auf 7 gesetzt):

```php
array(9) {
  ["DATA"]=>
  string(53) "[7,true,43,1795810993,1795808851,1795808851,12664271]"
  ["EVENT"]=>
  int(35290)
  ["INSTANCE"]=>
  int(34295)
  ["LANGUAGE"]=>
  string(5) "de_DE"
  ["SELF"]=>
  int(14992)
  ["SENDER"]=>
  string(10) "UniTrigger"
  ["THREAD"]=>
  int(38)
  ["TIMESTAMP"]=>
  int(4073067)
  ["VALUE"]=>
  int(10603)
}
array(7) {
  [0]=>
  int(7)
  [1]=>
  bool(true)
  [2]=>
  int(43)
  [3]=>
  int(1795810993)
  [4]=>
  int(1795808851)
  [5]=>
  int(1795808851)
  [6]=>
  int(12664271)
}
```

### Ablaufpläne als Ziel

Als Ziel-Skript kann auch ein [Ablaufplan](https://www.symcon.de/de/service/dokumentation/grundlagen/automationen/ablaufplaene/) gewählt werden. Alle Felder aus der Tabelle oben stehen in jedem Schritt als `$_IPS[...]` zur Verfügung, zusätzlich setzt Symcon `PARENT` (ID des Ablaufplans) und `ENVIRONMENT` (`FlowScript`). Im Schritt „PHP-Code ausführen“ ist `SELF` gleich `0`.

> [!NOTE]
> Der Schritt „Wenn durch Ereignis ausgelöst“ wertet `EVENT` aus. Überwacht der Trigger ein Ereignis, steht dessen ID in `EVENT` und der Schritt reagiert so, als hätte dieses Ereignis den Ablaufplan gestartet.

## 6. Anhang

### 1. GUID der Module

|            Instanz            |  Typ   | Prefix |                  GUID                  |
| :---------------------------: | :----: | :----: | :------------------------------------: |
| Universeller Trigger (single) | Device |   UT   | {4FA5F724-D93B-457B-94EC-E80CFF5415D8} |
| Universeller Trigger (group)  | Device |   UT   | {A79F745E-FFB8-4D69-BD25-6914AC5A50AE} |

### 2. Changelog

**Version 1.90:**

> [!IMPORTANT]
> **Vor dem Update beachten:**
>
> - Die Module sind keine Kern-Instanzen mehr, sondern Geräte-Instanzen. Bestehende Instanzen verschiebt Symcon beim Update automatisch aus „Kern Instanzen“ unter das Root-Objekt. Neue Instanzen findet man unter „Instanz hinzufügen“ über den Schnellfilter „Trigger“.
> - `$_IPS['TIMESTAMP']` ist ein fortlaufender Zähler der Nachrichten und war nie ein Zeitstempel (die Beschreibung war falsch). Skripte, die damit eine Uhrzeit berechnen, anpassen.
> - Die Bezeichnungen der Nachrichten wurden überarbeitet. Die Werte sind unverändert, Skripte sind nicht betroffen.

**Neue Funktionen:**

- Neue Nachrichten: Objekt entfernt, Variable gelöscht, Ereignis gelöscht, Objekt deaktiviert, Skript-Inhalt geändert, Ablaufplan beendet oder abgebrochen, Verbinden und Trennen im Datenfluss, Bedingungen und Regeln von Ereignissen, Wochenpläne (Aktionen, Gruppen, Schaltpunkte), Zwischenspeicherung von Medien.

**Geändertes Verhalten:**

- Fehlendes Ziel-Skript, fehlende Objekte und eine leere Liste werden als Status der Instanz angezeigt.
- Ein fehlendes Ziel-Skript erzeugt nur noch einmal eine Warnung im Log statt bei jeder Nachricht.
- Wird ein überwachtes Objekt oder das Ziel-Skript gelöscht, wechselt der Status sofort und im Log erscheint eine Warnung.
- Das Ziel-Skript erscheint in den Referenzen der Instanz.
- Bezeichnungen der Nachrichten überarbeitet und nach Objekttyp gruppiert (z. B. „Instanz: Schnittstelle verfügbar“ statt „Instanze wurde verbunden“).

**Fehlerbehebungen:**

- Nach Änderungen an der Konfiguration konnten alte Überwachungen bestehen bleiben, bei gelöschten Objekten dauerhaft.

**Version 1.80:**

- Version für Symcon 8.1

**Version 1.71:**

- Version für Symcon 7.0

**Version 1.7:**

- Überwachung des Root-Objektes war nicht möglich

**Version 1.6:**

- SetStatus aus Create entfernt

**Version 1.5:**

- Release für Symcon 5.1 und den Module Store

**Version 1.1:**

- Erstes Release

### 3. Spenden

Die Library ist für die nicht kommerzielle Nutzung kostenlos, Schenkungen als Unterstützung für den Autor werden hier akzeptiert:

PayPal:  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)

Wunschliste:  
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](https://www.amazon.de/hz/wishlist/ls/YU4AI9AQT9F?ref_=wl_share)

## 7. Lizenz

[Custom NC-SA](LICENSE)
