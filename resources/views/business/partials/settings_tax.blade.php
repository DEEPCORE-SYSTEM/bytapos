<div class="pos-tab-content">
    <div class="row">
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="tax_label_1" class="form-label">{{ __('business.tax_1_name') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-info"></i>
                    </span>
                    <input type="text" name="tax_label_1" id="tax_label_1" class="form-control form-control-sm"
                        placeholder="{{ __('business.tax_1_placeholder') }}" value="{{ $business->tax_label_1 }}">
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="tax_number_1" class="form-label">{{ __('business.tax_1_no') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-info"></i>
                    </span>
                    <input type="text" name="tax_number_1" id="tax_number_1" class="form-control form-control-sm"
                        value="{{ $business->tax_number_1 }}">
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="tax_label_2" class="form-label">{{ __('business.tax_2_name') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-info"></i>
                    </span>
                    <input type="text" name="tax_label_2" id="tax_label_2" class="form-control form-control-sm"
                        placeholder="{{ __('business.tax_1_placeholder') }}" value="{{ $business->tax_label_2 }}">
                </div>
            </div>
        </div>
        <div class="clearfix"></div>
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="tax_number_2" class="form-label">{{ __('business.tax_2_no') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-info"></i>
                    </span>
                    <input type="text" name="tax_number_2" id="tax_number_2" class="form-control form-control-sm"
                        value="{{ $business->tax_number_2 }}">
                </div>
            </div>
        </div>
        <div class="col-sm-8">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" name="enable_inline_tax" id="enable_inline_tax" value="1"
                        class="form-check-input input-icheck" {{ $business->enable_inline_tax ? 'checked' : '' }}>
                    <label class="form-check-label" for="enable_inline_tax">{{ __('lang_v1.enable_inline_tax') }}</label>
                </div>
            </div>
        </div>
    </div>
</div>
