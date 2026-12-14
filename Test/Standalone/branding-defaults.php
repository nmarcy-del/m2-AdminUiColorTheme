<?php

declare(strict_types=1);

use Del001\AdminUiColorSwap\Model\Logo;
use Del001\AdminUiColorSwap\Model\Theme\Catalog;
use Del001\AdminUiColorSwap\Model\Theme\Resolver;

$root = dirname(__DIR__, 2);
require $root . '/Model/Color.php';
require $root . '/Model/Theme/Catalog.php';
require $root . '/Model/Theme/Resolver.php';
require $root . '/Model/Logo.php';

$checks = 0;
$expect = static function ($actual, $expected, string $label) use (&$checks): void {
    if ($actual !== $expected) {
        throw new RuntimeException($label . ': ' . var_export($actual, true));
    }
    ++$checks;
};
$expect(Catalog::presetGroups()['green'], ['mode' => 'light', 'family' => 'Core Light', 'accent' => 'Green'], 'default preset metadata');
$expect((new Resolver())->resolve([Catalog::PRESET_PATH => 'green'])['preset'], 'green', 'default preset resolves');
foreach (Catalog::PRESETS as $preset) {
    $expect(Logo::defaultAsset($preset, false), in_array($preset, ['native', ...Catalog::NATIVE_EXTENDED_PRESETS], true) ? null : Logo::DEFAULT_ADMIN, 'admin ' . $preset);
    $expect(Logo::defaultAsset($preset, true), in_array($preset, ['native', ...Catalog::NATIVE_EXTENDED_PRESETS], true) ? null : Logo::DEFAULT_LOGIN, 'login ' . $preset);
}
foreach ([null, '', Catalog::LEGACY, 'unknown', '../file.png', []] as $preset) {
    $expect(Logo::defaultAsset($preset, false), null, 'invalid admin preset');
    $expect(Logo::defaultAsset($preset, true), null, 'invalid login preset');
}
foreach (['admin-logo.png' => [128, 128], 'login-logo.png' => [573, 695]] as $filename => $size) {
    $path = $root . '/view/adminhtml/web/images/default/' . $filename;
    $expect(Logo::detectExtension($path), 'png', $filename . ' format');
    $expect(array_slice(getimagesize($path), 0, 2), $size, $filename . ' dimensions');
    $expect(filesize($path) <= Logo::MAX_SIZE * 1024, true, $filename . ' size');
}
echo 'PASS: ', $checks, ' branding default checks (fixed assets, explicit presets, Native and invalid values)', PHP_EOL;
