<?php

declare(strict_types=1);

require_once __DIR__ . '/UniversalTriggerConstants.php';

eval('declare(strict_types=1);namespace UniTrigger {?>' . file_get_contents(__DIR__ . '/helper/DebugHelper.php') . '}');

/*
 * @addtogroup unitrigger
 * @{
 *
 * @package       UniTrigger
 * @file          UniversalTriggerBase.php
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2019 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       1.90
 *
 */

use UniTrigger\Messages;
use UniTrigger\Property;
use UniTrigger\Status;

/**
 * UniversalTriggerBase Basisklasse für das Starten eines Skriptes bei Symcon-Nachrichten (MessageSink).
 * Erweitert IPSModuleStrict.
 *
 * Die abgeleiteten Klassen liefern über GetTriggerList() die zu überwachenden Paare aus Objekt und Nachricht.
 * Registrierung, Referenzen, Status und der Start des Ziel-Skriptes sind hier zentral umgesetzt.
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2019 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       1.90
 *
 * @example <b>Ohne</b>
 *
 * @method bool SendDebug(string $Message, mixed $Data, int $Format)
 */
abstract class UniversalTriggerBase extends IPSModuleStrict
{
    use \UniTrigger\DebugHelper;

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyInteger(Property::ScriptID, 1);
    }

    /**
     * Interne Funktion des SDK.
     *
     * Löst alle bisherigen Registrierungen und Referenzen, registriert die aktuelle Konfiguration neu
     * und setzt den Status der Instanz.
     */
    public function ApplyChanges(): void
    {
        parent::ApplyChanges();
        $this->UnregisterAll();

        $ScriptID = $this->ReadPropertyInteger(Property::ScriptID);
        if (IPS_ScriptExists($ScriptID)) {
            $this->RegisterReference($ScriptID);
        }

        $Triggers = $this->GetTriggerList();
        $ObjectMissing = false;
        $Watched = [];
        foreach ($Triggers as $Trigger) {
            if (!IPS_ObjectExists($Trigger['ObjectId'])) {
                $ObjectMissing = true;
                continue;
            }
            $this->RegisterMessage($Trigger['ObjectId'], $Trigger['MessageId']);
            $this->RegisterReference($Trigger['ObjectId']);
            $Watched[] = $Trigger['ObjectId'];
        }

        // Intern auf das Löschen der überwachten Objekte und des Ziel-Skriptes reagieren (siehe MessageSink).
        // Das Root-Objekt kann nicht gelöscht werden.
        if (IPS_ScriptExists($ScriptID)) {
            $Watched[] = $ScriptID;
        }
        foreach (array_unique($Watched) as $ObjectID) {
            if ($ObjectID != 0) {
                $this->RegisterMessage($ObjectID, Messages::ObjectRemoved);
            }
        }

        if (!IPS_ScriptExists($ScriptID)) {
            $this->SetStatus(Status::NoScript);
        } elseif (count($Triggers) == 0) {
            $this->SetStatus(Status::NoTrigger);
        } elseif ($ObjectMissing) {
            $this->SetStatus(Status::ObjectMissing);
        } else {
            $this->SetStatus(Status::Active);
        }
    }

    /**
     * Interne Funktion des SDK.
     *
     * Das Löschen eines überwachten Objekts oder des Ziel-Skriptes wird immer intern ausgewertet;
     * an das Ziel-Skript geht die Nachricht nur, wenn der Nutzer sie für dieses Objekt gewählt hat.
     */
    public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        if ($Message == Messages::ObjectRemoved) {
            $this->HandleObjectRemoved($SenderID);
            if (!in_array(['ObjectId' => $SenderID, 'MessageId' => $Message], $this->GetTriggerList())) {
                return;
            }
        }
        $this->FireTargetScript($TimeStamp, $SenderID, $Message, $Data);
    }

    /**
     * Liefert die zu überwachenden Paare aus Objekt und Nachricht.
     *
     * @return array<int, array{ObjectId: int, MessageId: int}> Liste ohne doppelte Einträge
     */
    abstract protected function GetTriggerList(): array;

    /**
     * Liefert die auswählbaren Nachrichten als Optionen für ein Select-Element im Formular.
     *
     * @return array<int, array{label: string, value: int}>
     */
    protected function GetMessageOptions(): array
    {
        $Options = [];
        foreach (Messages::Names as $MessageId => $MessageName) {
            $Options[] = ['label' => $MessageName, 'value' => $MessageId];
        }
        return $Options;
    }

    /**
     * Startet das Ziel-Skript mit den Daten der Nachricht in $_IPS.
     *
     * Existiert das Ziel-Skript nicht mehr, wird einmalig eine Warnung geloggt und der Status
     * auf Status::NoScript gesetzt; weitere Nachrichten erzeugen keine weiteren Logmeldungen.
     *
     * @param int   $TimeStamp Zeitpunkt der Nachricht
     * @param int   $SenderID  Objekt, von dem die Nachricht stammt
     * @param int   $Message   ID der Nachricht
     * @param array $Data      Daten der Nachricht
     */
    protected function FireTargetScript(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        $ScriptID = $this->ReadPropertyInteger(Property::ScriptID);
        // Nachrichten des Ziel-Skriptes selbst nicht weiterleiten, sonst droht eine Endlosschleife.
        if ($SenderID == $ScriptID) {
            return;
        }
        if (!IPS_ScriptExists($ScriptID)) {
            $this->ReportMissingScript($ScriptID);
            return;
        }
        IPS_RunScriptEx($ScriptID, [
            'EVENT'     => $SenderID,
            'VALUE'     => $Message,
            'TIMESTAMP' => $TimeStamp,
            'DATA'      => json_encode($Data),
            'INSTANCE'  => $this->InstanceID,
            'SENDER'    => 'UniTrigger']);
    }

    /**
     * Deregistriert eine Überwachung eines Objektes.
     *
     * Ohne Prüfung auf Existenz: Der Kernel behält Registrierungen gelöschter Objekte (live geprüft, Symcon 9.1);
     * sie müssen trotzdem gelöst werden, sonst würde ein späteres Objekt mit derselben ID das Ziel-Skript auslösen.
     *
     * @param int $ObjektID  IPS-ID
     * @param int $MessageID
     */
    protected function UnregisterMessage(int $ObjektID, int $MessageID): bool
    {
        if ($MessageID == 0) {
            return false;
        }
        $this->SendDebug('UnRegisterWatch:' . $ObjektID, $MessageID, 0);
        return parent::UnregisterMessage($ObjektID, $MessageID);
    }

    /**
     * Registriert eine Überwachung eines Objektes.
     *
     * @param int $ObjektID  IPS-ID
     * @param int $MessageID
     */
    protected function RegisterMessage(int $ObjektID, int $MessageID): bool
    {
        if ($MessageID == 0) {
            return false;
        }
        if (!IPS_ObjectExists($ObjektID)) {
            return false;
        }
        $this->SendDebug('RegisterWatch:' . $ObjektID, $MessageID, 0);
        return parent::RegisterMessage($ObjektID, $MessageID);
    }

    /**
     * Reagiert auf das Löschen eines überwachten Objekts oder des Ziel-Skriptes.
     *
     * Löst sofort alle Registrierungen und die Referenz des Objekts (der Kernel tut das nicht selbst)
     * und setzt den Status: Status::NoScript für das Ziel-Skript, sonst Status::ObjectMissing.
     *
     * @param int $ObjectID Gelöschtes Objekt
     */
    private function HandleObjectRemoved(int $ObjectID): void
    {
        $this->SendDebug('ObjectRemoved', $ObjectID, 0);
        foreach ($this->GetMessageList()[$ObjectID] ?? [] as $MessageID) {
            $this->UnregisterMessage($ObjectID, (int) $MessageID);
        }
        $this->UnregisterReference($ObjectID);
        if ($ObjectID == $this->ReadPropertyInteger(Property::ScriptID)) {
            $this->ReportMissingScript($ObjectID);
            return;
        }
        $this->LogMessage(sprintf($this->Translate('Monitored object %d was deleted.'), $ObjectID), KL_WARNING);
        // Ein fehlendes Ziel-Skript (201) hat Vorrang vor einem fehlenden Objekt (202).
        if ($this->GetStatus() != Status::NoScript) {
            $this->SetStatus(Status::ObjectMissing);
        }
    }

    /**
     * Setzt den Status auf Status::NoScript und meldet das einmalig im Log.
     *
     * @param int $ScriptID Konfiguriertes Ziel-Skript
     */
    private function ReportMissingScript(int $ScriptID): void
    {
        if ($this->GetStatus() == Status::NoScript) {
            return;
        }
        $this->SetStatus(Status::NoScript);
        $this->LogMessage(sprintf($this->Translate('Target script %d does not exist.'), $ScriptID), KL_WARNING);
    }

    /**
     * Löst alle Nachrichten-Registrierungen und Referenzen dieser Instanz.
     *
     * Arbeitet mit den Listen des Kernels statt mit eigenem Zustand, damit keine Registrierung zurückbleibt.
     */
    private function UnregisterAll(): void
    {
        $this->SendDebug('MessageList', json_encode($this->GetMessageList()), 0);
        foreach ($this->GetMessageList() as $SenderID => $MessageIDs) {
            foreach ($MessageIDs as $MessageID) {
                $this->UnregisterMessage((int) $SenderID, (int) $MessageID);
            }
        }
        foreach ($this->GetReferenceList() as $ReferenceID) {
            $this->UnregisterReference($ReferenceID);
        }
    }
}

/* @} */
