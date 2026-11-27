<?php

declare(strict_types=1);

/*
 * @addtogroup unitrigger
 * @{
 *
 * @package       UniTrigger
 * @file          UniversalTriggerConstants.php
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       1.90
 *
 */

namespace UniTrigger;

/**
 * Namen der Eigenschaften (Properties). Die Werte sind Teil der gespeicherten Konfiguration
 * und werden von Nutzern per IPS_SetProperty verwendet, daher nie ändern.
 */
class Property
{
    /** Ziel-Skript (beide Module). */
    public const ScriptID = 'ScriptID';
    /** Überwachtes Objekt (Single). */
    public const ObjectId = 'ObjectId';
    /** Nachricht, auf die reagiert wird (Single, und Spalte der Group-Liste). */
    public const MessageId = 'MessageId';
    /** Liste aus Objekt und Nachricht als JSON (Group). */
    public const Trigger = 'Trigger';
}

/**
 * Auswählbare Symcon-Nachrichten mit ihrer (englischen) Beschriftung; übersetzt über locale.json.
 *
 * Feste Werte statt der Symcon-Konstanten (Name im Kommentar): Symcon 9.1 definiert nicht alle
 * Nachrichtenkonstanten, z. B. fehlt SE_FLOWSCRIPT, obwohl die Nachricht gesendet wird.
 */
