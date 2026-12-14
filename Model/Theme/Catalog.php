<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Model\Theme;

/** The shared, finite vocabulary for configuration, rendering and previews. */
final class Catalog
{
    public const PRESET_PATH = 'ui_theme/theme/preset';
    public const LEGACY = 'legacy';

    // Keys are stable CSS token names; values are global Magento config paths.
    public const ADMIN = [
        'page-background' => 'ui_theme/admin_branding/background',
        'surface-background' => 'ui_theme/appearance/surface_background',
        'content-text' => 'ui_theme/appearance/text_color',
        'border' => 'ui_theme/appearance/border_color',
        'link' => 'ui_theme/appearance/link_color',
        'accent' => 'ui_theme/appearance/accent_color',
        'link-hover' => 'ui_theme/appearance/link_hover_color',
        'surface-alternate-background' => 'ui_theme/appearance/surface_alternate_background',
        'heading-text' => 'ui_theme/appearance/heading_text',
        'muted-text' => 'ui_theme/appearance/muted_text',
        'menu-background' => 'ui_theme/navigation/background',
        'menu-active-background' => 'ui_theme/navigation/active_background',
        'menu-text' => 'ui_theme/navigation/text_color',
        'menu-active-text' => 'ui_theme/navigation/active_text',
        'input-background' => 'ui_theme/controls/input_background',
        'input-text' => 'ui_theme/controls/input_text',
        'input-border' => 'ui_theme/controls/input_border',
        'button-background' => 'ui_theme/controls/button_background',
        'button-hover-background' => 'ui_theme/controls/button_hover_background',
        'button-text' => 'ui_theme/controls/button_text',
        'secondary-button-background' => 'ui_theme/controls/secondary_button_background',
        'secondary-button-text' => 'ui_theme/controls/secondary_button_text',
        'grid-header-background' => 'ui_theme/grids/header_background',
        'grid-header-text' => 'ui_theme/grids/header_text',
        'grid-row-background' => 'ui_theme/grids/row_background',
        'grid-alternate-background' => 'ui_theme/grids/alternate_background',
        'grid-hover-background' => 'ui_theme/grids/hover_background',
        'grid-selected-background' => 'ui_theme/grids/selected_background',
        'grid-text' => 'ui_theme/grids/text_color',
        'grid-border' => 'ui_theme/grids/border_color',
        'grid-filter-background' => 'ui_theme/grids/filter_background',
        'dialog-background' => 'ui_theme/dialogs/background',
        'dialog-text' => 'ui_theme/dialogs/text_color',
        'dialog-overlay' => 'ui_theme/dialogs/overlay_color',
    ];

    public const LOGIN = [
        'login-background' => 'ui_theme/login_branding/background',
        'login-panel-background' => 'ui_theme/login_branding/panel_background',
        'login-text' => 'ui_theme/login_branding/text_color',
        'login-border' => 'ui_theme/login_branding/border_color',
        'login-input-background' => 'ui_theme/login_branding/input_background',
        'login-input-text' => 'ui_theme/login_branding/input_text',
        'login-input-border' => 'ui_theme/login_branding/input_border',
        'login-button-background' => 'ui_theme/login_branding/accent_color',
        'login-button-hover-background' => 'ui_theme/login_branding/button_hover_background',
        'login-button-text' => 'ui_theme/login_branding/button_text',
        'login-link' => 'ui_theme/login_branding/link_color',
        'login-link-hover' => 'ui_theme/login_branding/link_hover_color',
        'login-footer-text' => 'ui_theme/login_branding/footer_text',
    ];

    public const LEGACY_FLAGS = [
        'ui_theme/custom_theme/use_custom_theme',
        'ui_theme/preset_theme/use_preset_theme',
        'ui_theme/preset_theme/theme_selection',
    ];

