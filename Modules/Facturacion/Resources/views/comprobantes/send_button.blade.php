{{-- Incluir en la vista de detalle/lista de ventas: --}}
{{-- @includeIf('facturacion::comprobantes.send_button', ['transaction' => $transaction]) --}}

@php
    $comprobante = \Modules\Facturacion\Entities\Comprobante::where('transaction_id', $transaction->id)
        ->latest()->first();
@endphp

<div class="facturacion-send-btn" style="display:inline-block;">
    @if($comprobante && $comprobante->estado === 'aceptado')
        <span class="badge text-bg-success">
            <i class="fa fa-check"></i> {{ $comprobante->nombre_comprobante }}
        </span>
        @if($comprobante->xml_path && \Modules\Facturacion\Services\FacturacionAccess::can(auth()->user(), \Modules\Facturacion\Services\FacturacionAccess::DOWNLOAD))
            <a href="{{ route('facturacion.download.xml', $comprobante->id) }}"
               class="btn btn-sm btn-outline-secondary" title="Descargar XML">
                <i class="fa fa-download"></i> XML
            </a>
        @endif
    @elseif(\Modules\Facturacion\Services\FacturacionAccess::can(auth()->user(), \Modules\Facturacion\Services\FacturacionAccess::RESEND))
        <button type="button" class="btn btn-sm btn-warning btn-send-comprobante"
                data-transaction="{{ $transaction->id }}"
                data-url="{{ route('facturacion.send', $transaction->id) }}">
            <i class="fa fa-paper-plane"></i>
            {{ $comprobante ? 'Reintentar SUNAT' : 'Emitir Comprobante' }}
        </button>
    @endif
</div>

@once
@push('javascript')
<script>
$(document).on('click', '.btn-send-comprobante', function() {
    var btn = $(this);
    var url = btn.data('url');
    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Enviando...');

    $.ajax({
        url: url,
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
        success: function(res) {
            if (res.success) {
                toastr.success(res.comprobante.nombre + ' ' + res.message);
                btn.closest('.facturacion-send-btn').html(
                    '<span class="badge text-bg-success"><i class="fa fa-check"></i> ' + res.comprobante.nombre + '</span>'
                );
            } else {
                toastr.error(res.message || 'Error al enviar a SUNAT');
                btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Reintentar SUNAT');
            }
        },
        error: function(xhr) {
            var msg = xhr.responseJSON ? xhr.responseJSON.message : 'Error de conexión';
            toastr.error(msg);
            btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Reintentar SUNAT');
        }
    });
});
</script>
@endpush
@endonce
