'use strict';
const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const config = require('../Fixture/preview-config.json');
const source = fs.readFileSync(path.join(__dirname, '../../view/adminhtml/web/js/preview-state.js'), 'utf8');
let state;
vm.runInNewContext(source, {define: (deps, factory) => { state = factory(); }});
const read = values => (key, fallback) => Object.hasOwn(values, key) ? values[key] : fallback;

test('saved legacy palette, explicit override and independent sign-in match PHP fixture', () => {
    const result = state.resolve(config, read({}));
    assert.equal(result.admin['menu-background'], '#123456');
    assert.equal(result.admin['page-background'], '#abcdef');
    assert.equal(result.login['login-background'], '#246');
    assert.equal(result.admin['grid-text'], undefined);
});

test('unsaved dark preset and overrides, clear and invalid values inherit', () => {
    const result = state.resolve(config, read({
        [config.presetPath]: 'dark', 'ui_theme/admin_branding/background': '',
        'ui_theme/grids/text_color': '#xyz', 'ui_theme/controls/button_text': ' #123 ',
        'ui_theme/login_branding/background': '#fff'
    }));
    assert.equal(result.admin['page-background'], '#151922');
    assert.equal(result.admin['grid-text'], '#e5e7eb');
    assert.equal(result.admin['button-text'], '#123');
    assert.equal(result.login['login-background'], '#fff');
    assert.equal(result.login['login-button-background'], '#1d4ed8');
});

test('all explicit theme roles inherit in both contexts and do not retain the previous palette', () => {
    const values = Object.fromEntries(Object.values({...config.adminPaths, ...config.loginPaths}).map(path => [path,'']));
    for (const preset of Object.keys(config.presetGroups)) {
        const result = state.resolve(config, read({...values,[config.presetPath]:preset}));
        assert.deepEqual({...result.admin},{...config.bases[preset]});
        assert.deepEqual({...result.login},{...config.loginBases[preset]});
    }
    const result = state.resolve(config, read({...values,[config.presetPath]:'light', 'ui_theme/admin_branding/background':'#abcdef'}));
    assert.equal(result.login['login-background'],'#f1f5f9');
});

test('native palette and unknown keys do not invent overrides', () => {
    for (const preset of ['native', '__proto__', 'invalid']) {
        const result = state.resolve(config, read({[config.presetPath]: preset, 'ui_theme/admin_branding/background': ''}));
        assert.equal(Object.keys(result.admin).length, 0);
    }
    assert.equal(state.fieldId('ui_theme/grids/text_color'), 'ui_theme_grids_text_color');
});

test('title is bounded, control-free, and remains literal text', () => {
    assert.equal(state.title('  <img>  '), '<img>');
    assert.equal(state.title('x'.repeat(121)), '');
    assert.equal(state.title('x\ny'), '');
    assert.equal(state.title('😀'.repeat(120)).length, 240);
});

test('preview local logos are bounded, never SVG, delete falls back to native', () => {
    const limits = {maxBytes: 4 * 1024 * 1024};
    assert.equal(state.logoMode({type:'image/png', size:1024 * 1024 + 1}, false, limits), 'local');
    assert.equal(state.logoMode({type:'image/png', size:limits.maxBytes}, false, limits), 'local');
    assert.equal(state.logoMode({type:'image/jpeg', size:0}, false, limits), 'invalid');
    assert.equal(state.logoMode({type:'image/png', size:123}, false, limits), 'local');
    assert.equal(state.logoMode({type:'image/jpeg', size:limits.maxBytes + 1}, false, limits), 'invalid');
    assert.equal(state.logoMode({type:'image/svg+xml', size:123}, false, limits), 'invalid');
    assert.equal(state.logoMode(null, true, limits), 'native');
    assert.equal(state.logoMode(null, false, limits), 'saved');
});

