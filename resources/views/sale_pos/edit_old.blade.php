@extends('layouts.app')
@section('title', 'POS')
@section('content')
<section class="app-content d-print-none">
@if (!empty($pos_settings['allow_overselling']))
<input type="hidden" id="is_overselling_allowed">
@endif
@if (session('business.enable_rp') == 1)
<input type="hidden" id="reward_point_enabled">
@endif
<div class="row">
<div class="@if (!empty($pos_settings['hide_product_suggestion']) && !empty($pos_settings['hide_recent_trans'])) col-md-10 offset-md-1 @else col-md-7 @endif col-sm-12">
<div class="card card-success card-outline">
<div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3">
<h3 class="card-title fs-6 fw-semibold mb-0">
Editing
@if ($transaction->status == 'draft' && $transaction->is_quotation == 1)
@lang('lang_v1.quotation')
@elseif($transaction->status == 'draft')
Draft
@elseif($transaction->status == 'final')
Invoice
@endif
<span class="text-success">#{{ $transaction->invoice_no }}</span> <i
class="fa fa-keyboard-o hover-q text-muted" aria-hidden="true" data-container="body"
data-bs-toggle="popover" data-bs-placement="bottom" data-bs-content="@include('sale_pos.partials.keyboard_shortcuts_details')"
data-bs-html="true" data-bs-trigger="hover" data-bs-title="" title=""></i>
</h3>
<p><strong>@lang('sale.location'):</strong> {{ $transaction->location->name }}</p>
<div class="float-end card-tools">
<a class="btn btn-success btn-sm" href="{{ action('SellPosController@create') }}">
<strong><i class="fa fa-plus"></i> POS</strong></a>
</div>
</div>
<input type="hidden" id="item_addition_method" value="{{ $business_details->item_addition_method }}">
<form action="{{ action('SellPosController@update', [$transaction->id]) }}" method="POST"
id="edit_pos_sell_form">
@csrf
@method('PUT')
<input type="hidden" name="location_id" id="location_id" value="{{ $transaction->location_id }}"
data-receipt_printer_type="{{ $location_printer_type ?? 'browser' }}"
data-default_accounts="{{ $transaction->location->default_payment_accounts }}">
<div class="card-body">
<div class="row">
@if (!empty($pos_settings['enable_transaction_date']))
<div class="col-md-4 col-sm-6">
<div class="mb-3">
<label for="transaction_date" class="form-label">{{ __('sale.sale_date') }}:*</label>
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-calendar"></i>
</span>
<input type="text" name="transaction_date" id="transaction_date"
value="{{ format_datetime($transaction->transaction_date) }}"
class="form-control form-control-sm" readonly required>
</div>
</div>
</div>
@endif
@if (config('constants.enable_sell_in_diff_currency') == true)
<div class="col-md-4 col-sm-6">
<div class="mb-3">
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fas fa-exchange-alt"></i>
</span>
<input type="text" name="exchange_rate" id="exchange_rate"
value="{{ num_format($transaction->exchange_rate) }}"
class="form-control form-control-sm input_number"
placeholder="{{ __('lang_v1.currency_exchange_rate') }}">
</div>
</div>
</div>
@endif
@if (!empty($transaction->selling_price_group_id))
<div class="col-md-4 col-sm-6">
<div class="mb-3">
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fas fa-money-bill-alt"></i>
</span>
<input type="hidden" name="price_group" id="price_group"
value="{{ $transaction->selling_price_group_id }}">
<input type="text" name="price_group_text"
value="{{ $transaction->price_group->name }}" class="form-control form-control-sm"
readonly>
<span class="input-group-text">
@show_tooltip(__('lang_v1.price_group_help_text'))
</span>
</div>
</div>
</div>
@endif
@if (in_array('types_of_service', $enabled_modules) && !empty($transaction->types_of_service))
<div class="col-md-4 col-sm-6">
<div class="mb-3">
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-external-link text-primary service_modal_btn"></i>
</span>
<input type="text" name="types_of_service_text"
value="{{ $transaction->types_of_service->name }}" class="form-control form-control-sm"
readonly>
<input type="hidden" name="types_of_service_id" id="types_of_service_id"
value="{{ $transaction->types_of_service_id }}">
<span class="input-group-text">
@show_tooltip(__('lang_v1.types_of_service_help'))
</span>
</div>
<small>
<p class="form-text @if (empty($transaction->selling_price_group_id)) d-none @endif"
id="price_group_text">@lang('lang_v1.price_group'): <span>
@if (!empty($transaction->selling_price_group_id))
{{ $transaction->price_group->name }}
@endif
</span></p>
</small>
</div>
</div>
<div class="modal fade types_of_service_modal" tabindex="-1" role="dialog"
aria-labelledby="gridSystemModalLabel">
@if (!empty($transaction->types_of_service))
@include('types_of_service.pos_form_modal', [
'types_of_service' => $transaction->types_of_service,
])
@endif
</div>
@endif
@if (in_array('subscription', $enabled_modules))
<div class="col-md-4 float-end col-sm-6">
<div class="form-check">
<input type="checkbox" name="is_recurring" id="is_recurring"
value="1" class="form-check-input input-icheck"
{{ $transaction->is_recurring ? 'checked' : '' }}>
<label class="form-check-label" for="is_recurring">@lang('lang_v1.subscribe')?</label>
<button type="button" data-bs-toggle="modal"
data-bs-target="#recurringInvoiceModal" class="btn btn-sm btn-link"><i
class="fa fa-external-link"></i></button>@show_tooltip(__('lang_v1.recurring_invoice_help'))
</div>
</div>
@endif
</div>
<div class="row">
<div class="@if (!empty($commission_agent)) col-sm-4 @else col-sm-6 @endif">
<div class="mb-3">
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-user"></i>
</span>
<input type="hidden" id="default_customer_id"
value="{{ $transaction->contact->id }}">
<input type="hidden" id="default_customer_name"
value="{{ $transaction->contact->name }}">
<select name="contact_id" id="customer_id" class="form-select form-select-sm mousetrap"
required style="width: 100%;">
<option value="" disabled selected>Enter Customer name / phone
</option>
</select>
<button type="button"
class="btn btn-sm btn-outline-secondary bg-white add_new_customer"
data-name=""><i
class="fa fa-plus-circle text-primary fa-lg"></i></button>
</div>
</div>
</div>
<input type="hidden" name="pay_term_number" id="pay_term_number"
value="{{ $transaction->pay_term_number }}">
<input type="hidden" name="pay_term_type" id="pay_term_type"
value="{{ $transaction->pay_term_type }}">
@if (!empty($commission_agent))
<div class="col-sm-4">
<div class="mb-3">
<select name="commission_agent" class="form-select form-select-sm select2 w-100">
<option value="" selected>{{ __('lang_v1.commission_agent') }}
</option>
@foreach ($commission_agent as $id => $name)
<option value="{{ $id }}"
{{ $transaction->commission_agent == $id ? 'selected' : '' }}>
{{ $name }}
</option>
@endforeach
</select>
</div>
</div>
@endif
<div class="@if (!empty($commission_agent)) col-sm-4 @else col-sm-6 @endif">
<div class="mb-3">
<div class="input-group input-group-sm">
<button type="button" class="btn btn-sm btn-outline-secondary bg-white"
data-bs-toggle="modal" data-bs-target="#configure_search_modal"
title="{{ __('lang_v1.configure_product_search') }}"><i
class="fa fa-barcode"></i></button>
<input type="text" name="search_product" id="search_product"
class="form-control form-control-sm mousetrap"
placeholder="{{ __('lang_v1.search_product_placeholder') }}" autofocus>
<button type="button"
class="btn btn-sm btn-outline-secondary bg-white pos_add_quick_product"
data-href="{{ action('ProductController@quickAdd') }}"
data-container=".quick_add_product_modal"><i
class="fa fa-plus-circle text-primary fa-lg"></i></button>
</div>
</div>
</div>
@if (in_array('tables', $enabled_modules) || in_array('service_staff', $enabled_modules))
<span id="restaurant_module_span" data-transaction_id="{{ $transaction->id }}">
<div class="col-md-3"></div>
</span>
@endif
</div>
<div class="row col-sm-12 pos_product_div">
<input type="hidden" name="sell_price_tax" id="sell_price_tax"
value="{{ $business_details->sell_price_tax }}">
<input type="hidden" id="product_row_count" value="{{ count($sell_details) }}">
@php
$hide_tax = '';
if (session()->get('business.enable_inline_tax') == 0) {
$hide_tax = 'hide';
}
@endphp
<table class="table align-middle table-sm table-striped table-hover table-responsive"
id="pos_table">
<thead>
<tr>
<th
class="text-center @if (!empty($pos_settings['inline_service_staff'])) col-md-3 @else col-md-4 @endif">
@lang('sale.product')
</th>
<th class="text-center col-md-3">
@lang('sale.qty')
</th>
@if (!empty($pos_settings['inline_service_staff']))
<th class="text-center col-md-2">
@lang('restaurant.service_staff')
</th>
@endif
<th class="text-center col-md-2 {{ $hide_tax }}">
@lang('sale.price_inc_tax')
</th>
<th class="text-center col-md-3">
@lang('sale.subtotal')
</th>
<th class="text-center"><i class="fa fa-close" aria-hidden="true"></i></th>
</tr>
</thead>
<tbody>
@foreach ($sell_details as $sell_line)
@include('sale_pos.product_row', [
'product' => $sell_line,
'row_count' => $loop->index,
'tax_dropdown' => $taxes,
'sub_units' => !empty($sell_line->unit_details)
? $sell_line->unit_details
: [],
'action' => 'edit',
])
@endforeach
</tbody>
</table>
</div>
@include('sale_pos.partials.pos_details', ['edit' => true])
@include('sale_pos.partials.payment_modal')
@if (empty($pos_settings['disable_suspend']))
@include('sale_pos.partials.suspend_note_modal')
@endif
@if (empty($pos_settings['disable_recurring_invoice']))
@include('sale_pos.partials.recurring_invoice_modal')
@endif
</div>
</form>
</div>
</div>
<div class="col-md-5 col-sm-12">
@include('sale_pos.partials.right_div')
</div>
</div>
</section>
<section class="invoice print_section" id="receipt_section">
</section>
<div class="modal fade contact_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
@include('contact.create', ['quick_add' => true])
</div>
<div class="modal fade register_details_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
<div class="modal fade close_register_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
<div class="modal fade quick_add_product_modal" tabindex="-1" role="dialog" aria-labelledby="modalTitle"></div>
@include('sale_pos.partials.configure_search_modal')
@stop
@section('javascript')
<script src="{{ frontend_asset('js/pos.js') }}"></script>
<script src="{{ frontend_asset('js/printer.js') }}"></script>
<script src="{{ frontend_asset('js/product.js') }}"></script>
<script src="{{ frontend_asset('js/opening_stock.js') }}"></script>
@include('sale_pos.partials.keyboard_shortcuts')
@if (in_array('tables', $enabled_modules) ||
in_array('modifiers', $enabled_modules) ||
in_array('service_staff', $enabled_modules))
<script src="{{ frontend_asset('js/restaurant.js') }}"></script>
@endif
@endsection
@section('css')
<style type="text/css">
.print_section {
display: none;
}
@media print {
.print_section {
display: block !important;
}
}
@page {
size: 3.1in auto;
height: auto !important;
margin-top: 0mm;
margin-bottom: 0mm;
}
</style>
@endsection
