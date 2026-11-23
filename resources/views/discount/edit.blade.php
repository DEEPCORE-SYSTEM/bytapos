<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('DiscountController@update', [$discount->id]) }}" method="POST" id="discount_form">
@csrf
@method('PUT')
<div class="modal-header">
<h5 class="modal-title">{{ __('sale.edit_discount') }}</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="row g-3">
<div class="col-12">
<label for="name" class="form-label">{{ __('unit.name') }}:*</label>
<input type="text" name="name" id="name" class="form-control form-control-sm" required value="{{ old('name', $discount->name) }}" placeholder="{{ __('unit.name') }}">
</div>
<div class="col-12">
<label for="variation_ids" class="form-label">{{ __('report.products') }}:</label>
<select name="variation_ids[]" id="variation_ids" class="form-select form-select-sm" multiple>
@foreach($variations as $id => $name)
<option value="{{ $id }}" selected>{{ $name }}</option>
@endforeach
</select>
</div>
<div class="col-md-6 {{ !empty($variations) ? 'd-none' : '' }}" id="brand_input">
<label for="brand_id" class="form-label">{{ __('product.brand') }}:</label>
<select name="brand_id" id="brand_id" class="form-select form-select-sm select2 w-100">
<option value="">{{ __('messages.please_select') }}</option>
@foreach($brands as $id => $brand)
<option value="{{ $id }}" {{ $discount->brand_id == $id ? 'selected' : '' }}>{{ $brand }}</option>
@endforeach
</select>
</div>
<div class="col-md-6 {{ !empty($variations) ? 'd-none' : '' }}" id="category_input">
<label for="category_id" class="form-label">{{ __('product.category') }}:</label>
<select name="category_id" id="category_id" class="form-select form-select-sm select2 w-100">
<option value="">{{ __('messages.please_select') }}</option>
@foreach($categories as $id => $category)
<option value="{{ $id }}" {{ $discount->category_id == $id ? 'selected' : '' }}>{{ $category }}</option>
@endforeach
</select>
</div>
<div class="col-md-6">
<label for="location_id" class="form-label">{{ __('sale.location') }}:*</label>
<select name="location_id" id="location_id" class="form-select form-select-sm select2 w-100" required>
<option value="">{{ __('messages.please_select') }}</option>
@foreach($locations as $id => $location)
<option value="{{ $id }}" {{ $discount->location_id == $id ? 'selected' : '' }}>{{ $location }}</option>
@endforeach
</select>
</div>
<div class="col-md-6">
<label for="priority" class="form-label">{{ __('lang_v1.priority') }}:</label>
<input type="number" name="priority" id="priority" class="form-control form-control-sm input_number" required value="{{ old('priority', $discount->priority) }}" placeholder="{{ __('lang_v1.priority') }}">
</div>
<div class="col-md-6">
<label for="discount_type" class="form-label">{{ __('sale.discount_type') }}:*</label>
<select name="discount_type" id="discount_type" class="form-select form-select-sm select2 w-100" required>
<option value="">{{ __('messages.please_select') }}</option>
<option value="fixed" {{ $discount->discount_type == 'fixed' ? 'selected' : '' }}>{{ __('lang_v1.fixed') }}</option>
<option value="percentage" {{ $discount->discount_type == 'percentage' ? 'selected' : '' }}>{{ __('lang_v1.percentage') }}</option>
</select>
</div>
<div class="col-md-6">
<label for="discount_amount" class="form-label">{{ __('sale.discount_amount') }}:*</label>
<input type="text" name="discount_amount" id="discount_amount" class="form-control form-control-sm input_number" required value="{{ old('discount_amount', $discount->discount_amount) }}" placeholder="{{ __('sale.discount_amount') }}">
</div>
<div class="col-md-6">
<label for="starts_at" class="form-label">{{ __('lang_v1.starts_at') }}:</label>
<input type="text" name="starts_at" id="starts_at" class="form-control form-control-sm discount_date" required value="{{ old('starts_at', $starts_at) }}" placeholder="{{ __('lang_v1.starts_at') }}" readonly>
</div>
<div class="col-md-6">
<label for="ends_at" class="form-label">{{ __('lang_v1.ends_at') }}:</label>
<input type="text" name="ends_at" id="ends_at" class="form-control form-control-sm discount_date" required value="{{ old('ends_at', $ends_at) }}" placeholder="{{ __('lang_v1.ends_at') }}" readonly>
</div>
<div class="col-md-6">
<label for="spg" class="form-label">{{ __('lang_v1.selling_price_group') }}:</label>
<select name="spg" id="spg" class="form-select form-select-sm">
<option value="" {{ is_null($discount->spg) ? 'selected' : '' }}>{{ __('lang_v1.all') }}</option>
@foreach($price_groups as $id => $group)
<option value="{{ $id }}" {{ $discount->spg == (string) $id ? 'selected' : '' }}>{{ $group }}</option>
@endforeach
</select>
</div>
<div class="col-md-6 d-flex align-items-end">
<div class="d-flex flex-wrap gap-3 mb-1">
<div class="form-check">
<input type="checkbox" name="applicable_in_cg" id="applicable_in_cg" value="1" class="form-check-input" {{ !empty($discount->applicable_in_cg) ? 'checked' : '' }}>
<label for="applicable_in_cg" class="form-check-label">{{ __('lang_v1.applicable_in_cg') }}</label>
</div>
<div class="form-check">
<input type="checkbox" name="is_active" id="is_active" value="1" class="form-check-input" {{ !empty($discount->is_active) ? 'checked' : '' }}>
<label for="is_active" class="form-check-label">{{ __('lang_v1.is_active') }}</label>
</div>
</div>
</div>
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">{{ __('messages.update') }}</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.close') }}</button>
</div>
</form>
</div>
</div>
