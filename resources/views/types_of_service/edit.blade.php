<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('TypesOfServiceController@update', $type_of_service->id) }}" method="post" id="types_of_service_form" data-skip-choices data-settings-form>
@csrf
@method('PUT')
<div class="modal-header">
<h5 class="modal-title">{{ __('lang_v1.edit_type_of_service') }}</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="row g-3">
<div class="col-12">
<label for="name" class="form-label">{{ __('tax_rate.name') }}:*</label>
<input type="text" name="name" id="name" class="form-control form-control-sm" required
placeholder="{{ __('tax_rate.name') }}"
value="{{ old('name', $type_of_service->name) }}">
</div>
<div class="col-12">
<label for="description" class="form-label">{{ __('lang_v1.description') }}:</label>
<textarea name="description" id="description" class="form-control form-control-sm" rows="3"
placeholder="{{ __('lang_v1.description') }}">{{ old('description', $type_of_service->description) }}</textarea>
</div>
<div class="col-12">
<div class="table-responsive">
<table class="table table-sm align-middle mb-0">
<thead>
<tr>
<th>{{ __('sale.location') }}</th>
<th>{{ __('lang_v1.price_group') }}</th>
</tr>
</thead>
<tbody>
@foreach($locations as $key => $value)
<tr>
<td>{{ $value }}</td>
<td>
<select name="location_price_group[{{ $key }}]" class="form-select form-select-sm select2 w-100">
<option value="">{{ __('lang_v1.select_price_group') }}</option>
@foreach($price_groups as $group_id => $group_name)
<option value="{{ $group_id }}"
{{ old("location_price_group.$key", $type_of_service->location_price_group[$key] ?? '') == $group_id ? 'selected' : '' }}>
{{ $group_name }}
</option>
@endforeach
</select>
</td>
</tr>
@endforeach
</tbody>
</table>
</div>
</div>
<div class="col-md-6">
<label for="packing_charge_type" class="form-label">{{ __('lang_v1.packing_charge_type') }}:</label>
<select name="packing_charge_type" id="packing_charge_type" class="form-select form-select-sm">
<option value="fixed" {{ old('packing_charge_type', $type_of_service->packing_charge_type) == 'fixed' ? 'selected' : '' }}>
{{ __('lang_v1.fixed') }}
</option>
<option value="percent" {{ old('packing_charge_type', $type_of_service->packing_charge_type) == 'percent' ? 'selected' : '' }}>
{{ __('lang_v1.percentage') }}
</option>
</select>
</div>
<div class="col-md-6">
<label for="packing_charge" class="form-label">{{ __('lang_v1.packing_charge') }}:</label>
<input type="text" name="packing_charge" id="packing_charge"
class="form-control form-control-sm input_number"
placeholder="{{ __('lang_v1.packing_charge') }}"
value="{{ old('packing_charge', @num_format($type_of_service->packing_charge) ?? '') }}">
</div>
<div class="col-12">
<div class="form-check">
<input type="checkbox" name="enable_custom_fields" id="enable_custom_fields" class="form-check-input" value="1"
{{ old('enable_custom_fields', $type_of_service->enable_custom_fields) ? 'checked' : '' }}>
<label class="form-check-label" for="enable_custom_fields">
{{ __('lang_v1.enable_custom_fields') }}
</label>
<span data-bs-toggle="tooltip" title="{{ __('lang_v1.types_of_service_custom_field_help') }}">&#x1F6C8;</span>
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
