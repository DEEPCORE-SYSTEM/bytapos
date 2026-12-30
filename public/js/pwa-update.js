(() => {
    'use strict';
    if (!navigator.standalone && !window.matchMedia('(display-mode: standalone)').matches) return;
    const banner = document.getElementById('bytapos-update');
    if (!banner) return;

    const interval = 6 * 60 * 60 * 1000;
    const reminderDelay = 15 * 60 * 1000;
    let pending = '';
    let checking = false;
    let lastCheck = 0;
    let postponedUntil = 0;
    let dirty = false;
    let observer;

    function busy() {
        return dirty || document.hidden || navigator.onLine === false || window.jQuery?.active > 0 ||
            !!document.querySelector(
                '#pos_table tbody tr, #edit_pos_sell_form, #edit_sell_form, ' +
                '#purchase_entry_table .purchase_quantity, .modal.show, dialog[open], ' +
                '#pos_inline_scanner:not(.d-none), #customer_id.select2-hidden-accessible + .select2-container--open'
            );
    }

    function refresh() {
        banner.hidden = !pending || Date.now() < postponedUntil || busy();
    }

    function watchPage() {
        if (observer) return;
        // Solo observar el carrito y los formularios cuando hay una versión pendiente.
        observer = new MutationObserver(refresh);
        observer.observe(document.body, {
            subtree: true, childList: true, attributes: true, attributeFilter: ['class', 'open']
        });
        window.jQuery?.(document).on('ajaxStart.pwaUpdate ajaxStop.pwaUpdate', refresh);
    }

    async function check() {
        refresh();
        if (checking || document.hidden || navigator.onLine === false || Date.now() - lastCheck < 30000) return;
        lastCheck = Date.now();
        checking = true;
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 10000);
        try {
            const response = await fetch(banner.dataset.url, {
                cache: 'no-store', signal: controller.signal, credentials: 'omit'
            });
            if (!response.ok || response.redirected) return;
            const { version } = await response.json();
            if (typeof version !== 'string' || !version) return;
            if (version !== pending) postponedUntil = 0;
            pending = version === banner.dataset.version ? '' : version;
            if (pending) watchPage();
            refresh();
        } catch {
            // Sin conexión o despliegue en curso. Reintentar en la siguiente comprobación.
        } finally {
            clearTimeout(timer);
            checking = false;
        }
    }

    function markDirty(event) {
        if (event.isTrusted && event.target.form) {
            dirty = true;
            refresh();
        }
    }
    document.addEventListener('input', markDirty);
    document.addEventListener('change', markDirty);
    document.addEventListener('reset', event => {
        if (event.target.matches('#add_pos_sell_form, #add_sell_form')) {
            dirty = false;
            refresh();
        }
    });
    banner.querySelector('[data-later]').addEventListener('click', () => {
        postponedUntil = Date.now() + reminderDelay;
        refresh();
        setTimeout(refresh, reminderDelay);
    });
    banner.querySelector('[data-update]').addEventListener('click', () => {
        refresh();
        if (!banner.hidden) window.location.reload();
    });
    window.addEventListener('pageshow', event => {
        // Las navegaciones internas ya reciben la versión en el HTML de Laravel.
        if (!event.persisted) {
            try {
                if (sessionStorage.getItem('bytapos-version-started')) return;
                sessionStorage.setItem('bytapos-version-started', '1');
            } catch { /* El navegador puede bloquear el almacenamiento de sesión. */ }
        }
        return check();
    });
    window.addEventListener('offline', refresh);
    window.addEventListener('online', refresh);
    document.addEventListener('visibilitychange', check);
    setInterval(check, interval);
})();
