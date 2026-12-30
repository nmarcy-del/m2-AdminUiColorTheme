<?php

namespace Del001\AdminUiColorSwap\Test\Unit\Setup;

use Del001\AdminUiColorSwap\Model\PersonalTheme;
use Del001\AdminUiColorSwap\Setup\Patch\Data\DenyPersonalThemeByDefault;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use PHPUnit\Framework\TestCase;

class DenyPersonalThemeByDefaultTest extends TestCase
{
    public function testOnlyRestrictedRolesWithoutADecisionAreDenied(): void
    {
        $deny = ['resource_id' => PersonalTheme::ACL_RESOURCE, 'privileges' => '', 'permission' => 'deny'];
        self::assertSame([['authorization_rule', [['role_id' => '3'] + $deny, ['role_id' => '5'] + $deny]]],
            $this->inserts(['3', '4', '5'], ['4']));
        self::assertSame([], $this->inserts(['3'], ['3']));
        self::assertSame([], $this->inserts([], []));
    }

    private function inserts(array $restricted, array $decided): array
    {
        $select = $this->createStub(Select::class);
        foreach (['distinct', 'from', 'where'] as $method) {
            $select->method($method)->willReturnSelf();
        }
        $connection = $this->createStub(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('fetchCol')->willReturnOnConsecutiveCalls($restricted, $decided);
        $inserts = [];
        $connection->method('insertMultiple')->willReturnCallback(static function (...$args) use (&$inserts) {
            $inserts[] = $args;
            return count($args[1]);
        });
        $setup = $this->createStub(ModuleDataSetupInterface::class);
        $setup->method('getConnection')->willReturn($connection);
        $setup->method('getTable')->willReturnArgument(0);
        (new DenyPersonalThemeByDefault($setup))->apply();
        return $inserts;
    }
}
