
<div class="pos-tab-content">
    <div class="row">
        <div class="col-sm-4">
            <div class="mb-3">
                
                <label for="default_credit_limit" class="form-label">{{ __('lang_v1.default_credit_limit') }}:</label>
                
                
                <input type="text" name="common_settings[default_credit_limit]" 
                    value="{{ $common_settings['default_credit_limit'] ?? '' }}" 
                    class="form-control form-control-sm input_number" 
                    placeholder="{{ __('lang_v1.default_credit_limit') }}" 
                    id="default_credit_limit">
            </div>
        </div>
    </div>
</div>
