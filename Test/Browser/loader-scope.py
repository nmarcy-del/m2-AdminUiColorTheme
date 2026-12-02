"""In-memory Chromium fixture for the boot guard and content-only loader, not Magento."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright, expect

WEB = Path(__file__).resolve().parents[2] / 'view/adminhtml/web'
MARKER = '<div id="del001-studio-boot" data-phase="loading" hidden role="status"><span class="del001-studio-boot-loading">Loading</span><span class="del001-studio-boot-saving">Saving</span></div>'
HTML = '''<!doctype html><html><head><style>STYLES</style><script>BOOT</script></head><body>
<header id="header">Magento admin <button id="save">Save</button></header>
<nav id="nav">Stores / Del001</nav><main id="content">MARKER<form id="config-edit-form"><input value="Native configuration"></form></main><footer id="footer">Magento copyright</footer></body></html>'''
CSS = (WEB / 'css/configuration.css').read_text() + '\nbody {margin:0;--del001-page-background:#151922} header, footer {height:48px} nav {float:left;width:200px} main {margin-left:210px}'
JS = (WEB / 'js/studio-boot.js').read_text()

def markup(studio=True):
    # No HTTP requests: scripts and styles are fixture-owned. This does not test CSP.
    return HTML.replace('STYLES', CSS).replace('BOOT', JS).replace('MARKER', MARKER if studio else '')

with sync_playwright() as p:
    browser = p.chromium.launch(executable_path=os.environ.get('CHROMIUM', '/usr/bin/chromium'))
    for width in (1280, 800):
        page = browser.new_page(viewport={'width': width, 'height': 900})
        errors = []
        page.on('pageerror', lambda err: errors.append(str(err)))
        page.set_content(markup())
        loader, content = page.locator('#del001-studio-boot'), page.locator('#content')
        def check_scope():
            expect(loader).to_be_visible()
            expect(page.locator('#config-edit-form')).to_be_hidden()
            expect(page.locator('#save')).to_be_hidden()
            for ident in ('header', 'nav', 'footer'):
                expect(page.locator('#' + ident)).to_be_visible()
            a, b = loader.bounding_box(), content.bounding_box()
            assert a and b and a['x'] >= b['x'] and a['width'] <= b['width']
            assert a['y'] >= b['y'] and a['height'] < 900
            assert page.evaluate('getComputedStyle(document.getElementById("del001-studio-boot")).position') == 'static'
        check_scope()
        page.evaluate('window.del001StudioBoot.finish()')
        expect(loader).to_be_hidden()
        expect(page.locator('#config-edit-form')).to_be_visible()
        page.evaluate('window.del001StudioBoot.saving()')
        check_scope()
        expect(loader).to_have_attribute('data-phase', 'saving')
        page.evaluate('window.del001StudioBoot.restore()')
        expect(loader).to_be_hidden()
        expect(page.locator('#config-edit-form')).to_be_visible()
        page.close()
        page = browser.new_page(viewport={'width': width, 'height': 900})
        page.set_content(markup(False))
        loader = page.locator('#del001-studio-boot')
        expect(page.locator('#config-edit-form')).to_be_visible()
        expect(loader).to_have_count(0)
        assert not errors, errors
        print(f'PASS: content-only loader, saving/restore, other sections ({width}px)')
        page.close()
    page = browser.new_page(java_script_enabled=False)
    page.set_content(markup())
    expect(page.locator('#config-edit-form')).to_be_visible()
    expect(page.locator('#del001-studio-boot')).to_be_hidden()
    print('PASS: native form visible without JS')
    browser.close()
