<div class="modal-dialog modal-lg" role="document">
<div class="modal-content">
<div class="modal-header">
<h3 class="modal-title fs-5 fw-semibold">@lang( 'cash_register.register_details' ){{ $register_details->location_name ? ' – '.$register_details->location_name : '' }} ( {{ format_date($register_details->open_time, true) }} -  {{format_date($close_time, true)}} )</h3>
<button type="button" class="d-print-none btn-close" data-bs-dismiss="modal" aria-label="Close"></button>

</div>
<div class="modal-body">
@include('cash_register.payment_details', ['payment_types' => $location_payment_types ?? $payment_types])
<hr>
@if(!empty($register_details->denominations))
@php
$total = 0;
@endphp
<div class="row">
<div class="col-md-8 col-sm-12">
<h3 class="fs-5 fw-semibold">@lang( 'lang_v1.cash_denominations' )</h3>
<table class="table table-sm align-middle">
<thead>
<tr>
<th width="20%" class="text-end">@lang('lang_v1.denomination')</th>
<th width="20%">&nbsp;</th>
<th width="20%" class="text-center">@lang('lang_v1.count')</th>
<th width="20%">&nbsp;</th>
<th width="20%" class="text-start">@lang('sale.subtotal')</th>
</tr>
</thead>
<tbody>
@foreach($register_details->denominations as $key => $value)
<tr>
<td class="text-end">{{$key}}</td>
<td class="text-center">X</td>
<td class="text-center">{{$value ?? 0}}</td>
<td class="text-center">=</td>
<td class="text-start">
@format_currency($key * $value)
</td>
</tr>
@php
$total += ($key * $value);
@endphp
@endforeach
</tbody>
<tfoot>
<tr>
<th colspan="4" class="text-center">@lang('sale.total')</th>
<td>@format_currency($total)</td>
</tr>
</tfoot>
</table>
</div>
</div>
@endif
@include('cash_register.register_product_details')
<div class="row">
<div class="col-6">
<b>@lang('report.user'):</b> {{ $register_details->user_name}}<br>
<b>@lang('business.email'):</b> {{ $register_details->email}}<br>
<b>@lang('business.business_location'):</b> {{ $register_details->location_name}}<br>
</div>
@if(!empty($register_details->closing_note))
<div class="col-6">
<strong>@lang('cash_register.closing_note'):</strong><br>
{{$register_details->closing_note}}
</div>
@endif
</div>
@if(isset($register_sales))
<hr class="d-print-none">
<div class="d-print-none mb-3">
    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#collapseRegisterSales" aria-expanded="false" aria-controls="collapseRegisterSales">
            <i class="fa fa-list me-1"></i> Ver comprobantes vendidos en este turno ({{ count($register_sales) }})
        </button>
        <div>
            <button type="button" data-href="{{ action('CashRegisterController@getRegisterProductsDetails', [$register_details->id ?? 0]) }}" class="btn btn-sm btn-outline-success btn-modal" data-container=".view_modal" data-replace-modal="true">
                <i class="fa fa-boxes me-1"></i> Resumen de productos
            </button>
        </div>
    </div>
    <div class="collapse" id="collapseRegisterSales">
        <div class="table-responsive border rounded bg-body-tertiary p-2" style="max-height: 280px; overflow-y: auto;">
            <table class="table table-sm align-middle table-striped table-hover mb-0 w-100">
                <thead>
                    <tr>
                        <th>Hora</th>
                        <th>Comprobante</th>
                        <th>Cliente</th>
                        <th>Método</th>
                        <th class="text-end">Total</th>
                        <th class="text-center">Ticket</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($register_sales as $sale)
                        <tr>
                            <td>{{ business_local_time($sale->created_at ?? $sale->transaction_date)->format(business_time_format()) }}</td>
                            <td><a href="{{ action('SellController@show', [$sale->id]) }}" class="fw-semibold btn-modal" data-container=".view_modal" data-replace-modal="true">{{ $sale->invoice_no }}</a></td>
                            <td>{{ $sale->contact->name ?? __('lang_v1.walk_in_customer') }}</td>
                            <td>
                                @if($sale->payment_lines->isNotEmpty())
                                    @foreach($sale->payment_lines as $pl)
                                        <span class="badge bg-secondary">{{ $payment_types[$pl->method] ?? $pl->method }}</span>
                                    @endforeach
                                @else
                                    <span class="badge bg-warning text-dark">{{ __('lang_v1.due') }}</span>
                                @endif
                            </td>
                            <td class="text-end fw-bold">@format_currency($sale->final_total)</td>
                            <td class="text-center">
                                <a href="#" data-href="{{ action('SellPosController@printInvoice', [$sale->id]) }}" class="btn btn-xs btn-outline-secondary print-invoice" title="Imprimir ticket">
                                    <i class="fa fa-print"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-2">No se registraron ventas en este turno</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif
</div>
<div class="modal-footer d-flex justify-content-between align-items-center">
<div class="d-print-none">
    <button type="button" data-href="{{ action('CashRegisterController@getRegisterProductsDetails', [$register_details->id ?? 0]) }}" class="btn btn-sm btn-outline-success btn-modal" data-container=".view_modal" data-replace-modal="true">
        <i class="fa fa-boxes me-1"></i> Ver productos vendidos (Excel / PDF)
    </button>
</div>
<div class="d-print-none d-flex gap-2">
<button type="button" class="btn btn-sm btn-primary"
aria-label="Print"
onclick="$(this).closest('.modal-content').printThis();">
<i class="fa fa-print"></i> @lang( 'messages.print' )
</button>
<button type="button" class="btn btn-sm btn-outline-secondary"
data-bs-dismiss="modal">@lang( 'messages.cancel' )
</button>
</div>
</div>
</div>
</div>
<style type="text/css">
@media print {
.modal {
position: absolute;
left: 0;
top: 0;
margin: 0;
padding: 0;
overflow: visible!important;
}
}
</style>
