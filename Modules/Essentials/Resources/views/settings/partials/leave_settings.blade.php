<div class="pos-tab-content active">
    <div class="row">
        
        <div class="col-4">
            <div class="mb-3">
                <label for="leave_ref_no_prefix" class="form-label">@lang('essentials::lang.leave_ref_no_prefix'):</label>
                <input type="text" name="leave_ref_no_prefix" id="leave_ref_no_prefix" 
                       class="form-control form-control-sm" placeholder="@lang('essentials::lang.leave_ref_no_prefix')" 
                       value="{{ $settings['leave_ref_no_prefix'] ?? '' }}">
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
