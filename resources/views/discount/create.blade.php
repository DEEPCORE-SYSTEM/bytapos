<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('DiscountController@store') }}" method="POST" id="discount_form">
@csrf
<div class="modal-header">
<h5 class="modal-title">@lang('lang_v1.add_discount')</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="row g-3">
<div class="col-12">
<label for="name" class="form-label">@lang('unit.name'):*</label>
<input type="text" name="name" id="name" class="form-control form-control-sm" required placeholder="@lang('unit.name')">
</div>
<div class="col-12">
<label for="variation_ids" class="form-label">@lang('report.products'):</label>
<select name="variation_ids[]" id="variation_ids" class="form-select form-select-sm" multiple></select>
</div>
<div class="col-md-6" id="brand_input">
<label for="brand_id" class="form-label">@lang('product.brand'):</label>
<select name="brand_id" id="brand_id" class="form-select form-select-sm select2 w-100">
<option value="">@lang('messages.please_select')</option>
@foreach($brands as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
<div class="col-md-6" id="category_input">
<label for="category_id" class="form-label">@lang('product.category'):</label>
<select name="category_id" id="category_id" class="form-select form-select-sm select2 w-100">
<option value="">@lang('messages.please_select')</option>
@foreach($categories as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
<div class="col-md-6">
<label for="location_id" class="form-label">@lang('sale.location'):*</label>
<select name="location_id" id="location_id" class="form-select form-select-sm select2 w-100" required>
<option value="">@lang('messages.please_select')</option>
@foreach($locations as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
<div class="col-md-6">
<label for="priority" class="form-label">@lang('lang_v1.priority'):</label>
<input type="number" name="priority" id="priority" class="form-control form-control-sm input_number" required placeholder="@lang('lang_v1.priority')">
</div>
<div class="col-md-6">
<label for="discount_type" class="form-label">@lang('sale.discount_type'):*</label>
<select name="discount_type" id="discount_type" class="form-select form-select-sm select2 w-100" required>
<option value="">@lang('messages.please_select')</option>
<option value="fixed">@lang('lang_v1.fixed')</option>
<option value="percentage">@lang('lang_v1.percentage')</option>
</select>
</div>
<div class="col-md-6">
<label for="discount_amount" class="form-label">@lang('sale.discount_amount'):*</label>
<input type="text" name="discount_amount" id="discount_amount" class="form-control form-control-sm input_number" required placeholder="@lang('sale.discount_amount')">
</div>
<div class="col-md-6">
<label for="starts_at" class="form-label">@lang('lang_v1.starts_at'):</label>
<input type="text" name="starts_at" id="starts_at" class="form-control form-control-sm discount_date" required placeholder="@lang('lang_v1.starts_at')" readonly>
</div>
<div class="col-md-6">
<label for="ends_at" class="form-label">@lang('lang_v1.ends_at'):</label>
<input type="text" name="ends_at" id="ends_at" class="form-control form-control-sm discount_date" required placeholder="@lang('lang_v1.ends_at')" readonly>
</div>
<div class="col-md-6">
<label for="spg" class="form-label">@lang('lang_v1.selling_price_group'):</label>
<select name="spg" id="spg" class="form-select form-select-sm">
<option value="">@lang('lang_v1.all')</option>
@foreach($price_groups as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
<div class="col-md-6 d-flex align-items-end">
<div class="d-flex flex-wrap gap-3 mb-1">
<div class="form-check">
<input type="checkbox" name="applicable_in_cg" id="applicable_in_cg" value="1" class="form-check-input">
<label for="applicable_in_cg" class="form-check-label">@lang('lang_v1.applicable_in_cg')</label>
</div>
<div class="form-check">
<input type="checkbox" name="is_active" id="is_active" value="1" class="form-check-input" checked>
<label for="is_active" class="form-check-label">@lang('lang_v1.is_active')</label>
</div>
</div>
</div>
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">@lang('messages.save')</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
</div>
</form>
</div>
</div>
