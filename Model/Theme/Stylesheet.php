<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Model\Theme;

use Del001\AdminUiColorSwap\Model\Color;

/** One set of component rules for every palette. No rules for unset tokens. */
final class Stylesheet
{
    // Selectors and properties are code, never configuration. Preview uses the same rules.
    private const ADMIN_RULES = [
        'page-background' => [
            'background-color' => [
                '',
                '.page-wrapper',
                '.page-content',
                '.page-header',
                '.page-main-actions',
                '.page-actions',
                '.page-actions._fixed',
                '.page-footer',
                '.page-header-hgroup',
                '.page-header-actions',
                '.page-actions .page-actions-inner',
                '.admin__data-grid-header',
            ],
        ],
        'surface-background' => [
            'background-color' => [
                '.admin__page-nav',
                '.admin__page-nav-title',
                '.admin__page-nav-item',
                '.admin__fieldset',
                '.dashboard-item',
                '.dashboard-totals',
                '.dashboard-item .dashboard-item-content',
                '.dashboard-data',
                '.dashboard-item .data-grid',
                '.dashboard-data .data-grid',
                '.admin__fieldset-wrapper-content > .admin__fieldset',
                '.admin__collapsible-block-wrapper .admin__fieldset-wrapper-content',
                '.admin__action-dropdown-menu',
                '.admin__action-multiselect-menu',
                '.dashboard-item .data-grid td',
                '.dashboard-data .data-grid td',
                '.tabs-horiz .ui-state-active .ui-tabs-anchor',
                '.tabs-horiz .ui-state-active .ui-tabs-anchor:hover',
                '.store-switcher .dropdown-menu',
                '.store-switcher .dropdown-menu .dropdown-menu',
                '.page-header .admin__action-dropdown-menu',
                '.admin__data-grid-header .admin__action-dropdown-menu',
                '.admin__data-grid-header .admin__action-multiselect-menu',
                '.ui-datepicker',
                '.ui-datepicker .ui-datepicker-header',
                '.ui-datepicker .ui-datepicker-calendar td',
                '.dashboard-item-content .empty-text',
                '.dashboard-data .empty-text',
                '.dashboard-item-content .admin__table-primary td',
                '.dashboard-data.admin__table-primary td',
                '.dashboard-item-content > .empty-text',
                '.admin__data-grid-header .selectmenu-items',
                '.admin__data-grid-header .action-select-wrap .action-menu',
                '.admin__data-grid-header .action-select-wrap .action-menu .action-menu-item',
                '.pagebuilder-header',
                '.pagebuilder-panel',
                '.pagebuilder-panel-wrapper',
                '.selectmenu .selectmenu-items',
                '.action-menu._active',
                '.action-menu > li > .action-menu-item',
            ],
        ],
        'content-text' => [
            'color' => [
                '.page-title',
                '.page-header',
                '.page-main-actions',
                '.page-footer',
                '.page-footer .copyright',
                '.page-footer .version',
                '.admin__data-grid-header',
                '.admin__data-grid-filters',
                '.admin__data-grid-pager',
                '.admin__data-grid-action',
                '.admin__field-option label',
                '.section-config input[type="file"]',
                '.section-config .delete-image label',
                '.admin__action-dropdown-text',
                '.admin__action-dropdown-menu a',
                '.admin__action-multiselect-menu-inner-item',
                '.admin__data-grid-filters .admin__form-field-label',
                '.admin__data-grid-header .admin__control-support-text',
                '.section-config .comment',
                '.page-content .fieldset-wrapper-title',
                '.page-content .admin__fieldset-wrapper-title',
                '.admin__page-nav-title',
                '.admin__page-nav-link',
                '.admin__field-label',
                '.section-config .label',
                '.section-config .note',
                '.section-config .note span',
                '.section-config .entry-edit-head',
                '',
                '.page-content',
                '.dashboard-item-content',
                '.dashboard-item .dashboard-sales-value',
                '.dashboard-totals .dashboard-totals-item .price',
                '.dashboard-totals .dashboard-totals-item',
                '.dashboard-totals-item .label',
                '.dashboard-data',
                '.dashboard-advanced-reports',
                '.dashboard-advanced-reporting',
                '.dashboard-advanced-reports p',
                '.dashboard-advanced-reporting p',
                '.dashboard-container .dashboard-diagram-disabled',
                '.dashboard-container .dashboard-chart',
                '.dashboard-container .dashboard-chart .message',
                '.dashboard-container .dashboard-item .empty-text',
                '.dashboard-container .dashboard-data .empty-text',
                '.dashboard-item .data-grid td',
                '.dashboard-data .data-grid td',
                '.page-main-actions .store-switcher-label',
                '.store-switcher .store-switcher-label',
                '.page-header .admin__action-dropdown',
                '.page-header .admin__action-dropdown::before',
                '.page-header .admin__action-dropdown-text',
                '.page-header .admin-user-account-text',
                '.page-header .notifications-action::before',
                '.page-header .search-global-action::before',
                '.admin__data-grid-header .admin__action-dropdown',
                '.admin__data-grid-header .admin__action-dropdown::before',
                '.admin__data-grid-header .admin__action-dropdown-text',
                '.admin__data-grid-header .admin__data-grid-filters-current',
                '.admin__data-grid-header .action-next::before',
                '.admin__data-grid-header .action-previous::before',
                '.admin__data-grid-header .action-default::before',
                '.admin__field-control .admin__actions-switch-label',
                '.admin__actions-switch-label::after',
                '.admin__field-control .admin__field-value',
                '.admin__field-control .admin__field-option',
                '.admin__control-table th',
                '.admin__control-table td',
                '.admin__scope-old .grid .filter',
                '.admin__scope-old .grid .filter .range-line',
                '.admin__scope-old .grid .filter .range-line label',
                '.admin__scope-old .grid .filter .ui-datepicker-trigger::before',
                '.admin__field .ui-datepicker-trigger::before',
                '.categories-side-col .x-tree-node a span',
                '.categories-side-col .x-tree-node .x-tree-node-anchor span',
                '.categories-side-col .x-tree-node .x-tree-node-el',
                '.category-tree .x-tree-node a span',
                '.category-tree .x-tree-node .x-tree-node-el',
                '.tabs-horiz .ui-tabs-anchor',
                '.tabs-horiz .ui-tabs-anchor:hover',
                '.tabs-horiz .ui-state-active .ui-tabs-anchor',
                '.admin__page-nav-item .admin__page-nav-link',
                '.admin__action-dropdown-menu > li > a',
                '.admin__action-dropdown-menu > li > a:hover',
                '.admin__action-multiselect-menu-inner-item label',
                '.store-switcher .dropdown-menu',
                '.store-switcher .dropdown-menu a',
                '.store-switcher .dropdown-menu a:hover',
                '.page-header .admin__action-dropdown-menu a',
                '.page-header .admin__action-dropdown-menu a:hover',
                '.admin__data-grid-header .admin__action-dropdown-menu a',
                '.admin__data-grid-header .admin__action-dropdown-menu a:hover',
                '.ui-datepicker',
                '.ui-datepicker .ui-datepicker-calendar a',
                '.ui-datepicker .ui-datepicker-calendar span',
                '.ui-datepicker .ui-datepicker-title',
                '.ui-datepicker .ui-datepicker-prev',
                '.ui-datepicker .ui-datepicker-next',
                '.admin__data-grid-header .admin__action-dropdown .admin__action-dropdown-text',
                '.admin__data-grid-header .admin__data-grid-search-control .action-submit::before',
                '.admin__data-grid-header .data-grid-search-control .action-submit::before',
                '.admin__data-grid-header .data-grid-filters-action-wrap .action-default::before',
                '.dashboard-item .dashboard-sales-value .price',
                '.dashboard-item .dashboard-sales-value .price span',
                '.dashboard-totals-item .price',
                '.dashboard-totals-item .price span',
                '.dashboard-container .dashboard-diagram-disabled span',
                '.dashboard-container .dashboard-diagram-disabled p',
                '.admin__field-control .admin__actions-switch-label::after',
                '.dashboard-item-content .empty-text',
                '.dashboard-data .empty-text',
                '.dashboard-item-content .admin__table-primary td',
                '.dashboard-data.admin__table-primary td',
                '.page-header .search-global .search-global-action::before',
                '.page-header .search-global .search-global-action',
                '.admin__data-grid-header .selectmenu-items',
                '.admin__data-grid-header .action-select-wrap .action-menu .action-menu-item',
                '.page-actions .action-back',
                '.page-actions .action-back::before',
                '.page-actions .action-delete',
                '.page-actions .action-delete::before',
                '.page-actions button.back',
                '.page-actions button.back::before',
                '.page-actions button.delete',
                '.page-actions button.delete::before',
                '.page-actions .action-tertiary',
                '.page-actions .action-tertiary::before',
                '.page-actions .action-tertiary span',
                '.page-actions .action-back span',
                '.page-actions .action-delete span',
                '.page-actions button.back span',
                '.page-actions button.delete span',
                '.pagebuilder-header',
                '.pagebuilder-panel',
                '.pagebuilder-panel .pagebuilder-draggable-content-type a',
                '.pagebuilder-panel .pagebuilder-draggable-content-type a span',
                '.pagebuilder-panel .pagebuilder-draggable-content-type a i',
                '.pagebuilder-panel .search-content-types label::before',
                '.pagebuilder-panel .search-content-types .close::before',
                '.pagebuilder-header .template-buttons i',
                '.admin__data-grid-header .selectmenu-item-action:hover',
                '.search-global-label',
                '.search-global-label::before',
                '.selectmenu .selectmenu-items',
                '.action-menu._active',
                '.action-menu > li > .action-menu-item',
                '.action-menu > li > .action-menu-item:hover',
                '.action-menu > li > .action-menu-item:focus-visible',
                '.additional-cache-management p > span',
                '.selectmenu .selectmenu-item-action:hover',
                '.selectmenu .selectmenu-item-action:focus-visible',
            ],
        ],
        'border' => [
            'border-color' => [
                '.page-footer',
                '.section-config',
                '.admin__page-nav-item',
                '.admin__fieldset',
                '.page-header',
                '.page-main-actions',
                '.page-actions',
                '.dashboard-advanced-reports',
                '.dashboard-advanced-reporting',
                '.dashboard-item .data-grid td',
                '.dashboard-data .data-grid td',
                '.tabs-horiz',
                '.tabs-horiz .ui-tabs-anchor',
                '.admin__fieldset-wrapper-title',
                '.fieldset-wrapper-title',
                '.admin__collapsible-block-wrapper',
                '.admin__action-dropdown',
                '.admin__action-dropdown-menu',
                '.admin__control-table th',
                '.admin__control-table td',
                '.ui-datepicker',
                '.ui-datepicker .ui-datepicker-calendar td',
                '.admin__data-grid-header .admin__action-dropdown-menu',
                '.dashboard-item-content .admin__table-primary td',
                '.dashboard-item-content .admin__table-primary th',
                '.dashboard-data.admin__table-primary td',
                '.dashboard-data.admin__table-primary th',
                '.dashboard-item-content .empty-text',
                '.admin__data-grid-header .selectmenu',
                '.admin__data-grid-header .selectmenu-items',
                '.admin__data-grid-header .action-select-wrap .action-menu',
                '.pagebuilder-header',
                '.pagebuilder-panel .menu-section-title',
                '.selectmenu .selectmenu-toggle',
                '.selectmenu .selectmenu-items',
                '.action-menu._active',
                '.additional-cache-management p > button',
            ],
        ],
        'link' => [
            'color' => [
                '.page-content a:not(:is(.action-primary,.action-secondary,.action-default,.action-external,.admin__action-dropdown,.admin__page-nav-link,.ui-tabs-anchor,.title,.action-back,.action-delete,.action-tertiary,.back,.delete,.action-menu-item)):not(:where(.pagebuilder-panel *,.pagebuilder-header *))',
                '.page-footer a',
            ],
        ],
        'accent' => [
            'border-top-color' => [
                '.tabs-horiz .ui-state-active .ui-tabs-anchor',
            ],
            'outline-color' => [
                '.admin__control-text:not(.del001-color-picker input):focus-visible',
                '.admin__control-select:focus-visible',
                '.action-primary:focus-visible',
            ],
        ],
        'link-hover' => [
            'color' => [
                '.page-content a:not(:is(.action-primary,.action-secondary,.action-default,.action-external,.admin__action-dropdown,.admin__page-nav-link,.ui-tabs-anchor,.title,.action-back,.action-delete,.action-tertiary,.back,.delete,.action-menu-item)):not(:where(.pagebuilder-panel *,.pagebuilder-header *)):hover',
                '.page-footer a:hover',
                '.page-actions .action-back:hover',
                '.page-actions .action-delete:hover',
                '.page-actions button.back:hover',
                '.page-actions button.delete:hover',
                '.page-actions .action-tertiary:hover',
            ],
        ],
        'surface-alternate-background' => [
            'background-color' => [
                '.admin__page-nav-item._active',
                '.admin__page-nav-item:hover',
                '.admin__page-nav-link:hover',
                '.admin__page-nav-item._active .admin__page-nav-link',
                '.admin__action-dropdown-menu',
                '.admin__action-multiselect-menu-inner',
                '.admin__action-multiselect-menu-inner-item:hover',
                '.admin__control-text:not(.del001-color-picker input):disabled',
                '.admin__control-select:disabled',
                '.admin__control-textarea:disabled',
                '.dashboard-item .data-grid th',
                '.dashboard-data .data-grid th',
                '.tabs-horiz .ui-tabs-anchor',
                '.tabs-horiz .ui-tabs-anchor:hover',
                '.admin__page-nav-item .admin__page-nav-link:hover',
                '.admin__action-dropdown-menu > li > a:hover',
                '.store-switcher .dropdown-menu a:hover',
                '.page-header .admin__action-dropdown-menu a:hover',
                '.admin__data-grid-header .admin__action-dropdown-menu a:hover',
                '.ui-datepicker .ui-datepicker-calendar a:hover',
                '.dashboard-item-content .admin__table-primary th',
                '.dashboard-data.admin__table-primary th',
                '.admin__data-grid-header .selectmenu-item-action:hover',
                '.admin__data-grid-header .action-select-wrap .action-menu .action-menu-item:hover',
                '.pagebuilder-panel .menu-section-title',
                '.pagebuilder-panel .pagebuilder-draggable-content-type a:hover',
                '.selectmenu .selectmenu-item-action:hover',
                '.selectmenu .selectmenu-item-action:focus-visible',
                '.action-menu > li > .action-menu-item:hover',
                '.action-menu > li > .action-menu-item:focus-visible',
            ],
        ],
        'heading-text' => [
            'color' => [
                '.page-title',
                '.page-content .fieldset-wrapper-title',
                '.page-content .admin__fieldset-wrapper-title',
                '.section-config .entry-edit-head',
                '.section-config .entry-edit-head > a',
                '.dashboard-item-title',
                '.dashboard-advanced-reports h2',
                '.dashboard-advanced-reports h3',
                '.dashboard-advanced-reporting h2',
                '.dashboard-advanced-reporting h3',
                '.dashboard-advanced-reports-title',
                '.dashboard-advanced-reporting-title',
                '.dashboard-item .dashboard-item-title',
                '.dashboard-item .data-grid th',
                '.dashboard-data .data-grid th',
                '.fieldset-wrapper-title .title',
                '.fieldset-wrapper-title .title span',
                '.fieldset-wrapper-title .title::before',
                '.fieldset-wrapper-title .title::after',
                '.admin__fieldset-wrapper-title .title',
                '.admin__fieldset-wrapper-title .title span',
                '.admin__fieldset-wrapper-title .title::before',
                '.admin__fieldset-wrapper-title .title::after',
                '.page-content .fieldset-wrapper-title a',
                '.page-content .admin__fieldset-wrapper-title a',
                '.page-content .fieldset-wrapper-title a:hover',
                '.page-content .admin__fieldset-wrapper-title a:hover',
                '.admin__collapsible-block-wrapper .admin__collapsible-title',
                '.admin__collapsible-block-wrapper .admin__collapsible-title span',
                '.admin__collapsible-block-wrapper .admin__collapsible-title::before',
                '.admin__collapsible-block-wrapper .admin__collapsible-title::after',
                '.section-config .entry-edit-head > a:hover',
                '.dashboard-advanced-reports .dashboard-advanced-reports-title',
                '.dashboard-advanced-reporting .dashboard-advanced-reporting-title',
                '.admin__collapsible-block-wrapper .admin__collapsible-title a',
                '.admin__collapsible-block-wrapper .admin__collapsible-title a:hover',
                '.admin__collapsible-block-wrapper .admin__collapsible-title a span',
                '.admin__fieldset-wrapper-title strong',
                '.fieldset-wrapper-title strong',
                '.dashboard-item-content .admin__table-primary th',
                '.dashboard-data.admin__table-primary th',
                '.pagebuilder-panel .menu-section-title h4',
                '.additional-cache-management h2',
                '.additional-cache-management h2 span',
            ],
        ],
        'muted-text' => [
            'color' => [
                '.section-config .comment',
                '.section-config .comment span',
                '.section-config .note',
                '.section-config .note span',
                '.section-config [data-config-scope]::before',
                '.section-config [data-config-scope]::after',
                '.section-config .scope-label',
                '.admin__field-note',
                '.admin__field-note span',
                '.admin__field-label .note',
                '.admin__control-text:not(.del001-color-picker input)::placeholder',
                '.admin__control-textarea::placeholder',
                '.input-text:not(.del001-color-picker input)::placeholder',
                '.admin__control-text:not(.del001-color-picker input):disabled',
                '.admin__control-select:disabled',
                '.admin__control-textarea:disabled',
                '.page-footer .copyright',
                '.page-footer .version',
                '.admin__field-label .scope-label',
                '.admin__field-label [data-config-scope]::before',
                '.admin__field-label [data-config-scope]::after',
                '.admin__field-label [data-config-scope]',
                '.admin__data-grid-header .admin__data-grid-pager .action-previous:disabled::before',
                '.admin__data-grid-header .admin__data-grid-pager .action-next:disabled::before',
                '.dashboard-container .dashboard-diagram-disabled',
            ],
        ],
        'menu-background' => [
            'background-color' => [
                '.menu-wrapper::before',
                '.menu-wrapper',
                '.menu-wrapper .logo',
                '.admin__menu',
            ],
        ],
        'menu-active-background' => [
            'background-color' => [
                '.admin__menu .level-0:hover > a',
                '.admin__menu .level-0._active > a',
                '.admin__menu .level-0 > .submenu',
                '.admin__menu .level-0._show > a',
                '.admin__menu .level-0 > a:focus-visible',
            ],
        ],
        'menu-text' => [
            'color' => [
                '.admin__menu .level-0 > a',
                '.admin__menu .submenu a',
                '.admin__menu .submenu-title',
                '.admin__menu .submenu-group-title',
                '.admin__menu .action-close::before',
                '.admin__menu .level-0 > a::before',
                '.admin__menu .level-0 > a span',
                '.admin__menu .level-0 > a::after',
            ],
        ],
        'menu-active-text' => [
            'color' => [
                '.admin__menu .level-0:hover > a',
                '.admin__menu .level-0._active > a',
                '.admin__menu .level-0 > .submenu a',
                '.admin__menu .level-0 > .submenu .submenu-title',
                '.admin__menu .level-0 > .submenu .submenu-group-title',
                '.admin__menu .level-0 > .submenu .action-close::before',
                '.admin__menu .level-0:hover > a::before',
                '.admin__menu .level-0:hover > a span',
                '.admin__menu .level-0._active > a::before',
                '.admin__menu .level-0._active > a span',
                '.admin__menu .level-0._show > a',
                '.admin__menu .level-0._show > a::before',
                '.admin__menu .level-0._show > a span',
                '.admin__menu .level-0 > a:focus-visible',
                '.admin__menu .level-0 > a:focus-visible::before',
                '.admin__menu .level-0 > a:focus-visible span',
                '.admin__menu .level-0 > .submenu .submenu-title::before',
            ],
        ],
        'input-background' => [
            'background-color' => [
                '.admin__control-text:not(.del001-color-picker input)',
                '.section-config input[type="text"]:not(.del001-color-picker input)',
                '.section-config select',
                '.section-config textarea',
                '.admin__control-select',
                '.admin__control-textarea',
                '.admin__control-multiselect',
                '.input-text:not(.del001-color-picker input)',
                '.admin__control-select option',
                '.admin__control-multiselect option',
                '.admin__scope-old .grid .filter select',
                '.admin__scope-old .grid .filter input:not([type="checkbox"]):not([type="radio"])',
                '.admin__data-grid-header select',
                '.admin__data-grid-header .admin__control-select',
                '.admin__action-multiselect',
                '.admin__action-multiselect-wrap .admin__action-multiselect',
                '.data-grid tr.filter select',
                '.data-grid tr.filter input:not([type="checkbox"]):not([type="radio"])',
                '.data-grid tr.filter .ui-datepicker-trigger',
                '.admin__data-grid-header .selectmenu',
                '.admin__data-grid-header .selectmenu-value',
                '.admin__data-grid-header .selectmenu-value input',
                '.pagebuilder-panel .search-content-types input',
                '.selectmenu',
                '.selectmenu .selectmenu-value',
                '.selectmenu .selectmenu-value input',
                'tr.data-grid-filters[data-role="filter-form"] input:not([type="hidden"])',
                'tr.data-grid-filters[data-role="filter-form"] select',
            ],
        ],
        'input-text' => [
            'color' => [
                '.admin__control-text:not(.del001-color-picker input)',
                '.section-config input[type="text"]:not(.del001-color-picker input)',
                '.section-config select',
                '.section-config textarea',
                '.admin__control-select',
                '.admin__control-textarea',
                '.admin__control-multiselect',
                '.input-text:not(.del001-color-picker input)',
                '.admin__control-select option',
                '.admin__control-multiselect option',
                '.admin__scope-old .grid .filter select',
                '.admin__scope-old .grid .filter input:not([type="checkbox"]):not([type="radio"])',
                '.admin__data-grid-header select',
                '.admin__data-grid-header .admin__control-select',
                '.admin__action-multiselect',
                '.admin__action-multiselect-wrap .admin__action-multiselect',
                '.data-grid tr.filter select',
                '.data-grid tr.filter input:not([type="checkbox"]):not([type="radio"])',
                '.data-grid tr.filter .ui-datepicker-trigger::before',
                '.admin__data-grid-header .selectmenu',
                '.admin__data-grid-header .selectmenu-value input',
                '.pagebuilder-panel .search-content-types input',
                '.data-grid-search-control-wrap .action-submit::before',
                '.data-grid-search-control-wrap .action-submit',
                '.data-grid-search-control-wrap .data-grid-search-label::before',
                '.selectmenu',
                '.selectmenu .selectmenu-value',
                '.selectmenu .selectmenu-value input',
                'tr.data-grid-filters[data-role="filter-form"] input:not([type="hidden"])',
                'tr.data-grid-filters[data-role="filter-form"] select',
                'tr.data-grid-filters[data-role="filter-form"] .ui-datepicker-trigger',
                'tr.data-grid-filters[data-role="filter-form"] .ui-datepicker-trigger::before',
            ],
        ],
        'input-border' => [
            'border-color' => [
                '.admin__control-text:not(.del001-color-picker input)',
                '.section-config input[type="text"]:not(.del001-color-picker input)',
                '.section-config select',
                '.section-config textarea',
                '.admin__control-select',
                '.admin__control-textarea',
                '.admin__control-multiselect',
                '.input-text:not(.del001-color-picker input)',
                '.admin__scope-old .grid .filter select',
                '.admin__scope-old .grid .filter input:not([type="checkbox"]):not([type="radio"])',
                '.admin__data-grid-header select',
                '.admin__data-grid-header .admin__control-select',
                '.admin__action-multiselect',
                '.admin__action-multiselect-wrap .admin__action-multiselect',
                '.data-grid tr.filter select',
                '.data-grid tr.filter input:not([type="checkbox"]):not([type="radio"])',
                '.admin__data-grid-header .selectmenu',
                '.admin__data-grid-header .selectmenu-value input',
                '.pagebuilder-panel .search-content-types input',
                '.selectmenu',
                '.selectmenu .selectmenu-value',
                '.selectmenu .selectmenu-value input',
                'tr.data-grid-filters[data-role="filter-form"] input:not([type="hidden"])',
                'tr.data-grid-filters[data-role="filter-form"] select',
            ],
        ],
        'button-background' => [
            'background-color' => [
                '.action-primary',
                '.abs-action-primary',
                'button.primary',
                '.page-actions .action-primary',
                '.page-actions button.primary',
                '.block-footer .action-add.primary',
            ],
            'border-color' => [
                '.action-primary',
                '.abs-action-primary',
                'button.primary',
                '.page-actions .action-primary',
                '.page-actions button.primary',
                '.block-footer .action-add.primary',
            ],
        ],
        'button-hover-background' => [
            'background-color' => [
                '.action-primary:hover',
                '.action-primary:focus',
                '.action-primary:active',
                '.abs-action-primary:hover',
                '.abs-action-primary:focus',
                '.abs-action-primary:active',
                'button.primary:hover',
                'button.primary:focus',
                'button.primary:active',
                '.page-actions .action-primary:hover',
                '.page-actions .action-primary:focus',
                '.page-actions .action-primary:active',
                '.page-actions button.primary:hover',
                '.page-actions button.primary:focus',
                '.page-actions button.primary:active',
                '.block-footer .action-add.primary:hover',
                '.block-footer .action-add.primary:focus',
                '.block-footer .action-add.primary:active',
            ],
            'border-color' => [
                '.action-primary:hover',
                '.action-primary:focus',
                '.action-primary:active',
                '.abs-action-primary:hover',
                '.abs-action-primary:focus',
                '.abs-action-primary:active',
                'button.primary:hover',
                'button.primary:focus',
                'button.primary:active',
                '.page-actions .action-primary:hover',
                '.page-actions .action-primary:focus',
                '.page-actions .action-primary:active',
                '.page-actions button.primary:hover',
                '.page-actions button.primary:focus',
                '.page-actions button.primary:active',
                '.block-footer .action-add.primary:hover',
                '.block-footer .action-add.primary:focus',
                '.block-footer .action-add.primary:active',
            ],
        ],
        'button-text' => [
            'color' => [
                '.action-primary',
                '.abs-action-primary',
                'button.primary',
                '.page-actions .action-primary',
                '.page-actions button.primary',
                '.block-footer .action-add.primary',
            ],
        ],
        'secondary-button-background' => [
            'background-color' => [
                '.action-secondary',
                '.action-default:not(.action-primary)',
                '.section-config input[type="file"]::file-selector-button',
                '.page-header .admin__action-dropdown',
                '.admin__data-grid-header .admin__action-dropdown',
                '.page-main-actions .store-switcher .dropdown-toggle',
                '.store-switcher .admin__action-dropdown',
                '.admin__data-grid-header .action-previous',
                '.admin__data-grid-header .action-next',
                '.admin__data-grid-header .action-multicheck-wrap .action-multicheck-toggle',
                '.admin__data-grid-header .action-select-wrap .action-select',
                '.data-grid .action-multicheck-wrap .action-multicheck-toggle',
                '.admin__data-grid-header .action-select',
                '.dashboard-advanced-reports .action-external',
                '.dashboard-advanced-reporting .action-external',
                '.page-header .admin__action-dropdown:hover',
                '.page-header .admin__action-dropdown:focus',
                '.admin__data-grid-header .admin__action-dropdown:hover',
                '.admin__data-grid-header .admin__action-dropdown:focus',
                '.admin__data-grid-header ._active > .admin__action-dropdown',
                '.page-header ._active > .admin__action-dropdown',
                '.store-switcher .admin__action-dropdown:hover',
                '.store-switcher .admin__action-dropdown:focus',
                '.admin__data-grid-header .action-next:disabled',
                '.admin__data-grid-header .action-previous:disabled',
                '.admin__data-grid-header .action-multicheck-toggle',
                '.data-grid .action-multicheck-toggle',
                '.data-grid .action-select',
                '.admin__data-grid-header .selectmenu-toggle',
                '.admin__data-grid-header .selectmenu-toggle:hover',
                '.admin__data-grid-header .selectmenu-toggle:focus',
                '.admin__data-grid-header .action-select-wrap .action-select::before',
                '.admin__data-grid-header .selectmenu-item-action',
                '.admin__data-grid-header .selectmenu-item .action-edit',
                '.admin__data-grid-header .selectmenu-item-edit .action-save',
                '.admin__data-grid-header .selectmenu-item-edit .action-delete',
                '.pagebuilder-header .template-buttons button',
                '.pagebuilder-header .template-buttons button:hover',
                '.pagebuilder-header .template-buttons button:focus',
                '.selectmenu .selectmenu-toggle',
                '.selectmenu .selectmenu-toggle::before',
                '.selectmenu .selectmenu-toggle:hover',
                '.selectmenu .selectmenu-toggle:focus',
                '.selectmenu .selectmenu-item-action',
                '.selectmenu .selectmenu-item .action-edit',
                '.selectmenu .selectmenu-item-edit .action-save',
                '.selectmenu .selectmenu-item-edit .action-delete',
                '.additional-cache-management p > button',
            ],
        ],
        'secondary-button-text' => [
            'color' => [
                '.action-secondary',
                '.action-default:not(.action-primary)',
                '.section-config input[type="file"]::file-selector-button',
                '.page-header .admin__action-dropdown',
                '.page-header .admin__action-dropdown::before',
                '.page-header .admin__action-dropdown-text',
                '.admin__data-grid-header .admin__action-dropdown',
                '.admin__data-grid-header .admin__action-dropdown::before',
                '.admin__data-grid-header .admin__action-dropdown-text',
                '.page-main-actions .store-switcher .dropdown-toggle',
                '.store-switcher .admin__action-dropdown',
                '.admin__data-grid-header .action-previous::before',
                '.admin__data-grid-header .action-next::before',
                '.admin__data-grid-header .action-select-wrap .action-select',
                '.admin__data-grid-header .action-select',
                '.dashboard-advanced-reports .action-external',
                '.dashboard-advanced-reporting .action-external',
                '.page-header .admin__action-dropdown:hover',
                '.page-header .admin__action-dropdown:focus',
                '.admin__data-grid-header .admin__action-dropdown:hover',
                '.admin__data-grid-header .admin__action-dropdown:focus',
                '.admin__data-grid-header ._active > .admin__action-dropdown',
                '.page-header ._active > .admin__action-dropdown',
                '.store-switcher .admin__action-dropdown:hover',
                '.store-switcher .admin__action-dropdown:focus',
                '.admin__data-grid-header .admin__action-dropdown .admin__action-dropdown-text',
                '.data-grid .action-select',
                '.data-grid .action-multicheck-toggle',
                '.admin__scope-old .grid .filter .ui-datepicker-trigger::before',
                '.admin__data-grid-header .selectmenu-toggle',
                '.admin__data-grid-header .selectmenu-toggle::before',
                '.admin__data-grid-header .selectmenu-item-action',
                '.admin__data-grid-header .selectmenu-item .action-edit',
                '.admin__data-grid-header .selectmenu-item-edit .action-save',
                '.admin__data-grid-header .selectmenu-item-edit .action-delete',
                '.pagebuilder-header .template-buttons button',
                '.selectmenu .selectmenu-toggle',
                '.selectmenu .selectmenu-toggle:hover',
                '.selectmenu .selectmenu-toggle:focus',
                '.selectmenu .selectmenu-item-action',
                '.selectmenu .selectmenu-item .action-edit',
                '.selectmenu .selectmenu-item-edit .action-save',
                '.selectmenu .selectmenu-item-edit .action-delete',
                '.additional-cache-management p > button',
                '.selectmenu .selectmenu-toggle::before',
            ],
            'border-top-color' => [
                '.page-header .admin__action-dropdown::after',
                '.admin__data-grid-header .admin__action-dropdown::after',
                '.store-switcher .admin__action-dropdown::after',
                '.data-grid .action-select::after',
                '.admin__data-grid-header .selectmenu-toggle::after',
                '.admin__data-grid-header .action-select-wrap .action-select::after',
                '.selectmenu .selectmenu-toggle::after',
            ],
        ],
        'grid-header-background' => [
            'background-color' => [
                '.data-grid th',
                '.data-grid .data-grid-th',
            ],
        ],
        'grid-header-text' => [
            'color' => [
                '.data-grid th',
                '.data-grid .data-grid-th',
            ],
        ],
        'grid-row-background' => [
            'background-color' => [
                '.data-grid tbody tr td',
            ],
        ],
        'grid-alternate-background' => [
            'background-color' => [
                '.data-grid tbody tr:nth-child(even) td',
            ],
        ],
        'grid-hover-background' => [
            'background-color' => [
                '.data-grid tbody tr:hover td',
                '.data-grid tbody tr:nth-child(even):hover td',
                '.categories-side-col .x-tree-node .x-tree-node-over',
                '.category-tree .x-tree-node .x-tree-node-over',
            ],
        ],
        'grid-selected-background' => [
            'background-color' => [
                '.data-grid tbody tr._selected td',
                '.data-grid tbody tr:nth-child(even)._selected td',
                '.data-grid tbody tr._selected:hover td',
                '.data-grid tbody tr:nth-child(even)._selected:hover td',
                '.categories-side-col .x-tree-node .x-tree-selected',
                '.category-tree .x-tree-node .x-tree-selected',
                '.categories-side-col .x-tree-node .x-tree-selected a span',
                '.category-tree .x-tree-node .x-tree-selected a span',
                '.ui-datepicker .ui-datepicker-calendar .ui-state-active',
                '.ui-datepicker .ui-datepicker-calendar .ui-datepicker-current-day',
            ],
        ],
        'grid-text' => [
            'color' => [
                '.data-grid tbody td',
                '.admin__scope-old .grid tr.filter th',
                '.admin__scope-old .grid tr.filter td',
                '.data-grid tr.filter th',
                '.data-grid tr.filter td',
                '.grid tr.filter th',
                '.grid tr.filter td',
                'tr.data-grid-filters[data-role="filter-form"]',
                'tr.data-grid-filters[data-role="filter-form"] > td',
                '.data-grid tr.data-grid-filters[data-role="filter-form"] > td',
                '.data-grid tr.data-grid-filters[data-role="filter-form"]:hover > td',
            ],
        ],
        'grid-border' => [
            'border-color' => [
                '.data-grid th',
                '.data-grid td',
                '.admin__scope-old .grid tr.filter th',
                '.admin__scope-old .grid tr.filter td',
                'tr.data-grid-filters[data-role="filter-form"]',
                'tr.data-grid-filters[data-role="filter-form"] > td',
                '.data-grid tr.data-grid-filters[data-role="filter-form"] > td',
                '.data-grid tr.data-grid-filters[data-role="filter-form"]:hover > td',
            ],
        ],
        'grid-filter-background' => [
            'background-color' => [
                '.admin__data-grid-filters-wrap',
                '.admin__data-grid-filters',
                '.admin__scope-old .grid tr.filter th',
                '.admin__scope-old .grid tr.filter td',
                '.data-grid tr.filter th',
                '.data-grid tr.filter td',
                '.grid tr.filter th',
                '.grid tr.filter td',
                'tr.data-grid-filters[data-role="filter-form"]',
                'tr.data-grid-filters[data-role="filter-form"] > td',
                '.data-grid tr.data-grid-filters[data-role="filter-form"] > td',
                '.data-grid tr.data-grid-filters[data-role="filter-form"]:hover > td',
            ],
        ],
        'dialog-background' => [
            'background-color' => [
                '.modal-popup .modal-inner-wrap',
                '.modal-slide .modal-inner-wrap',
                '.modal-custom .modal-inner-wrap',
            ],
        ],
        'dialog-text' => [
            'color' => [
                '.modal-popup .modal-inner-wrap',
                '.modal-slide .modal-inner-wrap',
                '.modal-custom .modal-inner-wrap',
                '.modal-title',
            ],
        ],
        'dialog-overlay' => [
            'background-color' => [
                '.modals-overlay',
            ],
        ],
    ];

