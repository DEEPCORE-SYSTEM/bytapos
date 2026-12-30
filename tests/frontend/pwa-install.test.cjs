const test = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const source = fs.readFileSync('public/js/pwa-install.js', 'utf8');
function setup(overrides = {}, nativeInstall = false) {
    const events = {};
    const nodes = {};
    for (const id of ['bytapos-install', 'bytapos-install-banner', 'bytapos-install-dismiss', 'bytapos-ios-install']) {
        nodes[id] = {hidden: true, open: false, handlers: {}, addEventListener(type, fn) {this.handlers[type] = fn;}, showModal() {this.open = true;}, close() {this.open = false;}, focus() {}};
    }
    vm.runInNewContext(source, {
        navigator: {serviceWorker: {}, userAgent: 'iPhone', platform: 'iPhone', ...overrides},
        window: {isSecureContext: true, matchMedia: () => ({matches: false}), addEventListener: (type, fn) => events[type] = fn},
        document: {currentScript: {hasAttribute: () => nativeInstall}, getElementById: id => nodes[id]},
        sessionStorage: {getItem: () => null, setItem() {}},
    });
    return {nodes, events};
}
test('iPhone offers installation instructions without a browser install event', async () => {
    const {nodes} = setup();
    assert.equal(nodes['bytapos-install-banner'].hidden, false);
    await nodes['bytapos-install'].handlers.click();
    assert.equal(nodes['bytapos-ios-install'].open, true);
});
test('iPad using a desktop user agent offers the guide', () => {
    const {nodes} = setup({userAgent: 'Macintosh', platform: 'MacIntel', maxTouchPoints: 5});
    assert.equal(nodes['bytapos-install-banner'].hidden, false);
});
test('installed iOS app hides the install banner', () => {
    const {nodes} = setup({standalone: true});
    assert.equal(nodes['bytapos-install-banner'].hidden, true);
});
test('other browsers keep their native install prompt', async () => {
    const {nodes, events} = setup({userAgent: 'Android', platform: 'Linux'});
    assert.equal(nodes['bytapos-install-banner'].hidden, true);
    let prompted = 0;
    events.beforeinstallprompt({preventDefault() {}, prompt: async () => prompted++, userChoice: Promise.resolve({outcome: 'accepted'})});
    await nodes['bytapos-install'].handlers.click();
    assert.equal(prompted, 1);
    assert.equal(nodes['bytapos-ios-install'].open, false);
});

test('authenticated layout leaves the installation event to the browser and registers the service worker', () => {
    const {nodes, events} = setup({userAgent: 'Android', platform: 'Linux'}, true);
    assert.equal(events.beforeinstallprompt, undefined);
    assert.equal(nodes['bytapos-install-banner'].hidden, true);
    assert.equal(typeof events.load, 'function');
});
