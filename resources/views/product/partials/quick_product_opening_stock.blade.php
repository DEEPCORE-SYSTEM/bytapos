<div class="row mt-3" id="quick_product_opening_stock_div">
<div class="col-sm-12">
<h4 class="fs-6 fw-semibold">@lang('lang_v1.add_opening_stock')</h4>
</div>
<div class="col-sm-12">
<div class="table-responsive">
<table class="table table-sm align-middle table-th-green mb-0" id="quick_product_opening_stock_table">
<thead>
<tr>
<th>@lang('sale.location')</th>
<th>@lang( 'lang_v1.quantity' )</th>
<th>@lang( 'purchase.unit_cost_before_tax' )</th>
@if($enable_expiry)
<th>@lang('lang_v1.expiry_date')</th>
@endif
@if($enable_lot)
<th>@lang( 'lang_v1.lot_number' )</th>
@endif
<th>@lang( 'purchase.subtotal_before_tax' )</th>
</tr>
</thead>
<tbody>
@foreach($locations as $key => $value)
<tr>
<td>{{ $value }}</td>
<td>
<input type="text" name="opening_stock[{{ $key }}][quantity]" value="0"
class="form-control form-control-sm input_number purchase_quantity" required>
</td>
<td>
<input type="text" name="opening_stock[{{ $key }}][purchase_price]"
value="{{ old('opening_stock.' . $key . '.purchase_price') }}"
class="form-control form-control-sm input_number unit_price" required>
</td>
@if($enable_expiry)
<td>
<input type="text" name="opening_stock[{{ $key }}][exp_date]"
value="{{ old('opening_stock.' . $key . '.exp_date') }}"
class="form-control form-control-sm os_exp_date" readonly>
</td>
@endif
@if($enable_lot)
<td>
<input type="text" name="opening_stock[{{ $key }}][lot_number]"
value="{{ old('opening_stock.' . $key . '.lot_number') }}" class="form-control form-control-sm">
</td>
@endif
<td>
<span class="row_subtotal_before_tax">0</span>
</td>
</tr>
@endforeach
</tbody>
</table>
</div>
</div>
</div>
