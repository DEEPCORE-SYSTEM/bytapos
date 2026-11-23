@if(count($module_permissions) > 0)
@php
$module_role_permissions = [];
if(!empty($role_permissions)) {
$module_role_permissions = $role_permissions;
}
@endphp
@foreach($module_permissions as $key => $value)
<hr>
<div class="row check_group">
<div class="col-md-3">
<h4 class="fs-6 fw-semibold">{{$key}}</h4>
</div>
<div class="col-md-9">
@foreach($value as $module_permission)
@php
if(empty($role_permissions) && $module_permission['default']) {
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
</div>
</div>
@endforeach
@endif
