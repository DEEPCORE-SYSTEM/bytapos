<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('TaxonomyController@update', [$category->id]) }}" method="POST" id="category_edit_form">
@csrf
@method('PUT')
<div class="modal-header">
<h5 class="modal-title">{{ __('messages.edit') }}</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
@php
$name_label = !empty($module_category_data['taxonomy_label']) ? $module_category_data['taxonomy_label'] : __('category.category_name');
$cat_code_enabled = isset($module_category_data['enable_taxonomy_code']) && !$module_category_data['enable_taxonomy_code'] ? false : true;
$cat_code_label = !empty($module_category_data['taxonomy_code_label']) ? $module_category_data['taxonomy_code_label'] : __('category.code');
$enable_sub_category = isset($module_category_data['enable_sub_taxonomy']) && !$module_category_data['enable_sub_taxonomy'] ? false : true;
$category_code_help_text = !empty($module_category_data['taxonomy_code_help_text']) ? $module_category_data['taxonomy_code_help_text'] : __('lang_v1.category_code_help');
@endphp
<div class="mb-3">
<label for="name" class="form-label">{{ $name_label }}:*</label>
<input type="text" name="name" id="name" class="form-control form-control-sm" required placeholder="{{ $name_label }}" value="{{ $category->name }}">
</div>
@if($cat_code_enabled)
<div class="mb-3">
<label for="short_code" class="form-label">{{ $cat_code_label }}:</label>
<input type="text" name="short_code" id="short_code" class="form-control form-control-sm" placeholder="{{ $cat_code_label }}" value="{{ $category->short_code }}">
<div class="form-text">{{ $category_code_help_text }}</div>
</div>
@endif
<div class="mb-3">
<label for="description" class="form-label">{{ __('lang_v1.description') }}:</label>
<textarea name="description" id="description" class="form-control form-control-sm" placeholder="{{ __('lang_v1.description') }}" rows="3">{{ $category->description }}</textarea>
</div>
@if(!empty($parent_categories) && $enable_sub_category)
<div class="form-check mb-3">
<input type="checkbox" name="add_as_sub_cat" id="add_as_sub_cat" value="1" class="form-check-input toggler" data-toggle_id="parent_cat_div" {{ !$is_parent ? 'checked' : '' }}>
<label class="form-check-label" for="add_as_sub_cat">
{{ __('lang_v1.add_as_sub_txonomy') }}
</label>
</div>
<div class="mb-3 {{ $is_parent ? 'd-none' : '' }}" id="parent_cat_div">
<label for="parent_id" class="form-label">{{ __('lang_v1.select_parent_taxonomy') }}:</label>
<select name="parent_id" id="parent_id" class="form-select form-select-sm">
@foreach($parent_categories as $key => $value)
<option value="{{ $key }}" {{ $selected_parent == $key ? 'selected' : '' }}>{{ $value }}</option>
@endforeach
</select>
</div>
@endif
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">{{ __('messages.update') }}</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.close') }}</button>
</div>
</form>
</div>
</div>
