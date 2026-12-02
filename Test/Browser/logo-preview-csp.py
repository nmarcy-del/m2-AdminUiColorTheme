"""Offline Chromium test of the actual preview code, without a Magento server or React bundle."""
import base64
import hashlib
import json
import os
import re
from pathlib import Path
from playwright.sync_api import sync_playwright, expect

ROOT = Path(__file__).resolve().parents[2]
WEB = ROOT / 'view/adminhtml/web'
PNG = base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jMioAAAAASUVORK5CYII=')
# The bundled raster asset is a real PNG, not an arbitrary URL supplied by a file.
def data(mime, content):
    return 'data:' + mime + ';base64,' + base64.b64encode(content).decode()

config = json.loads((ROOT / 'Test/Fixture/preview-config.json').read_text())
config.update(stylesheet=data('text/css', (WEB / 'css/preview.css').read_bytes()),
              nativeLogo=data('image/png', (WEB / 'images/default/admin-logo.png').read_bytes()),
              loginLogo='', adminLogo='', defaultAdminLogo='', defaultLoginLogo='',
              maxBytes=4*1024*1024, maxDimension=2048, inlineStudio=False)
state = (WEB / 'js/preview-state.js').read_text()
preview = (WEB / 'js/preview.js').read_text()
harness = '''window.modules = {};
window.violations = [];
document.addEventListener('securitypolicyviolation', e => violations.push(e.violatedDirective));
window.define = function(deps, factory) {
 if (!deps.length) { modules.state = factory(); return; }
 modules.preview = factory(function(el) { return {on: function(events, fn) {
  events.split(' ').forEach(event => el.addEventListener(event.split('.')[0], fn));
 }, trigger: function(event) { el.dispatchEvent(new Event(event, {bubbles:true})); }}; }, x=>x, modules.state, null);
};'''
start = 'modules.preview(' + json.dumps(config) + ');'
fields = '''<form id="config-edit-form" enctype="multipart/form-data">
<h2><a id="ui_theme_admin_branding-head">Admin</a></h2><fieldset id="ui_theme_admin_branding"><input type="file" id="ui_theme_admin_branding_logo" name="admin"><input type="checkbox" id="ui_theme_admin_branding_logo_delete"></fieldset>
<h2><a id="ui_theme_login_branding-head">Login</a></h2><fieldset id="ui_theme_login_branding"><input type="file" id="ui_theme_login_branding_logo" name="login"><input type="checkbox" id="ui_theme_login_branding_logo_delete"></fieldset></form>'''

def html(scripts, images, body=''):
    hashes = ' '.join("'sha256-" + base64.b64encode(hashlib.sha256(s.encode()).digest()).decode() + "'" for s in scripts)
    return ('<!doctype html><html><head><meta charset="utf-8"><meta http-equiv="Content-Security-Policy" content="default-src \'none\'; script-src '
            + hashes + '; style-src data:; img-src ' + images + '; base-uri \'none\'; form-action \'none\'"></head><body>'
            + body + ''.join('<script>' + s + '</script>' for s in scripts) + '</body></html>')

with sync_playwright() as p:
    browser = p.chromium.launch(executable_path=os.environ.get('CHROMIUM', '/usr/bin/chromium'), args=['--no-sandbox'])
    page = browser.new_page(viewport={'width':1280,'height':900})
    errors=[]
    page.on('pageerror',lambda err:errors.append(str(err)))
    page.set_content(html([harness,state,preview,start], 'data:', fields))
    trigger=page.get_by_role('button',name='Preview: Sign-in page',exact=True)
    expect(trigger).to_be_visible()
    trigger.click()
    popup=page.locator('.preview-popup')
    img=popup.locator('.mock-login-logo')
    expect(img).to_have_js_property('naturalWidth',128)
    login=page.locator('#ui_theme_login_branding_logo')
    login.set_input_files({'name':'logo.png','mimeType':'image/png','buffer':PNG})
    expect(img).to_have_attribute('src',re.compile(r'^data:image/png;base64,'))
    expect(img).to_have_js_property('naturalWidth',1)
    # No input rewrite: verify the exact original File remains in native multipart data.
    assert login.evaluate('(input) => input.files[0].size')==len(PNG)
    assert page.evaluate('new FormData(document.getElementById("config-edit-form")).get("login").name')=='logo.png'
    # Create a genuine JPEG and a large-dimension PNG in Chromium, without Pillow dependency.
    jpeg=base64.b64decode(page.evaluate('''() => { const c=document.createElement('canvas'); c.width=7; c.height=3;
        c.getContext('2d').fillRect(0,0,7,3); return c.toDataURL('image/jpeg').split(',')[1]; }'''))
    large=base64.b64decode(page.evaluate('''() => { const c=document.createElement('canvas'); c.width=2049; c.height=1;
        return c.toDataURL('image/png').split(',')[1]; }'''))
    login.set_input_files({'name':'replacement.jpg','mimeType':'image/jpeg','buffer':jpeg})
    expect(img).to_have_attribute('src',re.compile(r'^data:image/jpeg;base64,'))
    expect(img).to_have_js_property('naturalWidth',7)
    # Oversize dimensions and spoofed SVG return to the fixed fallback, without modifying the File.
    login.set_input_files({'name':'wide.png','mimeType':'image/png','buffer':large})
    expect(img).to_have_js_property('naturalWidth',128)
    login.set_input_files({'name':'fake.png','mimeType':'image/png','buffer':b'<svg xmlns="http://www.w3.org/2000/svg"></svg>'})
    expect(img).to_have_js_property('naturalWidth',128)
    login.set_input_files({'name':'logo.png','mimeType':'image/png','buffer':PNG})
    expect(img).to_have_js_property('naturalWidth',1)
    login.set_input_files([])
    expect(img).to_have_js_property('naturalWidth',128)
    assert not errors,errors
    assert not page.evaluate('violations'),page.evaluate('violations')
    print('PASS: data-only img-src, real PNG/JPEG previews, original multipart file, replacement and clear; zero CSP violations')
    page.close()
    # Intentionally prohibit data images. A blocked preview must become unavailable rather than invalid.
    page=browser.new_page()
    test='''window.testMode='pending'; window.testLogo = modules.state.localLogoPreviews({maxBytes:4194304,maxDimension:2048},()=>{ window.testMode=entry.mode; });
    const entry=testLogo.get('admin',new File([Uint8Array.from(atob('''+json.dumps(base64.b64encode(PNG).decode())+'''),c=>c.charCodeAt(0))],'logo.png',{type:'image/png'}));'''
    page.set_content(html([harness,state,test], "'none'"))
    page.wait_for_function("window.testMode === 'unavailable'")
    assert 'img-src' in page.evaluate('violations')
    print('PASS: blocked data preview becomes unavailable, not invalid (expected CSP violation in deliberately restrictive fixture)')
    browser.close()
