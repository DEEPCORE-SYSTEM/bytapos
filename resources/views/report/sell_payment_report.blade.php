@extends('layouts.app')
@section('title', __('lang_v1.sell_payment_report'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">{{ __('lang_v1.sell_payment_report')}}</h1>
</section>
<section class="app-content d-print-none">
<div class="row">
<div class="col-md-12">
@component('components.filters', ['title' => __('report.filters')])
<form action="#" method="get" id="sell_payment_report_form" class="row g-3 w-100">
<div class="col-md-3">
<div class="mb-3">
<label for="customer_id" class="form-label">{{ __('contact.customer') }}:</label>
<select name="customer_id" id="customer_id" class="form-select form-select-sm select2 w-100" style="width: 100%;" required>
<option value="">{{ __('messages.all') }}</option>
@foreach($customers as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="location_id" class="form-label">{{ __('purchase.business_location') }}:</label>
<select name="location_id" id="location_id" class="form-select form-select-sm select2 w-100" style="width: 100%;" required>
<option value="">{{ __('messages.all') }}</option>
@foreach($business_locations as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="payment_types" class="form-label">{{ __('lang_v1.payment_method') }}:</label>
<select name="payment_types" id="payment_types" class="form-select form-select-sm select2 w-100" style="width: 100%;" required>
<option value="">{{ __('messages.all') }}</option>
@foreach($payment_types as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="customer_group_filter" class="form-label">{{ __('lang_v1.customer_group') }}:</label>
<select name="customer_group_filter" id="customer_group_filter" class="form-select form-select-sm select2 w-100" style="width: 100%;">
<option value="">{{ __('messages.all') }}</option>
@foreach($customer_groups as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="spr_date_filter" class="form-label">{{ __('report.date_range') }}:</label>
<input type="text" name="date_range" id="spr_date_filter" class="form-control form-control-sm" placeholder="{{ __('lang_v1.select_a_date_range') }}" readonly>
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
id="sell_payment_report_table">
<thead>
<tr>
<th>&nbsp;</th>
<th>@lang('purchase.ref_no')</th>
<th>@lang('lang_v1.paid_on')</th>
<th>@lang('sale.amount')</th>
<th>@lang('contact.customer')</th>
<th>@lang('lang_v1.customer_group')</th>
<th>@lang('lang_v1.payment_method')</th>
<th>@lang('sale.sale')</th>
<th>@lang('messages.action')</th>
</tr>
</thead>
<tfoot>
<tr class="bg-body-secondary fs-6 footer-total text-center">
<td colspan="4"><strong>@lang('sale.total'):</strong></td>
<td><span class="display_currency" id="footer_total_amount" data-currency_symbol="true"></span></td>
<td colspan="4"></td>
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
<script src="{{ frontend_asset('js/payment.js') }}"></script>
@endsection
