"""Isolated Chromium smoke test. Requires Python Playwright and local Chromium, not Magento."""
import base64
import html
import json
import os
import re
import threading
import time
import xml.etree.ElementTree as ET
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from playwright.sync_api import sync_playwright, expect

ROOT = Path(__file__).resolve().parents[2]
WEB = ROOT / 'view/adminhtml/web'
CONFIG = json.loads((ROOT / 'Test/Fixture/preview-config.json').read_text())
CONFIG.update(stylesheet='/preview.css', nativeLogo='/native.svg', adminLogo='/saved.svg',
              loginLogo='/saved.svg', defaultAdminLogo='/default-admin.png', defaultLoginLogo='/default-login.png', title='Saved title', titleAlignment='', maxBytes=4 * 1024 * 1024, maxDimension=2048)
STUDIO = os.environ.get('TEST_STUDIO') == '1'
INLINE = os.environ.get('TEST_INLINE_STUDIO') == '1'
INLINE_FAILURE = os.environ.get('TEST_INLINE_FAILURE') == '1'
INLINE_TIMEOUT = os.environ.get('TEST_INLINE_TIMEOUT') == '1'
DEFAULTS = os.environ.get('TEST_BRANDING_DEFAULTS') == '1'
PROTOTYPE = os.environ.get('TEST_PROTOTYPE_COLLISION') == '1'
assert not PROTOTYPE or (INLINE and STUDIO and not DEFAULTS and not INLINE_FAILURE and not INLINE_TIMEOUT)
if DEFAULTS:
    defaults = ET.parse(ROOT / 'etc/config.xml').getroot().find('default/ui_theme')
    CONFIG.update(preset=defaults.findtext('theme/preset'), titleAlignment=defaults.findtext('login_branding/title_alignment'),
                  title='', adminLogo=CONFIG['nativeLogo'], loginLogo=CONFIG['nativeLogo'],
                  saved={path: '' for path in CONFIG['saved']})
    assert CONFIG['preset'] == 'green' and CONFIG['titleAlignment'] == 'center'
CONFIG.update(adminLogoDefaultSize=32, adminLogoLimits={
    axis: {'path': f'ui_theme/admin_branding/logo_max_{axis}', 'max': limit}
    for axis, limit in [('width', 88), ('height', 41)]
})
CONFIG['inlineStudio'] = INLINE or INLINE_FAILURE or INLINE_TIMEOUT
assert not (INLINE or INLINE_TIMEOUT) or STUDIO
GROUPS = ['theme', 'admin_branding', 'appearance', 'navigation', 'controls', 'grids', 'dialogs', 'login_branding']

def field(path, value):
    _, group, field_id = path.split('/')
    return '<input type="text" id="%s" name="groups[%s][fields][%s][value]" value="%s">' % (path.replace('/', '_'), group, field_id, html.escape(value, quote=True))

markup = ['<!doctype html><html><head><meta charset="utf-8"><title>Preview fixture</title><link rel="stylesheet" href="/configuration.css"><script src="/studio-boot.js"></script></head><body>',
          '<header id="fixture-header">Magento administration</header><aside id="fixture-nav">Stores / Del001</aside><main id="fixture-content">',
          ('<div id="del001-studio-boot" data-phase="loading" hidden role="status"><div class="del001-studio-boot-emblem"><img src="/default-admin.png" alt=""></div><span class="del001-studio-boot-loading">Loading Theme Studio…</span><span class="del001-studio-boot-saving">Saving configuration…</span></div>' if CONFIG['inlineStudio'] else ''),
          '<button id="save" type="button">Save Config</button><form id="config-edit-form" method="post" enctype="multipart/form-data">']
for group in GROUPS:
    ident = 'ui_theme_' + group
    markup += [f'<section><h2><a id="{ident}-head" href="#">{group}</a></h2><fieldset id="{ident}">']
    if group == 'theme':
        markup += ['<select id="ui_theme_theme_preset" name="groups[theme][fields][preset][value]">' + ''.join(f'<option{" selected" if p == CONFIG["preset"] else ""}>{p}</option>' for p in CONFIG['bases']) + '</select>']
    for path, value in CONFIG['saved'].items():
        if path.split('/')[1] == group:
            markup += [field(path, value)]
    if group == 'admin_branding':
        markup += [field(limit['path'], '32') for limit in CONFIG['adminLogoLimits'].values()]
    if group == 'login_branding':
        markup += [field('ui_theme/login_branding/title', CONFIG['title']),
                   '<select id="ui_theme_login_branding_title_alignment" name="groups[login_branding][fields][title_alignment][value]">' + ''.join(f'<option value="{a}"{" selected" if a == CONFIG["titleAlignment"] else ""}>{a or "Native (left)"}</option>' for a in ('', 'left', 'center', 'right')) + '</select>']
    if group in ('admin_branding', 'login_branding'):
        markup += [f'<input type="file" id="{ident}_logo" name="groups[{group}][fields][logo][value]"><input type="checkbox" name="groups[{group}][fields][logo][value][delete]">']
    markup += ['</fieldset></section>']
