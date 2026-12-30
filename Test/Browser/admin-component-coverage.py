"""Computed styles for themed admin components on synthetic Magento markup."""

import json
import os
from pathlib import Path
import subprocess

from playwright.sync_api import sync_playwright


ROOT = Path(__file__).resolve().parents[2]
CASES = json.loads(subprocess.check_output(
    ['php', str(ROOT / 'Test/Standalone/admin-style-fixture.php'), '--custom'], text=True
))
MARKUP = '''<!doctype html>
<style>
    :root { color: black; background: white; }
    .admin__addon-prefix::before, .admin__addon-suffix::before,
    .page-actions-inner::before, .action-delete::before { content: "·"; }
    .action-select::after, .selectmenu-toggle::after, .admin__action-dropdown::after {
        content: ""; border: 4px solid transparent; border-top-color: black;
    }
    .jstree-hovered, .jstree-clicked { background: white; }
</style>
<style id="theme"></style>
<main class="page-content">
<section class="section-config">
    <select id="native-multiselect" class="select multiselect admin__control-multiselect" multiple size="3">
        <option value="one" selected>Selected one</option>
        <option value="two">Not selected</option>
        <option value="three" selected>Selected three</option>
    </select>
    <select id="disabled-multiselect" class="admin__control-multiselect" multiple disabled size="2">
        <option selected>Disabled selected</option><option>Disabled unselected</option>
    </select>
    <select id="single-select" class="admin__control-select">
        <option selected>Ordinary selected</option><option>Ordinary unselected</option>
    </select>
    <button id="outside">Outside the select</button>
</section>
<div class="pagebuilder-stage">
    <select id="canvas-multiselect" class="admin__control-multiselect" multiple size="2">
        <option selected>Canvas selected</option><option>Canvas unselected</option>
    </select>
</div>
<section id="customer" class="fieldset-wrapper customer-information">
    <div class="admin__page-section-title"><span class="title">Customer</span></div>
    <address>Synthetic billing address</address>
    <table class="admin__table-secondary"><tbody>
        <tr><td>Sample row one</td></tr><tr><td>Sample row two</td></tr>
    </tbody></table>
</section>
<div class="page-main-actions">
    <div class="page-actions _fixed"><div class="page-actions-inner"></div>
        <div class="page-actions-buttons">
            <button class="back">Back</button>
            <button class="action-default" disabled>Reset</button>
            <button>Make order</button>
        </div>
    </div>
</div>
<div class="admin__control-addon">
    <input class="admin__control-text"><label class="admin__addon-prefix"><span>CHF</span></label>
</div>
<div class="admin__control-addon">
    <input class="admin__control-text"><label class="admin__addon-suffix"><span>kgs</span></label>
</div>
<div class="action-select-wrap">
    <button class="action-select">Categories</button>
    <span class="admin__action-multiselect-crumb"><span>Category</span></span>
    <button class="action-basic">New Category</button>
</div>
<header class="page-header"><button class="admin__action-dropdown">Account</button></header>
<div class="selectmenu"><button class="selectmenu-toggle">Pager</button></div>
<div class="sticky-header">
    <span class="data-grid-cap-left"></span><span class="data-grid-cap-right"></span>
    <div class="admin__data-grid-filters-wrap"></div>
</div>
<section class="admin__scope-old">
    <div id="invoice" class="admin__page-section-item">
        <div class="admin__page-section-item-title">Invoice</div>
        <table class="data-table"><thead><tr><th>Title</th></tr></thead>
            <tbody><tr><td>Sample line</td></tr></tbody>
        </table>
        <table class="order-subtotal-table"><tfoot><tr><td><strong>12 CHF</strong></td></tr></tfoot></table>
    </div>
    <div id="shipment" class="admin__page-section-item">
        <div class="admin__page-section-item-title">Shipment</div>
        <address class="admin__page-section-item-content">Synthetic address</address>
        <table class="admin__control-table"><tbody><tr><td>Tracking</td></tr></tbody></table>
    </div>
    <table id="dynamic" class="admin__control-table"><thead><tr><th>Responsive Items</th></tr></thead>
        <tbody><tr><td><button class="action-delete">Delete</button></td></tr></tbody>
    </table>
    <div class="rule-tree-wrapper"><ul class="rule-tree"><li class="rule-param"><span class="label">ALL</span></li></ul></div>
    <ul><li class="admin__page-nav-item ui-state-active"><a class="admin__page-nav-link" href="#general">Integration Info</a></li></ul>
    <fieldset id="general" class="fieldset"><legend class="legend"><span>General</span></legend></fieldset>
    <div data-role="resource-tree">
        <a href="#" class="jstree-anchor">Resource</a>
        <a href="#" class="jstree-anchor jstree-hovered">Hovered</a>
        <a href="#" class="jstree-anchor jstree-clicked">Selected</a>
        <i class="jstree-icon"></i>
    </div>
    <a id="ordinary-link" href="#">Ordinary page link</a>
    <div class="message"><a class="message-link" href="#">Message link</a><button class="action-additional message-link">Message action</button></div>
</section>
<div class="access-denied-page"><h2 class="page-heading">Permission needed</h2></div>
<a class="action-advanced-reports" href="#">Go to Advanced Reporting</a>
<div class="data-grid-actions-cell"><a class="action-menu-item" href="#">Edit</a></div>
<button id="inline-action" class="action-additional">Advanced Pricing</button>
<div class="admin__data-grid-header">
    <div class="admin__action-dropdown-menu-header">Visible columns</div><button class="action-tertiary">Cancel</button>
</div>
<div class="jstree-default"><a href="#" class="jstree-hovered">Hovered</a><a href="#" class="jstree-clicked">Category</a></div>
<p class="notifications-entry-description">Message</p><time class="notifications-entry-time">Today</time>
<input class="_has-datepicker"><button class="ui-datepicker-trigger">Pick</button>
<div class="ui-datepicker"><a class="ui-datepicker-prev">Previous</a><table class="ui-datepicker-calendar">
    <tr><td class="ui-state-disabled"><span>29</span></td></tr>
</table></div>
</main>
<div class="modal-popup"><button class="action-close">Close</button><div class="modal-content"><p><a id="modal-link" href="#">Documentation</a></p><div class="message"><p><a class="message-link" href="#">Message link</a></p></div></div></div>
<footer class="page-footer"><p class="magento-version"><strong>Magento</strong></p></footer>
'''

