<div class="pos-tab-content">
    <div class="row">

        <div class="col-6">
            <div class="mb-3 form-check">
                <input type="checkbox" name="enable_offline_payment" id="enable_offline_payment" value="1"
                    class="form-check-input input-icheck" {{ !empty($settings['enable_offline_payment']) ? 'checked' : '' }}>
                <label class="form-check-label" for="enable_offline_payment">@lang('superadmin::lang.enable_offline_payment')</label>
            </div>
        </div>


        <div class="col-6">
            <div class="mb-3">
                <label for="offline_payment_details" class="form-label">@lang('superadmin::lang.offline_payment_details'):</label>
                @show_tooltip(__('superadmin::lang.offline_payment_details_tooltip'))
                <textarea name="offline_payment_details" id="offline_payment_details" class="form-control form-control-sm"
                    placeholder="@lang('superadmin::lang.offline_payment_details')" rows="3">
                    {{ old('offline_payment_details', $settings['offline_payment_details'] ?? '') }}
                </textarea>
            </div>
        </div>
    </div>

    <div class="row">
        <h4 class="fs-6 fw-semibold">Stripe:</h4>
        <div class="col-4">
            <div class="mb-3">
                <label for="STRIPE_PUB_KEY" class="form-label">@lang('superadmin::lang.stripe_pub_key'):</label>
                <input type="text" name="STRIPE_PUB_KEY" id="STRIPE_PUB_KEY" class="form-control form-control-sm"
                    value="{{ old('STRIPE_PUB_KEY', $default_values['STRIPE_PUB_KEY']) }}"
                    placeholder="@lang('superadmin::lang.stripe_pub_key')">
            </div>
        </div>
        <div class="col-4">
            <div class="mb-3">
                <label for="STRIPE_SECRET_KEY" class="form-label">@lang('superadmin::lang.stripe_secret_key'):</label>
                <input type="text" name="STRIPE_SECRET_KEY" id="STRIPE_SECRET_KEY" class="form-control form-control-sm"
                    value="{{ old('STRIPE_SECRET_KEY', $default_values['STRIPE_SECRET_KEY']) }}"
                    placeholder="@lang('superadmin::lang.stripe_secret_key')">
            </div>
        </div>
    </div>

    <div class="clearfix"></div>

    <div class="row">
        <h4 class="fs-6 fw-semibold">Paypal:</h4>

        <div class="col-6">
            <div class="mb-3">
                <label for="PAYPAL_MODE" class="form-label">@lang('superadmin::lang.paypal_mode'):</label>
                <select name="PAYPAL_MODE" id="PAYPAL_MODE" class="form-select form-select-sm">
                    <option value="live"
                        {{ old('PAYPAL_MODE', $default_values['PAYPAL_MODE']) == 'live' ? 'selected' : '' }}>Live
                    </option>
                    <option value="sandbox"
                        {{ old('PAYPAL_MODE', $default_values['PAYPAL_MODE']) == 'sandbox' ? 'selected' : '' }}>Sandbox
                    </option>
                </select>
            </div>
        </div>

        <div class="clearfix"></div>


        <div class="col-4">
            <div class="mb-3">
                <label for="PAYPAL_SANDBOX_API_USERNAME" class="form-label">@lang('superadmin::lang.paypal_sandbox_api_username'):</label>
                <input type="text" name="PAYPAL_SANDBOX_API_USERNAME" id="PAYPAL_SANDBOX_API_USERNAME"
                    class="form-control form-control-sm"
                    value="{{ old('PAYPAL_SANDBOX_API_USERNAME', $default_values['PAYPAL_SANDBOX_API_USERNAME']) }}"
                    placeholder="@lang('superadmin::lang.paypal_sandbox_api_username')">
            </div>
        </div>
        <div class="col-4">
            <div class="mb-3">
                <label for="PAYPAL_SANDBOX_API_PASSWORD" class="form-label">@lang('superadmin::lang.paypal_sandbox_api_password'):</label>
                <input type="text" name="PAYPAL_SANDBOX_API_PASSWORD" id="PAYPAL_SANDBOX_API_PASSWORD"
                    class="form-control form-control-sm"
                    value="{{ old('PAYPAL_SANDBOX_API_PASSWORD', $default_values['PAYPAL_SANDBOX_API_PASSWORD']) }}"
                    placeholder="@lang('superadmin::lang.paypal_sandbox_api_password')">
            </div>
        </div>
        <div class="col-4">
            <div class="mb-3">
                <label for="PAYPAL_SANDBOX_API_SECRET" class="form-label">@lang('superadmin::lang.paypal_sandbox_api_secret'):</label>
                <input type="text" name="PAYPAL_SANDBOX_API_SECRET" id="PAYPAL_SANDBOX_API_SECRET"
                    class="form-control form-control-sm"
                    value="{{ old('PAYPAL_SANDBOX_API_SECRET', $default_values['PAYPAL_SANDBOX_API_SECRET']) }}"
                    placeholder="@lang('superadmin::lang.paypal_sandbox_api_secret')">
            </div>
        </div>

        <div class="clearfix"></div>


        <div class="col-4">
            <div class="mb-3">
                <label for="PAYPAL_LIVE_API_USERNAME" class="form-label">@lang('superadmin::lang.paypal_live_api_username'):</label>
                <input type="text" name="PAYPAL_LIVE_API_USERNAME" id="PAYPAL_LIVE_API_USERNAME" class="form-control form-control-sm"
                    value="{{ old('PAYPAL_LIVE_API_USERNAME', $default_values['PAYPAL_LIVE_API_USERNAME']) }}"
                    placeholder="@lang('superadmin::lang.paypal_live_api_username')">
            </div>
        </div>
        <div class="col-4">
            <div class="mb-3">
                <label for="PAYPAL_LIVE_API_PASSWORD" class="form-label">@lang('superadmin::lang.paypal_live_api_password'):</label>
                <input type="text" name="PAYPAL_LIVE_API_PASSWORD" id="PAYPAL_LIVE_API_PASSWORD" class="form-control form-control-sm"
                    value="{{ old('PAYPAL_LIVE_API_PASSWORD', $default_values['PAYPAL_LIVE_API_PASSWORD']) }}"
                    placeholder="@lang('superadmin::lang.paypal_live_api_password')">
            </div>
        </div>
        <div class="col-4">
            <div class="mb-3">
                <label for="PAYPAL_LIVE_API_SECRET" class="form-label">@lang('superadmin::lang.paypal_live_api_secret'):</label>
                <input type="text" name="PAYPAL_LIVE_API_SECRET" id="PAYPAL_LIVE_API_SECRET" class="form-control form-control-sm"
                    value="{{ old('PAYPAL_LIVE_API_SECRET', $default_values['PAYPAL_LIVE_API_SECRET']) }}"
                    placeholder="@lang('superadmin::lang.paypal_live_api_secret')">
            </div>
        </div>
    </div>

    <div class="clearfix"></div>

    <div class="row">
        <h4 class="fs-6 fw-semibold">Razorpay: <small>(For INR India)</small></h4>
        <div class="col-4">
            <div class="mb-3">
                <label for="RAZORPAY_KEY_ID" class="form-label">Key ID:</label>
                <input type="text" name="RAZORPAY_KEY_ID" id="RAZORPAY_KEY_ID" class="form-control form-control-sm"
                    value="{{ old('RAZORPAY_KEY_ID', $default_values['RAZORPAY_KEY_ID']) }}">
            </div>
        </div>
        <div class="col-4">
            <div class="mb-3">
                <label for="RAZORPAY_KEY_SECRET" class="form-label">Key Secret:</label>
                <input type="text" name="RAZORPAY_KEY_SECRET" id="RAZORPAY_KEY_SECRET" class="form-control form-control-sm"
                    value="{{ old('RAZORPAY_KEY_SECRET', $default_values['RAZORPAY_KEY_SECRET']) }}">
            </div>
        </div>
    </div>

    <div class="clearfix"></div>

    <div class="row">
        <h4 class="fs-6 fw-semibold">Pesapal: <small>(For KES currency)</small></h4>
        <div class="col-4">
            <div class="mb-3">
                <label for="PESAPAL_CONSUMER_KEY" class="form-label">Consumer Key:</label>
                <input type="text" name="PESAPAL_CONSUMER_KEY" id="PESAPAL_CONSUMER_KEY" class="form-control form-control-sm"
                    value="{{ old('PESAPAL_CONSUMER_KEY', $default_values['PESAPAL_CONSUMER_KEY']) }}">
            </div>
        </div>
        <div class="col-4">
            <div class="mb-3">
                <label for="PESAPAL_CONSUMER_SECRET" class="form-label">Consumer Secret:</label>
                <input type="text" name="PESAPAL_CONSUMER_SECRET" id="PESAPAL_CONSUMER_SECRET"
                    class="form-control form-control-sm"
                    value="{{ old('PESAPAL_CONSUMER_SECRET', $default_values['PESAPAL_CONSUMER_SECRET']) }}">
            </div>
        </div>
        <div class="col-4">
            <div class="mb-3">
                <label for="PESAPAL_LIVE" class="form-label">Is Live?</label>
                <select name="PESAPAL_LIVE" id="PESAPAL_LIVE" class="form-select form-select-sm">
                    <option value="false"
                        {{ old('PESAPAL_LIVE', $default_values['PESAPAL_LIVE']) == 'false' ? 'selected' : '' }}>False
                    </option>
                    <option value="true"
                        {{ old('PESAPAL_LIVE', $default_values['PESAPAL_LIVE']) == 'true' ? 'selected' : '' }}>True
                    </option>
                </select>
            </div>
        </div>
    </div>

    <div class="clearfix"></div>

    <div class="row">
        <h4 class="fs-6 fw-semibold">Flutterwave:</h4>
        <div class="col-4">
            <div class="mb-3">
                <label for="FLUTTERWAVE_PUBLIC_KEY" class="form-label">Public key:</label>
                <input type="text" name="FLUTTERWAVE_PUBLIC_KEY" id="FLUTTERWAVE_PUBLIC_KEY" class="form-control form-control-sm"
                    value="{{ old('FLUTTERWAVE_PUBLIC_KEY', $default_values['FLUTTERWAVE_PUBLIC_KEY']) }}">
            </div>
        </div>
        <div class="col-4">
            <div class="mb-3">
                <label for="FLUTTERWAVE_SECRET_KEY" class="form-label">Secret key:</label>
                <input type="text" name="FLUTTERWAVE_SECRET_KEY" id="FLUTTERWAVE_SECRET_KEY" class="form-control form-control-sm"
                    value="{{ old('FLUTTERWAVE_SECRET_KEY', $default_values['FLUTTERWAVE_SECRET_KEY']) }}">
            </div>
        </div>
        <div class="col-4">
            <div class="mb-3">
                <label for="FLUTTERWAVE_ENCRYPTION_KEY" class="form-label">Encryption key:</label>
                <input type="text" name="FLUTTERWAVE_ENCRYPTION_KEY" id="FLUTTERWAVE_ENCRYPTION_KEY"
                    class="form-control form-control-sm"
                    value="{{ old('FLUTTERWAVE_ENCRYPTION_KEY', $default_values['FLUTTERWAVE_ENCRYPTION_KEY']) }}">
            </div>
        </div>
        <div class="col-12">
            <p class="form-text">
                <a href="https://support.flutterwave.com/en/articles/3632719-accepted-currencies" target="_blank">
                    @lang('superadmin::lang.flutterwave_help_text')
                </a>
            </p>
        </div>
    </div>

    <div class="clearfix"></div>

    <div class="col-12">
        <p class="form-text"><i>@lang('superadmin::lang.payment_gateway_help')</i></p>
    </div>
</div>
