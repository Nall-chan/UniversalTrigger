<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';

use PHPUnit\Framework\TestCase;

/**
 * Verhaltenstests für UniversalTrigger (single) und UniversalTrigger Group.
 *
 * Eine echte MessageSink gibt es in den Stubs nicht; Nachrichten werden direkt an MessageSink() übergeben.
 * Das Ziel-Skript legt seine $_IPS-Daten in $GLOBALS['UniTriggerCalls'] ab.
 */
class UniversalTriggerTest extends TestCase
{
    private const SingleID = '{4FA5F724-D93B-457B-94EC-E80CFF5415D8}';
    private const GroupID = '{A79F745E-FFB8-4D69-BD25-6914AC5A50AE}';

    public function setUp(): void
    {
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
        parent::setUp();
        $GLOBALS['UniTriggerCalls'] = [];
    }

    public function testSingleNewInstanceReportsMissingScript(): void
    {
        $Iid = IPS_CreateInstance(self::SingleID);
        IPS_ApplyChanges($Iid);
        $this->assertSame(201, IPS_GetInstance($Iid)['InstanceStatus']);
        $this->assertSame([], $this->getMessageList($Iid));
        $this->assertSame([], $this->getInterface($Iid)->GetReferenceList());
    }

    public function testSingleActiveRegistersMessageAndReferences(): void
    {
        $ScriptID = $this->createRecordingScript();
        $VarID = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $Iid = $this->createSingle($ScriptID, $VarID, VM_UPDATE);

        $this->assertSame(102, IPS_GetInstance($Iid)['InstanceStatus']);
        $this->assertSame([$VarID => [VM_UPDATE, OM_UNREGISTER], $ScriptID => [OM_UNREGISTER]], $this->getMessageList($Iid));
        $References = $this->getInterface($Iid)->GetReferenceList();
        sort($References);
        $Expected = [$ScriptID, $VarID];
        sort($Expected);
        $this->assertSame($Expected, $References);
    }

    public function testSingleChangeOfObjectRemovesOldRegistration(): void
    {
        $ScriptID = $this->createRecordingScript();
        $VarA = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $VarB = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $Iid = $this->createSingle($ScriptID, $VarA, VM_UPDATE);

        IPS_SetConfiguration($Iid, json_encode(['ObjectId' => $VarB, 'MessageId' => OM_CHANGENAME]));
        IPS_ApplyChanges($Iid);

        $this->assertSame([$VarB => [OM_CHANGENAME, OM_UNREGISTER], $ScriptID => [OM_UNREGISTER]], $this->getMessageList($Iid));
        $this->assertNotContains($VarA, $this->getInterface($Iid)->GetReferenceList());
    }

    /**
     * Der Kernel behält Registrierungen gelöschter Objekte (live geprüft, Symcon 9.1).
     * ApplyChanges muss sie trotzdem lösen, sonst löste ein neues Objekt mit derselben ID das Skript aus.
     */
    public function testRegistrationOfDeletedObjectIsRemoved(): void
    {
        $ScriptID = $this->createRecordingScript();
        $VarID = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $Iid = $this->createSingle($ScriptID, $VarID, VM_UPDATE);
        IPS_DeleteVariable($VarID);

        IPS_ApplyChanges($Iid);

        $this->assertSame([$ScriptID => [OM_UNREGISTER]], $this->getMessageList($Iid));
        $this->assertNotContains($VarID, $this->getInterface($Iid)->GetReferenceList());
        $this->assertSame(202, IPS_GetInstance($Iid)['InstanceStatus']);
    }

