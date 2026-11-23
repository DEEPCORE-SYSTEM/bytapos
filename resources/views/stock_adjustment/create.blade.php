@extends('layouts.app')
@section('title', __('stock_adjustment.add'))
@section('content')
<section class="app-content-header">
<br>
<h1 class="mb-0 fs-3">@lang('stock_adjustment.add')</h1>
</section>
<section class="app-content d-print-none">
<form action="{{ action('StockAdjustmentController@store') }}" method="POST" id="stock_adjustment_form">
@csrf
<div class="card">
<div class="card-body">
<div class="row">
<div class="col-sm-3">
<div class="mb-3">
<label for="location_id" class="form-label">{{ __('purchase.business_location') }}:*</label>
<select name="location_id" id="location_id" class="form-select form-select-sm select2 w-100" required>
<option value="">{{ __('messages.please_select') }}</option>
@foreach ($business_locations as $key => $location)
<option value="{{ $key }}">{{ $location }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-sm-3">
<div class="mb-3">
<label for="ref_no" class="form-label">{{ __('purchase.ref_no') }}:</label>
<input type="text" name="ref_no" id="ref_no" class="form-control form-control-sm">
</div>
</div>
<div class="col-sm-3">
<div class="mb-3">
<label for="transaction_date" class="form-label">{{ __('messages.date') }}:*</label>
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-calendar"></i>
</span>
<input type="text" name="transaction_date" id="transaction_date" class="form-control form-control-sm"
value="{{ @format_datetime('now') }}" readonly required>
</div>
</div>
</div>
<div class="col-sm-3">
<div class="mb-3">
<label for="adjustment_type" class="form-label">{{ __('stock_adjustment.adjustment_type') }}:*</label>
@show_tooltip(__('tooltip.adjustment_type'))
<select name="adjustment_type" id="adjustment_type" class="form-select form-select-sm select2 w-100" required>
<option value="">{{ __('messages.please_select') }}</option>
<option value="normal">{{ __('stock_adjustment.normal') }}</option>
<option value="abnormal">{{ __('stock_adjustment.abnormal') }}</option>
</select>
</div>
</div>
</div>
</div>
</div>
<div class="card">
<div class="card-header">
<h3 class="card-title fs-6 fw-semibold mb-0">{{ __('stock_adjustment.search_products') }}</h3>
</div>
<div class="card-body">
<div class="row">
<div class="col-sm-8 offset-sm-2">
<div class="mb-3">
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-search"></i>
</span>
<input type="text" name="search_product" id="search_product_for_srock_adjustment"
class="form-control form-control-sm" placeholder="{{ __('stock_adjustment.search_product') }}"
disabled>
</div>
</div>
</div>
</div>
<div class="row">
<div class="col-sm-10 offset-sm-1">
<input type="hidden" id="product_row_index" value="0">
<input type="hidden" id="total_amount" name="final_total" value="0">
<div class="table-responsive">
<table class="table align-middle table-striped table-hover table-sm"
id="stock_adjustment_product_table">
<thead>
<tr>
<th class="col-sm-4 text-center">@lang('sale.product')</th>
<th class="col-sm-2 text-center">@lang('sale.qty')</th>
<th class="col-sm-2 text-center">@lang('sale.unit_price')</th>
<th class="col-sm-2 text-center">@lang('sale.subtotal')</th>
<th class="col-sm-2 text-center"><i class="fa fa-trash" aria-hidden="true"></i>
</th>
</tr>
</thead>
<tbody></tbody>
<tfoot>
<tr class="text-center">
<td colspan="3"></td>
<td>
<div class="float-end">
<b>@lang('stock_adjustment.total_amount'):</b> <span id="total_adjustment">0.00</span>
</div>
</td>
</tr>
</tfoot>
</table>
</div>
</div>
</div>
</div>
</div>
<div class="card">
<div class="card-body">
<div class="row">
<div class="col-sm-4">
<div class="mb-3">
<label
for="total_amount_recovered">{{ __('stock_adjustment.total_amount_recovered') }}:</label>
@show_tooltip(__('tooltip.total_amount_recovered'))
<input type="text" name="total_amount_recovered" id="total_amount_recovered"
class="form-control form-control-sm input_number" value="0"
placeholder="{{ __('stock_adjustment.total_amount_recovered') }}">
</div>
</div>
<div class="col-sm-4">
<div class="mb-3">
<label
for="additional_notes">{{ __('stock_adjustment.reason_for_stock_adjustment') }}:</label>
<textarea name="additional_notes" id="additional_notes" class="form-control form-control-sm" rows="3"
placeholder="{{ __('stock_adjustment.reason_for_stock_adjustment') }}"></textarea>
</div>
</div>
</div>
<div class="row">
<div class="col-sm-12">
<button type="submit" class="btn btn-sm btn-primary float-end">@lang('messages.save')</button>
</div>
</div>
</div>
</div>
</form>
</section>
@stop
@section('javascript')
<script src="{{ frontend_asset('js/stock_adjustment.js') }}"></script>
<script type="text/javascript">
__page_leave_confirmation('#stock_adjustment_form');
</script>
@endsection
