@extends('layouts.app')
@section('title', __('report.trending_products'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">{{ __('report.trending_products')}}</h1>
</section>
<section class="app-content">
<div class="row d-print-none">
<div class="col-md-12">
@component('components.filters', ['title' => __('report.filters')])
<form action="{{ action('ReportController@getTrendingProducts') }}" method="GET" class="row g-3 w-100">
<div class="col-md-3">
<div class="mb-3">
<label for="location_id" class="form-label">{{ __('purchase.business_location') }}:</label>
<select name="location_id" id="location_id" class="form-select form-select-sm select2 w-100" style="width:100%">
<option value="">{{ __('messages.please_select') }}</option>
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
<div class="col-md-3">
<div class="mb-3">
<label for="trending_product_date_range" class="form-label">{{ __('report.date_range') }}:</label>
<input type="text" name="date_range" id="trending_product_date_range" class="form-control form-control-sm" placeholder="{{ __('lang_v1.select_a_date_range') }}" readonly>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="limit" class="form-label">{{ __('lang_v1.no_of_products') }}:</label> @show_tooltip(__('tooltip.no_of_products_for_trending_products'))
<input type="number" name="limit" id="limit" class="form-control form-control-sm" placeholder="{{ __('lang_v1.no_of_products') }}" value="5" min="1">
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="product_type" class="form-label">{{ __('product.product_type') }}:</label>
<select name="product_type" id="product_type" class="form-select form-select-sm select2 w-100" style="width:100%">
<option value="">{{ __('messages.all') }}</option>
<option value="single" {{ request()->input('product_type') == 'single' ? 'selected' : '' }}>{{ __('lang_v1.single') }}</option>
<option value="variable" {{ request()->input('product_type') == 'variable' ? 'selected' : '' }}>{{ __('lang_v1.variable') }}</option>
<option value="combo" {{ request()->input('product_type') == 'combo' ? 'selected' : '' }}>{{ __('lang_v1.combo') }}</option>
</select>
</div>
</div>
<div class="col-sm-12">
<button type="submit" class="btn btn-sm btn-primary float-end">@lang('report.apply_filters')</button>
</div>
</form>
@endcomponent
</div>
</div>
<div class="row">
<div class="col-12">
@component('components.widget', ['class' => 'card-primary card-outline'])
@slot('title')
@lang('report.top_trending_products') @show_tooltip(__('tooltip.top_trending_products'))
@endslot
{!! $chart->container() !!}
@endcomponent
</div>
</div>
<div class="row d-print-none">
<div class="col-sm-12">
<button type="button" class="btn btn-sm btn-primary float-end"
aria-label="Print" onclick="window.print();"
><i class="fa fa-print"></i> @lang( 'messages.print' )</button>
</div>
</div>
</section>
@endsection
@section('javascript')
<script src="{{ frontend_asset('js/report.js') }}"></script>
{!! $chart->script() !!}
@endsection
