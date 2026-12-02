'use strict';

const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '../../view/adminhtml/web/js/color-picker.js'), 'utf8');

function setup({ disabled = false, readOnly = false, value = '#123456' } = {}) {
    const state = { disabled, readOnly, value, background: '', error: false, options: null, pickerColor: null };
    let listener;
    const input = {
        length: 1,
        first() { return this; },
        prop(name) { return state[name]; },
        val(next) {
            if (arguments.length === 0) return state.value;
            state.value = next;
            return this;
        },
        ColorPicker(options) { state.options = options; return this; },
        ColorPickerSetColor(color) { state.pickerColor = color; return this; },
        css(name, color) { if (name === 'backgroundColor') state.background = color; else if (name === 'color') state.ink = color; else assert.fail(name); return this; },
        on(events, callback) { listener = callback; return this; },
        triggerHandler() { listener(); return this; },
        trigger() { listener(); return this; }
    };
    const element = {};
    const error = {
        text() { return this; },
        hide() { state.error = false; return this; },
        appendTo() { return this; },
        toggle(show) { state.error = show; return this; }
    };
    const jquery = target => target === element ? { find: () => input } : error;
    let initialize;
    vm.runInNewContext(source, { define: (dependencies, factory) => { initialize = factory(jquery, text => text); } });
    initialize({}, element);
    return { state, input };
}

test('initially disabled dependent field works when enabled without reload', () => {
    const { state } = setup({ disabled: true });
    assert.ok(state.options);
    assert.equal(state.background, '#123456');
    assert.equal(state.options.onShow(), false);
    state.options.onChange(null, 'abcdef');
    assert.equal(state.value, '#123456');
    state.disabled = false;
    assert.equal(state.options.onShow(), true);
    state.options.onChange(null, 'abcdef');
    assert.equal(state.value, '#abcdef');
    assert.equal(state.background, '#abcdef');
    state.disabled = true;
    assert.equal(state.options.onShow(), false);
    state.disabled = false;
    assert.equal(state.options.onShow(), true);
});

test('read-only field shows its preview but cannot be edited by the picker', () => {
    const { state } = setup({ readOnly: true });
    assert.equal(state.background, '#123456');
    assert.equal(state.options.onShow(), false);
    state.options.onChange(null, 'abcdef');
    assert.equal(state.value, '#123456');
});

test('manual valid, invalid and blank colors update the preview', () => {
    const { state, input } = setup();
    input.val('#abc').trigger('input');
    assert.equal(state.pickerColor, '#abc');
    assert.equal(state.background, '#abc');
    assert.equal(state.error, false);
    input.val('invalid').trigger('input');
    assert.equal(state.background, '');
    assert.equal(state.error, true);
    input.val('').trigger('input');
    assert.equal(state.background, '');
    assert.equal(state.error, false);
});

test('picker hex remains readable on dark and light swatches', () => {
    const { state, input } = setup({value: '#151922'});
    assert.equal(state.ink, '#ffffff');
    input.val('#fff').trigger('input');
    assert.equal(state.ink, '#000000');
    input.val('').trigger('input');
    assert.equal(state.ink, '');
});
