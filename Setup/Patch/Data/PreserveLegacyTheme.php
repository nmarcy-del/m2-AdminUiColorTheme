<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Setup\Patch\Data;

use Magento\Config\Model\Config\Reader\Source\Deployed\SettingChecker;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Preserve the V1 palette on upgrade; never rewrite existing configuration.
 * This one-time patch deliberately reads persisted/deployed values, not XML defaults.
 */
final class PreserveLegacyTheme implements DataPatchInterface
{
    private const MODULE = 'Del001_AdminUiColorSwap';
    private const PRESET = 'ui_theme/theme/preset';
    private const LEGACY = [
        'ui_theme/custom_theme/use_custom_theme',
        'ui_theme/custom_theme/main_color',
        'ui_theme/custom_theme/secondary_color',
        'ui_theme/custom_theme/tertiary_color',
        'ui_theme/custom_theme/main_font_color',
        'ui_theme/custom_theme/secondary_font_color',
        'ui_theme/preset_theme/use_preset_theme',
        'ui_theme/preset_theme/theme_selection',
    ];
    // Freeze the V2.0.0 paths for this migration; later fields are not evidence of V2.0.0.
    private const V2 = [
        'ui_theme/admin_branding/background', 'ui_theme/admin_branding/logo',
        'ui_theme/appearance/surface_background', 'ui_theme/appearance/text_color',
        'ui_theme/appearance/border_color', 'ui_theme/appearance/link_color',
        'ui_theme/appearance/accent_color', 'ui_theme/appearance/link_hover_color',
        'ui_theme/appearance/surface_alternate_background', 'ui_theme/appearance/heading_text',
        'ui_theme/appearance/muted_text',
        'ui_theme/navigation/background', 'ui_theme/navigation/active_background',
        'ui_theme/navigation/text_color', 'ui_theme/navigation/active_text',
        'ui_theme/controls/input_background', 'ui_theme/controls/input_text',
        'ui_theme/controls/input_border', 'ui_theme/controls/button_background',
        'ui_theme/controls/button_hover_background', 'ui_theme/controls/button_text',
        'ui_theme/controls/secondary_button_background', 'ui_theme/controls/secondary_button_text',
        'ui_theme/grids/header_background', 'ui_theme/grids/header_text',
        'ui_theme/grids/row_background', 'ui_theme/grids/alternate_background',
        'ui_theme/grids/hover_background', 'ui_theme/grids/selected_background',
        'ui_theme/grids/text_color', 'ui_theme/grids/border_color', 'ui_theme/grids/filter_background',
        'ui_theme/dialogs/background', 'ui_theme/dialogs/text_color', 'ui_theme/dialogs/overlay_color',
        'ui_theme/login_branding/background', 'ui_theme/login_branding/panel_background',
        'ui_theme/login_branding/text_color', 'ui_theme/login_branding/border_color',
        'ui_theme/login_branding/input_background', 'ui_theme/login_branding/input_text',
        'ui_theme/login_branding/input_border', 'ui_theme/login_branding/accent_color',
        'ui_theme/login_branding/button_hover_background', 'ui_theme/login_branding/button_text',
        'ui_theme/login_branding/link_color', 'ui_theme/login_branding/link_hover_color',
        'ui_theme/login_branding/footer_text', 'ui_theme/login_branding/title',
        'ui_theme/login_branding/title_alignment', 'ui_theme/login_branding/logo',
    ];

    public function __construct(
        private ModuleDataSetupInterface $setup,
        private SettingChecker $settingChecker
    ) {
    }

    public function apply()
    {
        $connection = $this->setup->getConnection();
        $configTable = $this->setup->getTable('core_config_data');
        $scope = ScopeConfigInterface::SCOPE_TYPE_DEFAULT;
        $paths = array_merge([self::PRESET], self::LEGACY, self::V2);
        $stored = array_fill_keys($connection->fetchCol(
            $connection->select()->from($configTable, ['path'])
                ->where('scope = ?', $scope)
                ->where('scope_id = ?', 0)
                ->where('path IN (?)', $paths)
        ), true);

        // Even NULL/empty/invalid persisted values are existing choices. Never normalize them here.
        $configured = fn (string $path): bool => isset($stored[$path])
            || $this->settingChecker->isReadOnly($path, $scope);
        if ($configured(self::PRESET)) {
            return $this;
        }
        foreach (self::V2 as $path) {
            if ($configured($path)) {
                // Preserve already-configured pre-release V2 installations without a saved preset.
                return $this;
            }
        }

        // module.xml no longer declares setup_version: the old registry row remains
        // evidence of a V1 installation even if its settings were never saved.
        $previous = $connection->fetchOne(
            $connection->select()->from($this->setup->getTable('setup_module'), ['module'])
                ->where('module = ?', self::MODULE)
        ) === self::MODULE;
        foreach (self::LEGACY as $path) {
            if ($configured($path)) {
                $previous = true;
                break;
            }
        }
        if ($previous) {
            // An existing unique (scope, scope_id, path) row wins, even in a concurrent insert.
            // On duplicate, assign only the identical numeric scope ID; never replace the value or path.
            $connection->insertOnDuplicate($configTable, [
                'scope' => $scope,
                'scope_id' => 0,
                'path' => self::PRESET,
                'value' => 'legacy',
            ], ['scope_id']);
        }
        // Fresh install: the untouched XML default selects green.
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
