@if($tables_enabled)
<div class="col-md-2 col-sm-6">
<div class="mb-3">
<label for="res_table_id" class="form-label small fw-semibold mb-1">@lang('restaurant.table')</label>
<div class="d-flex align-items-stretch gap-1">
<span class="d-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-2 shadow-sm px-2">
<i class="fa fa-table"></i>
</span>
<select name="res_table_id" id="res_table_id" class="form-select form-select-sm border-0 shadow-sm rounded-2">
<option value="">Mesa</option>
@foreach($tables as $key => $value)
<option value="{{ $key }}" {{ old('res_table_id', $view_data['res_table_id'] ?? '') == $key ? 'selected' : '' }}>
{{ $value }}
</option>
@endforeach
</select>
</div>
</div>
</div>
@endif
@if($waiters_enabled)
<div class="col-md-2 col-sm-6">
<div class="mb-3">
<label for="res_waiter_id" class="form-label small fw-semibold mb-1">Personal</label>
<div class="d-flex align-items-stretch gap-1">
<span class="d-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-2 shadow-sm px-2">
<i class="fa fa-user-secret"></i>
</span>
<select name="res_waiter_id" id="res_waiter_id" class="form-select form-select-sm border-0 shadow-sm rounded-2" {{ $is_service_staff_required ? 'required' : '' }}>
<option value="">Personal</option>
@foreach($waiters as $key => $value)
<option value="{{ $key }}" {{ old('res_waiter_id', $view_data['res_waiter_id'] ?? '') == $key ? 'selected' : '' }}>
{{ $value }}
</option>
@endforeach
</select>
@if(!empty($pos_settings['inline_service_staff']))
<button type="button" class="btn btn-sm bg-primary-subtle text-primary border-0 rounded-2 shadow-sm" id="select_all_service_staff" data-bs-toggle="tooltip" title="@lang('lang_v1.select_same_for_all_rows')"><i class="fa fa-check"></i></button>
@endif
</div>
</div>
</div>
@endif