    // Historical roles deliberately fan out to the corresponding V2 tokens.
    public const LEGACY_COLORS = [
        'ui_theme/custom_theme/main_color' => ['#41362f', ['menu-background', 'grid-header-background', 'button-hover-background']],
        'ui_theme/custom_theme/secondary_color' => ['#eb5302', ['menu-active-background']],
        'ui_theme/custom_theme/tertiary_color' => ['#4a4542', ['button-background', 'accent']],
        'ui_theme/custom_theme/main_font_color' => ['#f7f3eb', ['menu-text', 'grid-header-text']],
        'ui_theme/custom_theme/secondary_font_color' => ['#fff', ['button-text']],
    ];

    public const NATIVE_EXTENDED_PRESETS = [
        'native-extended-red', 'native-extended-green', 'native-extended-blue', 'native-extended-orange',
    ];

    public const PRESETS = [
        'native', ...self::NATIVE_EXTENDED_PRESETS,
        'light', 'dark', 'red', 'blue', 'orange', 'green', 'dark-red', 'dark-green',
        'atom-dark-red', 'atom-dark-green', 'atom-dark-blue', 'atom-dark-purple', 'atom-dark-orange',
        'nord-red', 'nord-green', 'nord-blue', 'nord-yellow', 'nord-frost',
        'carbon-red', 'carbon-green', 'carbon-blue',
        'atom-light-red', 'atom-light-green', 'atom-light-blue',
        'nord-snow-red', 'nord-snow-green', 'nord-snow-blue',
        'porcelain-red', 'porcelain-green', 'porcelain-blue',
        'sandstone-red', 'sandstone-green', 'sandstone-blue',
        'mint-red', 'mint-green', 'mint-blue',
        'moonlight-red', 'moonlight-green', 'moonlight-blue',
        'moonlight-ii-red', 'moonlight-ii-green', 'moonlight-ii-blue',
        'amethyst-red', 'amethyst-green', 'amethyst-blue',
        'forest-night-red', 'forest-night-green', 'forest-night-blue',
        'obsidian-red', 'obsidian-green', 'obsidian-blue',
    ];

    /** V2 variants share an environment navigation accent, independent of their surface family. */
    public static function palette(string $preset, bool $legacy = false): array
    {
        $palette = self::basePalette($preset, $legacy);
        $nativeExtended = in_array($preset, self::NATIVE_EXTENDED_PRESETS, true);
        if ($legacy || (!$palette && !$nativeExtended)) { return $palette; }

        // Two shades of the same hue, both readable with white text. Keep the
        // existing public preset IDs and config paths (including menu overrides).
        $navigation = [
            'Default' => ['#294d8c', '#3865ac'],
            'Blue' => ['#294d8c', '#3865ac'],
            'Red' => ['#88303f', '#a64250'],
            'Green' => ['#20583d', '#30734f'],
            'Orange' => ['#843d14', '#a34d1b'],
            'Purple' => ['#623782', '#7a4aa0'],
            'Yellow' => ['#6a4d12', '#85631b'],
            'Frost' => ['#245b70', '#307587'],
        ];
        $accent = self::presetGroups()[$preset]['accent'] ?? 'Default';
        [$rail, $panel] = $navigation[$accent] ?? $navigation['Default'];
        if ($nativeExtended) {
            // Environment accents only: leave all other Magento component roles unset.
            $palette = [
                'button-background' => $panel, 'button-hover-background' => $rail,
                'button-text' => '#ffffff',
            ];
        }
        return array_replace($palette, [
            'menu-background' => $rail, 'menu-active-background' => $panel,
            'menu-text' => '#ffffff', 'menu-active-text' => '#ffffff',
        ]);
    }

