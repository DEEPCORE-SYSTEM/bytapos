<div class="card">
<div class="card-header">
<h3 class="card-title fs-6 fw-semibold mb-0">{{ __('lang_v1.types_of_service_module_settings') }}</h3>
</div>
<div class="card-body">
<div class="row g-3 align-items-end">
<div class="col-sm-3">
<div class="mb-3">
<label for="types_of_service_label" class="form-label">{{ __('lang_v1.types_of_service_label') }}:</label>
<input type="text" name="module_info[types_of_service][types_of_service_label]"
id="types_of_service_label" class="form-control form-control-sm"
placeholder="{{ __('lang_v1.types_of_service_label') }}"
value="{{ old('module_info.types_of_service.types_of_service_label', $module_info['types_of_service']['types_of_service_label'] ?? '') }}">
</div>
</div>
<div class="col-sm-3">
<div class="form-check mb-1">
<input type="checkbox" name="module_info[types_of_service][show_types_of_service]" value="1"
id="show_types_of_service" class="form-check-input input-icheck"
{{ !empty($module_info['types_of_service']['show_types_of_service']) ? 'checked' : '' }}>
<label class="form-check-label" for="show_types_of_service">
{{ __('lang_v1.show_types_of_service') }}
</label>
</div>
</div>
<div class="col-sm-6">
<div class="form-check mb-1">
<input type="checkbox" name="module_info[types_of_service][show_tos_custom_fields]" value="1"
id="show_tos_custom_fields" class="form-check-input input-icheck"
{{ !empty($module_info['types_of_service']['show_tos_custom_fields']) ? 'checked' : '' }}>
<label class="form-check-label" for="show_tos_custom_fields">
{{ __('lang_v1.show_tos_custom_fields') }}
</label>
</div>
</div>
</div>
</div>
</div>
