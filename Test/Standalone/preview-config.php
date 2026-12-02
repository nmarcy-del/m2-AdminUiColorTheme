<?php

declare(strict_types=1);

use Del001\AdminUiColorSwap\Model\Theme\Catalog;
use Del001\AdminUiColorSwap\Model\Theme\PreviewConfig;
use Del001\AdminUiColorSwap\Model\Theme\Resolver;

$root = dirname(__DIR__, 2);
require $root . '/Model/Color.php';
foreach (['Catalog', 'Resolver', 'PreviewConfig'] as $class) {
    require $root . '/Model/Theme/' . $class . '.php';
}
$config = [Catalog::LEGACY_FLAGS[0] => '1', 'ui_theme/custom_theme/main_color' => '#123456',
    'ui_theme/admin_branding/background' => '#abcdef', 'ui_theme/login_branding/background' => '#246',
    'ui_theme/grids/text_color' => 'invalid'];
$fixture = PreviewConfig::build($config);
$fixturePath = $root . '/Test/Fixture/preview-config.json';
if (($argv[1] ?? '') === '--generate') {
    echo json_encode($fixture, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), PHP_EOL;
    exit;
}
if (json_decode(file_get_contents($fixturePath), true, 512, JSON_THROW_ON_ERROR) !== $fixture) {
    throw new RuntimeException('Preview fixture is stale');
}
foreach (array_merge([Catalog::LEGACY], Catalog::PRESETS) as $preset) {
    $config[Catalog::PRESET_PATH] = $preset;
    $expected = (new Resolver())->resolve($config);
    $base = $fixture['bases'][$preset];
    foreach ($fixture['adminPaths'] as $token => $path) {
        if ($fixture['saved'][$path] !== '') {
            $base[$token] = $fixture['saved'][$path];
        }
    }
    ksort($base);
    $actual = $expected['admin'];
    ksort($actual);
    $login = $fixture['loginBases'][$preset];
    foreach ($fixture['loginPaths'] as $token => $path) {
        if ($fixture['saved'][$path] !== '') { $login[$token] = $fixture['saved'][$path]; }
    }
    ksort($login);
    $actualLogin = $expected['login'];
    ksort($actualLogin);
    if ($base !== $actual || $login !== $actualLogin) {
        throw new RuntimeException('Resolver/preview mismatch for ' . $preset);
    }
}
echo 'PASS: preview fixture matches PHP resolver for all ', count($fixture['bases']), ' palette choices', PHP_EOL;