    /** @return array<string, string> Native and historical palettes may be partial. */
    private static function basePalette(string $preset, bool $legacy): array
    {
        if ($preset === 'native') {
            return [];
        }
        // Preserve historical assignments only for configurations still resolved through V1.
        $colors = [
            'red' => ['#BD1616', '#D52F2F', '#FF2626', '#FF2626'],
            'blue' => ['#5680E9', '#7799ed', '#8860D0', '#8860D0'],
            'orange' => ['#EA5C2B', '#FF7F3F', '#FF7F3F', '#c4ac4c'],
            'green' => ['#064635', '#519259', '#519259', '#F0BB62'],
        ];
        if (isset($colors[$preset])) {
            [$menu, $active, $button, $accent] = $colors[$preset];
            $historical = [
                'menu-background' => $menu,
                'menu-active-background' => $active,
                'menu-text' => '#fff',
                'grid-header-background' => $menu,
                'grid-header-text' => '#fff',
                'button-background' => $button,
                'button-hover-background' => $menu,
                'button-text' => '#fff',
                'accent' => $accent,
            ];
            if ($legacy) { return $historical; }
            $accent = ['red' => '#9c2639', 'blue' => '#2455a2', 'orange' => '#9a3f0b', 'green' => '#21613d'][$preset];
            return array_replace(self::basePalette('light', false), [
                'accent' => $accent, 'link' => $accent, 'link-hover' => '#263445',
                'menu-active-background' => $accent, 'button-background' => $accent,
                'button-hover-background' => $accent,
            ]);
        }
        if ($preset === 'light') {
            return [
                'page-background' => '#f1f5f9', 'surface-background' => '#ffffff',
                'content-text' => '#263445', 'border' => '#cbd5e1',
                'link' => '#1d4ed8', 'accent' => '#1d4ed8',
                'muted-text' => '#475569', 'heading-text' => '#263445',
                'surface-alternate-background' => '#e2e8f0', 'link-hover' => '#1e40af', 'menu-active-text' => '#f8fafc',
                'menu-background' => '#1e293b', 'menu-active-background' => '#334155', 'menu-text' => '#f8fafc',
                'input-background' => '#ffffff', 'input-text' => '#263445', 'input-border' => '#94a3b8',
                'button-background' => '#1d4ed8', 'button-hover-background' => '#1e40af', 'button-text' => '#ffffff',
                'secondary-button-background' => '#e2e8f0', 'secondary-button-text' => '#263445',
                'grid-header-background' => '#334155', 'grid-header-text' => '#ffffff',
                'grid-row-background' => '#ffffff', 'grid-alternate-background' => '#f1f5f9',
                'grid-hover-background' => '#e2e8f0', 'grid-selected-background' => '#dbeafe',
                'grid-text' => '#263445', 'grid-border' => '#cbd5e1', 'grid-filter-background' => '#e2e8f0',
                'dialog-background' => '#ffffff', 'dialog-text' => '#263445', 'dialog-overlay' => '#0f172a',
            ];
        }
        if (in_array($preset, ['dark-red', 'dark-green'], true)) {
            $accent = $preset === 'dark-red' ? '#e9959d' : '#9dd5aa';
            return array_replace(self::basePalette('dark', false), [
                'accent' => $accent, 'link' => $accent, 'link-hover' => '#f1f5f9',
                'menu-active-background' => $accent, 'menu-active-text' => '#10141c',
                'button-background' => $accent, 'button-hover-background' => $accent, 'button-text' => '#10141c',
            ]);
        }
        if ($preset === 'dark') {
            return [
                'page-background' => '#151922', 'surface-background' => '#222a37',
                'content-text' => '#e5e7eb', 'border' => '#526077',
                'link' => '#93c5fd', 'accent' => '#93c5fd',
                'muted-text' => '#b5c1d1', 'heading-text' => '#f1f5f9',
                'surface-alternate-background' => '#293345', 'link-hover' => '#bfdbfe', 'menu-active-text' => '#f8fafc',
                'menu-background' => '#10141c', 'menu-active-background' => '#334155', 'menu-text' => '#f8fafc',
                'input-background' => '#171e29', 'input-text' => '#e5e7eb', 'input-border' => '#64748b',
                'button-background' => '#1d4ed8', 'button-hover-background' => '#1e40af', 'button-text' => '#ffffff',
                'secondary-button-background' => '#334155', 'secondary-button-text' => '#f8fafc',
                'grid-header-background' => '#303c50', 'grid-header-text' => '#ffffff',
                'grid-row-background' => '#222a37', 'grid-alternate-background' => '#293345',
                'grid-hover-background' => '#344258', 'grid-selected-background' => '#294673',
                'grid-text' => '#e5e7eb', 'grid-border' => '#526077', 'grid-filter-background' => '#293345',
                'dialog-background' => '#222a37', 'dialog-text' => '#e5e7eb', 'dialog-overlay' => '#080b10',
            ];
        }
        $families = [
            'atom-dark' => ['#282c34', '#21252b', '#2c313c', '#c5ccd8', '#aab3c2', '#e6eaf0', '#657080', '#191d23', '#303744'],
            'nord' => ['#2e3440', '#3b4252', '#434c5e', '#eceff4', '#d8dee9', '#eceff4', '#7b879d', '#252b36', '#4c566a'],
            'carbon' => ['#161b22', '#1f2630', '#273142', '#e6edf3', '#aeb9c7', '#f0f6fc', '#647083', '#10151c', '#303b4b'],
            'atom-light' => ['#f5f6f8', '#ffffff', '#e8ecf2', '#29313f', '#4b5565', '#202938', '#8b96a8', '#e1e6ed', '#d6e0ed'],
            'nord-snow' => ['#eceff4', '#ffffff', '#e1e6ef', '#2e3440', '#475267', '#2e3440', '#8692a6', '#d8dee9', '#d0dbea'],
            'porcelain' => ['#f6f8fa', '#ffffff', '#e8edf2', '#202b38', '#475569', '#172331', '#8797a8', '#e1e9ef', '#d6e3ed'],
            'sandstone' => ['#f7f1e8', '#fffaf3', '#ede4d6', '#392f29', '#594b40', '#2f251e', '#a08c77', '#e8daca', '#e6d7c5'],
            'mint' => ['#eef6f2', '#ffffff', '#e0eee6', '#243a32', '#40594e', '#20372d', '#869e90', '#dbeae1', '#cde4d6'],
            'moonlight' => ['#191f28', '#1f2730', '#374656', '#dce6f2', '#b8c7d8', '#eef4fb', '#75869b', '#141a23', '#3b4b60'],
            'moonlight-ii' => ['#202335', '#262a40', '#303650', '#d9e2ff', '#b8c3e4', '#eff2ff', '#7783aa', '#191c2d', '#3a4566'],
            'amethyst' => ['#241e32', '#2c253d', '#39304c', '#eae1f7', '#c4b6d7', '#f5edff', '#817398', '#1c1729', '#49365e'],
            'forest-night' => ['#17251f', '#203229', '#2b4035', '#e0eee4', '#b4cbbd', '#eff8f1', '#738f7d', '#122019', '#34513f'],
            'obsidian' => ['#151515', '#202020', '#303030', '#e8e8e8', '#bcbcbc', '#fafafa', '#777777', '#101010', '#414141'],
        ];
        $accents = [
            'atom-dark-red' => ['atom-dark', '#e06c75', '#f28b93'],
            'atom-dark-green' => ['atom-dark', '#98c379', '#b1d99a'],
            'atom-dark-blue' => ['atom-dark', '#61afef', '#82c5ff'],
            'atom-dark-purple' => ['atom-dark', '#c678dd', '#dfa0ef'],
            'atom-dark-orange' => ['atom-dark', '#d19a66', '#e8b88b'],
            'nord-red' => ['nord', '#bf616a', '#ffb4ba'],
            'nord-green' => ['nord', '#a3be8c', '#b9d5a3'],
            'nord-blue' => ['nord', '#81a1c1', '#a9c9ee'],
            'nord-yellow' => ['nord', '#ebcb8b', '#ebcb8b'],
            'nord-frost' => ['nord', '#88c0d0', '#a4d9e6'],
            'carbon-red' => ['carbon', '#ff7b72', '#ff7b72'],
            'carbon-green' => ['carbon', '#56d364', '#56d364'],
            'carbon-blue' => ['carbon', '#79c0ff', '#79c0ff'],
            'atom-light-red' => ['atom-light', '#9c2639', '#902437'],
            'atom-light-green' => ['atom-light', '#21613d', '#205735'],
            'atom-light-blue' => ['atom-light', '#2455a2', '#204b94'],
            'nord-snow-red' => ['nord-snow', '#9c2639', '#902437'],
            'nord-snow-green' => ['nord-snow', '#21613d', '#205735'],
            'nord-snow-blue' => ['nord-snow', '#2455a2', '#204b94'],
            'porcelain-red' => ['porcelain', '#9c2639', '#902437'],
            'porcelain-green' => ['porcelain', '#21613d', '#205735'],
            'porcelain-blue' => ['porcelain', '#2455a2', '#204b94'],
            'sandstone-red' => ['sandstone', '#9c2639', '#902437'],
            'sandstone-green' => ['sandstone', '#21613d', '#205735'],
            'sandstone-blue' => ['sandstone', '#2455a2', '#204b94'],
            'mint-red' => ['mint', '#9c2639', '#902437'],
            'mint-green' => ['mint', '#21613d', '#205735'],
            'mint-blue' => ['mint', '#2455a2', '#204b94'],
            'moonlight-red' => ['moonlight', '#e9959d', '#ffb4ba'],
            'moonlight-green' => ['moonlight', '#9dd5aa', '#bce9c5'],
            'moonlight-blue' => ['moonlight', '#8fb9f6', '#b8d6ff'],
            'moonlight-ii-red' => ['moonlight-ii', '#e9959d', '#ffb4ba'],
            'moonlight-ii-green' => ['moonlight-ii', '#9dd5aa', '#bce9c5'],
            'moonlight-ii-blue' => ['moonlight-ii', '#8fb9f6', '#b8d6ff'],
            'amethyst-red' => ['amethyst', '#e9959d', '#ffb4ba'],
            'amethyst-green' => ['amethyst', '#9dd5aa', '#bce9c5'],
            'amethyst-blue' => ['amethyst', '#8fb9f6', '#b8d6ff'],
            'forest-night-red' => ['forest-night', '#e9959d', '#ffb4ba'],
            'forest-night-green' => ['forest-night', '#9dd5aa', '#bce9c5'],
            'forest-night-blue' => ['forest-night', '#8fb9f6', '#b8d6ff'],
            'obsidian-red' => ['obsidian', '#e9959d', '#ffb4ba'],
            'obsidian-green' => ['obsidian', '#9dd5aa', '#bce9c5'],
            'obsidian-blue' => ['obsidian', '#8fb9f6', '#b8d6ff'],
        ];
        if (isset($accents[$preset])) {
            [$family, $accent, $link] = $accents[$preset];
            [$page, $surface, $alt, $text, $muted, $heading, $border, $menu, $selected] = $families[$family];
            $light = in_array($family, ['atom-light', 'nord-snow', 'porcelain', 'sandstone', 'mint'], true);
            $accentText = $light ? '#ffffff' : '#10141c';
            return [
                'page-background' => $page, 'surface-background' => $surface,
                'content-text' => $text, 'border' => $border, 'link' => $link, 'accent' => $link,
                'muted-text' => $muted, 'heading-text' => $heading, 'surface-alternate-background' => $alt,
                'link-hover' => $heading, 'menu-background' => $menu,
                'menu-active-background' => $accent, 'menu-text' => $heading, 'menu-active-text' => $accentText,
                'input-background' => $page, 'input-text' => $text, 'input-border' => $border,
                'button-background' => $accent, 'button-hover-background' => $link, 'button-text' => $accentText,
                'secondary-button-background' => $alt, 'secondary-button-text' => $heading,
                'grid-header-background' => $alt, 'grid-header-text' => $heading,
                'grid-row-background' => $surface, 'grid-alternate-background' => $page,
                'grid-hover-background' => $alt, 'grid-selected-background' => $selected,
                'grid-text' => $text, 'grid-border' => $border, 'grid-filter-background' => $alt,
                'dialog-background' => $surface, 'dialog-text' => $text, 'dialog-overlay' => $light ? '#667085' : '#080b10',
            ];
        }
        return [];
    }

