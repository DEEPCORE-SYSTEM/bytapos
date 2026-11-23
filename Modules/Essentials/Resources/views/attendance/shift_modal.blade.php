<div class="modal-dialog" role="document">
<div class="modal-content">
    <form action="{{ empty($shift) ? action('\Modules\Essentials\Http\Controllers\ShiftController@store') : action('\Modules\Essentials\Http\Controllers\ShiftController@update', [$shift->id]) }}" 
          method="POST" id="add_shift_form">
        @csrf
        @if(!empty($shift))
            @method('PUT')
        @endif

        <div class="modal-header">
            <h4 class="modal-title fs-5">@lang('essentials::lang.add_shift')</h4>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body">
            <div class="row g-3">
            <div class="col-12">
                <label for="name" class="form-label">@lang('user.name')*</label>
                <input type="text" name="name" id="name" class="form-control form-control-sm" required
                       placeholder="@lang('user.name')" 
                       value="{{ !empty($shift->name) ? $shift->name : '' }}">
            </div>

            <div class="col-12">
                <label for="type" class="form-label">
                    @lang('essentials::lang.shift_type')* 
                    @show_tooltip(__('essentials::lang.shift_type_tooltip'))
                </label>
                <select name="type" id="shift_type" class="form-select form-select-sm select2 w-100" required>
                    <option value="fixed_shift" {{ !empty($shift->type) && $shift->type == 'fixed_shift' ? 'selected' : '' }}>
                        @lang('essentials::lang.fixed_shift')
                    </option>
                    <option value="flexible_shift" {{ !empty($shift->type) && $shift->type == 'flexible_shift' ? 'selected' : '' }}>
                        @lang('essentials::lang.flexible_shift')
                    </option>
                </select>
            </div>

            <div class="col-md-6 time_div">
                <label for="start_time" class="form-label">@lang('restaurant.start_time')*</label>
                <div class="input-group input-group-sm date">
                    <input type="text" name="start_time" id="start_time" class="form-control form-control-sm" required readonly 
                           placeholder="@lang('restaurant.start_time')" 
                           value="{{ !empty($shift->start_time) ? format_time($shift->start_time) : '' }}">
                    <span class="input-group-text"><i class="fas fa-clock"></i></span>
                </div>
            </div>

            <div class="col-md-6 time_div">
                <label for="end_time" class="form-label">@lang('restaurant.end_time')*</label>
                <div class="input-group input-group-sm date">
                    <input type="text" name="end_time" id="end_time" class="form-control form-control-sm" required readonly 
                           placeholder="@lang('restaurant.end_time')" 
                           value="{{ !empty($shift->end_time) ? format_time($shift->end_time) : '' }}">
                    <span class="input-group-text"><i class="fas fa-clock"></i></span>
                </div>
            </div>

            <div class="col-12">
                <label for="holidays" class="form-label">@lang('essentials::lang.holiday')</label>
                <select name="holidays[]" id="holidays" class="form-select form-select-sm select2 w-100" multiple>
                    @foreach($days as $key => $value)
                        <option value="{{ $key }}" {{ !empty($shift->holidays) && in_array($key, $shift->holidays) ? 'selected' : '' }}>
                            {{ $value }}
                        </option>
                    @endforeach
                </select>
            </div>
            </div>
        </div>

        <div class="modal-footer">
            <button type="submit" class="btn btn-sm btn-primary">@lang('messages.submit')</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
        </div>
    </form>
</div>

</div>