    private const LOGIN_RULES = [
        'login-background' => ['background-color' => ['']],
        'login-panel-background' => ['background-color' => ['.page-wrapper']],
        'login-text' => ['color' => ['.page-wrapper', '.admin__legend', '.admin__legend span', '.del001-login-title', '.admin__field-label', '.admin__field-info']],
        'login-border' => ['border-color' => ['.page-wrapper']],
        'login-input-background' => ['background-color' => ['.admin__control-text', '.input-text']],
        'login-input-text' => ['color' => ['.admin__control-text', '.input-text']],
        'login-input-border' => ['border-color' => ['.admin__control-text', '.input-text']],
        'login-button-background' => ['background-color' => ['.action-primary'], 'border-color' => ['.action-primary']],
        'login-button-hover-background' => ['background-color' => ['.action-primary:hover', '.action-primary:focus', '.action-primary:active'], 'border-color' => ['.action-primary:hover', '.action-primary:focus', '.action-primary:active']],
        'login-button-text' => ['color' => ['.action-primary']],
        'login-link' => ['color' => ['.links a', '.login-content a:not(.action-primary)', '.login-footer a']],
        'login-link-hover' => ['color' => ['.links a:hover', '.login-content a:not(.action-primary):hover', '.login-footer a:hover']],
        'login-footer-text' => ['color' => ['.login-footer', '.login-footer .copyright']],
    ];