    public function testDeletedObjectSetsStatusImmediately(): void
    {
        $ScriptID = $this->createRecordingScript();
        $VarID = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $Iid = $this->createSingle($ScriptID, $VarID, VM_UPDATE);
        IPS_DeleteVariable($VarID);

        $this->getInterface($Iid)->MessageSink(0, $VarID, OM_UNREGISTER, []);

        $this->assertSame(202, IPS_GetInstance($Iid)['InstanceStatus']);
        $this->assertSame([$ScriptID => [OM_UNREGISTER]], $this->getMessageList($Iid));
        $this->assertNotContains($VarID, $this->getInterface($Iid)->GetReferenceList());
        $this->assertCount(1, IPS\LogServer::getLogMessages(strval($Iid)));
        $this->assertCount(0, $GLOBALS['UniTriggerCalls']);
    }

    public function testDeletedObjectIsForwardedWhenSelected(): void
    {
        $ScriptID = $this->createRecordingScript();
        $VarID = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $Iid = $this->createSingle($ScriptID, $VarID, OM_UNREGISTER);
        $this->assertSame([$VarID => [OM_UNREGISTER], $ScriptID => [OM_UNREGISTER]], $this->getMessageList($Iid));
        IPS_DeleteVariable($VarID);

        $this->getInterface($Iid)->MessageSink(0, $VarID, OM_UNREGISTER, []);

        $this->assertCount(1, $GLOBALS['UniTriggerCalls']);
        $this->assertSame(OM_UNREGISTER, $GLOBALS['UniTriggerCalls'][0]['VALUE']);
        $this->assertSame(202, IPS_GetInstance($Iid)['InstanceStatus']);
    }

    public function testDeletedScriptSetsStatusImmediately(): void
    {
        $ScriptID = $this->createRecordingScript();
        $VarID = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $Iid = $this->createSingle($ScriptID, $VarID, VM_UPDATE);
        IPS_DeleteScript($ScriptID, true);

        $Intf = $this->getInterface($Iid);
        $Intf->MessageSink(0, $ScriptID, OM_UNREGISTER, []);
        $Intf->MessageSink(0, $VarID, VM_UPDATE, []);

        $this->assertSame(201, IPS_GetInstance($Iid)['InstanceStatus']);
        $this->assertSame([$VarID => [VM_UPDATE, OM_UNREGISTER]], $this->getMessageList($Iid));
        $this->assertCount(1, IPS\LogServer::getLogMessages(strval($Iid)));
    }

    public function testSingleMissingObjectReportsError(): void
    {
        $ScriptID = $this->createRecordingScript();
        $Iid = $this->createSingle($ScriptID, 1, VM_UPDATE);
        $this->assertSame(202, IPS_GetInstance($Iid)['InstanceStatus']);
        $this->assertSame([$ScriptID => [OM_UNREGISTER]], $this->getMessageList($Iid));
    }

    public function testSingleRootObjectCanBeMonitored(): void
    {
        $ScriptID = $this->createRecordingScript();
        $Iid = $this->createSingle($ScriptID, 0, OM_CHILDADDED);
        $this->assertSame(102, IPS_GetInstance($Iid)['InstanceStatus']);
        $this->assertSame([0 => [OM_CHILDADDED], $ScriptID => [OM_UNREGISTER]], $this->getMessageList($Iid));
    }

    public function testMessageSinkStartsScriptWithIpsData(): void
    {
        $ScriptID = $this->createRecordingScript();
        $VarID = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $Iid = $this->createSingle($ScriptID, $VarID, VM_UPDATE);

        $this->getInterface($Iid)->MessageSink(1700000000, $VarID, VM_UPDATE, [5, true, 4, 1700000000]);

        $this->assertCount(1, $GLOBALS['UniTriggerCalls']);
        $Ips = $GLOBALS['UniTriggerCalls'][0];
        $this->assertSame($VarID, $Ips['EVENT']);
        $this->assertSame(VM_UPDATE, $Ips['VALUE']);
        $this->assertSame(1700000000, $Ips['TIMESTAMP']);
        $this->assertSame([5, true, 4, 1700000000], json_decode($Ips['DATA'], true));
        $this->assertSame($Iid, $Ips['INSTANCE']);
        $this->assertSame('UniTrigger', $Ips['SENDER']);
    }

