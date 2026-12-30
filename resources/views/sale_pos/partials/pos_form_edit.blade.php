<div class="row">
<div class="col-md-12">
<p><strong>@lang('sale.invoice_no'):</strong> {{ $transaction->invoice_no }}</p>
</div>
<div class="col-md-4">
<div class="mb-3" style="width: 100% !important">
<div class="input-group input-group-sm flex-nowrap">
<span class="input-group-text">
<i class="fa fa-user"></i>
</span>
<input type="hidden" id="default_customer_id" value="{{ $transaction->contact->id }}">
<input type="hidden" id="default_customer_credit_limit" value="{{ $transaction->contact->credit_limit }}">
<input type="hidden" id="default_customer_name" value="{{ $transaction->contact->name }}">
<input type="hidden" id="default_customer_balance" value="{{ $transaction->contact->balance }}">
<input type="hidden" id="default_customer_tax_number" value="{{ $transaction->contact->tax_number }}">
<input type="hidden" id="default_customer_sunat_document_type" value="{{ $transaction->contact->sunat_document_type }}">
<div class="flex-fill" style="min-width: 0;">
<select name="contact_id" id="customer_id" class="form-select form-select-sm border-0 shadow-sm rounded-2 mousetrap w-100" required style="width: 100%;">
<option value="">Cliente</option>
</select>
</div>
<button type="button" class="btn btn-sm btn-outline-secondary bg-white add_new_customer" data-name=""
@if(!auth()->user()->can('customer.create')) disabled @endif>
<i class="fa fa-plus-circle text-primary fa-lg"></i>
</button>
</div>
</div>
</div>
<div class="col-md-8">
<div class="mb-3">
<div class="input-group input-group-sm">
<button type="button" class="btn btn-sm btn-outline-secondary bg-white" data-bs-toggle="modal" data-bs-target="#configure_search_modal"
title="{{ __('lang_v1.configure_product_search') }}">
<i class="fas fa-search-plus"></i>
</button>
<input type="text" name="search_product" id="search_product" class="form-control form-control-sm mousetrap"
placeholder="{{ __('lang_v1.search_product_placeholder') }}" autofocus style="min-width:0">
@if(isset($pos_settings['enable_weighing_scale']) && $pos_settings['enable_weighing_scale'] == 1)
<button type="button" class="btn btn-sm btn-outline-secondary bg-white" id="weighing_scale_btn"
data-bs-toggle="modal" data-bs-target="#weighing_scale_modal"
title="@lang('lang_v1.weighing_scale')">
<i class="fa fa-digital-tachograph text-primary fa-lg"></i>
</button>
@endif
<x-camera-scan-button target="#search_product" handler="pos" :small="true"
    variant="outline-dark" class="bg-white" icon-class="text-primary" />
