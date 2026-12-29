const test = require('node:test');
const assert = require('node:assert/strict');
const create = require('../../resources/legacy/js/barcode-sku.js');
const sku = create([']C1', ']C0', ']Q1', ']d2', ']E0']);

test('strip only known scanner identifiers and preserve payload', () => {
    assert.equal(sku.normalize(']C1CTV260605102\r'), 'CTV260605102');
    assert.equal(sku.normalize(']E0000123'), '000123');
    assert.equal(sku.normalize(']d201000\x1d10ABC'), '01000\x1d10ABC');
    assert.equal(sku.normalize(']Q1https://example.org/x'), 'https://example.org/x');
    for (const code of [']C1', ']X1ABC', '0', 'ABC-01/2', 'X]C0ABC']) {
        assert.equal(sku.normalize(code), code);
    }
});

test('scanning requires one unambiguous full match, including legacy SKUs', () => {
    const clean = { sub_sku: 'ABC' };
    const old = { sub_sku: ']C1ABC' };
    const partial = { sub_sku: 'XABC' };
    assert.equal(sku.match([old, partial], 'abc'), old);
    assert.equal(sku.match([clean, old], 'ABC'), null);
    assert.equal(sku.match([partial], 'ABC'), null);
});
