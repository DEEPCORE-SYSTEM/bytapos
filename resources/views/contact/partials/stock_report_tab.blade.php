<div class="row">
<div class="col-md-4">
<div class="mb-3">
<label for="sr_location_id" class="form-label">@lang('purchase.business_location'):</label>
<select name="sr_location_id" id="sr_location_id" class="form-select form-select-sm select2 w-100" style="width:100%">
@foreach($business_locations as $id => $location)
<option value="{{ $id }}">{{ $location }}</option>
@endforeach
</select>
</div>
</div>
</div>
<div class="row">
<div class="col-md-12">
<div class="table-responsive">
<table class="table table-sm align-middle table-striped table-hover"
id="supplier_stock_report_table" width="100%">
<thead>
<tr>
<th>@lang('sale.product')</th>
<th>@lang('product.sku')</th>
<th>@lang('purchase.purchase_quantity')</th>
<th>@lang('lang_v1.total_sold')</th>
<th>@lang('lang_v1.total_returned')</th>
<th>@lang('report.current_stock')</th>
<th>@lang('lang_v1.total_stock_price')</th>
</tr>
</thead>
</table>
</div>
</div>
</div>
