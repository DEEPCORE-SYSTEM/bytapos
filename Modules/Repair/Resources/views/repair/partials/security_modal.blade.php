<div class="modal fade register_details_modal" tabindex="-1" role="dialog" 
     aria-labelledby="gridSystemModalLabel" id="security_modal">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title fs-5">@lang('repair::lang.security')</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                
                <div class="mb-3">
                    <label for="repair_security_pwd" class="form-label">@lang('lang_v1.password'):</label>
                    <input type="text" name="repair_security_pwd" id="repair_security_pwd" 
                           class="form-control form-control-sm" placeholder="@lang('lang_v1.password')">
                </div>

                
                <div class="mb-3">
                    <label for="repair_security_pattern" class="form-label">@lang('repair::lang.pattern'):</label>
                    <div id="pattern_container"></div>
                    <input type="hidden" name="repair_security_pattern" id="repair_security_pattern">
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">
                    @lang('messages.close')
                </button>
            </div>
        </div>
    </div>
</div>
