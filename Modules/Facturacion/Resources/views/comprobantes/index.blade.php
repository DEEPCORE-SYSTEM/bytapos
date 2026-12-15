@extends('layouts.app')
@section('title', __('Facturación Electrónica'))

@section('content')
@php
    $canDownload = \Modules\Facturacion\Services\FacturacionAccess::can(auth()->user(), \Modules\Facturacion\Services\FacturacionAccess::DOWNLOAD);
@endphp
<section class="app-content-header">
    <h1 class="mb-0 fs-3">
        Facturación Electrónica
        <small class="d-block fs-6 fw-normal text-body-secondary">Comprobantes emitidos</small>
    </h1>
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-0 mt-2">
            <li class="breadcrumb-item"><a href="{{ url('/home') }}"><i class="fa fa-dashboard"></i> Inicio</a></li>
            <li class="breadcrumb-item active" aria-current="page">Facturación</li>
        </ol>
    </nav>
</section>

<section class="app-content">
    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3">
            <h3 class="card-title fs-6 fw-semibold mb-0">Comprobantes</h3>
            <div class="card-tools">
                @if(\Modules\Facturacion\Services\FacturacionAccess::canAccessSettings(auth()->user()))
                    <a href="{{ route('facturacion.settings') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="fa fa-cog"></i> Ajustes SUNAT
                    </a>
                @endif
            </div>
        </div>

        <div class="card-body">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <table class="table table-sm table-striped table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Comprobante</th>
                        <th>Tipo</th>
                        <th>Cliente</th>
                        <th>Venta Ref.</th>
                        <th>Estado</th>
                        <th>Enviado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($comprobantes as $c)
                    <tr>
                        <td>{{ $c->id }}</td>
                        <td><strong>{{ $c->nombre_comprobante }}</strong></td>
                        <td>{{ $c->tipo_nombre }}</td>
                        <td>{{ $c->transaction->contact->name ?? '-' }}</td>
                        <td>
                            @if($c->transaction)
                                <a href="{{ route('sells.show', $c->transaction_id) }}" target="_blank">
                                    {{ $c->transaction->invoice_no ?? '#'.$c->transaction_id }}
                                </a>
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            <span class="badge text-bg-{{ $c->estado_badge }}">
                                {{ ucfirst($c->estado) }}
                            </span>
                            @if($c->sunat_code)
                                <small class="text-muted">({{ $c->sunat_code }})</small>
                            @endif
                        </td>
                        <td>{{ $c->enviado_at ? $c->enviado_at->format('d/m/Y H:i') : '-' }}</td>
                        <td>
                            @include('sell.partials.sunat_retry', [
                                'dropdown' => false, 'user' => auth()->user(),
                                'transactionId' => $c->transaction_id, 'owner' => $c->transaction?->created_by,
                                'finalSale' => $c->transaction?->status === 'final' && $c->transaction?->type === 'sell',
                                'documentId' => $c->id, 'type' => $c->tipo_doc, 'state' => $c->estado,
                                'latest' => (int) $c->latest_document_id === (int) $c->id,
                            ])
                            @if($c->xml_path && $canDownload)
                                <a href="{{ route('facturacion.download.xml', $c->id) }}"
                                   class="btn btn-sm btn-outline-secondary" title="Descargar XML">
                                    <i class="fa fa-code"></i> XML
                                </a>
                            @endif
                            @if($c->cdr_path && $canDownload)
                                <a href="{{ route('facturacion.download.cdr', $c->id) }}"
                                   class="btn btn-sm btn-outline-secondary" title="Descargar CDR">
                                    <i class="fa fa-file-archive-o"></i> CDR
                                </a>
                            @endif
                            @if($c->estado === 'envio_incierto' && $c->tipo_doc === '01'
                                && \Modules\Facturacion\Services\FacturacionAccess::can(auth()->user(), \Modules\Facturacion\Services\FacturacionAccess::RECOVER_CDR))
                                <button type="button" class="btn btn-sm btn-warning btn-recover-cdr"
                                        data-url="{{ route('facturacion.recover-cdr', $c->id) }}"
                                        title="Consultar y recuperar el CDR sin reenviar el XML">
                                    <i class="fa fa-refresh"></i> Recuperar CDR
                                </button>
                            @endif
                            @if($c->sunat_description)
                                <button type="button" class="btn btn-sm btn-info"
                                        data-bs-toggle="tooltip"
                                        title="{{ $c->sunat_description }}">
                                    <i class="fa fa-info-circle"></i>
                                </button>
                            @endif
                            @if(!empty($c->sunat_notes))
                                <button type="button" class="btn btn-sm btn-warning"
                                        data-bs-toggle="tooltip"
                                        title="{{ implode(' | ', (array) $c->sunat_notes) }}">
                                    <i class="fa fa-exclamation-triangle"></i>
                                    {{ count((array) $c->sunat_notes) }} observación(es)
                                </button>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted">
                            No hay comprobantes emitidos aún.<br>
                            <small class="d-block fs-6 fw-normal text-body-secondary">Envíe comprobantes desde el listado de ventas.</small>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>

            {{ $comprobantes->links() }}
        </div>
    </div>
</section>
@endsection

@section('javascript')
@include('sell.partials.sunat_retry_script')
<script>
    $(function () {
    });

    $(document).on('click', '.btn-recover-cdr', function () {
        var button = $(this);
        button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Consultando...');

        $.ajax({
            url: button.data('url'),
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: function (response) {
                if (response.success) {
                    toastr.success(response.message || 'CDR recuperado correctamente.');
                } else {
                    toastr.error(response.message || 'SUNAT devolvió un CDR rechazado.');
                }
                window.location.reload();
            },
            error: function (xhr) {
                var message = xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : 'No se pudo recuperar el CDR.';
                toastr.error(message);
                button.prop('disabled', false).html('<i class="fa fa-refresh"></i> Recuperar CDR');
            }
        });
    });
</script>
@endsection
