<?php

namespace Del001\AdminUiColorSwap\Test\Unit\Setup;

use Del001\AdminUiColorSwap\Model\PersonalTheme;
use Del001\AdminUiColorSwap\Setup\RecurringData;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use PHPUnit\Framework\TestCase;

/** Query results are stubbed: the role criterion itself is checked on real Magento, see docs/qualification.md. */
class RecurringDataTest extends TestCase
{
    public function testOnlyRolesWithoutADecisionAreDenied(): void
    {
        $deny = ['resource_id' => PersonalTheme::ACL_RESOURCE, 'privileges' => '', 'permission' => 'deny'];
        self::assertSame([['authorization_rule', [['role_id' => '3'] + $deny, ['role_id' => '5'] + $deny]]],
            $this->inserts(['3', '4', '5'], ['4']));
        self::assertSame([], $this->inserts(['3'], ['3']));
        self::assertSame([], $this->inserts([], []));
    }

    private function inserts(array $roles, array $settled): array
    {
        $select = $this->createStub(Select::class);
        foreach (['distinct', 'from', 'where', 'orWhere'] as $method) {
            $select->method($method)->willReturnSelf();
        }
        $connection = $this->createStub(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('fetchCol')->willReturnOnConsecutiveCalls($roles, $settled);
        $inserts = [];
        $connection->method('insertMultiple')->willReturnCallback(static function (...$args) use (&$inserts) {
            $inserts[] = $args;
            return count($args[1]);
        });
        $setup = $this->createStub(ModuleDataSetupInterface::class);
        $setup->method('getConnection')->willReturn($connection);
        $setup->method('getTable')->willReturnArgument(0);
        (new RecurringData())->install($setup, $this->createStub(ModuleContextInterface::class));
        return $inserts;
    }
}
