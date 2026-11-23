<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('UnitController@update', [$unit->id]) }}" method="post" id="unit_edit_form">
@csrf
@method('PUT')
<div class="modal-header">
<h5 class="modal-title">{{ __('unit.edit_unit') }}</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="row g-3">
<div class="col-12">
<label for="actual_name" class="form-label">{{ __('unit.name') }}:*</label>
<input type="text" name="actual_name" id="actual_name" class="form-control form-control-sm" required
placeholder="{{ __('unit.name') }}" value="{{ old('actual_name', $unit->actual_name) }}">
</div>
<div class="col-12">
<label for="short_name" class="form-label">{{ __('unit.short_name') }}:*</label>
<input type="text" name="short_name" id="short_name" class="form-control form-control-sm" required
placeholder="{{ __('unit.short_name') }}" value="{{ old('short_name', $unit->short_name) }}">
</div>
<div class="col-12">
<label for="allow_decimal" class="form-label">{{ __('unit.allow_decimal') }}:*</label>
<select name="allow_decimal" id="allow_decimal" class="form-select form-select-sm" required>
<option value="">{{ __('messages.please_select') }}</option>
<option value="1" {{ old('allow_decimal', $unit->allow_decimal) == '1' ? 'selected' : '' }}>{{ __('messages.yes') }}</option>
<option value="0" {{ old('allow_decimal', $unit->allow_decimal) == '0' ? 'selected' : '' }}>{{ __('messages.no') }}</option>
</select>
</div>
<div class="col-12">
<div class="form-check">
<input type="checkbox" name="define_base_unit" id="define_base_unit" value="1" class="form-check-input toggler" data-toggle_id="base_unit_div"
{{ !empty($unit->base_unit_id) ? 'checked' : '' }}>
<label class="form-check-label" for="define_base_unit">
{{ __('lang_v1.add_as_multiple_of_base_unit') }}
</label>
<span data-bs-toggle="tooltip" title="{{ __('lang_v1.multi_unit_help') }}">&#x1F6C8;</span>
</div>
</div>
<div class="col-12 {{ empty($unit->base_unit_id) ? 'd-none' : '' }}" id="base_unit_div">
<div class="table-responsive">
<table class="table table-sm align-middle mb-0">
<tr>
<th class="align-middle">1 <span id="unit_name">{{ $unit->actual_name }}</span></th>
<th class="align-middle">=</th>
<td class="align-middle">
<input type="text" name="base_unit_multiplier" class="form-control form-control-sm input_number"
placeholder="{{ __('lang_v1.times_base_unit') }}"
value="{{ old('base_unit_multiplier', number_format($unit->base_unit_multiplier ?? 0, 2)) }}">
</td>
<td class="align-middle">
<select name="base_unit_id" class="form-select form-select-sm">
<option value="">{{ __('lang_v1.select_base_unit') }}</option>
@foreach($units as $key => $value)
<option value="{{ $key }}" {{ old('base_unit_id', $unit->base_unit_id) == $key ? 'selected' : '' }}>
{{ $value }}
</option>
@endforeach
</select>
</td>
</tr>
<tr>
<td colspan="4" class="pt-0">
<p class="form-text mb-0">*{{ __('lang_v1.edit_multi_unit_help_text') }}</p>
</td>
</tr>
</table>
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
