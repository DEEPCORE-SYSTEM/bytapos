@php
$variation_name = !empty($variation_name) ? $variation_name : null;
$variation_value_id = !empty($variation_value_id) ? $variation_value_id : null;
$name = (empty($row_type) || $row_type == 'add') ? 'product_variation' : 'product_variation_edit';
$readonly = !empty($variation_value_id) ? 'readonly' : '';
@endphp
@if(!session('business.enable_price_tax'))
@php
$default = 0;
$class = 'd-none';
@endphp
@else
@php
$default = null;
$class = '';
@endphp
@endif
<tr>
<td>
<input type="text" name="{{ $name }}[{{ $variation_index }}][variations][{{ $value_index }}][sub_sku]"
class="form-control form-control-sm input_sub_sku" />
<input type="hidden"
name="{{ $name }}[{{ $variation_index }}][variations][{{ $value_index }}][variation_value_id]"
value="{{ $variation_value_id }}" />
</td>
<td>
<input type="text" name="{{ $name }}[{{ $variation_index }}][variations][{{ $value_index }}][value]"
value="{{ $variation_name }}" class="form-control form-control-sm variation_value_name" required {{ $readonly }} />
</td>
<td class="{{ $class }}">
<div class="w-50 float-start">
<input type="text"
name="{{ $name }}[{{ $variation_index }}][variations][{{ $value_index }}][default_purchase_price]"
value="{{ $default }}" class="form-control form-control-sm variable_dpp input_number"
placeholder="{{ __('product.exc_of_tax') }}" required />
</div>
<div class="w-50 float-start">
<div class="input-group input-group-sm">
<input type="text"
name="{{ $name }}[{{ $variation_index }}][variations][{{ $value_index }}][dpp_inc_tax]"
value="{{ $default }}" class="form-control form-control-sm variable_dpp_inc_tax input_number"
placeholder="{{ __('product.inc_of_tax') }}" required />
@if($value_index == 0)
<button type="button" class="btn btn-outline-secondary bg-white apply-all btn-sm p-1"
data-bs-toggle="tooltip" title="{{ __('lang_v1.apply_all') }}"
data-target-class=".variable_dpp_inc_tax"><i class="fas fa-check-double"></i></button>
@endif
</div>
</div>
</td>
<td class="{{ $class }}">
<div class="input-group input-group-sm">
<input type="text"
name="{{ $name }}[{{ $variation_index }}][variations][{{ $value_index }}][profit_percent]"
value="{{ $profit_percent }}" class="form-control form-control-sm variable_profit_percent input_number"
required />
@if($value_index == 0)
<button type="button" class="btn btn-outline-secondary bg-white apply-all btn-sm p-1"
data-bs-toggle="tooltip" title="{{ __('lang_v1.apply_all') }}"
data-target-class=".variable_profit_percent"><i class="fas fa-check-double"></i></button>
@endif
</div>
</td>
<td class="{{ $class }}">
<input type="text"
name="{{ $name }}[{{ $variation_index }}][variations][{{ $value_index }}][default_sell_price]"
value="{{ $default }}" class="form-control form-control-sm variable_dsp input_number"
placeholder="{{ __('product.exc_of_tax') }}" required />
<input type="text"
name="{{ $name }}[{{ $variation_index }}][variations][{{ $value_index }}][sell_price_inc_tax]"
value="{{ $default }}" class="form-control form-control-sm variable_dsp_inc_tax input_number"
placeholder="{{ __('product.inc_of_tax') }}" required />
</td>
<td>
    <input type="file" name="variation_images_{{ $variation_index }}_{{ $value_index }}[]"
        class="form-control form-control-sm variation_images" accept="image/*" multiple>
</td>
<td>
    <button type="button" class="btn btn-sm btn-outline-danger remove_variation_value_row" aria-label="@lang('messages.delete')">
        <i class="fa fa-times"></i>
    </button>
</td>
</tr>
