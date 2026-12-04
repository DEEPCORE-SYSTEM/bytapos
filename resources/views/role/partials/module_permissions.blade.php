@if(count($module_permissions) > 0)
@php
$module_role_permissions = [];
if(!empty($role_permissions)) {
$module_role_permissions = $role_permissions;
}
@endphp
@foreach($module_permissions as $key => $value)
@php
// Los módulos pueden agrupar sus permisos con la clave opcional 'group'.
// Los permisos sin grupo se muestran como antes, en una sola lista.
$permission_groups = [];
foreach ($value as $module_permission) {
    $permission_groups[$module_permission['group'] ?? ''][] = $module_permission;
}
$has_groups = count($permission_groups) > 1 || array_key_first($permission_groups) !== '';
@endphp
<hr>
<div class="row @if(! $has_groups) check_group @endif">
<div class="col-md-3">
<h4 class="fs-6 fw-semibold">{{$key}}</h4>
</div>
<div class="col-md-9">
@foreach($permission_groups as $group_name => $group_permissions)
@if($has_groups)
<div class="check_group mb-3">
<div class="d-flex align-items-center gap-3 mb-1">
<strong class="small text-uppercase text-body-secondary">{{ $group_name !== '' ? $group_name : __('lang_v1.others') }}</strong>
<div class="form-check mb-0">
<label class="form-check-label small">
<input type="checkbox" class="form-check-input check_all input-icheck"> {{ __('role.select_all') }}
</label>
</div>
</div>
@endif
@foreach($group_permissions as $module_permission)
@php
if(empty($role_permissions) && ! empty($module_permission['default'])) {
$module_role_permissions[] = $module_permission['value'];
}
@endphp
<div class="col-md-12">
<div class="form-check">
<label class="form-check-label">
@if(!empty($module_permission['is_radio']))
<input type="radio" name="radio_option[{{ $module_permission['radio_input_name'] }}]" value="{{ $module_permission['value'] }}"
class="input-icheck form-check-input"
@if(in_array($module_permission['value'], $module_role_permissions)) checked @endif>
{{ $module_permission['label'] }}
@else
<input type="checkbox" name="permissions[]" value="{{ $module_permission['value'] }}"
class="input-icheck form-check-input"
@if(in_array($module_permission['value'], $module_role_permissions)) checked @endif>
{{ $module_permission['label'] }}
@endif
</label>
</div>
</div>
@endforeach
@if($has_groups)
</div>
@endif
@endforeach
</div>
</div>
@endforeach
@endif