    public function testMessageOfTargetScriptItselfIsIgnored(): void
    {
        $ScriptID = $this->createRecordingScript();
        $Iid = $this->createSingle($ScriptID, $ScriptID, SE_EXECUTE);
        $this->getInterface($Iid)->MessageSink(0, $ScriptID, SE_EXECUTE, []);
        $this->assertCount(0, $GLOBALS['UniTriggerCalls']);
    }

    public function testDeletedScriptLogsOnlyOnceAndSetsStatus(): void
    {
        $ScriptID = $this->createRecordingScript();
        $VarID = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $Iid = $this->createSingle($ScriptID, $VarID, VM_UPDATE);
        IPS_DeleteScript($ScriptID, true);

        $Intf = $this->getInterface($Iid);
        $Intf->MessageSink(0, $VarID, VM_UPDATE, []);
        $Intf->MessageSink(0, $VarID, VM_UPDATE, []);

        $this->assertSame(201, IPS_GetInstance($Iid)['InstanceStatus']);
        $this->assertCount(1, IPS\LogServer::getLogMessages(strval($Iid)));
        $this->assertCount(0, $GLOBALS['UniTriggerCalls']);
    }

    public function testGroupNewInstanceReportsMissingScript(): void
    {
        $Iid = IPS_CreateInstance(self::GroupID);
        IPS_ApplyChanges($Iid);
        $this->assertSame(201, IPS_GetInstance($Iid)['InstanceStatus']);
    }

    public function testGroupLegacyScriptIdZeroReportsMissingScript(): void
    {
        $Iid = $this->createGroup(0, []);
        $this->assertSame(201, IPS_GetInstance($Iid)['InstanceStatus']);
    }

    public function testGroupEmptyListReportsNoTrigger(): void
    {
        $Iid = $this->createGroup($this->createRecordingScript(), []);
        $this->assertSame(203, IPS_GetInstance($Iid)['InstanceStatus']);
    }

    public function testGroupRegistersValidRowsAndReportsMissingObject(): void
    {
        $ScriptID = $this->createRecordingScript();
        $VarID = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $Iid = $this->createGroup($ScriptID, [
            ['ObjectId' => $VarID, 'MessageId' => VM_UPDATE],
            ['ObjectId' => $VarID, 'MessageId' => VM_UPDATE],
            ['ObjectId' => $VarID, 'MessageId' => OM_CHANGENAME],
            ['ObjectId' => 1, 'MessageId' => VM_UPDATE]
        ]);

        $this->assertSame(202, IPS_GetInstance($Iid)['InstanceStatus']);
        $this->assertSame([$VarID => [VM_UPDATE, OM_CHANGENAME, OM_UNREGISTER], $ScriptID => [OM_UNREGISTER]], $this->getMessageList($Iid));
    }

    public function testGroupRemovingRowsRemovesRegistrations(): void
    {
        $ScriptID = $this->createRecordingScript();
        $VarA = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $VarB = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $Iid = $this->createGroup($ScriptID, [
            ['ObjectId' => $VarA, 'MessageId' => VM_UPDATE],
            ['ObjectId' => $VarB, 'MessageId' => VM_UPDATE]
        ]);

        IPS_SetConfiguration($Iid, json_encode(['Trigger' => json_encode([['ObjectId' => $VarB, 'MessageId' => VM_UPDATE]])]));
        IPS_ApplyChanges($Iid);

        $this->assertSame(102, IPS_GetInstance($Iid)['InstanceStatus']);
        $this->assertSame([$VarB => [VM_UPDATE, OM_UNREGISTER], $ScriptID => [OM_UNREGISTER]], $this->getMessageList($Iid));
        $this->assertNotContains($VarA, $this->getInterface($Iid)->GetReferenceList());
    }

