@php
    if (in_array($state, ['aceptado', 'aceptado_observado'], true)) {
        return;
    }

    $admin = $user->can('superadmin');
    $permission = \Modules\Facturacion\Services\FacturacionAccess::EMIT_BY_TYPE[$type] ?? null;
    $reason = match (true) {
        !$latest => 'Hay un comprobante más reciente para esta venta.',
        !$finalSale => 'Se requiere una venta finalizada.',
        !$permission => 'Tipo de comprobante no compatible.',
        !$admin && (!$user->can('facturacion.resend') || !$user->can($permission)
            || (!$user->can('facturacion.view_all') && (int) $owner !== (int) $user->id)) => 'Sin permiso para reenviar.',
        default => match ($state) {
            '', 'pendiente', 'firmado', 'error', 'rechazado' => null,
            'envio_incierto' => 'Verifique la recepción en SUNAT antes de reenviar.',
            'anulado' => 'Comprobante anulado.',
            'enviando' => 'Envío en curso.',
            default => 'El estado actual impide el reenvío.',
        },
    };
@endphp
@if($dropdown)<li class="d-flex align-items-center pe-2">@else<span class="d-inline-flex align-items-center">@endif
<button type="button" class="{{ $dropdown ? 'dropdown-item flex-grow-1 w-auto' : 'btn btn-sm btn-outline-primary' }}"
    @if($reason) disabled
    @else
        data-sunat-retry="{{ route('facturacion.send', $transactionId) }}"
        data-document="{{ $documentId }}" data-state="{{ $state }}" data-type="{{ $type }}"
    @endif>
    <i class="fas fa-redo" aria-hidden="true"></i> Reintentar{{ $dropdown ? ' comprobante SUNAT' : '' }}
</button>
@if($reason)
    @include('sell.partials.sunat_help')
@endif
@if($dropdown)</li>@else</span>@endif
