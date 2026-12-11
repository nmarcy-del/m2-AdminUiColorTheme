<?php

declare(strict_types=1);

// Regression checks for the admin components themed in 2.0.1 (UI-01 to UI-16): each selector must stay
// attached to its token, and every explicit palette must emit it.

use Del001\AdminUiColorSwap\Model\Theme\Catalog;
use Del001\AdminUiColorSwap\Model\Theme\Stylesheet;

$root = dirname(__DIR__, 2);
require $root . '/Model/Color.php';
foreach (['Catalog', 'CssVariables', 'Stylesheet'] as $class) {
    require $root . '/Model/Theme/' . $class . '.php';
}

$expected = [
    'UI-01 Customer View rows' => ['surface-alternate-background', 'background-color', '.admin__table-secondary tbody tr:nth-child(odd) td'],
    'UI-01 Customer View titles' => ['heading-text', 'color', '.admin__page-section-title .title'],
    'UI-02 tertiary actions' => ['content-text', 'color', '.page-actions button.back'],
    'UI-02 disabled buttons' => ['secondary-button-text', 'color', '.action-default:disabled'],
    'UI-03 prefixes' => ['input-text', 'color', '.admin__addon-prefix'],
    'UI-04 Store Scope help' => ['content-text', 'color', '.admin__field-tooltip .admin__field-tooltip-action::before'],
    'UI-05 sticky title' => ['heading-text', 'color', '.page-actions._fixed .page-actions-inner::before'],
    'UI-06 suffix box' => ['input-background', 'background-color', '.admin__control-addon .admin__addon-suffix::before'],
    'UI-07 category tags' => ['secondary-button-background', 'background-color', '.admin__action-multiselect-crumb'],
    'UI-07 New Category' => ['secondary-button-background', 'background-color', '.action-basic'],
    'UI-07 toggle arrow' => ['secondary-button-text', 'border-top-color', '.action-select-wrap .action-select::after'],
    'Account dropdown arrow' => ['secondary-button-text', 'border-top-color', '.page-header .admin__action-dropdown::after'],
    'Grid pagination arrow' => ['secondary-button-text', 'border-top-color', '.selectmenu .selectmenu-toggle::after'],
    'UI-08 sticky grid' => ['surface-background', 'background-color', '.sticky-header'],
    'UI-09 invoice tables' => ['surface-alternate-background', 'background-color', '.admin__scope-old .data-table th'],
    'UI-10 grand total' => ['heading-text', 'color', '.order-subtotal-table tfoot strong'],
    'UI-11 shipment sections' => ['surface-background', 'background-color', '.admin__page-section-item'],
    'UI-12 tracking table' => ['surface-background', 'background-color', '.admin__control-table td'],
    'UI-13 delete icons' => ['content-text', 'color', '.admin__control-table .action-delete::before'],
    'UI-14 rule conditions' => ['content-text', 'color', '.rule-param .label'],
    'UI-15 active widget tab' => ['surface-alternate-background', 'background-color', '.admin__page-nav-item.ui-state-active .admin__page-nav-link'],
    'UI-16 legends' => ['heading-text', 'color', '.fieldset > .legend span'],
    'Page action buttons' => ['content-text', 'color', '.page-actions .page-actions-buttons > button:not(.primary):not(.action-primary):not(.action-default):not(.action-secondary)'],
    'Resource tree label' => ['content-text', 'color', '[data-role="tree-resources-container"] > .label span'],
    'Sticky grid caps' => ['surface-background', 'background-color', '.data-grid-cap-left'],
    'Grid icon buttons' => ['secondary-button-background', 'background-color', '.data-grid td > button.action.edit'],
    'Grid icon glyphs' => ['secondary-button-text', 'color', '.data-grid td > button.action.delete::before'],
];

$rules = Stylesheet::adminRules();
$failures = [];
foreach ($expected as $label => [$token, $property, $selector]) {
    if (!in_array($selector, $rules[$token][$property] ?? [], true)) {
        $failures[] = "$label: $selector missing from $token/$property";
    }
}
foreach (Catalog::PRESETS as $preset) {
    if ($preset === 'native') {
        continue;
    }
    $css = Stylesheet::admin(Catalog::palette($preset));
    if (substr_count($css, '{') !== substr_count($css, '}')) {
        $failures[] = "$preset: unbalanced braces";
    }
    foreach (['.sticky-header', '.admin__addon-prefix', '.rule-param .label'] as $selector) {
        if (strpos($css, $selector) === false) {
            $failures[] = "$preset: $selector not emitted";
        }
    }
}

$dark = Stylesheet::admin(Catalog::palette('dark'));
$light = Stylesheet::admin(Catalog::palette('light'));
if (strpos($dark, 'invert(1)') === false || strpos($light, 'invert(1)') !== false) {
    $failures[] = 'jsTree icons must be inverted on dark surfaces only';
}
if (strpos($dark, '.admin__table-primary td:first-child') === false) {
    $failures[] = 'first column inset of primary tables missing';
}
if (strpos($dark, '.admin__page-section-item') === false || strpos($dark, 'padding:1rem') === false) {
    $failures[] = 'section cards padding missing';
}

if ($failures) {
    throw new RuntimeException(implode(PHP_EOL, $failures));
}
fwrite(STDOUT, sprintf(
    "admin component coverage: %d checks, %d palettes OK\n",
    count($expected),
    count(Catalog::PRESETS) - 1
));