    public function testSingleFormContainsMessageOptions(): void
    {
        $Iid = IPS_CreateInstance(self::SingleID);
        $Form = json_decode($this->getInterface($Iid)->GetConfigurationForm(), true);
        $Select = array_values(array_filter($Form['elements'], fn ($Element) => ($Element['name'] ?? '') == 'MessageId'));
        $this->assertCount(1, $Select);
        $this->assertSame(array_keys(\UniTrigger\Messages::Names), array_column($Select[0]['options'], 'value'));
    }

    public function testGroupFormContainsMessageOptionsAndNoStaticValues(): void
    {
        $Iid = IPS_CreateInstance(self::GroupID);
        $Form = json_decode($this->getInterface($Iid)->GetConfigurationForm(), true);
        $List = array_values(array_filter($Form['elements'], fn ($Element) => ($Element['name'] ?? '') == 'Trigger'));
        $this->assertCount(1, $List);
        $this->assertArrayNotHasKey('values', $List[0]);
        $Column = array_values(array_filter($List[0]['columns'], fn ($Column) => $Column['name'] == 'MessageId'));
        $this->assertSame(array_keys(\UniTrigger\Messages::Names), array_column($Column[0]['edit']['options'], 'value'));
    }

    /**
     * Symcon 9.1 definiert nicht alle Nachrichtenkonstanten (z. B. fehlt SE_FLOWSCRIPT); die Stubs schon.
     * Die Liste muss daher feste Zahlen verwenden, sonst scheitert das Formular nur live.
     */
    public function testMessageListUsesLiteralValues(): void
    {
        $Source = file_get_contents(__DIR__ . '/../libs/UniversalTriggerConstants.php');
        $Start = strpos($Source, 'public const Names = [');
        $Block = substr($Source, $Start, strpos($Source, '];', $Start) - $Start);
        $Code = preg_replace('~//.*$~m', '', $Block);
        $this->assertSame(0, preg_match_all('~^\s*[A-Z_]+\s*=>~m', $Code), 'Nachrichtenkonstanten statt fester Werte verwendet');
        $this->assertSame(count(\UniTrigger\Messages::Names), preg_match_all('~^\s*\d{5}\s*=>~m', $Code));
    }

    public function testAllMessageNamesAreTranslated(): void
    {
        foreach (['UniversalTrigger', 'UniversalTriggerGroup'] as $Module) {
            $German = json_decode(file_get_contents(__DIR__ . '/../' . $Module . '/locale.json'), true)['translations']['de'];
            foreach (\UniTrigger\Messages::Names as $Name) {
                $this->assertArrayHasKey($Name, $German, $Module . ': ' . $Name);
            }
        }
    }

    private function createRecordingScript(): int
    {
        $ScriptID = IPS_CreateScript(SCRIPTTYPE_PHP);
        IPS_SetScriptContent($ScriptID, '<?php $GLOBALS[\'UniTriggerCalls\'][] = $_IPS;');
        return $ScriptID;
    }

    private function createSingle(int $ScriptID, int $ObjectID, int $MessageID): int
    {
        $Iid = IPS_CreateInstance(self::SingleID);
        IPS_SetConfiguration($Iid, json_encode(['ScriptID' => $ScriptID, 'ObjectId' => $ObjectID, 'MessageId' => $MessageID]));
        IPS_ApplyChanges($Iid);
        return $Iid;
    }

    private function createGroup(int $ScriptID, array $Rows): int
    {
        $Iid = IPS_CreateInstance(self::GroupID);
        IPS_SetConfiguration($Iid, json_encode(['ScriptID' => $ScriptID, 'Trigger' => json_encode($Rows)]));
        IPS_ApplyChanges($Iid);
        return $Iid;
    }

    private function getInterface(int $Iid): object
    {
        return IPS\InstanceManager::getInstanceInterface($Iid);
    }

    /** GetMessageList ist protected; für die Prüfung per Reflection lesen. */
    private function getMessageList(int $Iid): array
    {
        $Intf = $this->getInterface($Iid);
        $Method = new ReflectionMethod($Intf, 'GetMessageList');
        return $Method->invoke($Intf);
    }
}
