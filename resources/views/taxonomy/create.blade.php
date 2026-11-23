<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('TaxonomyController@store') }}" method="post" id="category_add_form">
@csrf
<div class="modal-header">
<h5 class="modal-title">{{ __('messages.add') }}</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<input type="hidden" name="category_type" value="{{ $category_type }}">
@php
$name_label = $module_category_data['taxonomy_label'] ?? __('category.category_name');
$cat_code_enabled = $module_category_data['enable_taxonomy_code'] ?? true;
$cat_code_label = $module_category_data['taxonomy_code_label'] ?? __('category.code');
$enable_sub_category = $module_category_data['enable_sub_taxonomy'] ?? true;
$category_code_help_text = $module_category_data['taxonomy_code_help_text'] ?? __('lang_v1.category_code_help');
@endphp
<div class="mb-3">
<label for="name" class="form-label">{{ $name_label }}:*</label>
<input type="text" name="name" id="name" class="form-control form-control-sm" required
placeholder="{{ $name_label }}" value="{{ old('name') }}">
</div>
@if($cat_code_enabled)
<div class="mb-3">
<label for="short_code" class="form-label">{{ $cat_code_label }}:</label>
<input type="text" name="short_code" id="short_code" class="form-control form-control-sm"
placeholder="{{ $cat_code_label }}" value="{{ old('short_code') }}">
<div class="form-text">{{ $category_code_help_text }}</div>
</div>
@endif
<div class="mb-3">
<label for="description" class="form-label">{{ __('lang_v1.description') }}:</label>
<textarea name="description" id="description" class="form-control form-control-sm" rows="3"
placeholder="{{ __('lang_v1.description') }}">{{ old('description') }}</textarea>
</div>
@if(!request()->boolean('quick_add') && !empty($parent_categories) && $enable_sub_category)
<div class="form-check mb-3">
<input type="checkbox" name="add_as_sub_cat" id="add_as_sub_cat" value="1" class="form-check-input toggler" data-toggle_id="parent_cat_div">
<label class="form-check-label" for="add_as_sub_cat">
{{ __('lang_v1.add_as_sub_txonomy') }}
</label>
</div>
<div class="mb-3 d-none" id="parent_cat_div">
<label for="parent_id" class="form-label">{{ __('category.select_parent_category') }}:</label>
<select name="parent_id" id="parent_id" class="form-select form-select-sm">
<option value="">{{ __('messages.please_select') }}</option>
@foreach($parent_categories as $key => $value)
<option value="{{ $key }}" {{ old('parent_id') == $key ? 'selected' : '' }}>
{{ $value }}
</option>
@endforeach
</select>
</div>
@endif
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">{{ __('messages.save') }}</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.close') }}</button>
</div>
</form>
</div>
</div>
