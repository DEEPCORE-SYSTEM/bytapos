<tr class="product_row">
<td>
{{$product->product_name}}
<br/>
{{$product->sub_sku}}
@if( session()->get('business.enable_lot_number') == 1 || session()->get('business.enable_product_expiry') == 1)
@php
$lot_enabled = session()->get('business.enable_lot_number');
$exp_enabled = session()->get('business.enable_product_expiry');
$lot_selector_label = $lot_enabled == 1 && $exp_enabled == 1
    ? __('lang_v1.lot_n_expiry')
    : ($lot_enabled == 1 ? __('lang_v1.lot_number') : __('product.exp_date'));
$lot_no_line_id = '';
if(!empty($product->lot_no_line_id)){
$lot_no_line_id = $product->lot_no_line_id;
}
@endphp
@if(!empty($product->lot_numbers))
<select class="form-select form-select-sm lot_number" name="products[{{$row_index}}][lot_no_line_id]">
<option value="">{{$lot_selector_label}}</option>
@foreach($product->lot_numbers as $lot_number)
@php
$selected = "";
if($lot_number->purchase_line_id == $lot_no_line_id){
$selected = "selected";
$max_qty_rule = $lot_number->qty_available;
$max_qty_msg = __('lang_v1.quantity_error_msg_in_lot', ['qty'=> $lot_number->qty_formated, 'unit' => $product->unit  ]);
}
$expiry_text = '';
$has_lot = $lot_enabled == 1 && !empty($lot_number->lot_number);
$has_expiry = $exp_enabled == 1 && !empty($lot_number->exp_date);
if($exp_enabled == 1 && !empty($lot_number->exp_date)){
if( \Carbon::now()->gt(\Carbon::createFromFormat('Y-m-d', $lot_number->exp_date)) ){
$expiry_text = '(' . __('report.expired') . ')';
}
}
@endphp
<option value="{{$lot_number->purchase_line_id}}" data-qty_available="{{$lot_number->qty_available}}" data-msg-max="@lang('lang_v1.quantity_error_msg_in_lot', ['qty'=> $lot_number->qty_formated, 'unit' => $product->unit  ])" {{$selected}}>@if($has_lot){{$lot_number->lot_number}} @endif @if($has_lot && $has_expiry) - @endif @if($has_expiry) @lang('product.exp_date'): {{@format_date($lot_number->exp_date)}} @endif {{$expiry_text}}</option>
@endforeach
</select>
@endif
@endif
</td>
<td>
@if(!empty($product->transaction_sell_lines_id))
<input type="hidden" name="products[{{$row_index}}][transaction_sell_lines_id]" class="form-control form-control-sm" value="{{$product->transaction_sell_lines_id}}">
@endif
<input type="hidden" name="products[{{$row_index}}][product_id]" class="form-control form-control-sm product_id" value="{{$product->product_id}}">
<input type="hidden" value="{{$product->variation_id}}"
name="products[{{$row_index}}][variation_id]">
<input type="hidden" value="{{$product->enable_stock}}"
name="products[{{$row_index}}][enable_stock]">
@if(empty($product->quantity_ordered))
@php
$product->quantity_ordered = 1;
@endphp
@endif
<input type="text" class="form-control form-control-sm product_quantity input_number input_quantity" value="{{@format_quantity($product->quantity_ordered)}}" name="products[{{$row_index}}][quantity]"
@if($product->unit_allow_decimal == 1) data-decimal=1 @else data-rule-abs_digit="true" data-msg-abs_digit="@lang('lang_v1.decimal_value_not_allowed')" data-decimal=0 @endif
data-rule-required="true" data-msg-required="@lang('validation.custom-messages.this_field_is_required')" @if($product->enable_stock) data-rule-max-value="{{$product->qty_available}}" data-msg-max-value="@lang('validation.custom-messages.quantity_not_available', ['qty'=> $product->formatted_qty_available, 'unit' => $product->unit  ])"
data-qty_available="{{$product->qty_available}}"
data-msg_max_default="@lang('validation.custom-messages.quantity_not_available', ['qty'=> $product->formatted_qty_available, 'unit' => $product->unit  ])"
@endif >
{{$product->unit}}
</td>
<td>
<input type="text" name="products[{{$row_index}}][unit_price]" class="form-control form-control-sm product_unit_price input_number" value="{{@num_format($product->last_purchased_price)}}">
</td>
<td>
<input type="text" readonly name="products[{{$row_index}}][price]" class="form-control form-control-sm product_line_total" value="{{@num_format($product->quantity_ordered*$product->last_purchased_price)}}">
</td>
<td class="text-center">
<i class="fa fa-trash remove_product_row cursor-pointer" aria-hidden="true"></i>
</td>
</tr>
