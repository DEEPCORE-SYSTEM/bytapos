<div class="modal-dialog" role="document">
    <div class="modal-content">

        
        <form action="{{ action('\Modules\Essentials\Http\Controllers\EssentialsLeaveTypeController@update', [$leave_type->id]) }}" 
              method="POST" id="edit_leave_type_form">
            @csrf
            @method('PUT')

            
            <div class="modal-header">
                <h4 class="modal-title fs-5">@lang('essentials::lang.edit_leave_type')</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            
            <div class="modal-body">
                
                <div class="mb-3">
                    <label for="leave_type" class="form-label">@lang('essentials::lang.leave_type')*</label>
                    <input type="text" name="leave_type" id="leave_type" class="form-control form-control-sm" required 
                           placeholder="@lang('essentials::lang.leave_type')" 
                           value="{{ $leave_type->leave_type }}">
                </div>

                
                <div class="mb-3">
                    <label for="max_leave_count" class="form-label">@lang('essentials::lang.max_leave_count')</label>
                    <input type="number" name="max_leave_count" id="max_leave_count" class="form-control form-control-sm" 
                           placeholder="@lang('essentials::lang.max_leave_count')" 
                           value="{{ $leave_type->max_leave_count }}">
                </div>

                
                <div class="mb-3">
                    <span class="form-label d-block">@lang('essentials::lang.leave_count_interval')</span>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="leave_count_interval" id="edit_leave_interval_month" value="month"
                               {{ $leave_type->leave_count_interval == 'month' ? 'checked' : '' }}>
                        <label class="form-check-label" for="edit_leave_interval_month">@lang('essentials::lang.current_month')</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="leave_count_interval" id="edit_leave_interval_year" value="year"
                               {{ $leave_type->leave_count_interval == 'year' ? 'checked' : '' }}>
                        <label class="form-check-label" for="edit_leave_interval_year">@lang('essentials::lang.current_fy')</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="leave_count_interval" id="edit_leave_interval_none" value=""
                               {{ empty($leave_type->leave_count_interval) ? 'checked' : '' }}>
                        <label class="form-check-label" for="edit_leave_interval_none">@lang('lang_v1.none')</label>
                    </div>
                </div>
            </div>

            
            <div class="modal-footer">
                <button type="submit" class="btn btn-sm btn-primary">@lang('messages.update')</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
            </div>
        </form>

    </div>
</div>