<button type="button" class="btn btn-sm btn-outline-secondary bg-white pos_add_quick_product"
data-href="{{ action('ProductController@quickAdd') }}" data-container=".quick_add_product_modal">
<i class="fa fa-plus-circle text-primary fa-lg"></i>
</button>
</div>
</div>
</div>
</div>
<div class="row">
@if(!empty($pos_settings['show_invoice_layout']))
<div class="col-md-4">
<div class="mb-3">
<select name="invoice_layout_id" class="form-select form-select-sm border-0 shadow-sm rounded-2 select2 w-100" id="invoice_layout_id">
<option value="">Formato factura</option>
@foreach($invoice_layouts as $key => $value)
<option value="{{ $key }}" {{ $transaction->location->invoice_layout_id == $key ? 'selected' : '' }}>
{{ $value }}
</option>
@endforeach
</select>
</div>
</div>
@endif
<input type="hidden" name="pay_term_number" id="pay_term_number" value="{{ $transaction->pay_term_number }}">
<input type="hidden" name="pay_term_type" id="pay_term_type" value="{{ $transaction->pay_term_type }}">
@if(!empty($commission_agent))
<div class="col-sm-4">
<div class="mb-3">
<select name="commission_agent" class="form-select form-select-sm border-0 shadow-sm rounded-2 select2 w-100">
<option value="">Agente</option>
@foreach($commission_agent as $key => $value)
<option value="{{ $key }}" {{ $transaction->commission_agent == $key ? 'selected' : '' }}>
{{ $value }}
</option>
@endforeach
</select>
</div>
</div>
@endif
@if(!empty($pos_settings['enable_transaction_date']))
<div class="col-md-4 col-sm-6">
<div class="mb-3">
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-calendar"></i>
</span>
<input type="text" name="transaction_date" class="form-control form-control-sm" id="transaction_date"
value="{{ @format_datetime($transaction->transaction_date) }}" readonly required>
</div>
</div>
</div>
@endif
@if(config('constants.enable_sell_in_diff_currency') == true)
<div class="col-md-4 col-sm-6">
<div class="mb-3">
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fas fa-exchange-alt"></i>
</span>
<input type="text" name="exchange_rate" class="form-control form-control-sm input_number"
id="exchange_rate" value="{{ @num_format($transaction->exchange_rate) }}"
placeholder="Tipo cambio">
</div>
</div>
</div>
@endif
@if(!empty($transaction->selling_price_group_id))
<div class="col-md-4 col-sm-6">
<div class="mb-3">
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fas fa-money-bill-alt"></i>
</span>
<input type="hidden" name="price_group" id="price_group" value="{{ $transaction->selling_price_group_id }}">
<input type="text" name="price_group_text" class="form-control form-control-sm" value="{{ $transaction->price_group->name }}" readonly>
<span class="input-group-text">
@show_tooltip(__('lang_v1.price_group_help_text'))
</span>
</div>
</div>
</div>
@endif
@if(in_array('types_of_service', $enabled_modules) && !empty($transaction->types_of_service))
<div class="col-md-4 col-sm-6">
<div class="mb-3">
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fas fa-external-link-square-alt text-primary service_modal_btn"></i>
</span>
<input type="text" name="types_of_service_text" class="form-control form-control-sm" value="{{ $transaction->types_of_service->name }}" readonly>
<input type="hidden" name="types_of_service_id" id="types_of_service_id" value="{{ $transaction->types_of_service_id }}">
<span class="input-group-text">
@show_tooltip(__('lang_v1.types_of_service_help'))
</span>
</div>
<small>
<p class="form-text {{ empty($transaction->selling_price_group_id) ? 'd-none' : '' }}" id="price_group_text">
@lang('lang_v1.price_group'):
<span>{{ !empty($transaction->selling_price_group_id) ? $transaction->price_group->name : '' }}</span>
</p>
</small>
</div>
</div>
<div class="modal fade types_of_service_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
@if(!empty($transaction->types_of_service))
@include('types_of_service.pos_form_modal', ['types_of_service' => $transaction->types_of_service])
@endif
</div>
@endif
@if($transaction->status == 'draft' && !empty($pos_settings['show_invoice_scheme']))
<div class="col-sm-3">
<div class="mb-3">
<select name="invoice_scheme_id" class="form-select form-select-sm border-0 shadow-sm rounded-2">
<option value="">Esquema factura</option>
@foreach($invoice_schemes as $key => $value)
<option value="{{ $key }}" {{ $default_invoice_schemes->id == $key ? 'selected' : '' }}>
{{ $value }}
</option>
@endforeach
</select>
</div>
</div>
@endif
@if(in_array('tables', $enabled_modules) || in_array('service_staff', $enabled_modules))
<span id="restaurant_module_span" data-transaction_id="{{ $transaction->id }}">
<div class="col-md-3"></div>
</span>
@endif
@if(in_array('subscription', $enabled_modules))
<div class="col-md-4 col-sm-6">
<div class="d-flex align-items-center gap-1 mt-md-4">
<div class="form-check mb-0">
<input type="checkbox" name="is_recurring" id="is_recurring" class="form-check-input input-icheck" value="1" {{ $transaction->is_recurring ? 'checked' : '' }}>
<label class="form-check-label" for="is_recurring">@lang('lang_v1.subscribe')?</label>
</div>
<button type="button" data-bs-toggle="modal" data-bs-target="#recurringInvoiceModal" class="btn btn-sm btn-link p-0">
<i class="fa fa-external-link-square-alt"></i>
</button>
@show_tooltip(__('lang_v1.recurring_invoice_help'))
</div>
</div>
@endif
</div>
@if(!empty($pos_module_data))
@foreach($pos_module_data as $key => $value)
@if(!empty($value['view_path']))
@includeIf($value['view_path'], ['view_data' => $value['view_data']])
@endif
@endforeach
@endif
<div class="row">
<div class="col-sm-12 pos_product_div">
<input type="hidden" name="sell_price_tax" id="sell_price_tax" value="{{$business_details->sell_price_tax}}">
<input type="hidden" id="product_row_count"
value="{{count($sell_details)}}">
@php
$hide_tax = '';
if( session()->get('business.enable_inline_tax') == 0){
$hide_tax = 'hide';
}
@endphp
<div class="table-responsive">
<table class="table table-sm align-middle table-striped table-hover" id="pos_table">
<thead>
<tr>
<th class="text-center @if(!empty($pos_settings['inline_service_staff'])) col-md-3 @else col-md-4 @endif">
@lang('sale.product') @show_tooltip(__('lang_v1.tooltip_sell_product_column'))
</th>
<th class="text-center col-md-3">
@lang('sale.qty')
</th>
@if(!empty($pos_settings['inline_service_staff']))
<th class="text-center col-md-2">
@lang('restaurant.service_staff')
</th>
@endif
<th class="text-center col-md-2 {{$hide_tax}}">
<span class="d-md-none">Precio unit.</span><span class="d-none d-md-inline">@lang('sale.price_inc_tax')</span>
</th>
<th class="text-center col-md-2">
@lang('sale.subtotal')
</th>
<th class="text-center"><i class="fas fa-times" aria-hidden="true"></i></th>
</tr>
</thead>
<tbody>
@foreach($sell_details as $sell_line)
@include('sale_pos.product_row',
['product' => $sell_line,
'row_count' => $loop->index,
'tax_dropdown' => $taxes,
'sub_units' => !empty($sell_line->unit_details) ? $sell_line->unit_details : [],
'action' => 'edit'
])
@endforeach
</tbody>
</table>
</div>
</div>
</div>
