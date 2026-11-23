@extends('layouts.app')
@section('title', __('lang_v1.product_purchase_report'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">{{ __('lang_v1.product_purchase_report')}}</h1>
</section>
<section class="app-content">
<div class="row">
<div class="col-md-12">
@component('components.filters', ['title' => __('report.filters')])
<form action="{{ action('ReportController@getStockReport') }}" method="get" id="product_purchase_report_form" class="row g-3 w-100">
<div class="col-md-3">
<div class="mb-3">
<label for="search_product" class="form-label">{{ __('lang_v1.search_product') }}:</label>
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-search"></i>
</span>
<input type="hidden" id="variation_id" value="">
<input type="text" name="search_product" id="search_product" class="form-control form-control-sm" placeholder="{{ __('lang_v1.search_product_placeholder') }}" autofocus>
</div>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="supplier_id" class="form-label">{{ __('purchase.supplier') }}:</label>
<select name="supplier_id" id="supplier_id" class="form-select form-select-sm select2 w-100" style="width: 100%;" required>
<option value="">{{ __('messages.please_select') }}</option>
@foreach($suppliers as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="location_id" class="form-label">{{ __('purchase.business_location') }}:</label>
<select name="location_id" id="location_id" class="form-select form-select-sm select2 w-100" style="width: 100%;" required>
<option value="">{{ __('messages.please_select') }}</option>
@foreach($business_locations as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="product_pr_date_filter" class="form-label">{{ __('report.date_range') }}:</label>
<input type="text" name="date_range" id="product_pr_date_filter" class="form-control form-control-sm" placeholder="{{ __('lang_v1.select_a_date_range') }}" readonly>
</div>
</div>
</form>
@endcomponent
</div>
</div>
<div class="row">
<div class="col-md-12">
@component('components.widget', ['class' => 'card-primary card-outline'])
<div class="table-responsive">
<table class="table table-sm align-middle table-striped table-hover w-100"
id="product_purchase_report_table">
<thead>
<tr>
<th>@lang('sale.product')</th>
<th>@lang('product.sku')</th>
<th>@lang('purchase.supplier')</th>
<th>@lang('purchase.ref_no')</th>
<th>@lang('messages.date')</th>
<th>@lang('sale.qty')</th>
<th>@lang('lang_v1.total_unit_adjusted')</th>
<th>@lang('lang_v1.unit_perchase_price')</th>
<th>@lang('sale.subtotal')</th>
</tr>
</thead>
<tfoot>
<tr class="bg-body-secondary fs-6 footer-total text-center">
<td colspan="5"><strong>@lang('sale.total'):</strong></td>
<td id="footer_total_purchase"></td>
<td id="footer_total_adjusted"></td>
<td></td>
<td><span class="display_currency" id="footer_subtotal" data-currency_symbol="true"></span></td>
</tr>
</tfoot>
</table>
</div>
@endcomponent
</div>
</div>
</section>
<div class="modal fade view_register" tabindex="-1" role="dialog"
aria-labelledby="gridSystemModalLabel">
</div>
@endsection
@section('javascript')
<script src="{{ frontend_asset('js/report.js') }}"></script>
@endsection
