@extends('layouts.app')
@section('title', __('lang_v1.add_purchase_return'))
@section('content')
<section class="app-content-header">
<br>
<h1 class="mb-0 fs-3">@lang('lang_v1.add_purchase_return')</h1>
</section>
<section class="app-content d-print-none">
<form action="{{ action('CombinedPurchaseReturnController@save') }}" method="POST" id="purchase_return_form"
enctype="multipart/form-data">
@csrf
<div class="card">
<div class="card-body">
<div class="row">
<div class="col-sm-3">
<div class="mb-3">
<label for="supplier_id" class="form-label">{{ __('purchase.supplier') }}:*</label>
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-user"></i>
</span>
<select name="contact_id" id="supplier_id" class="form-select form-select-sm" required>
<option value="">{{ __('messages.please_select') }}</option>
</select>
</div>
</div>
</div>
<div class="col-sm-3">
<div class="mb-3">
<label for="location_id" class="form-label">{{ __('purchase.business_location') }}:*</label>
<select name="location_id" id="location_id" class="form-select form-select-sm select2 w-100" required>
<option value="">{{ __('messages.please_select') }}</option>
@foreach($business_locations as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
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
readonly required value="{{ @format_datetime('now') }}">
</div>
</div>
</div>
<div class="clearfix"></div>
<div class="col-sm-3">
<div class="mb-3">
<label for="upload_document" class="form-label">{{ __('purchase.attach_document') }}:</label>
<input type="file" class="form-control form-control-sm" name="document" id="upload_document"
accept="{{ implode(',', array_keys(config('constants.document_upload_mimes_types'))) }}">
<p class="form-text">@lang('purchase.max_file_size', ['size' =>
(config('constants.document_size_limit') / 1000000)])
@includeIf('components.document_help_text')</p>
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
<input type="text" name="search_product" id="search_product_for_purchase_return"
class="form-control form-control-sm" placeholder="{{ __('stock_adjustment.search_products') }}"
disabled>
</div>
</div>
</div>
</div>
<div class="row">
<div class="col-sm-12">
<input type="hidden" id="product_row_index" value="0">
<input type="hidden" id="total_amount" name="final_total" value="0">
<div class="table-responsive">
<table class="table align-middle table-striped table-hover table-sm"
id="purchase_return_product_table">
<thead>
<tr>
<th class="text-center">
@lang('sale.product')
</th>
@if(session('business.enable_lot_number'))
<th>
@lang('lang_v1.lot_number')
</th>
@endif
@if(session('business.enable_product_expiry'))
<th>
@lang('product.exp_date')
</th>
@endif
<th class="text-center">
@lang('sale.qty')
</th>
<th class="text-center">
@lang('sale.unit_price')
</th>
<th class="text-center">
@lang('sale.subtotal')
</th>
<th class="text-center"><i class="fa fa-trash" aria-hidden="true"></i></th>
</tr>
</thead>
<tbody>
</tbody>
</table>
</div>
</div>
<div class="clearfix"></div>
<div class="col-md-4">
<div class="mb-3">
<label for="tax_id" class="form-label">{{ __('purchase.purchase_tax') }}:</label>
<select name="tax_id" id="tax_id" class="form-select form-select-sm select2 w-100"
placeholder="'Please Select'">
<option value="" data-tax_amount="0" data-tax_type="fixed" selected>
@lang('lang_v1.none')
</option>
@foreach($taxes as $tax)
<option value="{{ $tax->id }}" data-tax_amount="{{ $tax->amount }}"
data-tax_type="{{ $tax->calculation_type }}">{{ $tax->name }}</option>
@endforeach
</select>
<input type="hidden" name="tax_amount" id="tax_amount" value="0">
</div>
</div>
<div class="col-md-8">
<div class="float-end"><b>@lang('stock_adjustment.total_amount'):</b> <span
id="total_return">0.00</span></div>
</div>
</div>
</div>
</div>
<div class="row">
<div class="col-md-12">
<button type="button" id="submit_purchase_return_form"
class="btn btn-sm btn-primary float-end">@lang('messages.submit')</button>
</div>
</div>
</form>
</section>
@stop
@section('javascript')
<script src="{{ frontend_asset('js/purchase_return.js') }}"></script>
<script type="text/javascript">
__page_leave_confirmation('#purchase_return_form');
</script>
@endsection