    /** Stable UI grouping, separate from persisted preset IDs. */
    public static function presetGroups(): array
    {
        $groups = [
            'native' => ['mode' => 'light', 'family' => 'Native Magento', 'accent' => 'Native'],
            'light' => ['mode' => 'light', 'family' => 'Core Light', 'accent' => 'Default'],
            'dark' => ['mode' => 'dark', 'family' => 'Core Dark', 'accent' => 'Blue'],
            'dark-red' => ['mode' => 'dark', 'family' => 'Core Dark', 'accent' => 'Red'],
            'dark-green' => ['mode' => 'dark', 'family' => 'Core Dark', 'accent' => 'Green'],
        ];
        foreach (self::NATIVE_EXTENDED_PRESETS as $preset) {
            $groups[$preset] = [
                'mode' => 'light', 'family' => 'Native Extended',
                'accent' => ucfirst(substr($preset, strlen('native-extended-'))),
                'nativeBranding' => true,
            ];
        }
        foreach (['red', 'blue', 'orange', 'green'] as $color) {
            $groups[$color] = ['mode' => 'light', 'family' => 'Core Light', 'accent' => ucfirst($color)];
        }
        $families = [
            'moonlight-ii' => ['dark', 'Moonlight II'],
            'forest-night' => ['dark', 'Forest Night'],
            'atom-light' => ['light', 'Atom Light'],
            'atom-dark' => ['dark', 'Atom Dark'],
            'nord-snow' => ['light', 'Nord Snow'],
            'porcelain' => ['light', 'Porcelain'],
            'sandstone' => ['light', 'Sandstone'],
            'moonlight' => ['dark', 'Moonlight'],
            'amethyst' => ['dark', 'Amethyst'],
            'obsidian' => ['dark', 'Obsidian'],
            'carbon' => ['dark', 'Carbon'],
            'nord' => ['dark', 'Nord'],
            'mint' => ['light', 'Mint'],
        ];
        foreach (self::PRESETS as $preset) {
            foreach ($families as $prefix => [$mode, $family]) {
                if (str_starts_with($preset, $prefix . '-')) {
                    $groups[$preset] = ['mode' => $mode, 'family' => $family,
                        'accent' => ucfirst(substr($preset, strlen($prefix) + 1))];
                    break;
                }
            }
        }
        return $groups;
    }

    /** Full V2 presets supply sign-in colors; Native and Native Extended leave them unset. */
    public static function loginPalette(string $preset): array
    {
        $admin = self::palette($preset);
        if (!$admin || in_array($preset, self::NATIVE_EXTENDED_PRESETS, true)) { return []; }
        $roles = [
            'login-background' => 'page-background', 'login-panel-background' => 'surface-background',
            'login-text' => 'content-text', 'login-border' => 'border',
            'login-input-background' => 'input-background', 'login-input-text' => 'input-text',
            'login-input-border' => 'input-border', 'login-button-background' => 'button-background',
            'login-button-hover-background' => 'button-hover-background', 'login-button-text' => 'button-text',
            'login-link' => 'link', 'login-link-hover' => 'link-hover', 'login-footer-text' => 'muted-text',
        ];
        return array_map(static fn (string $role): string => $admin[$role], $roles);
    }

    /** @return string[] */
    public static function configurationPaths(): array
    {
        return array_values(array_unique(array_merge(
            [self::PRESET_PATH], self::LEGACY_FLAGS, array_keys(self::LEGACY_COLORS),
            array_values(self::ADMIN), array_values(self::LOGIN)
        )));
    }
}
