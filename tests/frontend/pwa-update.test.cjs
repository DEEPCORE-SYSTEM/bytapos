const test = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const code = fs.readFileSync('public/js/pwa-update.js', 'utf8');

function setup(standalone = true) {
    let busy = false, now = 60000, version = 'v1', reloads = 0, checks = 0;
    const events = {};
    const buttons = {};
    const banner = {
        hidden: true, dataset: { version, url: '/build/pwa-version.json' },
        querySelector: key => ({addEventListener: (_, fn) => buttons[key] = fn}),
    };
    const listen = (event, callback) => events[event] = callback;
    const session = new Map();
    const document = {hidden: false, getElementById: () => banner, querySelector: () => busy, addEventListener: listen};
    vm.runInNewContext(code, {
        navigator: {standalone, onLine: true},
        window: {matchMedia: () => ({matches: false}), addEventListener: listen, location: {reload: () => reloads++}},
        document,
        sessionStorage: {getItem: key => session.get(key), setItem: (key, value) => session.set(key, value)},
        MutationObserver: class {
            constructor(callback) { events.mutate = callback; }
            observe() {}
        },
        AbortController, Date: {now: () => now},
        setInterval: (fn, ms) => { events.interval = fn; events.delay = ms; }, setTimeout() {}, clearTimeout() {},
        fetch: async (url, options) => {
            checks++;
            assert.equal(options.cache, 'no-store');
            return {ok: true, json: async () => ({version})};
        },
    });
    return {
        banner, events, document, checks: () => checks, reloads: () => reloads,
        release: () => version = 'v2', busy: value => busy = value,
        advance: () => now += 900000,
        update: () => buttons['[data-update]'](), later: () => buttons['[data-later]'](),
    };
}

test('normal browser tabs do not poll', () => {
    assert.equal(setup(false).events.interval, undefined);
});

test('pending update waits for checkout and rechecks before reloading', async () => {
    const app = setup();
    app.release();
    app.busy(true);
    await app.events.visibilitychange();
    assert.equal(app.banner.hidden, true);
    app.busy(false);
    app.events.mutate();
    assert.equal(app.banner.hidden, false);
    app.busy(true);
    app.update();
    assert.equal(app.reloads(), 0);
    app.busy(false);
    app.events.mutate();
    app.update();
    assert.equal(app.reloads(), 1);
});

test('a new release can be postponed and repeated checks are throttled', async () => {
    const app = setup();
    await app.events.interval();
    assert.equal(app.banner.hidden, true);
    app.advance();
    app.release();
    await app.events.visibilitychange();
    assert.equal(app.banner.hidden, false);
    app.later();
    await app.events.visibilitychange();
    assert.equal(app.banner.hidden, true);
    assert.equal(app.checks(), 2);
    app.advance();
    await app.events.interval();
    assert.equal(app.banner.hidden, false);
    assert.equal(app.reloads(), 0);
});

test('unsaved input blocks an update until the POS resets', async () => {
    const app = setup();
    app.events.input({isTrusted: true, target: {form: {}}});
    app.release();
    await app.events.interval();
    app.update();
    assert.equal(app.reloads(), 0);
    app.events.reset({target: {matches: () => true}});
    assert.equal(app.banner.hidden, false);
});

test('checks once at launch, on resume and every six hours only while visible', async () => {
    const app = setup();
    assert.equal(app.events.delay, 21600000);
    await app.events.pageshow({persisted: false});
    assert.equal(app.checks(), 1);
    app.advance();
    await app.events.pageshow({persisted: false});
    app.document.hidden = true;
    await app.events.interval();
    assert.equal(app.checks(), 1);
    app.document.hidden = false;
    await app.events.visibilitychange();
    await app.events.pageshow({persisted: true});
    assert.equal(app.checks(), 2);
    app.advance();
    await app.events.interval();
    assert.equal(app.checks(), 3);
});
