<?php

declare(strict_types=1);

use Del001\AdminUiColorSwap\Model\Theme\Catalog;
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
echo json_encode($cases, JSON_THROW_ON_ERROR), PHP_EOL;
