@extends('layouts.app')
@section('title', __('lang_v1.add_stock_transfer'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">@lang('lang_v1.add_stock_transfer')</h1>
</section>
<section class="app-content d-print-none">
<form action="{{ action('StockTransferController@store') }}" method="POST" id="stock_transfer_form">
@csrf
<div class="card">
<div class="card-body">
<div class="row">
<div class="col-sm-4">
<div class="mb-3">
<label for="transaction_date" class="form-label">{{ __('messages.date') }}:*</label>
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-calendar"></i>
</span>
<input type="text" name="transaction_date" id="transaction_date" class="form-control form-control-sm" value="{{ @format_datetime('now') }}" readonly required>
</div>
</div>
</div>
<div class="col-sm-4">
<div class="mb-3">
<label for="ref_no" class="form-label">{{ __('purchase.ref_no') }}:</label>
<input type="text" name="ref_no" id="ref_no" class="form-control form-control-sm">
</div>
</div>
<div class="col-sm-4">
<div class="mb-3">
<label for="status" class="form-label">{{ __('sale.status') }}:*</label> @show_tooltip(__('lang_v1.completed_status_help'))
<select name="status" id="status" class="form-select form-select-sm select2 w-100" required>
<option value="">{{ __('messages.please_select') }}</option>
@foreach ($statuses as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
<div class="clearfix"></div>
<div class="col-sm-6">
<div class="mb-3">
<label for="location_id" class="form-label">{{ __('lang_v1.location_from') }}:*</label>
<select name="location_id" id="location_id" class="form-select form-select-sm select2 w-100" required>
<option value="">{{ __('messages.please_select') }}</option>
@foreach ($business_locations as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-sm-6">
<div class="mb-3">
<label for="transfer_location_id" class="form-label">{{ __('lang_v1.location_to') }}:*</label>
<select name="transfer_location_id" id="transfer_location_id" class="form-select form-select-sm select2 w-100" required>
<option value="">{{ __('messages.please_select') }}</option>
@foreach ($business_locations as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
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
<input type="text" name="search_product" id="search_product_for_srock_adjustment" class="form-control form-control-sm" placeholder="{{ __('stock_adjustment.search_product') }}" disabled>
</div>
</div>
</div>
</div>
<div class="row">
<div class="col-sm-10 offset-sm-1">
<input type="hidden" id="product_row_index" value="0">
<input type="hidden" id="total_amount" name="final_total" value="0">
<div class="table-responsive">
<table class="table align-middle table-striped table-hover table-sm" id="stock_adjustment_product_table">
<thead>
<tr>
<th class="col-sm-4 text-center">@lang('sale.product')</th>
<th class="col-sm-2 text-center">@lang('sale.qty')</th>
<th class="col-sm-2 text-center">@lang('sale.unit_price')</th>
<th class="col-sm-2 text-center">@lang('sale.subtotal')</th>
<th class="col-sm-2 text-center"><i class="fa fa-trash" aria-hidden="true"></i></th>
</tr>
</thead>
<tbody>
</tbody>
<tfoot>
<tr class="text-center">
<td colspan="3"></td>
<td>
<div class="float-end"><b>@lang('stock_adjustment.total_amount'):</b> <span id="total_adjustment">0.00</span></div>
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
<label for="shipping_charges" class="form-label">{{ __('lang_v1.shipping_charges') }}:</label>
<input type="text" name="shipping_charges" id="shipping_charges" class="form-control form-control-sm input_number" placeholder="{{ __('lang_v1.shipping_charges') }}" value="0">
</div>
</div>
<div class="col-sm-4">
<div class="mb-3">
<label for="additional_notes" class="form-label">{{ __('purchase.additional_notes') }}</label>
<textarea name="additional_notes" id="additional_notes" class="form-control form-control-sm" rows="3"></textarea>
</div>
</div>
</div>
<div class="row">
<div class="col-sm-12">
<button type="submit" id="save_stock_transfer" class="btn btn-sm btn-primary float-end">@lang('messages.save')</button>
</div>
</div>
</div>
</div>
</form>
</section>
@stop
@section('javascript')
<script src="{{ frontend_asset('js/stock_transfer.js') }}"></script>
<script type="text/javascript">
__page_leave_confirmation('#stock_transfer_form');
</script>
@endsection