CHECKS = [
    ('UI-01', '#customer', 'background-color', 'surface-background'),
    ('UI-01', '#customer .title', 'color', 'heading-text'),
    ('UI-01', '#customer address', 'color', 'content-text'),
    ('UI-01', '#customer tbody tr:nth-child(1) td', 'background-color', 'surface-alternate-background'),
    ('UI-01', '#customer tbody tr:nth-child(2) td', 'background-color', 'surface-background'),
    ('UI-02', '.page-actions .back', 'color', 'content-text'),
    ('UI-02', '.page-actions .action-default:disabled', 'color', 'secondary-button-text'),
    ('UI-03', '.admin__addon-prefix span', 'color', 'input-text'),
    ('UI-03', '.admin__addon-prefix::before', 'background-color', 'input-background'),
    ('UI-04', '.page-actions-buttons > button:last-child', 'color', 'content-text'),
    ('UI-05', '.page-actions-inner::before', 'color', 'heading-text'),
    ('UI-06', '.admin__addon-suffix span', 'color', 'input-text'),
    ('UI-06', '.admin__addon-suffix::before', 'background-color', 'input-background'),
    ('UI-07', '.admin__action-multiselect-crumb', 'background-color', 'secondary-button-background'),
    ('UI-07', '.action-basic', 'color', 'secondary-button-text'),
    ('UI-07', '.action-select::after', 'border-top-color', 'secondary-button-text'),
    ('UI-08', '.sticky-header', 'background-color', 'surface-background'),
    ('UI-08', '.data-grid-cap-left', 'background-color', 'surface-background'),
    ('UI-08', '.data-grid-cap-right', 'background-color', 'surface-background'),
    ('UI-09', '#invoice .admin__page-section-item-title', 'color', 'heading-text'),
    ('UI-09', '#invoice .data-table th', 'background-color', 'surface-alternate-background'),
    ('UI-10', '.order-subtotal-table strong', 'color', 'heading-text'),
    ('UI-11', '#shipment', 'background-color', 'surface-background'),
    ('UI-11', '#shipment address', 'color', 'content-text'),
    ('UI-12', '#shipment .admin__control-table td', 'background-color', 'surface-background'),
    ('UI-13', '#dynamic th', 'background-color', 'surface-alternate-background'),
    ('UI-13', '#dynamic .action-delete::before', 'color', 'content-text'),
    ('UI-14', '.rule-param .label', 'color', 'content-text'),
    ('UI-14', '.rule-tree-wrapper', 'background-color', 'surface-background'),
    ('UI-15', '.admin__page-nav-link', 'background-color', 'surface-alternate-background'),
    ('UI-16', '.fieldset .legend span', 'color', 'heading-text'),
    ('UI-17', '.jstree-anchor:first-child', 'color', 'content-text'),
    ('UI-17', '[data-role="resource-tree"] .jstree-hovered', 'background-color', 'grid-hover-background'),
    ('UI-17', '[data-role="resource-tree"] .jstree-clicked', 'background-color', 'grid-selected-background'),
    ('Existing links', '#ordinary-link', 'color', 'link'),
    ('Existing account dropdown', '.admin__action-dropdown::after', 'border-top-color', 'secondary-button-text'),
    ('Existing pagination', '.selectmenu-toggle::after', 'border-top-color', 'secondary-button-text'),
    ('Denied page', '.access-denied-page .page-heading', 'color', 'heading-text'),
    ('Grid action', '.data-grid-actions-cell .action-menu-item', 'color', 'link'),
    ('Inline action', '#inline-action', 'color', 'link'),
    ('Grid panel', '.admin__action-dropdown-menu-header', 'color', 'content-text'),
    ('Grid panel', '.admin__data-grid-header .action-tertiary', 'color', 'link'),
    ('Modal link', '#modal-link', 'color', 'link'),
    ('Category tree', '.jstree-default .jstree-hovered', 'background-color', 'grid-hover-background'),
    ('Category tree', '.jstree-default .jstree-clicked', 'background-color', 'grid-selected-background'),
    ('Notifications', '.notifications-entry-description', 'color', 'content-text'),
    ('Notifications', '.notifications-entry-time', 'color', 'muted-text'),
    ('Modal close', '.action-close::before', 'color', 'dialog-text'),
    ('Datepicker', '.ui-datepicker-trigger::after', 'color', 'content-text'),
    ('Datepicker', '.ui-datepicker::before', 'background-color', 'surface-background'),
    ('Datepicker', '.ui-datepicker-calendar', 'background-color', 'surface-background'),
    ('Datepicker', '.ui-state-disabled span', 'background-color', 'surface-background'),
    ('Datepicker', '.ui-datepicker-prev::before', 'color', 'content-text'),
    ('Footer', '.magento-version strong', 'color', 'muted-text'),
    ('Multiselect', '#native-multiselect option[value="one"]', 'background-color', 'grid-selected-background'),
    ('Multiselect', '#native-multiselect option[value="one"]', 'color', 'grid-text'),
    ('Multiselect', '#native-multiselect option[value="two"]', 'background-color', 'input-background'),
    ('Multiselect', '#native-multiselect option[value="two"]', 'color', 'input-text'),
    ('Multiselect', '#native-multiselect option[value="three"]', 'background-color', 'grid-selected-background'),
    ('Multiselect', '#disabled-multiselect option:checked', 'background-color', 'grid-selected-background'),
    ('Multiselect', '#disabled-multiselect option:checked', 'color', 'grid-text'),
    ('Single select', '#single-select option:checked', 'background-color', 'input-background'),
    ('Single select', '#single-select option:checked', 'color', 'input-text'),
]


