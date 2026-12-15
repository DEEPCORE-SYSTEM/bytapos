@php
    $all = $user->can('superadmin') || $user->can('facturacion.view_all');
    $own = (int) $sale->fiscal_owner === (int) $user->id;
    $visible = $all || ($own && $user->can('facturacion.view_own'));
    $download = $visible && ($user->can('superadmin') || $user->can('facturacion.download'));
    $recover = ($all || $own) && $sale->sunat_document_status === 'envio_incierto'
        && $sale->sunat_voucher_type === '01' && ($user->can('superadmin') || $user->can('facturacion.recover_cdr'));
@endphp
@if($visible || $recover)
    <li><hr class="dropdown-divider"></li>
    @if($download && $sale->fiscal_xml)
        <li><a class="dropdown-item" href="{{ route('facturacion.download.xml', $sale->fiscal_id) }}">
            <i class="fas fa-code"></i> Descargar XML
        </a></li>
    @endif
    @if($download && $sale->fiscal_cdr)
        <li><a class="dropdown-item" href="{{ route('facturacion.download.cdr', $sale->fiscal_id) }}">
            <i class="fas fa-file-archive"></i> Descargar CDR
        </a></li>
    @endif
    @if($recover)
        <li><button type="button" class="dropdown-item recover-sale-cdr" data-url="{{ route('facturacion.recover-cdr', $sale->fiscal_id) }}">
            <i class="fas fa-sync"></i> Consultar SUNAT y recuperar CDR
        </button></li>
    @endif
    @if($visible && in_array($sale->sunat_document_status, ['aceptado', 'aceptado_observado'], true))
        @foreach(['Emitir nota de crédito', 'Solicitar anulación'] as $label)
            @include('sell.partials.sunat_locked', ['reason' => 'Aún no disponible en este módulo.'])
        @endforeach
    @endif
@endif
