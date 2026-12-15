@extends('layouts.app')
@section('title', __('sale.pos_sale'))
@section('content')
<section class="app-content d-print-none bg-light px-1 px-md-2 pt-2 pos-content-section">
<input type="hidden" id="amount_rounding_method" value="{{$pos_settings['amount_rounding_method'] ?? ''}}">
@if(!empty($pos_settings['allow_overselling']))
<input type="hidden" id="is_overselling_allowed">
@endif
@if(session('business.enable_rp') == 1)
<input type="hidden" id="reward_point_enabled">
@endif
@php
$is_discount_enabled = $pos_settings['disable_discount'] != 1 ? true : false;
$is_rp_enabled = session('business.enable_rp') == 1 ? true : false;
@endphp
<form action="{{ action('SellPosController@update', [$transaction->id]) }}" method="POST" id="edit_pos_sell_form" data-skip-choices>
@csrf
@method('PUT')
<div class="row mb-3">
<div class="col-md-12">
<div class="row">
<div class="@if(empty($pos_settings['hide_product_suggestion'])) col-lg-7 col-xl-7 @else col-lg-10 offset-lg-1 @endif col-12 p-0 pe-lg-2">
<div class="card mb-3">
<div class="card-body pb-0">
<input type="hidden" name="location_id" id="location_id" value="{{ $transaction->location_id }}"
data-receipt_printer_type="{{ !empty($location_printer_type) ? $location_printer_type : 'browser' }}"
data-default_payment_accounts="{{ $transaction->location->default_payment_accounts }}">
<input type="hidden" name="sub_type" value="{{ isset($sub_type) ? $sub_type : null }}">
<input type="hidden" id="item_addition_method" value="{{$business_details->item_addition_method}}">
@include('sale_pos.partials.pos_form_edit')
@include('sale_pos.partials.payment_modal')
@if(empty($pos_settings['disable_suspend']))
@include('sale_pos.partials.suspend_note_modal')
@endif
@if(empty($pos_settings['disable_recurring_invoice']))
@include('sale_pos.partials.recurring_invoice_modal')
@endif
</div>
</div>
</div>
@if(empty($pos_settings['hide_product_suggestion']) && !isMobile())
<div class="col-lg-5 col-xl-5 col-12 p-0 d-none d-lg-block">
@include('sale_pos.partials.pos_sidebar', ['withoutSearch' => true])
</div>
@endif
</div>
</div>
</div>
@include('sale_pos.partials.pos_form_actions', ['edit' => true])
</form>

</section>
<section class="invoice print_section" id="receipt_section">
</section>
<div class="modal fade contact_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
@include('contact.create', ['quick_add' => true])
</div>
<div class="modal fade register_details_modal" tabindex="-1" role="dialog"
aria-labelledby="gridSystemModalLabel">
</div>
<div class="modal fade close_register_modal" tabindex="-1" role="dialog"
aria-labelledby="gridSystemModalLabel">
</div>
<div class="modal fade quick_add_product_modal" tabindex="-1" role="dialog" aria-labelledby="modalTitle"></div>
@include('sale_pos.partials.configure_search_modal')
@include('sale_pos.partials.equivalences_modal')
@include('sale_pos.partials.recent_transactions_modal')
@include('sale_pos.partials.weighing_scale_modal')
@stop
@section('javascript')
<script src="{{ frontend_asset('js/product-equivalences.js') }}"></script>
<script src="{{ frontend_asset('js/pos.js') }}"></script>
<script src="{{ frontend_asset('js/printer.js') }}"></script>
<script src="{{ frontend_asset('js/product.js') }}"></script>
<script src="{{ frontend_asset('js/opening_stock.js') }}"></script>
@include('sale_pos.partials.keyboard_shortcuts')
@if(in_array('tables' ,$enabled_modules) || in_array('modifiers' ,$enabled_modules) || in_array('service_staff' ,$enabled_modules))
<script src="{{ frontend_asset('js/restaurant.js') }}"></script>
@endif
@if(!empty($pos_module_data))
@foreach($pos_module_data as $key => $value)
@if(!empty($value['module_js_path']))
@includeIf($value['module_js_path'], ['view_data' => $value['view_data']])
@endif
@endforeach
@endif
@endsection
@section('css')
<style type="text/css">
.print_section{
display: none;
}
@media print{
.print_section{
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
@if(!empty($pos_module_data))
@foreach($pos_module_data as $key => $value)
@if(!empty($value['module_css_path']))
@includeIf($value['module_css_path'])
@endif
@endforeach
@endif
@endsection
