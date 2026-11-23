const test = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');

const code = fs.readFileSync('resources/legacy/js/help-tour.js', 'utf8');

function createEnvironment(options = {}) {
    const {
        pathname = '/home',
        hasStartTour = true,
        hasSteps = true,
        sessionStorageInit = {},
        localStorageInit = {},
        consentPreferences = null,
    } = options;

    const sessionStorageData = new Map(Object.entries(sessionStorageInit));
    const localStorageData = new Map(Object.entries(localStorageInit));

    const timeouts = [];
    const eventListeners = {};

    const elements = {};
    if (hasStartTour) {
        elements['#start_tour'] = {
            id: 'start_tour',
            matches(selector) { return selector === '#start_tour'; },
            closest(selector) { return selector === '#start_tour' ? this : null; },
        };
    }
    if (hasSteps) {
        elements['#tour_step2'] = {
            id: 'tour_step2',
            classList: { add() {}, remove() {} },
            scrollIntoView() {},
            matches(s) { return s === '#tour_step2'; },
            closest() { return null; },
        };
    }

    const popoverInstances = new Map();
    class MockPopover {
        constructor(element, config) {
            this.element = element;
            this.config = config;
            this.isShown = false;
            popoverInstances.set(element, this);
        }
        show() { this.isShown = true; }
        dispose() { this.isShown = false; popoverInstances.delete(this.element); }
        static getInstance(el) { return popoverInstances.get(el) || null; }
        static getOrCreateInstance(el, config) {
            return popoverInstances.get(el) || new MockPopover(el, config);
        }
    }

    const windowObj = {
        location: { pathname },
        setTimeout(fn, delay) {
            const handle = { fn, delay, executed: false };
            timeouts.push(handle);
            return handle;
        },
        clearTimeout(handle) {
            const idx = timeouts.indexOf(handle);
            if (idx !== -1) timeouts.splice(idx, 1);
        },
        sessionStorage: {
            getItem(key) { return sessionStorageData.get(key) ?? null; },
            setItem(key, val) { sessionStorageData.set(key, String(val)); },
            removeItem(key) { sessionStorageData.delete(key); },
        },
        localStorage: {
            getItem(key) { return localStorageData.get(key) ?? null; },
            setItem(key, val) { localStorageData.set(key, String(val)); },
            removeItem(key) { localStorageData.delete(key); },
        },
        bootstrap: {
            Popover: MockPopover,
            Tooltip: { getInstance() { return null; } },
        },
        SystemConsent: {
            preferences() { return consentPreferences === true; },
            getPreference(key) {
                if (consentPreferences !== true) return null;
                return localStorageData.get(key) ?? null;
            },
            setPreference(key, val) {
                if (consentPreferences !== true) return;
                localStorageData.set(key, String(val));
            },
        },
        LANG: {
            next: 'Siguiente',
            prev: 'Anterior',
            end_tour: 'Fin de la gira',
            cancel: 'Cerrar',
            tour_step2_title: 'Detalles',
            tour_step2_content: 'Contenido',
        },
        addEventListener(event, fn) {
            eventListeners['win:' + event] = fn;
        },
    };

    const documentObj = {
        querySelector(selector) {
            return elements[selector] || null;
        },
        createElement(tag) {
            return {
                set textContent(v) { this._text = v; },
                get innerHTML() { return this._text || ''; },
            };
        },
        addEventListener(event, fn) {
            eventListeners['doc:' + event] = fn;
        },
    };

    const context = {
        window: windowObj,
        document: documentObj,
        console,
    };

    vm.runInNewContext(code, context);

    return {
        context,
        timeouts,
        eventListeners,
        popoverInstances,
        sessionStorageData,
        localStorageData,
        triggerReady() {
            if (eventListeners['doc:DOMContentLoaded']) {
                eventListeners['doc:DOMContentLoaded']();
            }
        },
        runTimers() {
            for (const t of [...timeouts]) {
                if (!t.executed) {
                    t.executed = true;
                    t.fn();
                }
            }
        },
    };
}

test('auto-starts on initial entry /home when not previously shown', () => {
    const env = createEnvironment({ pathname: '/home' });
    env.triggerReady();
    assert.equal(env.timeouts.length, 1, 'Should schedule auto-start on /home');

    env.runTimers(); // runs startTour (which schedules step timer)
    assert.equal(env.sessionStorageData.get('upos_app_tour_shown'), 'true', 'Must mark tour shown in sessionStorage');

    env.runTimers(); // runs showStep popover
    assert.equal(env.popoverInstances.size, 1, 'Popover should be shown for step');
});

test('does NOT auto-start on other pages (menus, items, reports)', () => {
    const pages = ['/products', '/pos/create', '/contacts', '/reports/sales', '/business/settings'];
    for (const pathname of pages) {
        const env = createEnvironment({ pathname });
        env.triggerReady();
        assert.equal(env.timeouts.length, 0, `Should not schedule auto-start on ${pathname}`);
        assert.equal(env.sessionStorageData.get('upos_app_tour_shown'), undefined);
    }
});

test('does NOT auto-start on /home if already shown in sessionStorage', () => {
    const env = createEnvironment({
        pathname: '/home',
        sessionStorageInit: { upos_app_tour_shown: 'true' },
    });
    env.triggerReady();
    assert.equal(env.timeouts.length, 0, 'Should not start if already shown in session');
});

test('does NOT auto-start on /home if already shown in SystemConsent or localStorage', () => {
    const env = createEnvironment({
        pathname: '/home',
        consentPreferences: true,
        localStorageInit: { upos_app_tour_shown: 'true' },
    });
    env.triggerReady();
    assert.equal(env.timeouts.length, 0, 'Should not start if already shown in preferences');
});

test('persists tour state to SystemConsent if cookie consent is accepted later', () => {
    let preferenceSaved = false;
    const env = createEnvironment({
        pathname: '/home',
        consentPreferences: false,
    });
    // Override setPreference to track calls after consent
    const originalSetPreference = env.context.window.SystemConsent.setPreference;
    env.context.window.SystemConsent.setPreference = (k, v) => {
        preferenceSaved = true;
        originalSetPreference(k, v);
    };

    env.triggerReady();
    env.runTimers(); // startTour

    assert.equal(env.sessionStorageData.get('upos_app_tour_shown'), 'true');

    // Simulate user accepting cookies later
    env.context.window.SystemConsent.preferences = () => true;
    if (env.eventListeners['win:system:cookie-consent']) {
        env.eventListeners['win:system:cookie-consent']({ detail: { preferences: true } });
    }
    assert.equal(preferenceSaved, true, 'Should save preference once consent is granted');
});
