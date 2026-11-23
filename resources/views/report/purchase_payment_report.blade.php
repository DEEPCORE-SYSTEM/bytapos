@extends('layouts.app')
@section('title', __('lang_v1.purchase_payment_report'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">{{ __('lang_v1.purchase_payment_report')}}</h1>
</section>
<section class="app-content">
<div class="row">
<div class="col-md-12">
@component('components.filters', ['title' => __('report.filters')])
<form action="#" method="get" id="purchase_payment_report_form" class="row g-3 w-100">
<div class="col-md-4">
<div class="mb-3">
<label for="supplier_id" class="form-label">{{ __('purchase.supplier') }}:</label>
<select name="supplier_id" id="supplier_id" class="form-select form-select-sm select2 w-100" style="width: 100%;" required>
<option value="">{{ __('messages.please_select') }}</option>
@foreach($suppliers as $id => $name)
<option value="{{ $id }}">{{ $name }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<label for="location_id" class="form-label">{{ __('purchase.business_location') }}:</label>
<select name="location_id" id="location_id" class="form-select form-select-sm select2 w-100" style="width: 100%;" required>
<option value="">{{ __('messages.please_select') }}</option>
@foreach($business_locations as $id => $name)
<option value="{{ $id }}">{{ $name }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<label for="ppr_date_filter" class="form-label">{{ __('report.date_range') }}:</label>
<input type="text" name="date_range" id="ppr_date_filter" class="form-control form-control-sm" placeholder="{{ __('lang_v1.select_a_date_range') }}" readonly>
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
id="purchase_payment_report_table">
<thead>
<tr>
<th>&nbsp;</th>
<th>@lang('purchase.ref_no')</th>
<th>@lang('lang_v1.paid_on')</th>
<th>@lang('sale.amount')</th>
<th>@lang('purchase.supplier')</th>
<th>@lang('lang_v1.payment_method')</th>
<th>@lang('lang_v1.purchase')</th>
<th>@lang('messages.action')</th>
</tr>
</thead>
<tfoot>
<tr class="bg-body-secondary fs-6 footer-total text-center">
<td colspan="3"><strong>@lang('sale.total'):</strong></td>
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
