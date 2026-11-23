<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('UnitController@store') }}" method="post" id="{{ $quick_add ? 'quick_add_unit_form' : 'unit_add_form' }}">
@csrf
<div class="modal-header">
<h5 class="modal-title">@lang( 'unit.add_unit' )</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="row g-3">
<div class="col-12">
<label for="actual_name" class="form-label">{{ __('unit.name') }}:*</label>
<input type="text" name="actual_name" id="actual_name" class="form-control form-control-sm" required
placeholder="{{ __('unit.name') }}">
</div>
<div class="col-12">
<label for="short_name" class="form-label">{{ __('unit.short_name') }}:*</label>
<input type="text" name="short_name" id="short_name" class="form-control form-control-sm" required
placeholder="{{ __('unit.short_name') }}">
</div>
<div class="col-12">
<label for="allow_decimal" class="form-label">{{ __('unit.allow_decimal') }}:*</label>
<select name="allow_decimal" id="allow_decimal" class="form-select form-select-sm" required>
<option value="">{{ __('messages.please_select') }}</option>
<option value="1">{{ __('messages.yes') }}</option>
<option value="0">{{ __('messages.no') }}</option>
</select>
</div>
@if(!$quick_add)
<div class="col-12">
<div class="form-check">
<input type="checkbox" name="define_base_unit" id="define_base_unit" value="1" class="form-check-input toggler" data-toggle_id="base_unit_div">
<label class="form-check-label" for="define_base_unit">
{{ __('lang_v1.add_as_multiple_of_base_unit') }}
</label>
<span data-bs-toggle="tooltip" title="{{ __('lang_v1.multi_unit_help') }}">&#x1F6C8;</span>
</div>
</div>
<div class="col-12 d-none" id="base_unit_div">
<div class="table-responsive">
<table class="table table-sm align-middle mb-0">
<tr>
<th class="align-middle">1 <span id="unit_name">{{ __('product.unit') }}</span></th>
<th class="align-middle">=</th>
<td class="align-middle">
<input type="text" name="base_unit_multiplier" class="form-control form-control-sm input_number"
placeholder="{{ __('lang_v1.times_base_unit') }}">
</td>
<td class="align-middle">
<select name="base_unit_id" class="form-select form-select-sm">
<option value="">{{ __('lang_v1.select_base_unit') }}</option>
@foreach($units as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</td>
</tr>
</table>
</div>
</div>
@endif
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">{{ __('messages.save') }}</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.close') }}</button>
</div>
</form>
</div>
</div>
