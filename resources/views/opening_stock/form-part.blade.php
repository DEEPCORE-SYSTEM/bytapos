<style>
@media (max-width: 767.98px) {
    .add_opening_stock_table td:nth-child(2) { min-width: 8rem; }
    .add_opening_stock_table .purchase_quantity { min-width: 4.5rem; }
}
</style>
<div class="row g-3">
<div class="col-sm-12">
@forelse($locations as $key => $value)
<div class="card">
<div class="card-header">
<h3 class="card-title fs-6 fw-semibold mb-0">@lang('sale.location'): {{$value}}</h3>
</div>
<div class="card-body">
<div class="row">
<div class="col-sm-12">
<div class="table-responsive">
<table
class="table table-sm table-th-green text-center align-middle table-striped add_opening_stock_table mb-0">
<thead>
<tr>
<th>@lang( 'product.product_name' )</th>
<th>@lang( 'lang_v1.quantity_left' )</th>
<th>@lang( 'purchase.unit_cost_before_tax' )</th>
@if($enable_expiry == 1 && $product->enable_stock == 1)
<th>@lang('product.exp_date')</th>
@endif
@if($enable_lot == 1)
<th>@lang( 'lang_v1.lot_number' )</th>
@endif
<th>@lang( 'purchase.subtotal_before_tax' )</th>
<th>&nbsp;</th>
</tr>
</thead>
<tbody>
@php
$subtotal = 0;
@endphp
@foreach($product->variations as $variation)
@if(empty($purchases[$key][$variation->id]))
@php
$purchases[$key][$variation->id][] = ['quantity' => 0,
'purchase_price' => $variation->default_purchase_price,
'purchase_line_id' => null,
'lot_number' => null
]
@endphp
@endif
@foreach($purchases[$key][$variation->id] as $sub_key => $var)
@php
$purchase_line_id = $var['purchase_line_id'];
$qty = $var['quantity'];
$purcahse_price = $var['purchase_price'];
$row_total = $qty * $purcahse_price;
$subtotal += $row_total;
$lot_number = $var['lot_number'];
@endphp
<tr>
<td>
{{ $product->name }}
@if($product->type == 'variable')
(<b>{{ $variation->product_variation->name }}</b> : {{ $variation->name }})
@endif
@if(!empty($purchase_line_id))
<input type="hidden"
name="stocks[{{ $key }}][{{ $variation->id }}][{{ $sub_key }}][purchase_line_id]"
value="{{ $purchase_line_id }}">
@endif
</td>
<td>
<div class="input-group input-group-sm">
<input type="text"
name="stocks[{{ $key }}][{{ $variation->id }}][{{ $sub_key }}][quantity]"
value="{{ @format_quantity($qty) }}"
class="form-control form-control-sm input_number purchase_quantity input_quantity"
required>
<span class="input-group-text">
{{ $product->unit->short_name }}
</span>
</div>
</td>
<td>
<input type="text"
name="stocks[{{ $key }}][{{ $variation->id }}][{{ $sub_key }}][purchase_price]"
value="{{ @num_format($purcahse_price) }}"
class="form-control form-control-sm input_number unit_price" required>
</td>
@if($enable_expiry == 1 && $product->enable_stock == 1)
<td>
<input type="text"
name="stocks[{{ $key }}][{{ $variation->id }}][{{ $sub_key }}][exp_date]"
value="{{ !empty($var['exp_date']) ? @format_date($var['exp_date']) : '' }}"
class="form-control form-control-sm os_exp_date" readonly>
</td>
@endif
@if($enable_lot == 1)
<td>
<input type="text"
name="stocks[{{ $key }}][{{ $variation->id }}][{{ $sub_key }}][lot_number]"
value="{{ $lot_number }}" class="form-control form-control-sm">
</td>
@endif
<td>
<span class="row_subtotal_before_tax">{{@num_format($row_total)}}</span>
</td>
<td>
@if($loop->index == 0)
<button type="button" class="btn btn-primary btn-sm add_stock_row"
data-sub-key="{{ count($purchases[$key][$variation->id])}}" data-row-html='<tr>
<td>
{{ $product->name }} @if( $product->type == "variable" ) (<b>{{ $variation->product_variation->name }}</b> : {{ $variation->name }}) @endif
</td>
<td>
<div class="input-group input-group-sm">
<input class="form-control form-control-sm input_number purchase_quantity input_quantity" required="" name="stocks[{{$key}}][{{$variation->id}}][__subkey__][quantity]" type="text" value="0">
<span class="input-group-text">
{{ $product->unit->short_name }}
</span>
</div>
</td>
<td>
<input class="form-control form-control-sm input_number unit_price" required="" name="stocks[{{$key}}][{{$variation->id}}][__subkey__][purchase_price]" type="text" value="{{@num_format($purcahse_price)}}">
</td>
@if($enable_expiry == 1 && $product->enable_stock == 1)
<td>
<input class="form-control form-control-sm os_exp_date" name="stocks[{{$key}}][{{$variation->id}}][__subkey__][exp_date]" type="text" readonly>
</td>
@endif
@if($enable_lot == 1)
<td>
<input class="form-control form-control-sm" name="stocks[{{$key}}][{{$variation->id}}][__subkey__][lot_number]" type="text">
</td>
@endif
<td>
<span class="row_subtotal_before_tax">
0.00
</span>
</td>
<td>&nbsp;</td></tr>'><i class="fa fa-plus"></i></button>
@else
&nbsp;
@endif
</td>
</tr>
@endforeach
@endforeach
</tbody>
<tfoot>
<tr>
<td colspan="{{ 3 + (($enable_expiry == 1 && $product->enable_stock == 1) ? 1 : 0) + ($enable_lot == 1 ? 1 : 0) }}">
</td>
<td><strong>@lang( 'lang_v1.total_amount_exc_tax' ): </strong> <span
id="total_subtotal">{{@num_format($subtotal)}}</span>
<input type="hidden" id="total_subtotal_hidden" value=0>
</td>
</tr>
</tfoot>
</table>
</div>
</div>
</div>
</div>
</div>
@empty
<h3 class="fs-5 fw-semibold">@lang( 'lang_v1.product_not_assigned_to_any_location' )</h3>
@endforelse
</div>
</div>
