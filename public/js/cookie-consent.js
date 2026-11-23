(function () {
    'use strict';
    const key = 'system_cookie_consent';
    const version = 1;
    const lifetime = 180 * 24 * 60 * 60 * 1000;
    const preferenceKeys = ['upos_font_size', 'upos_sidebar_collapse', 'upos_app_tour_shown'];
    let choice = null;
    try {
        const saved = JSON.parse(localStorage.getItem(key));
        if (saved && saved.version === version && typeof saved.preferences === 'boolean' &&
            Number.isFinite(saved.savedAt) && saved.savedAt <= Date.now() && Date.now() - saved.savedAt < lifetime) choice = saved;
    } catch (_) {}
    function clearPreferences() {
        preferenceKeys.forEach(function (name) { try { localStorage.removeItem(name); } catch (_) {} });
    }
    if (!choice || !choice.preferences) clearPreferences();
    window.SystemConsent = {
        preferences: function () { return !!(choice && choice.preferences); },
        getPreference: function (name) {
            if (!this.preferences() || !preferenceKeys.includes(name)) return null;
            try { return localStorage.getItem(name); } catch (_) { return null; }
        },
        setPreference: function (name, value) {
            if (!this.preferences() || !preferenceKeys.includes(name)) return;
            try { localStorage.setItem(name, value); } catch (_) {}
        }
    };
    document.addEventListener('DOMContentLoaded', function () {
        const dialog = document.getElementById('cookie-consent-dialog');
        if (!dialog) return;
        const checkbox = dialog.querySelector('[data-cookie-preferences]');
        const details = dialog.querySelector('[data-cookie-details]');
        let opener = null;
        function show() {
            opener = document.activeElement;
            checkbox.checked = window.SystemConsent.preferences();
            details.hidden = true;
            if (!dialog.open) dialog.showModal();
        }
        function save(enabled) {
            choice = { version: version, preferences: enabled, savedAt: Date.now() };
            try { localStorage.setItem(key, JSON.stringify(choice)); } catch (_) {}
            if (!enabled) clearPreferences();
            dialog.close();
            if (opener && typeof opener.focus === 'function') opener.focus();
            window.dispatchEvent(new CustomEvent('system:cookie-consent', { detail: { preferences: enabled } }));
        }
        dialog.addEventListener('cancel', function (event) { event.preventDefault(); save(false); });
        dialog.querySelector('[data-cookie-accept]').addEventListener('click', function () { save(true); });
        dialog.querySelector('[data-cookie-reject]').addEventListener('click', function () { save(false); });
        dialog.querySelector('[data-cookie-configure]').addEventListener('click', function () { details.hidden = false; checkbox.focus(); });
        dialog.querySelector('[data-cookie-save]').addEventListener('click', function () { save(checkbox.checked); });
        document.querySelectorAll('[data-cookie-open]').forEach(function (button) { button.hidden = false; button.addEventListener('click', show); });
        if (!choice) show();
    });
})();
