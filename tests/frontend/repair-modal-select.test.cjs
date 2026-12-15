const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync('resources/legacy/js/common.js', 'utf8');
const handlerSource = source.slice(source.indexOf('// Keep dropdowns inside the modal focus trap'));

test('modal dropdown uses its enclosing modal without losing AJAX configuration', () => {
    let handler;
    const document = {};
    const modal = {id: 'repair_quick_add'};
    const ajax = {url: '/contacts'};
    const instance = {options: {ajax}, dropdown: {$dropdownParent: {id: 'body'}}};
    const select = {data: () => instance, closest: () => modal};
    const $ = element => element === document ? {on: (event, selector, callback) => {handler = callback;}} : select;
    vm.runInNewContext(handlerSource, {$, document});
    handler.call({});
    assert.equal(instance.dropdown.$dropdownParent, modal);
    assert.equal(instance.options.ajax, ajax);
});

test('uninitialized modal select can open without throwing', () => {
    let handler;
    const document = {};
    const $ = element => element === document ? {on: (event, selector, callback) => {handler = callback;}} : {data: () => undefined, closest: () => ({})};
    vm.runInNewContext(handlerSource, {$, document});
    assert.doesNotThrow(() => handler.call({}));
});