    public static function admin(array $tokens): string
    {
        return self::render('body:not(.page-layout-admin-login)', $tokens, self::ADMIN_RULES, CssVariables::admin($tokens));
    }

    public static function login(array $tokens): string
    {
        return self::render('body.page-layout-admin-login', $tokens, self::LOGIN_RULES, CssVariables::login($tokens));
    }

    /** @return array<string, array<string, string[]>> Static rules for a client-side preview. */
    public static function adminRules(): array
    {
        return self::ADMIN_RULES;
    }

    /** @return array<string, array<string, string[]>> */
    public static function loginRules(): array
    {
        return self::LOGIN_RULES;
    }

    private static function inputColorScheme(string $color): string
    {
        $hex = substr(trim($color), 1);
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        $rgb = array_map(static function (string $part): float {
            $value = hexdec($part) / 255;
            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split($hex, 2));
        $luminance = 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2];
        return $luminance < 0.179 ? 'dark' : 'light';
    }

    private static function scopeSelector(string $scope, string $selector): string
    {
        if ($selector === '') {
            return $scope;
        }
        if ($scope === 'body:not(.page-layout-admin-login)') {
            // Neither generic nor editor-specific rules may enter the native canvas.
            $guard = ':not(:where(.pagebuilder-stage,.pagebuilder-stage *,.pagebuilder-canvas,.pagebuilder-canvas *))';
            $pseudo = strpos($selector, '::');
            $selector = $pseudo === false ? $selector . $guard
                : substr($selector, 0, $pseudo) . $guard . substr($selector, $pseudo);
        }
        return $scope . ' ' . $selector;
    }

