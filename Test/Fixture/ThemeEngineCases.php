<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Test\Fixture;

use Del001\AdminUiColorSwap\Model\Theme\Catalog;
use Del001\AdminUiColorSwap\Model\Theme\CssVariables;
use Del001\AdminUiColorSwap\Model\Theme\Resolver;
use Del001\AdminUiColorSwap\Model\Theme\Stylesheet;

/** Shared, dependency-free assertions for standalone PHP and PHPUnit. */
final class ThemeEngineCases
{
    /** @return array<string, callable(callable): void> */
    public static function cases(): array
    {
        $resolver = new Resolver();
        $preset = Catalog::PRESET_PATH;
        [$custom, $enabled, $selection] = Catalog::LEGACY_FLAGS;

        return [
            'native emits no CSS' => static function (callable $same) use ($resolver, $preset): void {
                $r = $resolver->resolve([$preset => 'native']);
                $same([], $r['admin']);
                $same([], $r['login']);
                $same('', Stylesheet::admin($r['admin']));
                $same('', Stylesheet::login($r['login']));
            },
            'legacy custom wins over preset' => static function (callable $same) use ($resolver, $custom, $enabled, $selection): void {
                $r = $resolver->resolve([$custom => '1', $enabled => '1', $selection => 'red',
                    'ui_theme/custom_theme/main_color' => ' #064635 ',
                    'ui_theme/custom_theme/secondary_color' => '#519258',
                    'ui_theme/custom_theme/tertiary_color' => '#074a38']);
                $same('legacy_custom', $r['source']);
                $same('#064635', $r['admin']['menu-background']);
                $same('#064635', $r['admin']['grid-header-background']);
                $same('#064635', $r['admin']['button-hover-background']);
                $same('#519258', $r['admin']['menu-active-background']);
                $same('#074a38', $r['admin']['button-background']);
                $same([], $r['login']);
            },
            'legacy invalid and empty colors use historic CSS defaults' => static function (callable $same) use ($resolver, $custom): void {
                $r = $resolver->resolve([$custom => true, 'ui_theme/custom_theme/main_color' => '#fff;bad',
                    'ui_theme/custom_theme/secondary_color' => '', 'ui_theme/custom_theme/main_font_color' => ['#fff']]);
                $same('#41362f', $r['admin']['menu-background']);
                $same('#eb5302', $r['admin']['menu-active-background']);
                $same('#f7f3eb', $r['admin']['menu-text']);
            },
            'legacy presets preserve known palettes' => static function (callable $same) use ($resolver, $enabled, $selection): void {
                foreach (['red' => '#BD1616', 'blue' => '#5680E9', 'orange' => '#EA5C2B', 'green' => '#064635'] as $name => $menu) {
                    $r = $resolver->resolve([$enabled => 1, $selection => $name]);
                    $same($name, $r['preset']);
                    $same($menu, $r['admin']['menu-background']);
                    $same([], $r['login']);
                }
            },
            'legacy disabled and unknown preset are native' => static function (callable $same) use ($resolver, $custom, $enabled, $selection): void {
                $same([], $resolver->resolve([$custom => '0', $enabled => '0', $selection => 'red'])['admin']);
                $same([], $resolver->resolve([$enabled => '1', $selection => '../dark'])['admin']);
                $same([], $resolver->resolve([$enabled => '1', $selection => ['red']])['admin']);
            },
            'explicit preset ignores obsolete flags and legacy palette overrides' => static function (callable $same) use ($resolver, $preset, $custom): void {
                $r = $resolver->resolve([$preset => 'dark', $custom => '1', 'ui_theme/custom_theme/main_color' => '#f00']);
                $same('preset', $r['source']);
                $same(Catalog::palette('dark'), $r['admin']);
                $same(Catalog::loginPalette('dark'), $r['login']);
            },
            'blank custom field inherits selected preset' => static function (callable $same) use ($resolver, $preset): void {
                $r = $resolver->resolve([$preset => 'dark', Catalog::ADMIN['page-background'] => '',
                    Catalog::ADMIN['grid-text'] => ' #fff ', Catalog::ADMIN['grid-row-background'] => '#bad;evil']);
                $same('#151922', $r['admin']['page-background']);
                $same('#fff', $r['admin']['grid-text']);
                $same('#222a37', $r['admin']['grid-row-background']);
            },
            'existing V2 branding remains independent' => static function (callable $same) use ($resolver, $preset): void {
                $r = $resolver->resolve([$preset => 'native', 'ui_theme/admin_branding/background' => '#eb2aeb',
                    'ui_theme/login_branding/background' => '#123', 'ui_theme/login_branding/accent_color' => '#456',
                    'ui_theme/login_branding/text_color' => '#789', 'ui_theme/login_branding/panel_background' => '#abc']);
                $same(['page-background' => '#eb2aeb'], $r['admin']);
                $same(['login-background' => '#123', 'login-panel-background' => '#abc', 'login-text' => '#789', 'login-button-background' => '#456'], $r['login']);
            },
            'invalid explicit preset never loads legacy or arbitrary tokens' => static function (callable $same) use ($resolver, $preset, $custom): void {
                foreach (['../evil', ['dark'], false] as $invalid) {
                    $r = $resolver->resolve([$preset => $invalid, $custom => '1']);
                    $same('invalid_preset', $r['source']);
                    $same([], $r['admin']);
                }
            },
            'palette and rule catalog integrity' => static function (callable $same): void {
                $same(array_keys(Catalog::ADMIN), array_keys(Stylesheet::adminRules()));
                $same(array_keys(Catalog::LOGIN), array_keys(Stylesheet::loginRules()));
                $same(count(Catalog::ADMIN), count(Catalog::palette('dark')));
                $same(count(Catalog::ADMIN), count(Catalog::palette('light')));
                $paths = array_merge(array_values(Catalog::ADMIN), array_values(Catalog::LOGIN));
                $same(count($paths), count(array_unique($paths)));
                foreach (Catalog::PRESETS as $name) {
                    foreach (Catalog::palette($name) as $token => $color) {
                        $same(true, isset(Catalog::ADMIN[$token]));
                        $same(1, preg_match('/\A#(?:[0-9a-f]{3}|[0-9a-f]{6})\z/i', $color));
                    }
                }
            },
            'all full themes supply complete admin and sign-in palettes with readable role pairs' => static function (callable $same): void {
                $luminance = static function (string $hex): float {
                    $rgb = array_map(static function (string $channel): float {
                        $v = hexdec($channel) / 255;
                        return $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
                    }, str_split(substr($hex, 1), 2));
                    return 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2];
                };
                $pairs = [
                    ['content-text', 'page-background'], ['content-text', 'surface-background'],
                    ['muted-text', 'page-background'], ['muted-text', 'surface-background'],
                    ['muted-text', 'surface-alternate-background'], ['heading-text', 'surface-background'],
                    ['link', 'page-background'], ['link', 'surface-background'], ['link', 'surface-alternate-background'],
                    ['link-hover', 'surface-background'], ['heading-text', 'page-background'],
                    ['menu-text', 'menu-background'], ['menu-active-text', 'menu-active-background'],
                    ['content-text', 'surface-alternate-background'], ['heading-text', 'surface-alternate-background'],
                    ['grid-text', 'grid-filter-background'],
                    ['button-text', 'button-background'], ['button-text', 'button-hover-background'],
                    ['secondary-button-text', 'secondary-button-background'], ['input-text', 'input-background'],
                    ['grid-header-text', 'grid-header-background'], ['grid-text', 'grid-row-background'],
                    ['grid-text', 'grid-alternate-background'], ['grid-text', 'grid-hover-background'],
                    ['grid-text', 'grid-selected-background'], ['dialog-text', 'dialog-background'],
                    ['login-text', 'login-panel-background'], ['login-input-text', 'login-input-background'],
                    ['login-button-text', 'login-button-background'], ['login-button-text', 'login-button-hover-background'],
                    ['login-link', 'login-panel-background'], ['login-link-hover', 'login-panel-background'],
                    ['login-footer-text', 'login-background'],
                ];
                $count = 0;
                foreach (Catalog::PRESETS as $name) {
                    if ($name === 'native' || in_array($name, Catalog::NATIVE_EXTENDED_PRESETS, true)) { continue; }
                    ++$count;
                    $admin = Catalog::palette($name);
                    $login = Catalog::loginPalette($name);
                    $same(count(Catalog::ADMIN), count($admin));
                    $same(count(Catalog::LOGIN), count($login));
                    $palette = $admin + $login;
                    foreach ($pairs as [$fg, $bg]) {
                        $a = $luminance($palette[$fg]); $b = $luminance($palette[$bg]);
                        $ratio = (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
                        if ($ratio < 4.5) { throw new \RuntimeException("$name $fg/$bg: $ratio"); }
                        $same(true, $ratio >= 4.5);
                    }
                }
                $same(count(Catalog::PRESETS) - 1 - count(Catalog::NATIVE_EXTENDED_PRESETS), $count);
                $same(56, count(Catalog::presetGroups()));
                $same([], array_diff(Catalog::PRESETS, array_keys(Catalog::presetGroups())));
            },
            'Native Extended changes only environment navigation and primary action colors' => static function (callable $same) use ($resolver, $preset): void {
                $roles = ['button-background', 'button-hover-background', 'button-text',
                    'menu-background', 'menu-active-background', 'menu-text', 'menu-active-text'];
                sort($roles);
                $rails = [];
                foreach (['red', 'green', 'blue', 'orange'] as $color) {
                    $name = 'native-extended-' . $color;
                    $r = $resolver->resolve([$preset => $name]);
                    $same($name, $r['preset']);
                    $same('preset', $r['source']);
                    $actual = array_keys($r['admin']);
                    sort($actual);
                    $same($roles, $actual);
                    $same([], $r['login']);
                    $same('', Stylesheet::login($r['login']));
                    $same([], Catalog::palette($name, true));
                    $same(['mode' => 'light', 'family' => 'Native Extended',
                        'accent' => ucfirst($color), 'nativeBranding' => true], Catalog::presetGroups()[$name]);
                    $full = Catalog::palette($color);
                    foreach (['menu-background', 'menu-active-background', 'menu-text', 'menu-active-text'] as $role) {
                        $same($full[$role], $r['admin'][$role]);
                    }
                    $same($r['admin']['menu-background'], $r['admin']['button-hover-background']);
                    $same($r['admin']['menu-active-background'], $r['admin']['button-background']);
                    $same('#ffffff', $r['admin']['button-text']);
                    $same($full['menu-text'], $r['admin']['button-text']);
                    $same($full['menu-active-text'], $r['admin']['button-text']);
                    $rails[] = $r['admin']['menu-background'];
                    $css = Stylesheet::admin($r['admin']);
                    foreach (['.admin__menu', '.action-primary'] as $selector) {
                        $same(true, str_contains($css, $selector));
                    }
                    foreach (['.data-grid', '.admin__control-text', '.admin__control-multiselect',
                        '--del001-page-background:', '--del001-surface-background:', '--del001-login-'] as $selector) {
                        $same(false, str_contains($css, $selector));
                    }
                    $overridden = $resolver->resolve([$preset => $name,
                        Catalog::ADMIN['menu-background'] => '#123456',
                        Catalog::ADMIN['button-background'] => '#234567',
                        Catalog::ADMIN['input-background'] => '#345678',
                        Catalog::LOGIN['login-background'] => '#456789']);
                    $same('#123456', $overridden['admin']['menu-background']);
                    $same('#234567', $overridden['admin']['button-background']);
                    $same('#345678', $overridden['admin']['input-background']);
                    $same(['login-background' => '#456789'], $overridden['login']);
                }
                $same(4, count(array_unique($rails)));
            },
            'environment menu accents are independent of family and preserve overrides' => static function (callable $same) use ($resolver, $preset): void {
                $keys = array_flip(['menu-background', 'menu-active-background', 'menu-text', 'menu-active-text']);
                $byAccent = [];
                foreach (Catalog::presetGroups() as $name => $group) {
                    if ($name === 'native') { continue; }
                    $palette = Catalog::palette($name);
                    $menu = array_intersect_key($palette, $keys);
                    ksort($menu);
                    $accent = $group['accent'];
                    if (isset($byAccent[$accent])) { $same($byAccent[$accent], $menu); }
                    $byAccent[$accent] = $menu;
                    $same(false, $menu['menu-background'] === $menu['menu-active-background']);
                }
                $same(false, $byAccent['Red']['menu-background'] === $byAccent['Green']['menu-background']);
                $same(false, $byAccent['Red']['menu-background'] === $byAccent['Blue']['menu-background']);
                $r = $resolver->resolve([$preset => 'nord-red', Catalog::ADMIN['menu-background'] => '#123456']);
                $same('#123456', $r['admin']['menu-background']);
                $same($byAccent['Red']['menu-active-background'], $r['admin']['menu-active-background']);
                $same('#BD1616', Catalog::palette('red', true)['menu-background']);
            },
            'login inheritance follows the preset rather than admin overrides' => static function (callable $same) use ($resolver, $preset): void {
                foreach (['dark', 'light', 'moonlight-blue', 'nord-snow-red'] as $name) {
                    $r = $resolver->resolve([$preset => $name, Catalog::ADMIN['page-background'] => '#abcdef',
                        Catalog::LOGIN['login-background'] => '', Catalog::LOGIN['login-text'] => '#123456']);
                    $same(Catalog::palette($name)['page-background'], $r['login']['login-background']);
                    $same('#123456', $r['login']['login-text']);
                    $same('#abcdef', $r['admin']['page-background']);
                }
            },
            'serializer rejects injected names values and cross-context tokens' => static function (callable $same): void {
                $same('--del001-page-background:#abc;', CssVariables::admin([
                    'page-background' => '#abc', 'surface-background' => '#fff;}body{display:none',
                    'login-background' => '#123', 'x;--evil' => '#fff', 'grid-text' => ['#fff'],
                ]));
                $same('--del001-login-text:#012345;', CssVariables::login(['login-text' => '#012345', 'page-background' => '#abc']));
            },
            'shared stylesheet omits unset rules and scopes both interfaces' => static function (callable $same): void {
                $css = Stylesheet::admin(['page-background' => '#abc']);
                $same(true, str_contains($css, 'body:not(.page-layout-admin-login) .page-footer'));
                $same(true, str_contains($css, 'body:not(.page-layout-admin-login) .page-actions'));
                $same(false, str_contains($css, '.data-grid'));
                $same(false, str_contains($css, '.login-content'));
                $login = Stylesheet::login(['login-panel-background' => '#def']);
                $same(true, str_contains($login, 'body.page-layout-admin-login .page-wrapper'));
                $same(false, str_contains($login, '.page-footer'));
                $same('', Stylesheet::admin(['grid-text' => 'red;bad']));
            },
        ];
    }
}
