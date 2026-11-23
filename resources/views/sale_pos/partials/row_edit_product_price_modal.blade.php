<div class="modal-dialog" role="document">
<div class="modal-content">
<div class="modal-header">
<h4 class="modal-title fs-5" id="myModalLabel">{{$product->product_name}} - {{$product->sub_sku}}</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>

</div>
<div class="modal-body">
<div class="row">
<div class="mb-3 col-12 @if(!auth()->user()->can('edit_product_price_from_sale_screen')) d-none @endif">
@php
$pos_unit_price = !empty($product->unit_price_before_discount) ? $product->unit_price_before_discount : $product->default_sell_price;
@endphp
<label for="pos_unit_price_{{$row_count}}" class="form-label">@lang('sale.unit_price')</label>
<input type="text" name="products[{{$row_count}}][unit_price]" id="pos_unit_price_{{$row_count}}" class="form-control form-control-sm pos_unit_price input_number mousetrap" value="{{@num_format($pos_unit_price)}}" @if(!empty($pos_settings['enable_msp'])) data-rule-min-value="{{$pos_unit_price}}" data-msg-min-value="{{__('lang_v1.minimum_selling_price_error_msg', ['price' => @num_format($pos_unit_price)])}}" @endif>
</div>
@if(!auth()->user()->can('edit_product_price_from_sale_screen'))
<div class="mb-3 col-12">
<strong>@lang('sale.unit_price'):</strong> {{@num_format($pos_unit_price)}}
</div>
@endif
<div class="mb-3 col-12 col-sm-6 @if(!$edit_discount) d-none @endif">
<label for="row_discount_type_{{$row_count}}" class="form-label">@lang('sale.discount_type')</label>
<select name="products[{{$row_count}}][line_discount_type]" id="row_discount_type_{{$row_count}}" class="form-select form-select-sm row_discount_type">
<option value="fixed" @if($discount_type == 'fixed') selected @endif>@lang('lang_v1.fixed')</option>
<option value="percentage" @if($discount_type == 'percentage') selected @endif>@lang('lang_v1.percentage')</option>
</select>
</div>
<div class="mb-3 col-12 col-sm-6 @if(!$edit_discount) d-none @endif">
<label for="row_discount_amount_{{$row_count}}" class="form-label">@lang('sale.discount_amount')</label>
<input type="text" name="products[{{$row_count}}][line_discount_amount]" id="row_discount_amount_{{$row_count}}" class="form-control form-control-sm input_number row_discount_amount" value="{{@num_format($discount_amount)}}">
</div>
@if(!empty($discount))
<div class="mb-3 col-12">
<p class="form-text">{!! __('lang_v1.applied_discount_text', ['discount_name' => $discount->name, 'starts_at' => $discount->formated_starts_at, 'ends_at' => $discount->formated_ends_at]) !!}</p>
</div>
@endif
<div class="mb-3 col-12 {{$hide_tax}}">
<label for="tax_id_{{$row_count}}" class="form-label">@lang('sale.tax')</label>
<input type="hidden" name="products[{{$row_count}}][item_tax]" class="item_tax" value="{{@num_format($item_tax)}}">
<select name="products[{{$row_count}}][tax_id]" id="tax_id_{{$row_count}}" class="form-select form-select-sm tax_id">
<option value="">Select</option>
@foreach($tax_dropdown['tax_rates'] as $key => $value)
<option value="{{$key}}" @if($tax_id == $key) selected @endif>{{$value}}</option>
@endforeach
</select>
</div>
@if(!empty($warranties))
<div class="mb-3 col-12">
<label for="warranty_id_{{$row_count}}" class="form-label">@lang('lang_v1.warranty')</label>
<select name="products[{{$row_count}}][warranty_id]" id="warranty_id_{{$row_count}}" class="form-select form-select-sm">
<option value="">@lang('messages.please_select')</option>
@foreach($warranties as $key => $value)
<option value="{{$key}}" @if($warranty_id == $key) selected @endif>{{$value}}</option>
@endforeach
</select>
</div>
@endif
<div class="mb-3 col-12">
<label for="sell_line_note_{{$row_count}}" class="form-label">@lang('lang_v1.description')</label>
<textarea class="form-control form-control-sm" name="products[{{$row_count}}][sell_line_note]" id="sell_line_note_{{$row_count}}" rows="3">{{$sell_line_note}}</textarea>
<p class="form-text">@lang('lang_v1.sell_line_description_help')</p>
</div>
</div>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
</div>
</div>
</div>
