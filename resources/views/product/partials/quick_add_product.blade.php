<div class="modal-dialog modal-lg" role="document">
<div class="modal-content">
<form action="{{ action('ProductController@saveQuickProduct') }}" method="POST" id="quick_add_product_form">
@csrf
<div class="modal-header">
<h4 class="modal-title fs-5" id="modalTitle">@lang( 'product.add_new_product' )</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="row gx-2 gy-0">
<div class="col-md-4">
<div class="mb-3">
<label for="name" class="form-label">{{ __('product.product_name') }}:*</label>
<input type="text" name="name" id="name" value="{{ old('name', $product_name) }}"
class="form-control form-control-sm" required placeholder="{{ __('product.product_name') }}">
<select name="type" id="type" class="d-none">
<option value="single" selected>Single</option>
<option value="variable">Variable</option>
</select>
</div>
</div>
<div class="col-sm-4">
<div class="mb-3">
<label for="sku" class="form-label">
{{ __('product.sku') }}:
@show_tooltip(__('tooltip.sku'))
</label>
<input type="text" name="sku" id="sku" class="form-control form-control-sm"
placeholder="{{ __('product.sku') }}">
</div>
</div>
<div class="col-sm-4">
<div class="mb-3">
<label for="barcode_type" class="form-label">{{ __('product.barcode_type') }}:*</label>
<select name="barcode_type" id="barcode_type" class="form-select form-select-sm select2 w-100" required>
@foreach($barcode_types as $key => $value)
<option value="{{ $key }}" {{ $key == 'C128' ? 'selected' : '' }}>{{ $value }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-sm-4">
<div class="mb-3">
<label for="unit_id" class="form-label">{{ __('product.unit') }}:*</label>
<select name="unit_id" id="unit_id" class="form-select form-select-sm select2 w-100" required>
@foreach($units as $key => $value)
<option value="{{ $key }}" {{ old('unit_id') == $key ? 'selected' : '' }}>{{ $value }}
</option>
@endforeach
</select>
</div>
</div>
<div class="col-sm-4 @if(!session('business.enable_sub_units')) d-none @endif">
<div class="mb-3">
<label for="sub_unit_ids" class="form-label">
{{ __('lang_v1.related_sub_units') }}:
@show_tooltip(__('lang_v1.sub_units_tooltip'))
</label>
<select name="sub_unit_ids[]" id="sub_unit_ids" class="form-select form-select-sm select2 w-100" multiple>
</select>
</div>
</div>
<div class="col-sm-4">
<div class="mb-3">
<label for="brand_id" class="form-label">{{ __('product.brand') }}:</label>
<select name="brand_id" id="brand_id" class="form-select form-select-sm select2 w-100">
<option value="">{{ __('messages.please_select') }}</option>
@foreach($brands as $key => $value)
<option value="{{ $key }}" {{ old('brand_id') == $key ? 'selected' : '' }}>{{ $value }}
</option>
@endforeach
</select>
</div>
</div>
<div class="col-sm-4">
<div class="mb-3">
<label for="category_id" class="form-label">{{ __('product.category') }}:</label>
<select name="category_id" id="category_id" class="form-select form-select-sm select2 w-100">
<option value="">{{ __('messages.please_select') }}</option>
@foreach($categories as $key => $value)
<option value="{{ $key }}" {{ old('category_id') == $key ? 'selected' : '' }}>
{{ $value }}</option>
@endforeach
</select>
</div>
</div>
<div
class="col-sm-4 @if(!(session('business.enable_category') && session('business.enable_sub_category'))) d-none @endif">
<div class="mb-3">
<label for="sub_category_id" class="form-label">{{ __('product.sub_category') }}:</label>
<select name="sub_category_id" id="sub_category_id" class="form-select form-select-sm select2 w-100">
<option value="">{{ __('messages.please_select') }}</option>
</select>
</div>
</div>
<div class="col-sm-4">
<div class="form-check mt-4">
<input type="checkbox" name="enable_stock" id="enable_stock" class="form-check-input input-icheck"
value="1" checked>
<label class="form-check-label" for="enable_stock">
<strong>{{ __('product.manage_stock') }}</strong>
</label>
@show_tooltip(__('tooltip.enable_stock'))
<p class="form-text"><i>{{ __('product.enable_stock_help') }}</i></p>
</div>
</div>
<div class="col-sm-4" id="alert_quantity_div">
<div class="mb-3">
<label for="alert_quantity" class="form-label">{{ __('product.alert_quantity') }}:</label>
<input type="text" name="alert_quantity" id="alert_quantity"
class="form-control form-control-sm input_number" placeholder="{{ __('product.alert_quantity') }}"
min="0" value="{{ old('alert_quantity') }}">
</div>
</div>
@if(!empty($common_settings['enable_product_warranty']))
<div class="col-sm-4">
<div class="mb-3">
<label for="warranty_id" class="form-label">{{ __('lang_v1.warranty') }}:</label>
<select name="warranty_id" id="warranty_id" class="form-select form-select-sm select2 w-100">
<option value="">{{ __('messages.please_select') }}</option>
@foreach($warranties as $key => $value)
<option value="{{ $key }}" {{ old('warranty_id') == $key ? 'selected' : '' }}>
{{ $value }}</option>
@endforeach
</select>
</div>
</div>
@endif
@if(session('business.enable_product_expiry'))
@if(session('business.expiry_type') == 'add_expiry')
@php
$expiry_period = 12;
$hide = true;
@endphp
@else
@php
$expiry_period = null;
$hide = false;
@endphp
@endif
<div class="col-sm-4 @if($hide) d-none @endif">
<div class="mb-3">
<label for="expiry_period" class="form-label">{{ __('product.expires_in') }}:</label>
<div class="row g-2">
<div class="col-7">
<input type="text" name="expiry_period" id="expiry_period" value="{{ old('expiry_period', $expiry_period) }}"
class="form-control form-control-sm input_number" placeholder="{{ __('product.expiry_period') }}">
</div>
<div class="col-5">
<select name="expiry_period_type" id="expiry_period_type"
class="form-select form-select-sm select2 w-100">
<option value="months"
{{ old('expiry_period_type', 'months') == 'months' ? 'selected' : '' }}>
{{ __('product.months') }}
</option>
<option value="days" {{ old('expiry_period_type') == 'days' ? 'selected' : '' }}>
{{ __('product.days') }}
</option>
<option value="" {{ old('expiry_period_type') == '' ? 'selected' : '' }}>
{{ __('product.not_applicable') }}
</option>
</select>
</div>
</div>
</div>
@endif
@php
$default_location = null;
if(count($business_locations) == 1){
$default_location = array_key_first($business_locations->toArray());
}
@endphp
<div class="col-sm-4">
<div class="mb-3">
<label for="product_locations" class="form-label">{{ __('business.business_locations') }}:</label>
@show_tooltip(__('lang_v1.product_location_help'))
<select name="product_locations[]" id="product_locations" class="form-select form-select-sm select2 w-100" multiple>
@foreach($business_locations as $key => $location)
<option value="{{ $key }}"
{{ in_array($key, is_array($default_location) ? $default_location : (!is_null($default_location) ? (array) $default_location : [])) ? 'selected' : '' }}>
{{ $location }}
</option>
@endforeach
</select>
</div>
</div>
<div class="col-sm-4">
<div class="mb-3">
<label for="weight" class="form-label">{{ __('lang_v1.weight') }}:</label>
<input type="text" name="weight" id="weight" class="form-control form-control-sm"
placeholder="{{ __('lang_v1.weight') }}" value="{{ old('weight') }}">
</div>
</div>
<div class="col-sm-8">
<div class="mb-3">
<label for="product_description" class="form-label">{{ __('lang_v1.product_description') }}:</label>
<textarea name="product_description" id="product_description"
class="form-control form-control-sm">{{ old('product_description') }}</textarea>
</div>
</div>
<div class="col-sm-4">
<div class="mb-3">
<label for="tax" class="form-label">{{ __('product.applicable_tax') }}:</label>
<select name="tax" id="tax" class="form-select form-select-sm select2 w-100">
<option value="">{{ __('messages.please_select') }}</option>
@foreach($taxes as $key => $tax)
<option value="{{ $key }}" {{ old('tax') == $key ? 'selected' : '' }}>
{{ $tax }}
</option>
@endforeach
</select>
</div>
</div>
<div class="col-sm-4">
<div class="mb-3">
<label for="tax_type" class="form-label">{{ __('product.selling_price_tax_type') }}:*</label>
<select name="tax_type" id="tax_type" class="form-select form-select-sm select2 w-100" required>
<option value="inclusive"
{{ old('tax_type', 'exclusive') == 'inclusive' ? 'selected' : '' }}>
{{ __('product.inclusive') }}
</option>
<option value="exclusive"
{{ old('tax_type', 'exclusive') == 'exclusive' ? 'selected' : '' }}>
{{ __('product.exclusive') }}
</option>
</select>
</div>
</div>
<div class="col-sm-4">
<div class="form-check mt-4">
<input type="checkbox" name="enable_sr_no" id="enable_sr_no" value="1" class="form-check-input input-icheck"
{{ old('enable_sr_no') ? 'checked' : '' }}>
<label class="form-check-label" for="enable_sr_no">
<strong>{{ __('lang_v1.enable_imei_or_sr_no') }}</strong>
</label>
@show_tooltip(__('lang_v1.tooltip_sr_no'))
</div>
</div>
@php
$custom_labels = json_decode(session('business.custom_labels'), true);
$product_custom_field1 = !empty($custom_labels['product']['custom_field_1']) ?
$custom_labels['product']['custom_field_1'] : __('lang_v1.product_custom_field1');
$product_custom_field2 = !empty($custom_labels['product']['custom_field_2']) ?
$custom_labels['product']['custom_field_2'] : __('lang_v1.product_custom_field2');
$product_custom_field3 = !empty($custom_labels['product']['custom_field_3']) ?
$custom_labels['product']['custom_field_3'] : __('lang_v1.product_custom_field3');
$product_custom_field4 = !empty($custom_labels['product']['custom_field_4']) ?
$custom_labels['product']['custom_field_4'] : __('lang_v1.product_custom_field4');
@endphp
<div class="col-sm-4">
<div class="form-check mt-4">
<input type="checkbox" name="not_for_selling" id="not_for_selling" value="1" class="form-check-input input-icheck">
<label class="form-check-label" for="not_for_selling">
<strong>{{ __('lang_v1.not_for_selling') }}</strong>
</label>
@show_tooltip(__('lang_v1.tooltip_not_for_selling'))
</div>
</div>
<div class="col-sm-3">
<div class="mb-3">
<label for="product_custom_field1" class="form-label">{{ $product_custom_field1 }}:</label>
<input type="text" name="product_custom_field1" id="product_custom_field1"
class="form-control form-control-sm" placeholder="{{ $product_custom_field1 }}"
value="{{ old('product_custom_field1') }}">
</div>
</div>
<div class="col-sm-3">
<div class="mb-3">
<label for="product_custom_field2" class="form-label">{{ $product_custom_field2 }}:</label>
<input type="text" name="product_custom_field2" id="product_custom_field2"
class="form-control form-control-sm" placeholder="{{ $product_custom_field2 }}"
value="{{ old('product_custom_field2') }}">
</div>
</div>
<div class="col-sm-3">
<div class="mb-3">
<label for="product_custom_field3" class="form-label">{{ $product_custom_field3 }}:</label>
<input type="text" name="product_custom_field3" id="product_custom_field3"
class="form-control form-control-sm" placeholder="{{ $product_custom_field3 }}"
value="{{ old('product_custom_field3') }}">
</div>
</div>
<div class="col-sm-3">
<div class="mb-3">
<label for="product_custom_field4" class="form-label">{{ $product_custom_field4 }}:</label>
<input type="text" name="product_custom_field4" id="product_custom_field4"
class="form-control form-control-sm" placeholder="{{ $product_custom_field4 }}"
value="{{ old('product_custom_field4') }}">
</div>
</div>
@if(!empty($module_form_parts))
@foreach($module_form_parts as $key => $value)
@if(!empty($value['template_path']))
@php
$template_data = $value['template_data'] ?: [];
@endphp
@include($value['template_path'], $template_data)
@endif
@endforeach
@endif
</div>
<div class="row mt-2">
<div class="col-12">
@include('product.partials.single_product_form_part', ['profit_percent' =>
$default_profit_percent, 'quick_add' => true ])
</div>
</div>
@if(!empty($product_for) && $product_for == 'pos')
@include('product.partials.quick_product_opening_stock', ['locations' => $locations])
@endif
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary" id="submit_quick_product">@lang( 'messages.save'
)</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang( 'messages.close' )</button>
</div>
</form>
</div>
</div>
<script type="text/javascript">
$(document).ready(function() {
$("form#quick_add_product_form").validate({
rules: {
sku: {
remote: {
url: "/products/check_product_sku",
type: "post",
data: {
sku: function() {
return $("#sku").val();
},
product_id: function() {
if ($('#product_id').length > 0) {
return $('#product_id').val();
} else {
return '';
}
},
}
}
},
expiry_period: {
required: {
depends: function(element) {
return ($('#expiry_period_type').val().trim() != '');
}
}
}
},
messages: {
sku: {
remote: LANG.sku_already_exists
}
},
submitHandler: function(form) {
var form = $("form#quick_add_product_form");
var url = form.attr('action');
form.find('button[type="submit"]').attr('disabled', true);
$.ajax({
method: "POST",
url: url,
dataType: 'json',
data: $(form).serialize(),
success: function(data) {
if (data.success) {
window.hideBootstrapModal($('.quick_add_product_modal'));
toastr.success(data.msg);
if (typeof get_purchase_entry_row !== 'undefined') {
var selected_location = $('#location_id').val();
var location_check = true;
if (data.locations && selected_location && data.locations
.indexOf(selected_location) == -1) {
location_check = false;
}
if (location_check) {
get_purchase_entry_row(data.product.id, 0);
}
}
$(document).trigger({
type: "quickProductAdded",
'product': data.product,
'variation': data.variation
});
} else {
toastr.error(data.msg);
}
},
error: function(xhr) {
if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
var messages = Object.values(xhr.responseJSON.errors).flat().join(' ');
toastr.error(messages);
} else {
toastr.error('No se pudo guardar el producto. Revisa los datos e intenta nuevamente.');
}
},
complete: function() {
form.find('button[type="submit"]').prop('disabled', false);
}
});
return false;
}
});
});
</script>
