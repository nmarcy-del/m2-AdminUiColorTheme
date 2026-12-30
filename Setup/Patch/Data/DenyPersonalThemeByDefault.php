<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Before Magento 2.4.8, a restricted role with no stored rule for a new resource inherits its parent
 * (the Del001 menu) as soon as any other role is saved. Store the refusal Magento would have stored.
 */
final class DenyPersonalThemeByDefault implements DataPatchInterface
{
    private const RESOURCE = 'Del001_AdminUiColorSwap::personal_theme';

    public function __construct(private ModuleDataSetupInterface $setup) {}

    public function apply(): self
    {
        $connection = $this->setup->getConnection();
        $table = $this->setup->getTable('authorization_rule');
        // Every restricted role stores a refusal of the root resource; full-access roles do not.
        $restricted = $connection->fetchCol($connection->select()->distinct()->from($table, ['role_id'])
            ->where('resource_id = ?', 'Magento_Backend::all')->where('permission = ?', 'deny'));
        $decided = $connection->fetchCol($connection->select()->distinct()->from($table, ['role_id'])
            ->where('resource_id = ?', self::RESOURCE));
        $missing = array_diff($restricted, $decided);
        if ($missing) {
            $connection->insertMultiple($table, array_map(static fn ($role): array => [
                'role_id' => $role, 'resource_id' => self::RESOURCE, 'privileges' => '', 'permission' => 'deny',
            ], array_values($missing)));
        }
        return $this;
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
