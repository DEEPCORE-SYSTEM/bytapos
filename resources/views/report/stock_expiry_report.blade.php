@extends('layouts.app')
@section('title', __('report.stock_expiry_report'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">{{ __('report.stock_expiry_report')}}</h1>
</section>
<section class="app-content">
<div class="row">
<div class="col-md-12">
@component('components.filters', ['title' => __('report.filters')])
<form action="{{ action('ReportController@getStockExpiryReport') }}" method="GET" id="stock_report_filter_form" class="row g-3 w-100">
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
<label for="category_id" class="form-label">{{ __('product.category') }}:</label>
<select name="category" id="category_id" class="form-select form-select-sm select2 w-100" style="width:100%">
<option value="">{{ __('lang_v1.all') }}</option>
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
<option value="">{{ __('lang_v1.all') }}</option>
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="brand" class="form-label">{{ __('product.brand') }}:</label>
<select name="brand" id="brand" class="form-select form-select-sm select2 w-100" style="width:100%">
<option value="">{{ __('lang_v1.all') }}</option>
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
<option value="">{{ __('lang_v1.all') }}</option>
@foreach($units as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="view_stock_filter" class="form-label">{{ __('report.view_stocks') }}:</label>
<select name="view_stock_filter" id="view_stock_filter" class="form-select form-select-sm select2 w-100" style="width:100%">
<option value="">{{ __('messages.all') }}</option>
@foreach($view_stock_filter as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
@if(Module::has('Manufacturing'))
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
<div class="row">
<div class="col-md-12">
@component('components.widget', ['class' => 'card-primary card-outline'])
<div class="table-responsive">
<table class="table table-sm align-middle table-striped table-hover w-100" id="stock_expiry_report_table">
<thead>
<tr>
<th>@lang('business.product')</th>
<th>SKU</th>
<th>@lang('business.location')</th>
<th>@lang('report.stock_left')</th>
<th>@lang('lang_v1.lot_number')</th>
<th>@lang('product.exp_date')</th>
<th>@lang('product.mfg_date')</th>
</tr>
</thead>
<tfoot>
<tr class="bg-body-secondary fs-6 text-center footer-total">
<td colspan="3"><strong>@lang('sale.total'):</strong></td>
<td id="footer_total_stock_left"></td>
<td colspan="3"></td>
</tr>
</tfoot>
</table>
</div>
@endcomponent
</div>
</div>
</section>
<div class="modal fade exp_update_modal" tabindex="-1" role="dialog">
</div>
@endsection
@section('javascript')
<script src="{{ frontend_asset('js/report.js') }}"></script>
@endsection
