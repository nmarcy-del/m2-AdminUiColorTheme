'use strict';

const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '../../view/adminhtml/web/js/login-title.js'), 'utf8');

function setup(nativeTitle) {
    const document = {
        title: 'Magento Admin',
        querySelector(selector) {
            assert.equal(selector, '#login-form .admin__legend span');
            return nativeTitle;
        }
    };
    const element = { hidden: true };
    let initialize;
    vm.runInNewContext(source, { document, define: (dependencies, factory) => { initialize = factory(); } });
    return { document, element, initialize };
}

test('updates the browser and native sign-in titles as text', () => {
    const nativeTitle = { textContent: 'Sign in', innerHTML: 'Sign in' };
    const { document, element, initialize } = setup(nativeTitle);
    const title = '<b>Brand & sign in</b>';
    initialize({ title }, element);
    assert.equal(document.title, title);
    assert.equal(nativeTitle.textContent, title);
    assert.equal(nativeTitle.innerHTML, 'Sign in');
    assert.equal(element.hidden, true);
});

test('shows the fallback heading if the native title is missing', () => {
    const { document, element, initialize } = setup(null);
    initialize({ title: 'Brand sign in' }, element);
    assert.equal(document.title, 'Brand sign in');
    assert.equal(element.hidden, false);
});
