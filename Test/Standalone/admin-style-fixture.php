<?php

declare(strict_types=1);

use Del001\AdminUiColorSwap\Model\Theme\Catalog;
use Del001\AdminUiColorSwap\Model\Theme\Resolver;
use Del001\AdminUiColorSwap\Model\Theme\Stylesheet;

$root = dirname(__DIR__, 2);
require $root . '/Model/Color.php';
foreach (['Catalog', 'CssVariables', 'Stylesheet'] as $class) {
    require $root . '/Model/Theme/' . $class . '.php';
}
$cases = [];
foreach (Catalog::PRESETS as $preset) {
    $tokens = Catalog::palette($preset);
    $cases[$preset] = ['tokens' => $tokens, 'css' => Stylesheet::admin($tokens)];
}
if (in_array('--custom', $argv, true)) {
    require $root . '/Model/Theme/Resolver.php';
    $custom = (new Resolver())->resolve([
        Catalog::PRESET_PATH => 'dark',
        'ui_theme/appearance/heading_text' => '#ffd8a8',
        Catalog::ADMIN['grid-selected-background'] => '#512d68',
        Catalog::ADMIN['grid-text'] => '#f7d9ff',
    ]);
    $cases['dark-custom'] = ['tokens' => $custom['admin'], 'css' => Stylesheet::admin($custom['admin']),
        'login' => $custom['login'], 'login_css' => Stylesheet::login($custom['login'])];
}
echo json_encode($cases, JSON_THROW_ON_ERROR), PHP_EOL;
