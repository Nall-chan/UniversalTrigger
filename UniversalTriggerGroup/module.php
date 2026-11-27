<?php

declare(strict_types=1);
/*
 * @addtogroup unitrigger
 * @{
 *
 * @package       UniTrigger
 * @file          module.php
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2020 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       1.90
 *
 */

require_once __DIR__ . '/../libs/UniversalTriggerBase.php';

use UniTrigger\Property;

/**
 * UniversalTriggerGroup startet ein Skript, wenn eines der Objekte aus einer Liste die jeweils gewählte Symcon-Nachricht sendet.
 * Erweitert UniversalTriggerBase.
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2020 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       1.90
 *
 * @example <b>Ohne</b>
 */
class UniversalTriggerGroup extends UniversalTriggerBase
{
    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyString(Property::Trigger, json_encode([]));
    }

    /**
     * Interne Funktion des SDK.
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        // Die Werte der Liste lädt Symcon selbst aus der Eigenschaft (loadValuesFromConfiguration).
        foreach ($Form['elements'] as &$Element) {
            if (($Element['name'] ?? '') != Property::Trigger) {
                continue;
            }
            foreach ($Element['columns'] as &$Column) {
                if ($Column['name'] == Property::MessageId) {
                    $Column['edit']['options'] = $this->GetMessageOptions();
                }
            }
            unset($Column);
        }
        unset($Element);
        return json_encode($Form);
    }

    /**
     * Liefert die Paare aus Objekt und Nachricht aus der Liste, doppelte Zeilen nur einmal.
     *
     * @return array<int, array{ObjectId: int, MessageId: int}>
     */
    protected function GetTriggerList(): array
    {
        $Rows = json_decode($this->ReadPropertyString(Property::Trigger), true);
        if (!is_array($Rows)) {
            return [];
        }
        $Triggers = [];
        foreach ($Rows as $Row) {
            $ObjectId = (int) ($Row[Property::ObjectId] ?? 1);
            $MessageId = (int) ($Row[Property::MessageId] ?? 0);
            $Triggers[$ObjectId . ':' . $MessageId] = ['ObjectId' => $ObjectId, 'MessageId' => $MessageId];
        }
        return array_values($Triggers);
    }
}

/* @} */
