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
 * UniversalTrigger startet ein Skript, wenn ein Objekt eine bestimmte Symcon-Nachricht sendet.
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
class UniversalTrigger extends UniversalTriggerBase
{
    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyInteger(Property::ObjectId, 1);
        $this->RegisterPropertyInteger(Property::MessageId, OM_CHANGEPARENT);
    }

    /**
     * Interne Funktion des SDK.
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        foreach ($Form['elements'] as &$Element) {
            if (($Element['name'] ?? '') == Property::MessageId) {
                $Element['options'] = $this->GetMessageOptions();
            }
        }
        unset($Element);
        return json_encode($Form);
    }

    /**
     * Liefert das überwachte Paar aus Objekt und Nachricht.
     *
     * @return array<int, array{ObjectId: int, MessageId: int}>
     */
    protected function GetTriggerList(): array
    {
        return [[
            'ObjectId'  => $this->ReadPropertyInteger(Property::ObjectId),
            'MessageId' => $this->ReadPropertyInteger(Property::MessageId)
        ]];
    }
}

/* @} */
