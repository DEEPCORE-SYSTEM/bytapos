<div class="pos-tab-content">
    <div class="row">
        
        <div class="col-4">
            <div class="mb-3">
                <label for="payroll_ref_no_prefix" class="form-label">@lang('essentials::lang.payroll_ref_no_prefix'):</label>
                <input type="text" name="payroll_ref_no_prefix" id="payroll_ref_no_prefix" 
                       class="form-control form-control-sm" placeholder="@lang('essentials::lang.payroll_ref_no_prefix')" 
                       value="{{ $settings['payroll_ref_no_prefix'] ?? '' }}">
            </div>
        </div>
    </div>
</div>
