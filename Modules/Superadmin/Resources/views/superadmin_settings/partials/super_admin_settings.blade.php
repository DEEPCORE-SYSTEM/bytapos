
<div class="pos-tab-content active">
    <div class="row">

        
        <div class="col-4">
            <div class="mb-3">
                <label for="invoice_business_name" class="form-label">{{ __('business.business_name') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-suitcase"></i>
                    </span>
                    <input type="text" name="invoice_business_name" id="invoice_business_name" 
                        class="form-control form-control-sm" placeholder="{{ __('business.business_name') }}" 
                        required value="{{ $settings['invoice_business_name'] }}">
                </div>
            </div>
        </div>

        
        <div class="col-4">
            <div class="mb-3">
                <label for="email" class="form-label">{{ __('business.email') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-envelope"></i>
                    </span>
                    <input type="email" name="email" id="email" class="form-control form-control-sm" 
                        placeholder="{{ __('business.email') }}" value="{{ $settings['email'] }}">
                </div>
            </div>
        </div>

        
        <div class="col-4">
            <div class="mb-3">
                <label for="app_currency_id" class="form-label">{{ __('business.currency') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fas fa-money-bill-alt"></i>
                    </span>
                    <select name="app_currency_id" id="app_currency_id" 
                        class="form-select form-select-sm select2 w-100" required>
                        <option value="">{{ __('business.currency_placeholder') }}</option>
                        @foreach($currencies as $key => $currency)
                            <option value="{{ $key }}" {{ $settings['app_currency_id'] == $key ? 'selected' : '' }}>
                                {{ $currency }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="clearfix"></div>

        
        <div class="col-4">
            <div class="mb-3">
                <label for="invoice_business_landmark" class="form-label">{{ __('business.landmark') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-map-marker"></i>
                    </span>
                    <input type="text" name="invoice_business_landmark" id="invoice_business_landmark"
                        class="form-control form-control-sm" placeholder="{{ __('business.landmark') }}" 
                        required value="{{ $settings['invoice_business_landmark'] }}">
                </div>
            </div>
        </div>

        
        <div class="col-4">
            <div class="mb-3">
                <label for="invoice_business_zip" class="form-label">{{ __('business.zip_code') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-map-marker"></i>
                    </span>
                    <input type="text" name="invoice_business_zip" id="invoice_business_zip"
                        class="form-control form-control-sm" placeholder="{{ __('business.zip_code') }}" 
                        required value="{{ $settings['invoice_business_zip'] }}">
                </div>
            </div>
        </div>

        
        <div class="col-4">
            <div class="mb-3">
                <label for="invoice_business_state" class="form-label">{{ __('business.state') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-map-marker"></i>
                    </span>
                    <input type="text" name="invoice_business_state" id="invoice_business_state"
                        class="form-control form-control-sm" placeholder="{{ __('business.state') }}" 
                        required value="{{ $settings['invoice_business_state'] }}">
                </div>
            </div>
        </div>

        
        <div class="col-4">
            <div class="mb-3">
                <label for="invoice_business_city" class="form-label">{{ __('business.city') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-map-marker"></i>
                    </span>
                    <input type="text" name="invoice_business_city" id="invoice_business_city"
                        class="form-control form-control-sm" placeholder="{{ __('business.city') }}" 
                        required value="{{ $settings['invoice_business_city'] }}">
                </div>
            </div>
        </div>

        
        <div class="col-4">
            <div class="mb-3">
                <label for="invoice_business_country" class="form-label">{{ __('business.country') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-globe"></i>
                    </span>
                    <input type="text" name="invoice_business_country" id="invoice_business_country"
                        class="form-control form-control-sm" placeholder="{{ __('business.country') }}" 
                        required value="{{ $settings['invoice_business_country'] }}">
                </div>
            </div>
        </div>

        
        <div class="col-4">
            <div class="mb-3">
                <label for="package_expiry_alert_days" class="form-label">{{ __('superadmin::lang.package_expiry_alert_days') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-exclamation-triangle"></i>
                    </span>
                    <input type="number" name="package_expiry_alert_days" id="package_expiry_alert_days"
                        class="form-control form-control-sm" placeholder="{{ __('superadmin::lang.package_expiry_alert_days') }}" 
                        required value="{{ $settings['package_expiry_alert_days'] }}">
                </div>
            </div>
        </div>

        <div class="clearfix"></div>

        
        <div class="col-4">
            <div class="mb-3 form-check">
                <input type="checkbox" name="enable_business_based_username" id="enable_business_based_username" value="1"
                    class="form-check-input input-icheck" {{ $settings['enable_business_based_username'] ? 'checked' : '' }}>
                <label class="form-check-label" for="enable_business_based_username">{{ __('superadmin::lang.enable_business_based_username') }}</label>
                <p class="form-text">{{ __('superadmin::lang.business_based_username_help') }}</p>
            </div>
        </div>

        
        <div class="col-12">
            <p class="form-text">
                <i>{!! __('superadmin::lang.version_info', ['version' => $superadmin_version]) !!}</i>
            </p>
        </div>

    </div>
</div>
