<script>
    $(function() {
        new bootstrap.Popover(document.body, {
            selector: '.sunat-help',
            trigger: 'hover focus',
            placement: 'auto',
            container: 'body',
            html: false
        });
        $('body').on('click', '.sunat-help', function(e) {
            e.stopPropagation();
            this.focus();
        });
        $(document).on('hide.bs.dropdown preDraw.dt', function() {
            document.querySelectorAll('.sunat-help[aria-describedby]').forEach(function(button) {
                bootstrap.Popover.getInstance(button)?.dispose();
            });
        });
    });

    $(document).on('click', '[data-sunat-retry]', function(e) {
        e.preventDefault();
        e.stopPropagation();
        const button = this;
        const data = button.dataset;
        if (button.disabled) return;
        if (data.state === 'rechazado' && !window.confirm(
            'El comprobante rechazado se conservará. Se reservará un nuevo correlativo para la venta. ¿Ya corrigió la causa del rechazo y desea emitir de nuevo?'
        )) return;

        button.disabled = true;
        button.textContent = 'Enviando a SUNAT…';
        $.ajax({
            url: data.sunatRetry,
            method: 'POST',
            dataType: 'json',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                tipo_comprobante: data.type,
                document_id: data.document,
                document_state: data.state
            }
        }).done(function(res) {
            toastr[res.success ? 'success' : 'error'](res.message || res.estado, 'SUNAT', { escapeHtml: true });
        }).fail(function(xhr) {
            toastr.error(xhr.responseJSON?.message || 'No se pudo confirmar el envío. Revise el estado.', 'SUNAT', { escapeHtml: true });
        }).always(function() {
            if ($('#sell_table').length) {
                $('#sell_table').DataTable().ajax.reload(null, false);
            } else {
                setTimeout(function() { window.location.reload(); }, 2000);
            }
        });
    });
</script>
