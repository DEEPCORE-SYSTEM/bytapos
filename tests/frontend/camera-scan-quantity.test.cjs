const test = require('node:test');
const assert = require('node:assert/strict');
const CameraScanQuantity = require('../../resources/legacy/js/camera-scan-quantity.js');

test('a repeated scan increments the current quantity', () => {
    assert.equal(CameraScanQuantity.next(1), 2);
    assert.equal(CameraScanQuantity.next(4.5), 5.5);
});

test('a repeated scan respects stock or purchase order limits', () => {
    assert.equal(CameraScanQuantity.next(2, 3), 3);
    assert.equal(CameraScanQuantity.next(3, 3), null);
});

test('an invalid empty quantity starts at one', () => {
    assert.equal(CameraScanQuantity.next('invalid'), 1);
});