def rgb(hex_color):
    return 'rgb({}, {}, {})'.format(*(int(hex_color[i:i + 2], 16) for i in (1, 3, 5)))


with sync_playwright() as playwright:
    browser = playwright.chromium.launch(executable_path=os.getenv('CHROMIUM') or None)
    page = browser.new_page()
    page.set_content(MARKUP)

    def computed(selector, property_name):
        element, separator, pseudo = selector.partition('::')
        return page.locator(element).evaluate(
            '(node, [property, pseudo]) => getComputedStyle(node, pseudo).getPropertyValue(property)',
            [property_name, separator + pseudo if separator else None],
        )

    baseline = [computed(selector, prop) for _, selector, prop, _ in CHECKS]
    assert CASES['dark-custom']['tokens']['heading-text'] == '#ffd8a8'
    assert CASES['dark-custom']['tokens']['grid-selected-background'] == '#512d68'
    assert CASES['dark-custom']['tokens']['grid-text'] == '#f7d9ff'
    report_link = computed('.action-advanced-reports', 'color')
    def message_links():
        # At rest and hovered.
        colors = []
        for link in page.locator('.message-link').all():
            for hovered in (False, True):
                link.hover() if hovered else page.mouse.move(0, 0)
                colors.append(link.evaluate('(node) => getComputedStyle(node).color'))
        return colors

    native_message_links = message_links()
    canvas_baseline = computed('#canvas-multiselect option:checked', 'background-color')
    canvas_text_baseline = computed('#canvas-multiselect option:checked', 'color')
    for name in ('dark', 'light', 'nord-snow-blue', 'dark-custom'):
        case = CASES[name]
        page.locator('#theme').evaluate('(node, css) => node.textContent = css', case['css'])
        for label, selector, prop, token in CHECKS:
            actual = computed(selector, prop)
            expected = rgb(case['tokens'][token])
            assert actual == expected, (name, label, selector, prop, actual, expected)
        assert computed('.action-advanced-reports', 'color') == report_link, name
        # Native message banners keep a light background: a dark palette's link color is unreadable there.
        assert message_links() == native_message_links, name
        icon_filter = computed('.jstree-icon', 'filter')
        assert icon_filter == ('invert(1) hue-rotate(180deg)' if name.startswith('dark') else 'none')
        page.locator('.jstree-anchor:first-child').hover()
        assert computed('.jstree-anchor:first-child', 'color') == rgb(case['tokens']['content-text'])
        page.mouse.move(0, 0)
        # :checked follows the actual live selection, not the initial HTML attribute.
        select = page.locator('#native-multiselect')
        select.focus()
        select.select_option(['two', 'three'])
        for focused in (True, False):
            if not focused:
                page.locator('#outside').focus()
            assert select.evaluate('(node) => node === document.activeElement') == focused
            assert select.evaluate('(node) => Array.from(node.selectedOptions, option => option.value)') == ['two', 'three']
            for value in ('one', 'two', 'three'):
                option = f'#native-multiselect option[value="{value}"]'
                selected = value != 'one'
                actual = computed(option, 'background-color')
                expected = rgb(case['tokens']['grid-selected-background' if selected else 'input-background'])
                if focused and selected:
                    # Chromium may use its native focused listbox highlight.
                    # It must still distinguish selected from unselected options.
                    assert actual != rgb(case['tokens']['input-background']), (name, option, actual)
                else:
                    assert actual == expected, (name, focused, option, actual, expected)
                    actual = computed(option, 'color')
                    expected = rgb(case['tokens']['grid-text' if selected else 'input-text'])
                    assert actual == expected, (name, focused, option, actual, expected)
        assert computed('#canvas-multiselect option:checked', 'background-color') == canvas_baseline
        assert computed('#canvas-multiselect option:checked', 'color') == canvas_text_baseline
        select.select_option(['one', 'three'])
        page.locator('#outside').focus()

    for name in ('native-extended-red', 'native-extended-green', 'native-extended-blue', 'native-extended-orange'):
        page.locator('#theme').evaluate('(node, css) => node.textContent = css', CASES[name]['css'])
        assert [computed(selector, prop) for _, selector, prop, _ in CHECKS] == baseline, name
        assert computed('#canvas-multiselect option:checked', 'background-color') == canvas_baseline
        assert computed('#canvas-multiselect option:checked', 'color') == canvas_text_baseline
    page.locator('#theme').evaluate('(node, css) => node.textContent = css', CASES['native']['css'])
    assert [computed(selector, prop) for _, selector, prop, _ in CHECKS] == baseline
    # Magento moves its messages inside .login-content on the sign-in page.
    page.set_content('<style id="theme"></style><body class="page-layout-admin-login"><div class="login-content">'
                     '<a id="login-link" href="#">Link</a><div class="message"><a class="message-link" href="#">Message link</a></div></div>')
    native_message_links = message_links()
    page.locator('#theme').evaluate('(node, css) => node.textContent = css', CASES['dark-custom']['login_css'])
    assert computed('#login-link', 'color') == rgb(CASES['dark-custom']['login']['login-link'])
    assert message_links() == native_message_links, 'sign-in message'
    print(f'PASS: {len(CHECKS)} computed properties on four full palettes including custom, four Native Extended variants and Native')
    browser.close()
