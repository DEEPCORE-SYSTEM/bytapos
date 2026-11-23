@extends('layouts.app')
@section('title', 'POS')
@section('content')
<section @class(['content', 'd-print-none'])>
@if(!empty($pos_settings['allow_overselling']))
<input type="hidden" id="is_overselling_allowed">
@endif
@if(session('business.enable_rp') == 1)
<input type="hidden" id="reward_point_enabled">
@endif
<div @class(['row'])>
<div
class="@if(!empty($pos_settings['hide_product_suggestion']) && !empty($pos_settings['hide_recent_trans'])) col-md-10 offset-md-1 @else col-md-7 @endif col-sm-12">
@component('components.widget', ['class' => 'card-success card-outline'])
@slot('header')
<div @class(['col-sm-6'])>
<h3 @class(['box-title'])>POS Terminal <i @class(['fa', 'fa-keyboard-o', 'hover-q', 'text-muted']) aria-hidden="true"
data-container="body" data-bs-toggle="popover" data-bs-placement="bottom"
data-bs-content="@include('sale_pos.partials.keyboard_shortcuts_details')" data-bs-html="true"
data-bs-trigger="hover" data-bs-title="" title=""></i></h3>
</div>
<div @class(['col-sm-6'])>
<p @class(['text-end'])><strong>@lang('sale.location'):</strong> {{$default_location->name}}</p>
</div>
<input type="hidden" id="item_addition_method" value="{{$business_details->item_addition_method}}">
@endslot
<form action="{{ action('SellPosController@store') }}" method="POST" id="add_pos_sell_form">
<input type="hidden" name="location_id" value="{{ $default_location->id }}" id="location_id"
data-receipt_printer_type="{{ $default_location->receipt_printer_type ?? 'browser' }}"
data-default_accounts="{{ $default_location->default_payment_accounts }}">
<div @class(['card-body'])>
<div @class(['row'])>
@if(!empty($pos_settings['enable_transaction_date']))
<div @class(['col-md-4', 'col-sm-6'])>
<div @class(['mb-3'])>
<label for="transaction_date" class="form-label">{{ __('sale.sale_date') }}:*</label>
<div @class(['input-group'])>
<span @class(['input-group-text'])>
<i @class(['fa', 'fa-calendar'])></i>
</span>
<input type="text" id="transaction_date" name="transaction_date"
value="{{ $default_datetime }}" @class(['form-control']) readonly required>
</div>
</div>
</div>
@endif
@if(config('constants.enable_sell_in_diff_currency') == true)
<div @class(['col-md-4', 'col-sm-6'])>
<div @class(['mb-3'])>
<div @class(['input-group'])>
<span @class(['input-group-text'])>
<i @class(['fas', 'fa-exchange-alt'])></i>
</span>
<div @class(['mb-3'])>
<label for="exchange_rate" class="form-label">{{ __('lang_v1.currency_exchange_rate') }}:</label>
<input type="text" name="exchange_rate" value="{{ config('constants.currency_exchange_rate') }}"
@class(['form-control', 'form-control-sm', 'input_number']) placeholder="{{ __('lang_v1.currency_exchange_rate') }}" id="exchange_rate">
</div>
</div>
</div>
</div>
@endif
@if(!empty($price_groups) && count($price_groups) > 1)
<div @class(['col-md-4', 'col-sm-6'])>
<div @class(['mb-3'])>
<div @class(['input-group'])>
<span @class(['input-group-text'])>
<i @class(['fas', 'fa-money-bill-alt'])></i>
</span>
@php
reset($price_groups);
$selected_price_group = !empty($default_price_group_id) &&
array_key_exists($default_price_group_id, $price_groups) ? $default_price_group_id :
null;
@endphp
<input type="hidden" name="hidden_price_group" id="hidden_price_group"
value="{{ key($price_groups) }}">
<select name="price_group" id="price_group" @class(['form-select', 'select2'])
style="width: 100%;">
@foreach($price_groups as $key => $value)
<option value="{{ $key }}"
{{ $key == $selected_price_group ? 'selected' : '' }}>
{{ $value }}
</option>
@endforeach
</select>
<span @class(['input-group-text'])>
@show_tooltip(__('lang_v1.price_group_help_text'))
</span>
</div>
</div>
</div>
@else
@php
reset($price_groups);
@endphp
<input type="hidden" name="price_group" id="price_group" value="{{ key($price_groups) }}">
@endif
@if(!empty($default_price_group_id))
<input type="hidden" name="default_price_group" id="default_price_group"
value="{{ $default_price_group_id }}">
@endif
@if(in_array('types_of_service', $enabled_modules) && !empty($types_of_service))
<div @class(['col-md-4', 'col-sm-6'])>
<div @class(['mb-3'])>
<div @class(['input-group'])>
<span @class(['input-group-text'])>
<i @class(['fa', 'fa-external-link', 'text-primary', 'service_modal_btn'])></i>
</span>
<select name="types_of_service_id" id="types_of_service_id" @class(['form-select'])
style="width: 100%;">
<option value="">{{ __('lang_v1.select_types_of_service') }}</option>
@foreach($types_of_service as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
<input type="hidden" name="types_of_service_price_group"
id="types_of_service_price_group">
<span @class(['input-group-text'])>
@show_tooltip(__('lang_v1.types_of_service_help'))
</span>
</div>
<small>
<p @class(['form-text', 'hide']) id="price_group_text">@lang('lang_v1.price_group'):
<span></span>
</p>
</small>
</div>
</div>
<div @class(['modal', 'fade', 'types_of_service_modal']) tabindex="-1" role="dialog"
aria-labelledby="gridSystemModalLabel"></div>
@endif
@if(in_array('subscription', $enabled_modules))
<div @class(['col-md-4', 'float-end', 'col-sm-6'])>
<div class="d-flex align-items-center gap-1 mt-md-4">
<div class="form-check mb-0">
<input class="form-check-input input-icheck" type="checkbox" name="is_recurring" value="1" id="is_recurring">
<label class="form-check-label" for="is_recurring">{{ __('lang_v1.subscribe') }}?</label>
</div>
<button type="button" data-bs-toggle="modal" data-bs-target="#recurringInvoiceModal"
@class(['btn', 'btn-link', 'btn-sm', 'p-0'])><i
@class(['fa', 'fa-external-link'])></i></button>@show_tooltip(__('lang_v1.recurring_invoice_help'))
</div>
</div>
@endif
</div>
<div @class(['row'])>
<div class="@if(!empty($commission_agent)) col-sm-4 @else col-sm-6 @endif">
<div @class(['mb-3', 'w-100'])>
<div @class(['input-group'])>
<span @class(['input-group-text'])>
<i @class(['fa', 'fa-user'])></i>
</span>
<input type="hidden" id="default_customer_id" value="{{ $walk_in_customer['id']}}">
<input type="hidden" id="default_customer_name"
value="{{ $walk_in_customer['name']}}">
<select name="contact_id" id="customer_id" @class(['form-select', 'mousetrap'])
style="width: 100%;" required>
<option value="">{{ __('Enter Customer name / phone') }}</option>
</select>
<button type="button" @class(['btn', 'btn-outline-secondary', 'bg-white', '', 'add_new_customer'])
data-name="" @if(!auth()->user()->can('customer.create')) disabled @endif><i
@class(['fa', 'fa-plus-circle', 'text-primary', 'fa-lg'])></i></button>
</div>
</div>
</div>
<input type="hidden" name="pay_term_number" id="pay_term_number"
value="{{$walk_in_customer['pay_term_number']}}">
<input type="hidden" name="pay_term_type" id="pay_term_type"
value="{{$walk_in_customer['pay_term_type']}}">
@if(!empty($commission_agent))
<div @class(['col-sm-4'])>
<div @class(['mb-3'])>
<select name="commission_agent" @class(['form-select', 'select2'])>
<option value="">{{ __('lang_v1.commission_agent') }}</option>
@foreach($commission_agent as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
@endif
<div class="@if(!empty($commission_agent)) col-sm-4 @else col-sm-6 @endif">
<div @class(['mb-3'])>
<div @class(['input-group'])>
<button type="button" @class(['btn', 'btn-outline-secondary', 'bg-white', ''])
data-bs-toggle="modal" data-bs-target="#configure_search_modal"
title="{{__('lang_v1.configure_product_search')}}"><i
@class(['fa', 'fa-barcode'])></i></button>
<input type="text" name="search_product" id="search_product"
@class(['form-control', 'mousetrap'])
placeholder="{{ __('lang_v1.search_product_placeholder') }}"
{{ is_null($default_location) ? 'disabled' : '' }}
{{ is_null($default_location) ? '' : 'autofocus' }}>
<button type="button"
@class(['btn', 'btn-outline-secondary', 'bg-white', '', 'pos_add_quick_product'])
data-href="{{action('ProductController@quickAdd')}}"
data-container=".quick_add_product_modal"><i
@class(['fa', 'fa-plus-circle', 'text-primary', 'fa-lg'])></i></button>
</div>
</div>
</div>
<div @class(['clearfix'])></div>
@if(in_array('tables' ,$enabled_modules) || in_array('service_staff' ,$enabled_modules))
<span id="restaurant_module_span">
<div @class(['col-md-3'])></div>
</span>
@endif
</div>
<div @class(['row'])>
<div @class(['col-sm-12', 'pos_product_div'])>
<input type="hidden" name="sell_price_tax" id="sell_price_tax"
value="{{$business_details->sell_price_tax}}">
<input type="hidden" id="product_row_count" value="0">
@php
$hide_tax = '';
if( session()->get('business.enable_inline_tax') == 0){
$hide_tax = 'hide';
}
@endphp
<table @class(['table', 'table-sm', 'table-bordered', 'table-striped', 'table-responsive'])
id="pos_table">
<thead>
<tr>
<th
class="text-center @if(!empty($pos_settings['inline_service_staff'])) col-md-3 @else col-md-4 @endif">
@lang('sale.product')
@show_tooltip(__('lang_v1.tooltip_sell_product_column'))
</th>
<th @class(['text-center', 'col-md-3'])>
@lang('sale.qty')
</th>
@if(!empty($pos_settings['inline_service_staff']))
<th @class(['text-center', 'col-md-2'])>
@lang('restaurant.service_staff')
</th>
@endif
<th @class(['text-center', 'col-md-2', '{{$hide_tax}}'])>
@lang('sale.price_inc_tax')
</th>
<th @class(['text-center', 'col-md-2'])>
@lang('sale.subtotal')
</th>
<th @class(['text-center'])><i @class(['fa', 'fa-close']) aria-hidden="true"></i></th>
</tr>
</thead>
<tbody></tbody>
</table>
</div>
</div>
@include('sale_pos.partials.pos_details')
@include('sale_pos.partials.payment_modal')
@if(empty($pos_settings['disable_suspend']))
@include('sale_pos.partials.suspend_note_modal')
@endif
@if(empty($pos_settings['disable_recurring_invoice']))
@include('sale_pos.partials.recurring_invoice_modal')
@endif
</div>
</form>
@endcomponent
</div>
<div @class(['col-md-5', 'col-sm-12'])>
@include('sale_pos.partials.right_div')
</div>
</div>
</section>
<section @class(['invoice', 'print_section']) id="receipt_section">
</section>
<div @class(['modal', 'fade', 'contact_modal']) tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
@include('contact.create', ['quick_add' => true])
</div>
<div @class(['modal', 'fade', 'register_details_modal']) tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
<div @class(['modal', 'fade', 'close_register_modal']) tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
<div @class(['modal', 'fade', 'quick_add_product_modal']) tabindex="-1" role="dialog" aria-labelledby="modalTitle"></div>
@include('sale_pos.partials.configure_search_modal')
@stop
@section('javascript')
<script src="{{ frontend_asset('js/pos.js') }}"></script>
<script src="{{ frontend_asset('js/printer.js') }}"></script>
<script src="{{ frontend_asset('js/product.js') }}"></script>
<script src="{{ frontend_asset('js/opening_stock.js') }}"></script>
@include('sale_pos.partials.keyboard_shortcuts')
@if(in_array('tables' ,$enabled_modules) || in_array('modifiers' ,$enabled_modules) || in_array('service_staff'
,$enabled_modules))
<script src="{{ frontend_asset('js/restaurant.js') }}"></script>
@endif
@endsection