class Messages
{
    public const Names = [
        10402 => 'Object: removed',                             // OM_UNREGISTER
        10403 => 'Object: parent changed',                      // OM_CHANGEPARENT
        10404 => 'Object: name changed',                        // OM_CHANGENAME
        10405 => 'Object: description changed',                 // OM_CHANGEINFO
        10407 => 'Object: summary changed',                     // OM_CHANGESUMMARY
        10408 => 'Object: position changed',                    // OM_CHANGEPOSITION
        10410 => 'Object: visibility changed',                  // OM_CHANGEHIDDEN
        10411 => 'Object: icon changed',                        // OM_CHANGEICON
        10412 => 'Object: child added',                         // OM_CHILDADDED
        10413 => 'Object: child removed',                       // OM_CHILDREMOVED
        10414 => 'Object: ident changed',                       // OM_CHANGEIDENT
        10415 => 'Object: disabled state changed',              // OM_CHANGEDISABLED
        10602 => 'Variable: deleted',                           // VM_DELETE
        10603 => 'Variable: updated',                           // VM_UPDATE
        10604 => 'Variable: profile changed',                   // VM_CHANGEPROFILENAME
        10605 => 'Variable: action changed',                    // VM_CHANGEPROFILEACTION
        10704 => 'Script: error state changed',                 // SM_BROKEN
        10705 => 'Script: content changed',                     // SM_UPDATE
        11202 => 'Script: executed',                            // SE_EXECUTE
        11203 => 'Script: running',                             // SE_RUNNING
        11204 => 'Flow script: finished or aborted',            // SE_FLOWSCRIPT
        10503 => 'Instance: interface available',               // IM_CONNECT
        10504 => 'Instance: interface no longer available',     // IM_DISCONNECT
        10505 => 'Instance: status changed',                    // IM_CHANGESTATUS
        10506 => 'Instance: settings changed',                  // IM_CHANGESETTINGS
        11101 => 'Instance: connected to parent instance',      // FM_CONNECT
        11102 => 'Instance: disconnected from parent instance', // FM_DISCONNECT
        11103 => 'Instance: child instance connected',          // FM_CHILDADDED
        11104 => 'Instance: child instance disconnected',       // FM_CHILDREMOVED
        10802 => 'Event: deleted',                              // EM_DELETE
        10803 => 'Event: updated',                              // EM_UPDATE
        10804 => 'Event: activation changed',                   // EM_CHANGEACTIVE
        10805 => 'Event: execution limit changed',              // EM_CHANGELIMIT
        10806 => 'Event: script changed',                       // EM_CHANGESCRIPT
        10807 => 'Event: trigger changed',                      // EM_CHANGETRIGGER
        10808 => 'Event: trigger value changed',                // EM_CHANGETRIGGERVALUE
        10809 => 'Event: subsequent execution changed',         // EM_CHANGETRIGGEREXECUTION
        10810 => 'Event: cycle changed',                        // EM_CHANGECYCLIC
        10811 => 'Event: start date changed',                   // EM_CHANGECYCLICDATEFROM
        10812 => 'Event: end date changed',                     // EM_CHANGECYCLICDATETO
        10813 => 'Event: start time changed',                   // EM_CHANGECYCLICTIMEFROM
        10814 => 'Event: end time changed',                     // EM_CHANGECYCLICTIMETO
        10824 => 'Event: condition added',                      // EM_ADDCONDITION
        10825 => 'Event: condition removed',                    // EM_REMOVECONDITION
        10826 => 'Event: condition changed',                    // EM_CHANGECONDITION
        10827 => 'Event: variable rule added',                  // EM_ADDCONDITIONVARIABLERULE
        10828 => 'Event: variable rule removed',                // EM_REMOVECONDITIONVARIABLERULE
        10829 => 'Event: variable rule changed',                // EM_CHANGECONDITIONVARIABLERULE
        10830 => 'Event: date rule added',                      // EM_ADDCONDITIONDATERULE
        10831 => 'Event: date rule removed',                    // EM_REMOVECONDITIONDATERULE
        10832 => 'Event: date rule changed',                    // EM_CHANGECONDITIONDATERULE
        10833 => 'Event: time rule added',                      // EM_ADDCONDITIONTIMERULE
        10834 => 'Event: time rule removed',                    // EM_REMOVECONDITIONTIMERULE
        10835 => 'Event: time rule changed',                    // EM_CHANGECONDITIONTIMERULE
        10836 => 'Event: weekday rule added',                   // EM_ADDCONDITIONDAYOFTHEWEEKRULE
        10837 => 'Event: weekday rule removed',                 // EM_REMOVECONDITIONDAYOFTHEWEEKRULE
        10838 => 'Event: weekday rule changed',                 // EM_CHANGECONDITIONDAYOFTHEWEEKRULE
        10815 => 'Schedule: action added',                      // EM_ADDSCHEDULEACTION
        10816 => 'Schedule: action removed',                    // EM_REMOVESCHEDULEACTION
        10817 => 'Schedule: action changed',                    // EM_CHANGESCHEDULEACTION
        10818 => 'Schedule: group added',                       // EM_ADDSCHEDULEGROUP
        10819 => 'Schedule: group removed',                     // EM_REMOVESCHEDULEGROUP
        10820 => 'Schedule: group changed',                     // EM_CHANGESCHEDULEGROUP
        10821 => 'Schedule: switch point added',                // EM_ADDSCHEDULEGROUPPOINT
        10822 => 'Schedule: switch point removed',              // EM_REMOVESCHEDULEGROUPPOINT
        10823 => 'Schedule: switch point changed',              // EM_CHANGESCHEDULEGROUPPOINT
        10903 => 'Media: file changed',                         // MM_CHANGEFILE
        10904 => 'Media: availability changed',                 // MM_AVAILABLE
        10905 => 'Media: updated',                              // MM_UPDATE
        10906 => 'Media: caching changed',                      // MM_CHANGECACHED
        11003 => 'Link: target changed'                         // LM_CHANGETARGET
    ];

    /** OM_UNREGISTER: wird intern für alle überwachten Objekte und das Ziel-Skript registriert. */
    public const ObjectRemoved = 10402;
}

/**
 * Statuscodes der UniversalTrigger-Instanzen.
 */
class Status
{
    /** Instanz aktiv, alle Einstellungen gültig. */
    public const Active = IS_ACTIVE;
    /** Kein Ziel-Skript ausgewählt oder das Skript existiert nicht. */
    public const NoScript = IS_EBASE + 1;
    /** Mindestens ein überwachtes Objekt existiert nicht (oder ist nicht ausgewählt). */
    public const ObjectMissing = IS_EBASE + 2;
    /** Die Liste der Auslöser ist leer (nur Group). */
    public const NoTrigger = IS_EBASE + 3;
}

/* @} */
