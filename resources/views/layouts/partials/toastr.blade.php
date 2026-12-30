<script>
(function ($, toastr) {
    if (!$ || !toastr) return;

    // El cierre no debe depender de la cola de animaciones ni de :visible.
    $.fn.dismissBytaToast = function (options) {
        return this.each(function () {
            $(this).stop(true, false).remove();
            // Toastr limpia el contenedor y ejecuta onHidden en este callback.
            options.complete.call(this);
        });
    };

    Object.assign(toastr.options, {
        toastClass: 'bytapos-toast',
        preventDuplicates: true,
        closeOnHover: false,
        closeButton: true,
        closeHtml: '<button type="button" aria-label="Cerrar notificación">&times;</button>',
        timeOut: 3000,
        hideMethod: 'dismissBytaToast',
        closeMethod: 'dismissBytaToast'
    });

    // Toastr deja de contar si el botón tiene el foco al vencer el plazo.
    // Al reanudar la PWA, usar la hora real aunque el navegador haya pausado los temporizadores.
    function dismissExpired(toast) {
        if (toast.isConnected && Number(toast.dataset.expiresAt) <= Date.now()) {
            toastr.clear($(toast), { force: true });
        }
    }

    toastr.subscribe(function (event) {
        var options = event.options;
        var duration = Number(options.timeOut);
        if (event.state !== 'visible' || !(duration > 0) || options.closeOnHover) return;
        var container = document.getElementById(options.containerId);
        if (!container) return;
        var toast = options.newestOnTop ? container.firstElementChild : container.lastElementChild;
        if (!toast || !toast.classList.contains('bytapos-toast')) return;
        toast.dataset.expiresAt = String(event.startTime.getTime() + duration);
        setTimeout(function () { dismissExpired(toast); }, duration + 50);
    });

    function checkNotifications() {
        if (!document.hidden) {
            document.querySelectorAll('.bytapos-toast[data-expires-at]').forEach(dismissExpired);
        }
    }
    document.addEventListener('visibilitychange', checkNotifications);
    window.addEventListener('pageshow', checkNotifications);
})(window.jQuery, window.toastr);
</script>
<style>
    #toast-container .toast-close-button {
        min-width: 36px;
        min-height: 36px;
        touch-action: manipulation;
    }
</style>
