@extends('layouts.app')
@section('title', __('report.stock_report'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">{{ __('report.stock_report')}}</h1>
</section>
<section class="app-content">
<div class="row">
<div class="col-md-12">
@component('components.filters', ['title' => __('report.filters')])
<form action="{{ action('ReportController@getStockReport') }}" method="GET" id="stock_report_filter_form" class="row g-3 w-100">
<div class="col-md-3">
<div class="mb-3">
<label for="location_id" class="form-label">{{ __('purchase.business_location') }}:</label>
<select name="location_id" id="location_id" class="form-select form-select-sm select2 w-100" style="width:100%">
@foreach($business_locations as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="category_id" class="form-label">{{ __('category.category') }}:</label>
<select name="category" id="category_id" class="form-select form-select-sm select2 w-100" style="width:100%">
<option value="">{{ __('messages.all') }}</option>
@foreach($categories as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="sub_category_id" class="form-label">{{ __('product.sub_category') }}:</label>
<select name="sub_category" id="sub_category_id" class="form-select form-select-sm select2 w-100" style="width:100%">
<option value="">{{ __('messages.all') }}</option>
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="brand" class="form-label">{{ __('product.brand') }}:</label>
<select name="brand" id="brand" class="form-select form-select-sm select2 w-100" style="width:100%">
<option value="">{{ __('messages.all') }}</option>
@foreach($brands as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="unit" class="form-label">{{ __('product.unit') }}:</label>
<select name="unit" id="unit" class="form-select form-select-sm select2 w-100" style="width:100%">
<option value="">{{ __('messages.all') }}</option>
@foreach($units as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
@if($show_manufacturing_data)
<div class="col-md-3">
<div class="mb-3">
<br>
<div class="form-check">
<input type="checkbox" name="only_mfg" id="only_mfg_products" class="form-check-input input-icheck">
<label class="form-check-label" for="only_mfg_products">{{ __('manufacturing::lang.only_mfg_products') }}</label>
</div>
</div>
</div>
@endif
</form>
@endcomponent
</div>
</div>
@can('view_product_stock_value')
<div class="row">
<div class="col-md-12">
@component('components.widget', ['class' => ''])
<table class="table table-sm align-middle border-0">
<tr>
<td>@lang('report.closing_stock') (@lang('lang_v1.by_purchase_price'))</td>
<td>@lang('report.closing_stock') (@lang('lang_v1.by_sale_price'))</td>
<td>@lang('lang_v1.potential_profit')</td>
<td>@lang('lang_v1.profit_margin')</td>
</tr>
<tr>
<td><h3 id="closing_stock_by_pp" class="mb-0 mt-0 fs-5 fw-semibold"></h3></td>
<td><h3 id="closing_stock_by_sp" class="mb-0 mt-0 fs-5 fw-semibold"></h3></td>
<td><h3 id="potential_profit" class="mb-0 mt-0 fs-5 fw-semibold"></h3></td>
<td><h3 id="profit_margin" class="mb-0 mt-0 fs-5 fw-semibold"></h3></td>
</tr>
</table>
@endcomponent
</div>
</div>
@endcan
<div class="row">
<div class="col-md-12">
@component('components.widget', ['class' => ''])
@include('report.partials.stock_report_table')
@endcomponent
</div>
</div>
</section>
@endsection
@section('javascript')
<script src="{{ frontend_asset('js/report.js') }}"></script>
@endsection