markup += ['</form></main><script src="/harness.js"></script><script src="/preview-state.js"></script><script src="/preview.js"></script>']
markup += ['<script src="/start.js"></script></body></html>']

HARNESS = """window.modules = {};
let studioRequest = null;
function loadStudio(deps, success, failure) {
 if (deps.length !== 1 || deps[0] !== 'Del001_AdminUiColorSwap/js/studio') {
    failure(new Error('Unexpected AMD dependency: ' + deps.join(','))); return;
 }
 if (!studioRequest) {
    studioRequest = new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = '/studio.js';
        script.onload = () => {
            if (modules.studio && typeof modules.studio.mount === 'function' &&
                typeof modules.studio.unmount === 'function') { resolve(modules.studio); }
            else { reject(new Error('Studio AMD exports missing: ' +
                Object.keys(modules.studio || {}).join(','))); }
        };
        script.onerror = () => reject(new Error('Studio AMD script failed to load'));
        document.head.appendChild(script);
    });
    studioRequest.catch(() => { studioRequest = null; });
 }
 studioRequest.then(success, error => {
    console.error("Studio load failed:", error.message);
    failure(error);
 });
}
window.define = function(deps, factory) {
 const source = new URL(document.currentScript.src).pathname;
 if (source === '/preview-state.js' && deps.length === 0) {
    modules.state = factory(); return;
 }
 if (source === '/studio.js') {
    const exports = {}, module = {exports};
    const args = deps.map(dep => {
        if (dep === 'require') return loadStudio;
        if (dep === 'exports') return exports;
        if (dep === 'module') return module;
        throw new Error('Unexpected Studio AMD dependency: ' + dep);
    });
    const value = factory(...args);
    modules.studio = value === undefined ? module.exports : value;
    return;
 }
 if (source !== '/preview.js' || deps.join(',') !== 'jquery,mage/translate,./preview-state,require') {
    throw new Error('Unexpected AMD registration: ' + source + ' ' + deps.join(','));
 }
 modules.preview = factory(function(el) { return {on: function(events, fn) {
 events.split(' ').forEach(event => el.addEventListener(event.split('.')[0], fn));
 }, trigger: function(event) { el.dispatchEvent(new Event(event, {bubbles:true})); }}; }, x => x, modules.state, loadStudio);
};
window.define.amd = {};
window.violations = [];
window.nativeSaves = [];
window.rejectSave = false;
document.getElementById('save').addEventListener('click', () => {
 const form = document.getElementById('config-edit-form');
 if (window.rejectSave) { form.dispatchEvent(new Event('invalid', {bubbles:true})); return; }
 window.nativeSaves.push({visible: form.getBoundingClientRect().height > 0,
  preset: new FormData(form).get('groups[theme][fields][preset][value]'),
  title: new FormData(form).get('groups[login_branding][fields][title][value]'),
  width: new FormData(form).get('groups[admin_branding][fields][logo_max_width][value]'),
  height: new FormData(form).get('groups[admin_branding][fields][logo_max_height][value]')});
});
document.addEventListener('securitypolicyviolation', e => violations.push(e.violatedDirective));
"""
if PROTOTYPE:
    # Load the exact conflicting function before AMD and the React bundle.
    HARNESS = (ROOT / 'Test/Fixture/prototype-array-from.js').read_text() + '\n' + HARNESS
SVG = b'<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"><rect width="24" height="24" fill="#468"/></svg>'
RESPONSES = {'/': ('text/html', ''.join(markup).encode()),
             '/harness.js': ('application/javascript', HARNESS.encode()),
             '/start.js': ('application/javascript', ('modules.preview(' + json.dumps(CONFIG) + ');').encode()),
             '/preview-state.js': ('application/javascript', (WEB / 'js/preview-state.js').read_bytes()),
             '/studio-boot.js': ('application/javascript', (WEB / 'js/studio-boot.js').read_bytes()),
             '/preview.js': ('application/javascript', (WEB / 'js/preview.js').read_bytes()),
             '/preview.css': ('text/css', (WEB / 'css/preview.css').read_bytes()),
             '/configuration.css': ('text/css', (WEB / 'css/configuration.css').read_bytes() + b'\n#fixture-nav {float:left;width:220px} #fixture-content {margin-left:240px}' + b'\nbody{--del001-page-background:#151922;--del001-grid-header-background:#303c50;--del001-login-panel-background:#222a37;}'),
             '/favicon.ico': ('image/svg+xml', SVG),
             '/native.svg': ('image/svg+xml', SVG), '/saved.svg': ('image/svg+xml', SVG),
             '/default-admin.png': ('image/png', (WEB / 'images/default/admin-logo.png').read_bytes()),
             '/default-login.png': ('image/png', (WEB / 'images/default/login-logo.png').read_bytes())}