    private static function scopedRule(string $scope, array $selectors, string $declarations): string
    {
        return "\n" . implode(',', array_map(
            static fn(string $selector): string => self::scopeSelector($scope, $selector),
            $selectors
        )) . '{' . $declarations . '}';
    }

    private static function render(string $scope, array $tokens, array $rules, string $variables): string
    {
        if ($variables === '') {
            return '';
        }
        $css = $scope . '{' . $variables . '}';
        foreach ($rules as $token => $properties) {
            if (Color::normalize($tokens[$token] ?? null) === '') {
                continue;
            }
            foreach ($properties as $property => $selectors) {
                $scoped = array_map(static fn(string $selector): string => self::scopeSelector($scope, $selector), $selectors);
                $css .= "\n" . implode(',', $scoped) . '{' . $property
                    . ':var(--del001-' . $token . ')!important;}';
            }
        }
        if ($scope === 'body:not(.page-layout-admin-login)') {
            // Hover on the flyout uses the rail pair; incomplete legacy palettes
            // keep the existing active pair instead of emitting unset variables.
            if (Color::normalize($tokens['menu-background'] ?? null) !== ''
                && Color::normalize($tokens['menu-text'] ?? null) !== '') {
                $css .= self::scopedRule($scope, [
                    '.admin__menu .level-0 > .submenu a:hover',
                    '.admin__menu .level-0 > .submenu a:focus-visible',
                ], 'background-color:var(--del001-menu-background)!important;'
                    . 'color:var(--del001-menu-text)!important;');
            }
            // Magento uses white gradient backgrounds on several dropdowns and
            // the dashboard tab strip; retain native arrows on select elements.
            if (Color::normalize($tokens['secondary-button-background'] ?? null) !== '') {
                $css .= self::scopedRule($scope, [
                    '.page-header .admin__action-dropdown',
                    '.admin__data-grid-header .admin__action-dropdown',
                    '.store-switcher .admin__action-dropdown',
                    '.admin__data-grid-header .selectmenu-toggle',
                    '.selectmenu .selectmenu-toggle',
                    '.selectmenu .selectmenu-toggle::before',
                    '.additional-cache-management p > button',
                    '.admin__data-grid-header .action-select-wrap .action-select',
                    '.admin__data-grid-header .action-select-wrap .action-select::before',
                ], 'background-image:none!important;');
            }
            if (Color::normalize($tokens['input-background'] ?? null) !== '') {
                $css .= self::scopedRule($scope, [
                    'select.admin__control-select:not([multiple])',
                    '.admin__scope-old .grid .filter select:not([multiple])',
                    '.data-grid tr.filter select:not([multiple])',
                    '.admin__data-grid-header select:not([multiple])',
                ], 'appearance:auto!important;background-image:none!important;'
                    . 'color-scheme:' . self::inputColorScheme($tokens['input-background']) . '!important;');
            }
            // Stage content is a storefront representation, not an admin surface.
            // Restore the native admin baseline for otherwise inherited text only;
            // do not set a canvas background or change authored styles/iframe content.
            if (Color::normalize($tokens['content-text'] ?? null) !== '') {
                // Zero specificity lets native or authored explicit colors win.
                $css .= "\n" . ':where(' . $scope . ') :where(.pagebuilder-stage,.pagebuilder-canvas:not(.pagebuilder-stage *)){color:#41362f;}';
            }
            // Native grid rows use negative gutter margins. Painting them creates
            // overhanging stripes; preserve their layout and keep real filters themed.
            if (Color::normalize($tokens['grid-filter-background'] ?? null) !== '') {
                $css .= self::scopedRule($scope, [
                    '.admin__data-grid-header > .admin__data-grid-header-row',
                    '.admin__data-grid-header-row > .admin__data-grid-actions-wrap',
                ], 'background-color:transparent!important;');
            }
            if (Color::normalize($tokens['surface-background'] ?? null) !== '') {
                // Only dashboard cards receive spacing; preserve native columns and tabs.
                $css .= self::scopedRule($scope, [
                    '.dashboard-container .dashboard-item',
                    '.dashboard-container .dashboard-totals',
                ], 'box-sizing:border-box;padding:12px 16px;');
                $css .= self::scopedRule($scope, [
                    '.dashboard-container .dashboard-item > .dashboard-item-title',
                ], 'margin-bottom:6px;');
                $css .= self::scopedRule($scope, [
                    '.dashboard-container .dashboard-item-content > .empty-text',
                ], 'padding:8px 12px;');
                $css .= self::scopedRule($scope, [
                    '.dashboard-container .dashboard-item .dashboard-item-content > .empty-text',
                ], 'padding:4px 0 0;');
                $css .= self::scopedRule($scope, [
                    '.tabs-horiz::after', '.tabs-horiz::before', '.tabs-horiz .ui-tabs-anchor',
                    '.dashboard-container .ui-tabs::after', '.dashboard-container .ui-tabs::before',
                ], 'background-image:none!important;');
            }
        }
        return $css;
    }
}
