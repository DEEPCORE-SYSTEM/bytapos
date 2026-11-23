const test = require('node:test');
const assert = require('node:assert/strict');
const CameraScanGate = require('../../resources/legacy/js/camera-scan-gate.js');

test('one visible code is accepted only once', () => {
    const gate = new CameraScanGate(600);

    assert.equal(gate.detect('SKU-1', false, 1000), true);
    assert.equal(gate.detect('SKU-1', false, 1100), false);
    assert.equal(gate.detect('SKU-1', false, 1800), false);
});

test('the same code is accepted after it leaves the frame', () => {
    const gate = new CameraScanGate(600);

    assert.equal(gate.detect('SKU-1', false, 1000), true);
    assert.equal(gate.emptyFrame(1599), false);
    assert.equal(gate.emptyFrame(1600), true);
    assert.equal(gate.detect('SKU-1', false, 1700), true);
});

test('a different code is accepted without closing the camera', () => {
    const gate = new CameraScanGate(600);

    assert.equal(gate.detect('SKU-1', false, 1000), true);
    assert.equal(gate.detect('SKU-2', false, 1100), true);
});

test('a new code is not locked while the previous one is processing', () => {
    const gate = new CameraScanGate(600);

    assert.equal(gate.detect('SKU-1', false, 1000), true);
    assert.equal(gate.detect('SKU-2', true, 1100), false);
    assert.equal(gate.detect('SKU-2', false, 1200), true);
});