if STUDIO and not INLINE_FAILURE:
    RESPONSES['/studio.js'] = ('application/javascript', (WEB / 'js/studio.js').read_bytes())

class Handler(BaseHTTPRequestHandler):
    def do_GET(self):
        if self.path not in RESPONSES:
            self.send_error(404)
            return
        if self.path == '/studio.js' and INLINE_TIMEOUT:
            time.sleep(14)
        elif self.path == '/studio.js' and INLINE:
            time.sleep(1.2)
        mime, content = RESPONSES[self.path]
        self.send_response(200)
        self.send_header('Content-Type', mime)
        self.send_header('Content-Security-Policy', "default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' data:; base-uri 'none'; form-action 'none'")
        self.end_headers()
        self.wfile.write(content)
    def log_message(self, *args):
        pass

server = ThreadingHTTPServer(('127.0.0.1', 0), Handler)
thread = threading.Thread(target=server.serve_forever, daemon=True)
thread.start()
try:
    with sync_playwright() as p:
        browser = p.chromium.launch(executable_path=os.environ.get('CHROMIUM', '/usr/bin/chromium'))
        page = browser.new_page(viewport={'width': 1280, 'height': 900})
        errors = []
        def report_error(error):
            errors.append(str(error))
            print('PAGE ERROR:', error, flush=True)
        page.on('pageerror', report_error)
        page.on('console', lambda message: print('CONSOLE ERROR:', message.text, flush=True)
                if message.type == 'error' else None)
        page.on('response', lambda response: print('HTTP ERROR:', response.status, response.url, flush=True)
                if response.status >= 400 else None)
        studio_requests = []
        page.on('request', lambda request: studio_requests.append(request.url)
                if request.url.endswith('/studio.js') else None)
        try:
            page.goto(f'http://127.0.0.1:{server.server_port}/', wait_until='domcontentloaded')
            if INLINE or INLINE_TIMEOUT:
                expect(page.locator('#del001-studio-boot')).to_be_visible()
                expect(page.locator('#config-edit-form')).to_be_hidden()
                expect(page.locator('#save')).to_be_hidden()
                expect(page.locator('#fixture-header')).to_be_visible()
                expect(page.locator('#fixture-nav')).to_be_visible()
                boot_rect = page.locator('#del001-studio-boot').bounding_box()
                content_rect = page.locator('#fixture-content').bounding_box()
                assert boot_rect['x'] >= content_rect['x'] and boot_rect['width'] <= content_rect['width']
                expect(page.locator('#del001-studio-boot')).to_have_css('color','rgb(255, 255, 255)')
                print('PASS: early branded loader before delayed AMD bundle, no native form visible')
                nojs = browser.new_page(java_script_enabled=False)
                nojs.goto(f'http://127.0.0.1:{server.server_port}/')
                expect(nojs.locator('#config-edit-form')).to_be_visible()
                expect(nojs.locator('#del001-studio-boot')).to_be_hidden()
                nojs.close()
                print('PASS: native form remains visible with JavaScript disabled')
            if DEFAULTS:
                expect(page.locator('#ui_theme_theme_preset')).to_have_value('green')
                expect(page.locator('#ui_theme_login_branding_title_alignment')).to_have_value('center')
                expect(page.locator('.del001-preview-trigger')).to_have_count(8)
                popup = page.locator('.preview-popup')
                trigger = page.get_by_role('button', name='Preview: Navigation', exact=True)
                trigger.hover()
                expect(popup.locator('.mock-admin-logo')).to_have_attribute('src', '/default-admin.png')
                expect(popup.locator('.mock-admin-logo')).to_have_js_property('naturalWidth', 128)
                trigger.click()
                page.keyboard.press('Escape')
                trigger = page.get_by_role('button', name='Preview: Sign-in page', exact=True)
                trigger.hover()
                expect(popup.locator('.mock-login-logo')).to_have_attribute('src', '/default-login.png')
                expect(popup.locator('.mock-login-logo')).to_have_js_property('naturalWidth', 573)
                expect(popup.locator('.mock-login-title')).to_have_css('text-align', 'center')
                trigger.click()
                page.locator('#ui_theme_theme_preset').select_option('native')
                expect(popup.locator('.mock-login-logo')).to_have_attribute('src', '/native.svg')
                page.locator('#ui_theme_theme_preset').select_option('green')
                expect(popup.locator('.mock-login-logo')).to_have_attribute('src', '/default-login.png')
                print('PASS: fresh-install green palette, centered sign-in, separate bundled logos and Native transition')
            elif INLINE_TIMEOUT:
                expect(page.locator('#config-edit-form')).to_be_visible(timeout=15000)
                expect(page.locator('#del001-studio-boot')).to_be_hidden()
                expect(page.get_by_text('Theme Studio is still loading.', exact=False)).to_be_visible()
                expect(page.locator('#del001-studio-inline .studio-app')).to_be_visible(timeout=5000)
                expect(page.locator('#config-edit-form')).to_be_hidden()
                expect(page.locator('.del001-studio-notice')).to_be_hidden()
                print('PASS: late Studio takes over an untouched native form')
                page.goto(f'http://127.0.0.1:{server.server_port}/', wait_until='domcontentloaded')
                expect(page.locator('#config-edit-form')).to_be_visible(timeout=15000)
                page.locator('#config-edit-form').click(position={'x': 2, 'y': 2})
                expect(page.get_by_role('button', name='Return to Theme Studio')).to_be_visible(timeout=5000)
                expect(page.locator('#config-edit-form')).to_be_visible()
                expect(page.locator('.del001-studio-notice')).to_be_hidden()
                page.get_by_role('button', name='Return to Theme Studio').click()
                expect(page.locator('#del001-studio-inline .studio-app')).to_be_visible()
                print('PASS: late Studio never replaces a native form in use')
                title = '#ui_theme_login_branding_title'
                # No pointer or key event reaches the form in any of these cases.
                for name, action in {
                    'focus': lambda t: t.locator(title).focus(),
                    'input': lambda t: t.locator(title).evaluate("e => { e.value = 'Dropped'; e.dispatchEvent(new Event('input', {bubbles: true})); }"),
                    'change': lambda t: t.locator('#ui_theme_theme_preset').select_option('dark'),
                }.items():
                    tab = browser.new_page()
                    tab.goto(f'http://127.0.0.1:{server.server_port}/', wait_until='domcontentloaded')
                    expect(tab.locator('#config-edit-form')).to_be_visible(timeout=15000)
                    action(tab)
                    back = tab.get_by_role('button', name='Return to Theme Studio')
                    expect(back).to_be_visible(timeout=5000)
                    expect(tab.locator('#config-edit-form')).to_be_visible()
                    if name == 'focus':
                        expect(tab.locator(title)).to_be_focused()
                    if name == 'input':
                        expect(tab.locator(title)).to_have_value('Dropped')
                    back.click()
                    expect(tab.locator('#del001-studio-inline .studio-app')).to_be_visible()
                    tab.close()
                    print(f'PASS: late Studio respects {name} inside the native form')
            elif INLINE_FAILURE:
                expect(page.locator('#config-edit-form')).to_be_visible()
                expect(page.locator('#save')).to_be_visible()
                expect(page.locator('.del001-preview-trigger')).to_have_count(8)
                expect(page.locator('#del001-studio-inline')).to_be_hidden()
                expect(page.get_by_text('Theme Studio could not load.', exact=False)).to_be_visible()
                print('PASS: classic fallback when React asset cannot load')
            elif INLINE:
                native = page.locator('#config-edit-form')
                studio = page.locator('#del001-studio-inline')
                expect(studio.locator('.studio-app')).to_be_visible()
                expect(native).to_be_hidden()
                expect(page.locator('#save')).to_be_hidden()
                expect(page.locator('#del001-studio-boot')).to_be_hidden()
                expect(studio.locator('.studio-app')).to_have_css('background-color','rgb(171, 205, 239)')
                assert len(studio_requests) == 1, studio_requests
                expect(studio.locator('form')).to_have_count(0)
                if PROTOTYPE:
                    assert page.evaluate('Array.from === window.$A && Array.from(new Set([1,2])).length === 0')
                    expect(page.locator('#ui_theme_theme_preset option')).to_have_count(57)
                    expect(page.locator('#ui_theme_theme_preset')).to_have_value('legacy')
                    gallery = studio.locator('.studio-gallery .studio-palette')
                    for mode, count in (('Light', 8), ('Dark', 9)):
                        studio.get_by_role('button', name=mode + ' themes', exact=True).click()
                        expected = {g['family'] for g in CONFIG['presetGroups'].values() if g['mode'] == mode.lower()}
                        assert len(expected) == count
                        expect(gallery).to_have_count(count)
                        assert set(gallery.locator('span:not(.studio-swatches)').all_text_contents()) == expected
                        expect(studio.locator('.studio-gallery .studio-palette[aria-pressed="true"]')).to_have_count(0)
                        expect(page.locator('#ui_theme_theme_preset')).to_have_value('legacy')
                    print('PASS: legacy, 57 native options, 8 light and 9 dark families under Prototype Array.from collision')
                studio.get_by_role('button', name='Dark themes', exact=True).click()
                studio.get_by_role('button', name='Atom Dark', exact=True).click()
                expect(studio.locator('.studio-accents button')).to_have_count(5)
                studio.get_by_role('group', name='Accent color').get_by_role('button', name='Green', exact=True).click()
                expect(page.locator('#ui_theme_theme_preset')).to_have_value('atom-dark-green')
                expect(studio).to_have_attribute('data-scheme','dark')
                dark_page = CONFIG['bases']['atom-dark-green']['page-background']
                assert studio.evaluate('(el) => el.style.getPropertyValue("--del001-studio-page")') == dark_page
                expect(studio.locator('.studio-live .mock-menu')).to_have_css('background-color', 'rgb(32, 88, 61)')
                expect(studio.locator('.studio-live .mock-submenu')).to_have_css('background-color', 'rgb(48, 115, 79)')
                expect(studio.locator('.studio-live .mock-submenu')).to_have_css('color', 'rgb(255, 255, 255)')
                studio.get_by_role('button', name='Undo', exact=True).click()
                expect(page.locator('#ui_theme_theme_preset')).not_to_have_value('atom-dark-green')
                studio.get_by_role('button', name='Redo', exact=True).click()
                expect(page.locator('#ui_theme_theme_preset')).to_have_value('atom-dark-green')
                studio.get_by_role('button', name='Clear all color overrides', exact=True).click()
                studio.get_by_role('button', name='Light themes', exact=True).click()
                studio.get_by_role('button', name='Core Light', exact=True).click()
                studio.get_by_role('group', name='Accent color').get_by_role('button', name='Default', exact=True).click()
                expect(studio.locator('.studio-live .admin-sample')).to_have_css('background-color', 'rgb(241, 245, 249)')
                expect(studio.locator('th').first).to_have_css('background-color', 'rgb(51, 65, 85)')
                studio.get_by_role('button', name='Native Magento', exact=True).click()
                expect(studio).to_have_attribute('data-scheme','light')
                expect(studio.locator('.studio-app')).to_have_css('background-color','rgb(244, 245, 247)')
                expect(studio.locator('.studio-live .admin-sample')).to_have_css('background-color', 'rgb(245, 245, 245)')
                expect(studio.locator('th').first).to_have_css('background-color', 'rgb(81, 73, 67)')
                studio.get_by_role('button', name='Native Extended', exact=True).click()
                expect(studio.locator('.studio-accents button')).to_have_count(4)
                for accent, rail, panel in [('Red', '136, 48, 63', '166, 66, 80'), ('Green', '32, 88, 61', '48, 115, 79'),
                                            ('Blue', '41, 77, 140', '56, 101, 172'), ('Orange', '132, 61, 20', '163, 77, 27')]:
                    studio.get_by_role('group', name='Accent color').get_by_role('button', name=accent, exact=True).click()
                    expect(page.locator('#ui_theme_theme_preset')).to_have_value('native-extended-' + accent.lower())
                    expect(studio.locator('.studio-live .mock-menu')).to_have_css('background-color', f'rgb({rail})')
                    expect(studio.locator('.studio-live .mock-submenu')).to_have_css('background-color', f'rgb({panel})')
                    expect(studio.locator('.studio-live .admin-sample')).to_have_css('background-color', 'rgb(245, 245, 245)')
                    expect(studio.locator('.studio-live th').first).to_have_css('background-color', 'rgb(81, 73, 67)')
                studio.get_by_role('button', name='Undo', exact=True).click()
                expect(page.locator('#ui_theme_theme_preset')).to_have_value('native-extended-blue')
                studio.get_by_role('button', name='Redo', exact=True).click()
                expect(page.locator('#ui_theme_theme_preset')).to_have_value('native-extended-orange')
                studio.get_by_role('button', name='Native Magento', exact=True).click()
                print('PASS: Native Extended gallery, four accents, native surfaces and history')
                studio.get_by_role('button', name='Dark themes', exact=True).click()
                studio.get_by_role('button', name='Moonlight II', exact=True).click()
                expect(page.locator('#ui_theme_theme_preset')).to_have_value('moonlight-ii-blue')
                expect(studio.locator('.studio-live .admin-sample')).to_have_css('background-color', 'rgb(32, 35, 53)')
                studio.get_by_role('navigation', name='Settings sections').get_by_role('button', name='Data grids', exact=True).click()
                header = studio.locator('#studio-inline-grid-header-background')
                chrome_before = studio.evaluate('(el) => el.getAttribute("style")')
                header.fill('#123456')
                assert studio.evaluate('(el) => el.getAttribute("style")') == chrome_before
                expect(page.locator('#ui_theme_grids_header_background')).to_have_value('#123456')
                expect(studio.locator('th').first).to_have_css('background-color', 'rgb(18, 52, 86)')
                header.fill('bad')
                expect(studio.get_by_role('button', name='Save configuration')).to_be_disabled()
                header.fill('#123456')
                expect(studio.get_by_role('button', name='Save configuration')).to_be_enabled()
                studio.get_by_role('button', name='Full preview', exact=True).click()
                dialog = studio.get_by_role('dialog', name='Full theme preview')
                expect(dialog).to_be_visible()
                expect(dialog.locator('th').first).to_have_css('background-color', 'rgb(18, 52, 86)')
                dialog.get_by_role('button', name='Close preview').click()
                expect(dialog).to_have_count(0)
                studio.get_by_role('navigation', name='Settings sections').get_by_role('button', name='Sign-in page', exact=True).click()
                studio.get_by_label('Sign-in title', exact=True).fill('Inline <title>')
                expect(page.locator('#ui_theme_login_branding_title')).to_have_value('Inline <title>')
                expect(studio.locator('.mock-login-title')).to_have_text('Inline <title>')
                expect(studio.locator('.mock-login-panel')).to_have_css('background-color', 'rgb(38, 42, 64)')
                align = studio.get_by_role('combobox', name='Sign-in title alignment', exact=True)
                align.select_option('center')
                expect(page.locator('#ui_theme_login_branding_title_alignment')).to_have_value('center')
                expect(studio.locator('.mock-login-title')).to_have_css('text-align', 'center')
                studio.get_by_role('button', name='Undo', exact=True).click()
                expect(studio.locator('.mock-login-title')).to_have_css('text-align', 'left')
                studio.get_by_role('button', name='Redo', exact=True).click()
                expect(studio.locator('.mock-login-title')).to_have_css('text-align', 'center')
                logo = studio.locator('.studio-logo-card')
                expect(logo.get_by_text('240 × 120 px · PNG / JPEG · 4 MiB · 2048 × 2048 px', exact=True)).to_be_visible()
                logo.get_by_role('button', name='Reset logo to default').click()
                expect(logo.locator('img')).to_have_attribute('src', '/default-login.png')
                expect(logo.get_by_role('status')).to_have_text('Will use default Del001 logo')
                expect(page.locator('[name="groups[login_branding][fields][logo][value][delete]"]')).to_be_checked()
                logo.get_by_role('button', name='Keep saved logo').click()
                expect(page.locator('[name="groups[login_branding][fields][logo][value][delete]"]')).not_to_be_checked()
                png = base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jMioAAAAASUVORK5CYII=')
                with page.expect_file_chooser() as chooser:
                    logo.get_by_role('button', name='Choose image').click()
                chooser.value.set_files({'name':'logo.png','mimeType':'image/png','buffer':png})
                expect(logo.locator('img')).to_have_attribute('src', re.compile(r'^data:image/png;base64,'))
                expect(logo.locator('img')).to_have_js_property('naturalWidth', 1)
                expect(studio.get_by_role('button', name='Save configuration')).to_be_enabled()
                logo.get_by_role('button', name='Clear selection').click()
                expect(logo.locator('img')).to_have_attribute('src','/saved.svg')
                colors = {token: '' for token in {**CONFIG['adminPaths'], **CONFIG['loginPaths']}}
                portable = dict(version=2, preset='nord-red', title='Imported title', titleAlignment='right', colors=colors)
                upload = studio.locator('input[type=file]')
                if PROTOTYPE:
                    unicode_title = '\U0001f4a1' * 120
                    upload.set_input_files({'name':'unicode.json','mimeType':'application/json','buffer':json.dumps(dict(portable, title=unicode_title)).encode()})
                    expect(page.locator('#ui_theme_login_branding_title')).to_have_value(unicode_title)
                    expect(studio.locator('.mock-login-title')).to_have_text(unicode_title)
                    expect(studio.get_by_role('button', name='Save configuration')).to_be_enabled()
                    upload.set_input_files({'name':'too-long.json','mimeType':'application/json','buffer':json.dumps(dict(portable, title=unicode_title + '\U0001f4a1')).encode()})
                    expect(studio.get_by_text('Theme import rejected.', exact=False)).to_be_visible()
                    expect(page.locator('#ui_theme_login_branding_title')).to_have_value(unicode_title)
                    assert page.evaluate('Array.from === window.$A && Array.from(new Set([1,2])).length === 0')
                    print('PASS: Unicode import and preview boundaries with unchanged Prototype global')
                upload.set_input_files({'name':'theme.json','mimeType':'application/json','buffer':json.dumps(portable).encode()})
                expect(page.locator('#ui_theme_theme_preset')).to_have_value('nord-red')
                expect(page.locator('#ui_theme_login_branding_title')).to_have_value('Imported title')
                expect(page.locator('#ui_theme_login_branding_title_alignment')).to_have_value('right')
                studio.get_by_role('button', name='Branding', exact=True).click()
                admin_card = studio.locator('.studio-logo-card').filter(has=page.get_by_role('heading', name='Admin logo', exact=True))
                width = admin_card.get_by_role('textbox', name=re.compile('Maximum width'))
                height = admin_card.get_by_role('textbox', name=re.compile('Maximum height'))
                img = admin_card.locator('img')
                expect(width).to_have_value('32')
                expect(height).to_have_value('32')
                width.fill('89')
                expect(width).to_have_attribute('aria-invalid', 'true')
                expect(studio.get_by_role('button', name='Save configuration')).to_be_disabled()
                width.fill('19')
                expect(img).to_have_css('width', '19px')
                expect(img).to_have_css('height', '19px')
                studio.get_by_role('button', name='Undo', exact=True).click()
                expect(width).to_have_value('89')
                studio.get_by_role('button', name='Redo', exact=True).click()
                expect(width).to_have_value('19')
                themed = dict(portable, version=3, adminLogoSize={'width': '88', 'height': '12'})
                upload.set_input_files({'name':'sized.json','mimeType':'application/json','buffer':json.dumps(themed).encode()})
                expect(width).to_have_value('88')
                expect(height).to_have_value('12')
                expect(img).to_have_css('width', '12px')
                expect(img).to_have_css('height', '12px')
                expect(page.locator('#ui_theme_admin_branding_logo_max_width')).to_have_value('88')
                expect(page.locator('#ui_theme_admin_branding_logo_max_height')).to_have_value('12')
                with page.expect_download() as exported:
                    studio.get_by_role('button', name='Export JSON').click()
                assert json.loads(exported.value.path().read_text()) == themed
                upload.set_input_files({'name':'legacy.json','mimeType':'application/json','buffer':json.dumps(portable).encode()})
                expect(width).to_have_value('88')
                expect(height).to_have_value('12')
                portable['colors']['unknown'] = 'red'
                upload.set_input_files({'name':'bad.json','mimeType':'application/json','buffer':json.dumps(portable).encode()})
                expect(studio.get_by_text('Theme import rejected.', exact=False)).to_be_visible()
                expect(page.locator('#ui_theme_theme_preset')).to_have_value('nord-red')
                studio.get_by_role('button', name='Classic settings').click()
                expect(native).to_be_visible()
                expect(studio).to_be_hidden()
                page.get_by_role('button', name='Return to Theme Studio').click()
                expect(studio).to_be_visible()
                expect(native).to_be_hidden()
                page.evaluate('window.rejectSave = true')
                studio.get_by_role('button', name='Save configuration').click()
                expect(native).to_be_visible()
                expect(page.locator('#del001-studio-boot')).to_be_hidden()
                assert page.evaluate('nativeSaves') == []
                page.get_by_role('button', name='Return to Theme Studio').click()
                page.evaluate('window.rejectSave = false')
                studio.get_by_role('button', name='Save configuration').click()
                expect(page.locator('#del001-studio-boot')).to_be_visible()
                expect(page.locator('#del001-studio-boot')).to_have_attribute('data-phase','saving')
                page.evaluate('window.del001StudioBoot.restore()')
                expect(native).to_be_visible()
                assert page.evaluate('nativeSaves') == [{'visible':True,'preset':'nord-red','title':'Imported title','width':'88','height':'12'}]
                print('PASS: inline Studio, gallery, history, live and full previews, logos, JSON, palette chrome, classic fallback, native save/validation rejection')
            else:
                expect(page.locator('.del001-preview-trigger')).to_have_count(8)
                popup = page.locator('.preview-popup')
                trigger = page.get_by_role('button', name='Preview: Data grids', exact=True)
                trigger.hover()
                expect(popup).to_be_visible()
                expect(popup.locator('.mock-grid tbody tr')).to_have_count(4)
                trigger.click()
                page.locator('#ui_theme_grids_header_background').fill('#123456')
                expect(popup.locator('th').first).to_have_css('background-color', 'rgb(18, 52, 86)')
                page.locator('#ui_theme_theme_preset').select_option('dark')
                page.locator('#ui_theme_grids_header_background').fill('')
                expect(popup.locator('th').first).to_have_css('background-color', 'rgb(48, 60, 80)')
                page.keyboard.press('Escape')
                expect(popup).to_be_hidden()
                print('PASS: hover, pin, grid states, unsaved update, palette inheritance, Escape')
                trigger = page.get_by_role('button', name='Preview: Sign-in page', exact=True)
                trigger.focus()
                expect(popup).to_be_visible()
                trigger.press('Enter')
                page.locator('#ui_theme_login_branding_title').fill('<b>Literal title</b>')
                expect(popup.locator('.mock-login-title')).to_have_text('<b>Literal title</b>')
                page.locator('#ui_theme_login_branding_panel_background').fill('#fedcba')
                expect(popup.locator('.mock-login-panel')).to_have_css('background-color', 'rgb(254, 220, 186)')
                expect(popup.locator('.mock-login-logo')).to_have_attribute('src', '/saved.svg')
                page.locator('[name="groups[login_branding][fields][logo][value][delete]"]').check()
                expect(popup.locator('.mock-login-logo')).to_have_attribute('src', '/default-login.png')
                page.locator('#ui_theme_theme_preset').select_option('native')
                expect(popup.locator('.mock-login-logo')).to_have_attribute('src', '/native.svg')
                page.locator('#ui_theme_theme_preset').select_option('dark')
                expect(popup.locator('.mock-login-logo')).to_have_attribute('src', '/default-login.png')
                png = base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jMioAAAAASUVORK5CYII=')
                page.locator('#ui_theme_login_branding_logo').set_input_files({'name':'logo.png','mimeType':'image/png','buffer':png})
                expect(popup.locator('.mock-login-logo')).to_have_attribute('src', re.compile(r'^data:image/png;base64,'))
                expect(popup.locator('.mock-login-logo')).to_have_js_property('naturalWidth', 1)
                popup.get_by_role('button', name='Full preview').click()
                full = page.locator('dialog[aria-label="Full sign-in preview"]')
                expect(full).to_be_visible()
                expect(full.locator('.mock-login-title')).to_have_text('<b>Literal title</b>')
                expect(full.locator('form,input')).to_have_count(0)
                expect(full.locator('.mock-login-panel')).to_have_css('background-color', 'rgb(254, 220, 186)')
                expect(full.locator('.mock-login-logo')).to_have_js_property('naturalWidth', 1)
                page.keyboard.press('Escape')
                expect(full).to_be_hidden()
                expect(popup).to_be_hidden()
                expect(trigger).to_be_focused()
                assert not studio_requests, studio_requests
                if STUDIO:
                    page.get_by_role('button', name='Theme Studio', exact=True).click()
                    studio = page.get_by_role('dialog', name='Theme Studio', exact=True)
                    expect(studio).to_be_visible()
                    assert len(studio_requests) == 1, studio_requests
                    expect(studio.locator('.studio-layout')).to_be_visible()
                    palette = studio.get_by_role('combobox', name='Theme palette', exact=True)
                    expect(palette).to_be_visible()
                    expect(palette).to_have_value('dark')
                    expect(palette.locator('option')).to_have_count(len(CONFIG['presetGroups']))
                    palette.select_option('atom-dark-green')
                    expect(page.locator('#ui_theme_theme_preset')).to_have_value('atom-dark-green')
                    studio.get_by_role('button', name='Data grids', exact=True).click()
                    expect(studio.locator('th').first).to_have_css('background-color', 'rgb(44, 49, 60)')
                    studio.get_by_label('Search colors').fill('grid-header-background')
                    studio.locator('#studio-grid-header-background').fill('#123456')
                    expect(page.locator('#ui_theme_grids_header_background')).to_have_value('#123456')
                    expect(studio.locator('th').first).to_have_css('background-color', 'rgb(18, 52, 86)')
                    studio.get_by_role('button', name='Inherit', exact=True).click()
                    expect(page.locator('#ui_theme_grids_header_background')).to_have_value('')
                    expect(studio.locator('th').first).to_have_css('background-color', 'rgb(44, 49, 60)')
                    studio.get_by_role('button', name='Sign-in page', exact=True).click()
                    studio.get_by_role('textbox', name='Sign-in title', exact=True).fill('Studio <title>')
                    expect(page.locator('#ui_theme_login_branding_title')).to_have_value('Studio <title>')
                    expect(studio.locator('.mock-login-title')).to_have_text('Studio <title>')
                    expect(studio.locator('form')).to_have_count(0)
                    expect(studio.locator('.mock-login-logo')).to_have_css('height', '120px')
                    expect(studio.locator('.mock-login-logo')).to_have_js_property('naturalWidth', 1)
                    studio.get_by_role('button', name='Close Studio').click()
                    expect(studio).to_be_hidden()
                    expect(page.get_by_role('button', name='Theme Studio', exact=True)).to_be_focused()
                    print('PASS: React Studio preset, native fields, live preview, inherit, login title, local logo and focus return')
            assert not errors, errors
            assert not page.evaluate('violations'), page.evaluate('violations')
            print('PASS: keyboard, literal title, panel, saved/delete/local logo, full preview, focus return, strict fixture CSP')
        except Exception:
            print('=== FIXTURE FAILURE DIAGNOSTICS ===', flush=True)
            print('JavaScript errors:', errors, flush=True)
            print('Studio requests:', studio_requests, flush=True)
            try:
                print('CSP violations:', page.evaluate('violations'), flush=True)
                dialog = page.locator('dialog.studio-full')
                if dialog.count() == 1:
                    print('Studio dialog open:', dialog.evaluate('(el) => el.open'), flush=True)
                    print('Studio content:', dialog.locator('.studio-mount').inner_html(timeout=2000)[:10000], flush=True)
                    print('Studio accessibility:', dialog.aria_snapshot(timeout=2000)[:10000], flush=True)
            except Exception as diagnostic_error:
                print('Diagnostic error:', diagnostic_error, flush=True)
            raise
        browser.close()
finally:
    server.shutdown()
    server.server_close()
