<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ route('warranties.update', $warranty->id) }}" method="POST" id="warranty_form">
@csrf
@method('PUT')
<div class="modal-header">
<h5 class="modal-title">@lang('lang_v1.edit_warranty')</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="mb-3">
<label for="name" class="form-label">@lang('lang_v1.name')*</label>
<input type="text" name="name" id="name" class="form-control form-control-sm" value="{{ $warranty->name }}" required placeholder="@lang('lang_v1.name')">
</div>
<div class="mb-3">
<label for="description" class="form-label">@lang('lang_v1.description')</label>
<textarea name="description" id="description" class="form-control form-control-sm" placeholder="@lang('lang_v1.description')" rows="3">{{ $warranty->description }}</textarea>
</div>
<label for="duration" class="form-label">@lang('lang_v1.duration')*</label>
<div class="input-group input-group-sm mb-3">
<input type="number" name="duration" id="duration" class="form-control form-control-sm" value="{{ $warranty->duration }}" required placeholder="@lang('lang_v1.duration')">
<select name="duration_type" class="form-select form-select-sm" required>
<option value="" disabled selected>@lang('messages.please_select')</option>
<option value="days" {{ $warranty->duration_type == 'days' ? 'selected' : '' }}>@lang('lang_v1.days')</option>
<option value="months" {{ $warranty->duration_type == 'months' ? 'selected' : '' }}>@lang('lang_v1.months')</option>
<option value="years" {{ $warranty->duration_type == 'years' ? 'selected' : '' }}>@lang('lang_v1.years')</option>
</select>
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">@lang('messages.update')</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
</div>
</form>
</div>
</div>
