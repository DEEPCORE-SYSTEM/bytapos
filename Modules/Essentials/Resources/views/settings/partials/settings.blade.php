<div class="pos-tab-content">
    <div class="row">
        
        <div class="col-md-4">
            <div class="mb-3">
                <label for="leave_ref_no_prefix" class="form-label">@lang('essentials::lang.leave_ref_no_prefix'):</label>
                <input type="text" name="leave_ref_no_prefix" id="leave_ref_no_prefix" 
                       class="form-control form-control-sm" placeholder="@lang('essentials::lang.leave_ref_no_prefix')" 
                       value="{{ $settings['leave_ref_no_prefix'] ?? '' }}">
            </div>
        </div>

        
        <div class="col-md-4">
            <div class="mb-3">
                <label for="payroll_ref_no_prefix" class="form-label">@lang('essentials::lang.payroll_ref_no_prefix'):</label>
                <input type="text" name="payroll_ref_no_prefix" id="payroll_ref_no_prefix" 
                       class="form-control form-control-sm" placeholder="@lang('essentials::lang.payroll_ref_no_prefix')" 
                       value="{{ $settings['payroll_ref_no_prefix'] ?? '' }}">
            </div>
        </div>

        
        <div class="col-md-4 d-flex align-items-center">
            <div class="form-check">
                <input type="checkbox" name="allow_users_for_attendance" id="allow_users_for_attendance" value="1"
                    class="form-check-input input-icheck" {{ !empty($settings['allow_users_for_attendance']) ? 'checked' : '' }}>
                <label class="form-check-label" for="allow_users_for_attendance">@lang('essentials::lang.allow_users_for_attendance')</label>
            </div>
        </div>

        
        <div class="col-12">
            <div class="mb-3">
                <label for="leave_instructions" class="form-label">@lang('essentials::lang.leave_instructions'):</label>
                <textarea name="leave_instructions" id="leave_instructions" class="form-control form-control-sm" 
                          placeholder="@lang('essentials::lang.leave_instructions')">{{ $settings['leave_instructions'] ?? '' }}</textarea>
            </div>
        </div>
    </div>
</div>
