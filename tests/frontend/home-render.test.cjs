const test = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const source = fs.readFileSync('resources/legacy/js/home.js', 'utf8');

function dashboard(extra) {
    const context = {
        document: { querySelector: () => ({}) },
        $: () => ({ ready() {} }),
        ...extra,
    };
    context.window = context;
    vm.runInNewContext(source, context);
    return context;
}

test('visible tables initialize once, one per frame', () => {
    const frames = [], visible = [], initialized = [];
    const home = dashboard({
        requestAnimationFrame: fn => frames.push(fn),
        IntersectionObserver: class {
            constructor(callback) { this.callback = callback; }
            observe() { visible.push(this); }
            disconnect() { this.disconnected = true; }
        },
    });
    for (let i = 0; i < 7; i++) {
        home.init_when_visible('#table' + i, () => initialized.push(i));
    }
    for (const observer of visible) {
        observer.callback([{isIntersecting: false}]);
        assert.ok(!observer.disconnected);
        observer.callback([{isIntersecting: true}]);
        assert.ok(observer.disconnected);
    }
    for (let i = 0; i < 7; i++) {
        assert.equal(frames.length, 1);
        frames.shift()();
        assert.equal(initialized.length, i + 1);
    }
    assert.deepEqual(initialized, [0, 1, 2, 3, 4, 5, 6]);
    assert.equal(frames.length, 0);
});

test('chart ignores unchanged widths, coalesces resizing and cancels on destroy', () => {
    let resize, destroy, disconnected, count = 0;
    const timers = new Set();
    const home = dashboard({
        ResizeObserver: class {
            constructor(callback) { resize = width => callback([{contentRect: {width}}]); }
            observe() {}
            disconnect() { disconnected = true; }
        },
        setTimeout(fn) { timers.add(fn); return fn; },
        clearTimeout(fn) { timers.delete(fn); },
    });
    home.observeDashboardChart({
        addEvent(chart, event, callback) {
            assert.equal(event, 'destroy');
            destroy = callback;
        },
    }, {chartWidth: 900, reflow() { count++; }});
    resize(900);
    assert.equal(timers.size, 0);
    resize(800);
    resize(700);
    assert.equal(timers.size, 1);
    for (const fn of timers) fn();
    timers.clear();
    assert.equal(count, 1);
    resize(600);
    destroy();
    assert.equal(timers.size, 0);
    assert.ok(disconnected);
});