test('bundled defaults follow the draft palette without accepting arbitrary asset IDs', () => {
    const branding = {...config, nativeLogo:'/native.svg', nativeAdminLogo:'/native-admin.svg', defaultAdminLogo:'/admin.png', defaultLoginLogo:'/login.png'};
    for (const preset of Object.keys(config.presetGroups).filter(preset => preset !== 'native' && !config.presetGroups[preset].nativeBranding)) {
        assert.equal(state.defaultLogo('admin', branding, read({[config.presetPath]:preset})), '/admin.png');
        assert.equal(state.defaultLogo('login', branding, read({[config.presetPath]:preset})), '/login.png');
    }
    for (const preset of ['native','legacy','', '__proto__','invalid', 'native-extended-red', 'native-extended-green', 'native-extended-blue', 'native-extended-orange']) {
        assert.equal(state.defaultLogo('admin', branding, read({[config.presetPath]:preset})), '/native-admin.svg');
        assert.equal(state.defaultLogo('login', branding, read({[config.presetPath]:preset})), '/native.svg');
    }
});

test('every catalogue token has a preview CSS consumer', () => {
    const css = fs.readFileSync(path.join(__dirname, '../../view/adminhtml/web/css/preview.css'), 'utf8');
    for (const token of Object.keys({...config.adminPaths, ...config.loginPaths})) {
        assert.ok(css.includes('var(--del001-' + token + ','), token);
    }
});

test('Studio chrome uses saved overrides only for the original persisted preset', () => {
    const saved = state.studioChrome(config, read({}));
    assert.equal(saved.colors.page, '#abcdef');
    const edited = state.studioChrome(config, read({'ui_theme/admin_branding/background':'#ff0000'}));
    assert.deepEqual(edited, saved);
    const dark = state.studioChrome(config, read({[config.presetPath]:'dark', 'ui_theme/admin_branding/background':'#ff0000'}));
    assert.equal(dark.mode, 'dark');
    assert.equal(dark.colors.page, config.bases.dark['page-background']);
    assert.equal(dark.colors.primary, config.bases.dark['button-background']);
    assert.equal(state.studioChrome(config, read({[config.presetPath]:'native'})).mode, 'light');
    assert.deepEqual(state.studioChrome(config, read({[config.presetPath]:'legacy'})), saved);
});

test('all Studio chrome role pairs are readable and values are hex only, including invalid presets', () => {
    const l = hex => {
        const rgb = hex.slice(1).replace(/^(.)(.)(.)$/, '$1$1$2$2$3$3').match(/../g).map(part=>{
            const v = parseInt(part,16)/255; return v<=.04045?v/12.92:((v+.055)/1.055)**2.4;
        });
        return rgb[0]*.2126+rgb[1]*.7152+rgb[2]*.0722;
    };
    const pairs = [['page-text','page'],['page-muted','page'],['text','surface'],['heading','surface'],['muted','surface'],['alt-text','alt'],['input-text','input'],['primary-text','primary'],['primary-hover-text','primary-hover'],['secondary-text','secondary'],['selected-text','selected'],['accent','surface']];
    for (const preset of [...Object.keys(config.bases), '__proto__', 'invalid']) {
        const chrome = state.studioChrome(config, read({[config.presetPath]:preset}));
        for (const value of Object.values(chrome.colors)) assert.match(value, /^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i);
        for (const [a,b] of pairs) {
            const x=l(chrome.colors[a]), y=l(chrome.colors[b]);
            assert.ok((Math.max(x,y)+.05)/(Math.min(x,y)+.05)>=4.5, `${preset} ${a}/${b}`);
        }
    }
});


test('Prototype Array.from override cannot break Unicode title previews', () => {
    let legacyState;
    const context = vm.createContext({define: (deps, factory) => { legacyState = factory(); }});
    vm.runInContext(fs.readFileSync(path.join(__dirname, '../Fixture/prototype-array-from.js'), 'utf8'), context);
    assert.equal(vm.runInContext('Array.from(new Set([1, 2])).length', context), 0);
    vm.runInContext(source, context);
    assert.equal(legacyState.title('💡'.repeat(120)), '💡'.repeat(120));
    assert.equal(legacyState.title('💡'.repeat(121)), '');
    assert.equal(legacyState.title('a\nb'), '');
    assert.equal(legacyState.title('  <b>Literal</b>  '), '<b>Literal</b>');
    assert.equal(vm.runInContext('Array.from === $A', context), true);
});
