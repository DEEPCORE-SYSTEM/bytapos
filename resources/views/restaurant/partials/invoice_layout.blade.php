@php
$default = [];
$default['show_table'] = 1;
$default['table_label'] = 'Table';
$default['show_service_staff'] = 1;
$default['service_staff_label'] = 'Service staff';
if(!empty($edit_il)){
$default['show_table'] = isset($module_info['tables']['show_table']) ? $module_info['tables']['show_table'] : 0;
$default['table_label'] = isset($module_info['tables']['table_label']) ? $module_info['tables']['table_label'] : '';
$default['show_service_staff'] = isset($module_info['service_staff']['show_service_staff']) ? $module_info['service_staff']['show_service_staff'] : 0;
$default['service_staff_label'] = isset($module_info['service_staff']['service_staff_label']) ? $module_info['service_staff']['service_staff_label'] : '';
}
@endphp
@if(!empty($enabled_modules))
<div class="card">
<div class="card-body">
<div class="card-header">
<h3 class="card-title fs-6 fw-semibold mb-0">{{ __('lang_v1.restaurant_module_settings') }}</h3>
</div>
<div class="row">
@if(in_array('tables', $enabled_modules))
<div class="col-sm-3">
<div class="mb-3">
<div class="form-check">
<input type="checkbox" name="module_info[tables][show_table]" id="show_table" value="1"
class="form-check-input input-icheck" {{ !empty($default['show_table']) ? 'checked' : '' }}>
<label class="form-check-label" for="show_table">{{ __('restaurant.show_table') }}</label>
</div>
</div>
</div>
<div class="col-sm-3">
<div class="mb-3">
<label for="module_info[tables][table_label]" class="form-label">{{ __('restaurant.table_label') }}:</label>
<input type="text" name="module_info[tables][table_label]" id="module_info[tables][table_label]"
class="form-control form-control-sm" placeholder="{{ __('restaurant.table_label') }}"
value="{{ old('module_info.tables.table_label', $default['table_label'] ?? '') }}">
</div>
</div>
@endif
@if(in_array('service_staff', $enabled_modules))
<div class="col-sm-3">
<div class="mb-3">
<div class="form-check">
<input type="checkbox" name="module_info[service_staff][show_service_staff]" id="show_service_staff" value="1"
class="form-check-input input-icheck" {{ !empty($default['show_service_staff']) ? 'checked' : '' }}>
<label class="form-check-label" for="show_service_staff">{{ __('restaurant.show_service_staff') }}</label>
</div>
</div>
</div>
<div class="col-sm-3">
<div class="mb-3">
<label for="module_info[service_staff][service_staff_label]" class="form-label">{{ __('restaurant.service_staff_label') }}:</label>
<input type="text" name="module_info[service_staff][service_staff_label]" id="module_info[service_staff][service_staff_label]"
class="form-control form-control-sm" placeholder="{{ __('restaurant.service_staff_label') }}"
value="{{ old('module_info.service_staff.service_staff_label', $default['service_staff_label'] ?? '') }}">
</div>
</div>
@endif
</div>
</div>
</div>
@endif
