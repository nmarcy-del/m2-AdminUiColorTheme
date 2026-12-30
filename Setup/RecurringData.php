<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Setup;

use Del001\AdminUiColorSwap\Model\PersonalTheme;
use Magento\Framework\Setup\InstallDataInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;

/**
 * A role without a stored rule for the personal theme can inherit it from the Del001 menu: always when
 * it has no refusal at all, and before Magento 2.4.8 as soon as another role has a rule for it. Store
 * the refusal. Not a data patch: roles saved while this module is disabled lose the rule again.
 */
class RecurringData implements InstallDataInterface
{
    public function install(ModuleDataSetupInterface $setup, ModuleContextInterface $context): void
    {
        $connection = $setup->getConnection();
        $table = $setup->getTable('authorization_rule');
        $roles = $connection->fetchCol($connection->select()->distinct()->from($table, ['role_id']));
        $settled = $connection->fetchCol($connection->select()->distinct()->from($table, ['role_id'])
            ->where('resource_id = ?', PersonalTheme::ACL_RESOURCE)
            ->orWhere("resource_id = 'Magento_Backend::all' AND permission = 'allow'"));
        $missing = array_diff($roles, $settled);
        if ($missing) {
            $connection->insertMultiple($table, array_map(static fn ($role): array => [
                'role_id' => $role, 'resource_id' => PersonalTheme::ACL_RESOURCE, 'privileges' => '', 'permission' => 'deny',
            ], array_values($missing)));
        }
    }
}
