@extends('layouts.app')
@section('title', __('report.sales_representative'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">{{ __('report.sales_representative')}}</h1>
</section>
<section class="app-content">
<div class="row">
<div class="col-md-12">
@component('components.filters', ['title' => __('report.filters')])
<form action="{{ action('ReportController@getStockReport') }}" method="get" id="sales_representative_filter_form" class="row g-3 w-100">
<div class="col-md-4">
<div class="mb-3">
<label for="sr_id" class="form-label">{{ __('report.user') }}:</label>
<select name="sr_id" id="sr_id" class="form-select form-select-sm select2 w-100" style="width:100%" placeholder="{{ __('report.all_users') }}">
<option value="">{{ __('report.all_users') }}</option>
@foreach($users as $key => $user)
<option value="{{ $key }}">{{ $user }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<label for="sr_business_id" class="form-label">{{ __('business.business_location') }}:</label>
<select name="sr_business_id" id="sr_business_id" class="form-select form-select-sm select2 w-100" style="width:100%">
@foreach($business_locations as $key => $location)
<option value="{{ $key }}">{{ $location }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="sr_date_filter" class="form-label">{{ __('report.date_range') }}:</label>
<input type="text" name="date_range" id="sr_date_filter" class="form-control form-control-sm" placeholder="{{ __('lang_v1.select_a_date_range') }}" readonly>
</div>
</div>
</form>
@endcomponent
</div>
</div>
<div class="row">
<div class="col-sm-12">
@component('components.widget', ['title' => __('report.summary')])
<h3 class="text-muted fs-5 fw-semibold">
{{ __('report.total_sell') }} - {{ __('lang_v1.total_sales_return') }}:
<span id="sr_total_sales">
<i class="fas fa-sync fa-spin fa-fw"></i>
</span>
-
<span id="sr_total_sales_return">
<i class="fas fa-sync fa-spin fa-fw"></i>
</span>
=
<span id="sr_total_sales_final">
<i class="fas fa-sync fa-spin fa-fw"></i>
</span>
</h3>
<div class="d-none" id="total_payment_with_commsn_div">
<h3 class="text-muted fs-5 fw-semibold">
{{ __('lang_v1.total_payment_with_commsn') }}:
<span id="total_payment_with_commsn">
<i class="fas fa-sync fa-spin fa-fw"></i>
</span>
</h3>
</div>
<div class="d-none" id="total_commission_div">
<h3 class="text-muted fs-5 fw-semibold">
{{ __('lang_v1.total_sale_commission') }}:
<span id="sr_total_commission">
<i class="fas fa-sync fa-spin fa-fw"></i>
</span>
</h3>
</div>
<h3 class="text-muted fs-5 fw-semibold">
{{ __('report.total_expense') }}:
<span id="sr_total_expenses">
<i class="fas fa-sync fa-spin fa-fw"></i>
</span>
</h3>
@endcomponent
</div>
</div>
<div class="row">
<div class="col-md-12">
<div class="border rounded bg-body mb-3 overflow-hidden">
<ul class="nav nav-tabs px-3 pt-2 bg-body-tertiary flex-nowrap overflow-x-auto text-nowrap">
<li class="nav-item">
<a href="#sr_sales_tab" data-bs-toggle="tab" aria-expanded="true" class="nav-link active"><i class="fa fa-cog" aria-hidden="true"></i> @lang('lang_v1.sales_added')</a>
</li>
<li class="nav-item">
<a href="#sr_commission_tab" data-bs-toggle="tab" aria-expanded="true" class="nav-link"><i class="fa fa-cog" aria-hidden="true"></i> @lang('lang_v1.sales_with_commission')</a>
</li>
<li class="nav-item">
<a href="#sr_expenses_tab" data-bs-toggle="tab" aria-expanded="true" class="nav-link"><i class="fa fa-cog" aria-hidden="true"></i> @lang('expense.expenses')</a>
</li>
@if(!empty($pos_settings['cmmsn_calculation_type']) && $pos_settings['cmmsn_calculation_type'] == 'payment_received')
<li class="nav-item">
<a href="#sr_payments_with_cmmsn_tab" data-bs-toggle="tab" aria-expanded="true" class="nav-link"><i class="fa fa-cog" aria-hidden="true"></i> @lang('lang_v1.payments_with_cmmsn')</a>
</li>
@endif
</ul>
<div class="tab-content p-3">
<div class="tab-pane active" id="sr_sales_tab">
@include('report.partials.sales_representative_sales')
</div>
<div class="tab-pane" id="sr_commission_tab">
@include('report.partials.sales_representative_commission')
</div>
<div class="tab-pane" id="sr_expenses_tab">
@include('report.partials.sales_representative_expenses')
</div>
@if(!empty($pos_settings['cmmsn_calculation_type']) && $pos_settings['cmmsn_calculation_type'] == 'payment_received')
<div class="tab-pane" id="sr_payments_with_cmmsn_tab">
@include('report.partials.sales_representative_payments_with_cmmsn')
</div>
@endif
</div>
</div>
</div>
</div>
</section>
<div class="modal fade view_register" tabindex="-1" role="dialog"
aria-labelledby="gridSystemModalLabel">
</div>
<div class="modal fade payment_modal" tabindex="-1" role="dialog"
aria-labelledby="gridSystemModalLabel">
</div>
<div class="modal fade edit_payment_modal" tabindex="-1" role="dialog"
aria-labelledby="gridSystemModalLabel">
</div>
@endsection
@section('javascript')
<script src="{{ frontend_asset('js/report.js') }}"></script>
<script src="{{ frontend_asset('js/payment.js') }}"></script>
@endsection
