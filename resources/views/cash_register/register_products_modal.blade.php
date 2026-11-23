<div class="modal-dialog modal-xl" role="document">
    <div class="modal-content">
        <div class="modal-header bg-light">
            <div>
                <h4 class="modal-title fs-5 fw-bold text-dark mb-0">
                    <i class="fa fa-boxes text-success me-2"></i>Productos Vendidos en el Turno
                </h4>
                <small class="text-muted">
                    Cajero: <strong class="text-dark">{{ $register_details->user_name ?? '-' }}</strong> &nbsp;|&nbsp; 
                    Sucursal: <strong class="text-dark">{{ $register_details->location_name ?? '-' }}</strong> &nbsp;|&nbsp; 
                    Período: {{ \Carbon\Carbon::parse($open_time)->format('d/m/Y h:i A') }} ~ {{ \Carbon\Carbon::parse($close_time)->format('d/m/Y h:i A') }}
                </small>
            </div>
            <button type="button" class="btn-close d-print-none" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-3">
            <!-- Resumen rápido en tarjetas -->
            <div class="row g-2 mb-3 d-print-none">
                <div class="col-sm-6 col-md-3">
                    <div class="p-2 border rounded bg-light text-center shadow-sm">
                        <span class="text-muted small d-block">Total de Artículos</span>
                        <strong class="fs-5 text-primary">{{ number_format($total_qty, 2) }}</strong>
                    </div>
                </div>
                <div class="col-sm-6 col-md-3">
                    <div class="p-2 border rounded bg-light text-center shadow-sm">
                        <span class="text-muted small d-block">Total Recaudado</span>
                        <strong class="fs-5 text-success">@format_currency($total_amount)</strong>
                    </div>
                </div>
                <div class="col-sm-6 col-md-3">
                    <div class="p-2 border rounded bg-light text-center shadow-sm">
                        <span class="text-muted small d-block">Variedad de Productos</span>
                        <strong class="fs-5 text-dark">{{ count($products_sold) }}</strong>
                    </div>
                </div>
                <div class="col-sm-6 col-md-3">
                    <div class="p-2 border rounded bg-light text-center shadow-sm">
                        <span class="text-muted small d-block">Estado de Caja</span>
                        @if(!empty($register_details->closed_at))
                            <span class="badge bg-secondary">Cerrada</span>
                        @else
                            <span class="badge bg-success">Abierta</span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Encabezado para impresión / PDF -->
            <div class="d-none d-print-block mb-3 border-bottom pb-2">
                <h3 class="mb-1 text-center">Reporte de Productos Vendidos en Turno</h3>
                <div class="d-flex justify-content-between small text-muted mt-2">
                    <div>
                        <strong>Cajero:</strong> {{ $register_details->user_name ?? '-' }}<br>
                        <strong>Sucursal:</strong> {{ $register_details->location_name ?? '-' }}
                    </div>
                    <div class="text-end">
                        <strong>Apertura:</strong> {{ \Carbon\Carbon::parse($open_time)->format('d/m/Y h:i A') }}<br>
                        <strong>Cierre:</strong> {{ \Carbon\Carbon::parse($close_time)->format('d/m/Y h:i A') }}
                    </div>
                </div>
            </div>

            <!-- Tabla de productos vendidos -->
            <div class="table-responsive">
                <table class="table table-sm align-middle table-striped table-hover table-bordered mb-0 w-100" id="register_products_table">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width: 40px;">#</th>
                            <th>Producto</th>
                            <th>SKU</th>
                            <th>Categoría</th>
                            <th>Marca</th>
                            <th class="text-center">Cant.</th>
                            <th class="text-end">Precio Prom.</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($products_sold as $index => $item)
                            <tr>
                                <td class="text-center text-muted">{{ $index + 1 }}</td>
                                <td>
                                    <strong>{{ $item->product_name }}</strong>
                                    @if($item->product_type == 'variable' && $item->variation_name != 'DUMMY')
                                        <br><small class="text-muted">({{ $item->product_variation_name }} - {{ $item->variation_name }})</small>
                                    @endif
                                </td>
                                <td><span class="badge bg-light text-dark border">{{ $item->sub_sku ?? '-' }}</span></td>
                                <td>{{ $item->category_name ?? '-' }}</td>
                                <td>{{ $item->brand_name ?? '-' }}</td>
                                <td class="text-center fw-semibold">
                                    {{ (float)$item->total_quantity }} <small class="text-muted">{{ $item->unit_name }}</small>
                                </td>
                                <td class="text-end">@format_currency($item->avg_unit_price)</td>
                                <td class="text-end fw-bold text-success">@format_currency($item->total_subtotal)</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="fa fa-info-circle me-1"></i> No se registraron productos vendidos en este turno.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light">
                        <tr class="fw-bold">
                            <td colspan="5" class="text-end">TOTALES:</td>
                            <td class="text-center text-primary fs-6">{{ (float)$total_qty }}</td>
                            <td class="text-end">-</td>
                            <td class="text-end text-success fs-6">@format_currency($total_amount)</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <div class="modal-footer d-flex justify-content-between align-items-center">
            <div class="d-print-none">
                <a href="{{ action('CashRegisterController@getRegisterProductsDetails', [$register_details->id ?? 0]) }}?export=excel" class="btn btn-sm btn-success">
                    <i class="fa fa-file-excel me-1"></i> Exportar a Excel
                </a>
            </div>
            <div class="d-print-none d-flex gap-2">
                <button type="button" class="btn btn-sm btn-primary" onclick="$(this).closest('.modal').printThis();">
                    <i class="fa fa-print me-1"></i> Imprimir / Guardar PDF
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">
                    @lang('messages.close')
                </button>
            </div>
        </div>
    </div>
</div>
<style>
@media print {
    .modal {
        position: absolute;
        left: 0;
        top: 0;
        margin: 0;
        padding: 0;
        overflow: visible !important;
        width: 100% !important;
    }
    .modal-dialog {
        max-width: 100% !important;
        margin: 0 !important;
    }
    .modal-content {
        border: none !important;
        box-shadow: none !important;
    }
    .d-print-none {
        display: none !important;
    }
    .d-print-block {
        display: block !important;
    }
    table {
        width: 100% !important;
        font-size: 11px !important;
    }
    th, td {
        padding: 4px !important;
    }
}
</style>
