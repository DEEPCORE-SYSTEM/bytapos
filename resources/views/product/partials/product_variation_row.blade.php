@if(!session('business.enable_price_tax'))
@php
$default = 0;
$class='d-none';
@endphp
@else
@php
$default = null;
$class='';
@endphp
@endif
<tr class="variation_row">
<td>
<select name="product_variation[{{ $row_index }}][variation_template_id]" class="form-select form-select-sm variation_template" required>
@foreach($variation_templates as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
<input type="hidden" class="row_index" value="{{$row_index}}">
</td>
<td>
<table class="table align-middle table-sm blue-header variation_value_table">
<thead>
<tr>
<th>@lang('product.sku') @show_tooltip(__('tooltip.sub_sku'))</th>
<th>@lang('product.value')</th>
<th class="{{$class}}">@lang('product.default_purchase_price')
<br />
<span class="float-start"><small><i>@lang('product.exc_of_tax')</i></small></span>
<span class="float-end"><small><i>@lang('product.inc_of_tax')</i></small></span>
</th>
<th class="{{$class}}">@lang('product.profit_percent')</th>
<th class="{{$class}}">@lang('product.default_selling_price')
<br />
<small><i><span class="dsp_label"></span></i></small>
</th>
<th>@lang('lang_v1.variation_images')</th>
<th><button type="button" class="btn btn-success btn-sm add_variation_value_row">+</button></th>
</tr>
</thead>
<tbody>
<tr>
<td>
<input type="text" name="product_variation[{{ $row_index }}][variations][0][sub_sku]"
class="form-control form-control-sm">
</td>
<td>
<input type="text" name="product_variation[{{ $row_index }}][variations][0][value]"
class="form-control form-control-sm variation_value_name" required>
</td>
<td class="{{ $class }}">
<div class="w-50 float-start">
<input type="text"
name="product_variation[{{ $row_index }}][variations][0][default_purchase_price]"
value="{{ $default }}" class="form-control form-control-sm variable_dpp input_number"
placeholder="{{ __('product.exc_of_tax') }}" required>
</div>
<div class="w-50 float-start">
<div class="input-group input-group-sm">
<input type="text"
name="product_variation[{{ $row_index }}][variations][0][dpp_inc_tax]"
value="{{ $default }}"
class="form-control form-control-sm variable_dpp_inc_tax input_number"
placeholder="{{ __('product.inc_of_tax') }}" required>
<button type="button"
class="btn btn-outline-secondary bg-white apply-all btn-sm p-1"
data-bs-toggle="tooltip" title="{{ __('lang_v1.apply_all') }}"
data-target-class=".variable_dpp_inc_tax"><i
class="fas fa-check-double"></i></button>
</div>
</div>
</td>
<td class="{{ $class }}">
<div class="input-group input-group-sm">
<input type="text" name="product_variation[{{ $row_index }}][variations][0][profit_percent]"
value="{{ $profit_percent }}"
class="form-control form-control-sm variable_profit_percent input_number" required>
<button type="button" class="btn btn-outline-secondary bg-white apply-all btn-sm p-1"
data-bs-toggle="tooltip" title="{{ __('lang_v1.apply_all') }}"
data-target-class=".variable_profit_percent"><i
class="fas fa-check-double"></i></button>
</div>
</td>
<td class="{{ $class }}">
<input type="text" name="product_variation[{{ $row_index }}][variations][0][default_sell_price]"
value="{{ $default }}" class="form-control form-control-sm variable_dsp input_number"
placeholder="{{ __('product.exc_of_tax') }}" required>
<input type="text" name="product_variation[{{ $row_index }}][variations][0][sell_price_inc_tax]"
value="{{ $default }}" class="form-control form-control-sm variable_dsp_inc_tax input_number"
placeholder="{{ __('product.inc_of_tax') }}" required>
</td>
<td>
<input type="file" name="variation_images_{{ $row_index }}_0[]"
class="form-control form-control-sm variation_images" accept="image/*" multiple>
</td>
<td>
<button type="button" class="btn btn-sm btn-outline-danger remove_variation_value_row" aria-label="@lang('messages.delete')">
<i class="fa fa-times"></i>
</button>
</td>
</tr>
</tbody>
</table>
</td>
</tr>
