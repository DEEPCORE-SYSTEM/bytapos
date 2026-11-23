<div class="modal-dialog" role="document">
    <div class="modal-content">

        <form
            action="{{ action('\Modules\Essentials\Http\Controllers\AttendanceController@update', [$attendance->id]) }}"
            method="POST" id="attendance_form">
            @csrf
            @method('PUT')

            <input type="hidden" name="employees" id="employees" value="{{ $attendance->employee->id }}">
            <input type="hidden" name="attendance_id" id="attendance_id" value="{{ $attendance->id }}">

            <div class="modal-header">
                <h4 class="modal-title fs-5">@lang('essentials::lang.edit_attendance')</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <strong>@lang('essentials::lang.employees'): </strong>
                        {{ $attendance->employee->user_full_name }}
                    </div>

                    <div class="col-md-6">
                            <label for="clock_in_time" class="form-label">@lang('essentials::lang.clock_in_time')*</label>
                            <div class="input-group input-group-sm date" id="clockInPicker">
                                <input type="text" name="clock_in_time" id="clock_in_time" class="form-control form-control-sm" required
                                    readonly placeholder="@lang('essentials::lang.clock_in_time')"
                                    value="{{ format_datetime($attendance->clock_in_time) }}">
                                <span class="input-group-text"><i class="fas fa-clock"></i></span>
                            </div>
                    </div>

                    <div class="col-md-6">
                        <label for="clock_out_time" class="form-label">@lang('essentials::lang.clock_out_time')</label>
                        <div class="input-group input-group-sm date">
                            <input type="text" name="clock_out_time" id="clock_out_time" class="form-control form-control-sm" readonly
                                placeholder="@lang('essentials::lang.clock_out_time')"
                                value="{{ !empty($attendance->clock_out_time) ? format_datetime($attendance->clock_out_time) : '' }}">
                            <span class="input-group-text"><i class="fas fa-clock"></i></span>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="ip_address" class="form-label">@lang('essentials::lang.ip_address')</label>
                        <input type="text" name="ip_address" id="ip_address" class="form-control form-control-sm"
                            placeholder="@lang('essentials::lang.ip_address')" value="{{ $attendance->ip_address }}">
                    </div>

                    <div class="col-12">
                        <label for="clock_in_note" class="form-label">@lang('essentials::lang.clock_in_note')</label>
                        <textarea name="clock_in_note" id="clock_in_note" class="form-control form-control-sm" rows="3"
                            placeholder="@lang('essentials::lang.clock_in_note')">{{ $attendance->clock_in_note }}</textarea>
                    </div>

                    <div class="col-12">
                        <label for="clock_out_note" class="form-label">@lang('essentials::lang.clock_out_note')</label>
                        <textarea name="clock_out_note" id="clock_out_note" class="form-control form-control-sm" rows="3"
                            placeholder="@lang('essentials::lang.clock_out_note')">{{ $attendance->clock_out_note }}</textarea>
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
