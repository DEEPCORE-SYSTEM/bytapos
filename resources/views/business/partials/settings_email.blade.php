<div class="pos-tab-content">
    <div class="row">
        
        @if(!empty($allow_superadmin_email_settings))
            <div class="col-12">
                <div class="mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="email_settings[use_superadmin_settings]"
                               value="1" id="use_superadmin_settings"
                               {{ !empty($email_settings['use_superadmin_settings']) ? 'checked' : '' }}>
                        <label class="form-check-label" for="use_superadmin_settings">{{ __('lang_v1.use_superadmin_email_settings') }}</label>
                    </div>
                </div>
            </div>
        @endif

        
        <div id="toggle_visibility"
             class="col-12 {{ !empty($email_settings['use_superadmin_settings']) ? 'd-none' : '' }}">
            <div class="row g-3">
            <div class="col-12 col-md-6 col-xl-4">
                <div class="mb-3">
                    <label for="mail_driver" class="form-label">{{ __('lang_v1.mail_driver') }}:</label>
                    <select name="email_settings[mail_driver]" id="mail_driver" class="form-select form-select-sm">
                        @foreach($mail_drivers as $driver)
                            <option value="{{ $driver }}" 
                                {{ (!empty($email_settings['mail_driver']) && $email_settings['mail_driver'] == $driver) ? 'selected' : '' }}>
                                {{ $driver }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            
            <div class="col-12 col-md-6 col-xl-4">
                <div class="mb-3">
                    <label for="mail_host" class="form-label">{{ __('lang_v1.mail_host') }}:</label>
                    <input type="text" name="email_settings[mail_host]" id="mail_host"
                           value="{{ $email_settings['mail_host'] ?? '' }}" 
                           class="form-control form-control-sm" placeholder="{{ __('lang_v1.mail_host') }}">
                </div>
            </div>

            <div class="col-12 col-md-6 col-xl-4">
                <div class="mb-3">
                    <label for="mail_port" class="form-label">{{ __('lang_v1.mail_port') }}:</label>
                    <input type="text" name="email_settings[mail_port]" id="mail_port"
                           value="{{ $email_settings['mail_port'] ?? '' }}" 
                           class="form-control form-control-sm" placeholder="{{ __('lang_v1.mail_port') }}">
                </div>
            </div>

            <div class="col-12 col-md-6 col-xl-4">
                <div class="mb-3">
                    <label for="mail_username" class="form-label">{{ __('lang_v1.mail_username') }}:</label>
                    <input type="text" name="email_settings[mail_username]" id="mail_username" autocomplete="section-smtp username"
                           value="{{ $email_settings['mail_username'] ?? '' }}" 
                           class="form-control form-control-sm" placeholder="{{ __('lang_v1.mail_username') }}">
                </div>
            </div>

            <div class="col-12 col-md-6 col-xl-4">
                <div class="mb-3">
                    <label for="mail_password" class="form-label">{{ __('lang_v1.mail_password') }}:</label>
                    <input type="password" name="email_settings[mail_password]" id="mail_password" autocomplete="section-smtp current-password"
                           value="{{ $email_settings['mail_password'] ?? '' }}" 
                           class="form-control form-control-sm" placeholder="{{ __('lang_v1.mail_password') }}">
                </div>
            </div>

            <div class="col-12 col-md-6 col-xl-4">
                <div class="mb-3">
                    <label for="mail_encryption" class="form-label">{{ __('lang_v1.mail_encryption') }}:</label>
                    <input type="text" name="email_settings[mail_encryption]" id="mail_encryption"
                           value="{{ $email_settings['mail_encryption'] ?? '' }}" 
                           class="form-control form-control-sm" placeholder="{{ __('lang_v1.mail_encryption_place') }}">
                </div>
            </div>

            
            <div class="col-12 col-md-6 col-xl-4">
                <div class="mb-3">
                    <label for="mail_from_address" class="form-label">{{ __('lang_v1.mail_from_address') }}:</label>
                    <input type="email" name="email_settings[mail_from_address]" id="mail_from_address"
                           value="{{ $email_settings['mail_from_address'] ?? '' }}" 
                           class="form-control form-control-sm" placeholder="{{ __('lang_v1.mail_from_address') }}">
                </div>
            </div>

            <div class="col-12 col-md-6 col-xl-4">
                <div class="mb-3">
                    <label for="mail_from_name" class="form-label">{{ __('lang_v1.mail_from_name') }}:</label>
                    <input type="text" name="email_settings[mail_from_name]" id="mail_from_name"
                           value="{{ $email_settings['mail_from_name'] ?? '' }}"
                           class="form-control form-control-sm" placeholder="{{ __('lang_v1.mail_from_name') }}">
                </div>
            </div>

            <div class="col-12 test_email_btn">
                <button type="button" class="btn btn-sm btn-success float-end" id="test_email_btn">
                    @lang('lang_v1.test_email_configuration')
                </button>
            </div>
            </div>
        </div>
    </div>
</div>
