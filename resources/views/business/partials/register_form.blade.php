@if(empty($is_admin))
    <h3 class="fs-5 fw-semibold">@lang('business.business')</h3>
@endif
<input type="hidden" name="language" value="{{ request()->lang }}">


<fieldset class="row gx-3 gy-2">
<legend class="col-12">@lang('business.business_details'):</legend>

<div class="col-md-12">
    <div class="mb-3">
        <label for="name" class="form-label">{{ __('business.business_name') }}:*</label>

        <div class="input-group input-group-sm">
            <span class="input-group-text">
                <i class="fa fa-suitcase"></i>
            </span>
          
            <input type="text" name="name" id="name" class="form-control form-control-sm" placeholder="{{ __('business.business_name') }}" required>

        </div>
    </div>
</div>
        
<div class="col-md-6">
    <div class="mb-3">
    <label for="start_date" class="form-label">{{ __('business.start_date') }}:</label>

    <div class="input-group input-group-sm">
        <span class="input-group-text">
            <i class="fa fa-calendar"></i>
        </span>
        <input type="text" name="start_date" id="start_date" class="form-control form-control-sm start-date-picker" placeholder="{{ __('business.start_date') }}" readonly>

    </div>
    </div>
</div>

<div class="col-md-6">
    <div class="mb-3">
    <label for="currency_id" class="form-label">{{ __('business.currency') }}:*</label>

    <div class="input-group input-group-sm">
        <span class="input-group-text">
            <i class="fas fa-money-bill-alt"></i>
        </span>
        <select name="currency_id" id="currency_id" class="form-select form-select-sm select2_register" required>
         <option value="">{{ __('business.currency_placeholder') }}</option>
        @foreach ($currencies as $key => $currency)
        <option value="{{ $key }}">{{ $currency }}</option>
        @endforeach
         </select>

    </div>
    </div>
</div>

<div class="col-md-4">
    <div class="mb-3">
        <label for="business_logo" class="form-label">{{ __('business.upload_logo') }}:</label>
    <input type="file" name="business_logo" id="business_logo" class="form-control form-control-sm" accept="image/*">

    </div>
</div>

<div class="col-md-6">
    <div class="mb-3">
        <label for="website" class="form-label">{{ __('lang_v1.website') }}:</label>
        <div class="input-group input-group-sm">
            <span class="input-group-text">
                <i class="fa fa-globe"></i>
            </span>
            <input type="text" name="website" id="website" class="form-control form-control-sm" placeholder="{{ __('lang_v1.website') }}">
        </div>
    </div>
</div>


<div class="col-md-6">
    <div class="mb-3">
        <label for="mobile" class="form-label">{{ __('lang_v1.business_telephone') }}:</label>
        <div class="input-group input-group-sm">
            <span class="input-group-text">
                <i class="fa fa-phone"></i>
            </span>
            <input type="text" name="mobile" id="mobile" class="form-control form-control-sm" placeholder="{{ __('lang_v1.business_telephone') }}">
        </div>
    </div>
</div>


<div class="col-md-6">
    <div class="mb-3">
        <label for="alternate_number" class="form-label">{{ __('business.alternate_number') }}:</label>
        <div class="input-group input-group-sm">
            <span class="input-group-text">
                <i class="fa fa-phone"></i>
            </span>
            <input type="text" name="alternate_number" id="alternate_number" class="form-control form-control-sm" placeholder="{{ __('business.alternate_number') }}">
        </div>
    </div>
</div>


<div class="col-md-6">
    <div class="mb-3">
        <label for="country" class="form-label">{{ __('business.country') }}:*</label>
        <div class="input-group input-group-sm">
            <span class="input-group-text">
                <i class="fa fa-globe"></i>
            </span>
            <input type="text" name="country" id="country" class="form-control form-control-sm" placeholder="{{ __('business.country') }}" required>
        </div>
    </div>
</div>


<div class="col-md-6">
    <div class="mb-3">
        <label for="state" class="form-label">{{ __('business.state') }}:*</label>
        <div class="input-group input-group-sm">
            <span class="input-group-text">
                <i class="fa fa-map-marker"></i>
            </span>
            <input type="text" name="state" id="state" class="form-control form-control-sm" placeholder="{{ __('business.state') }}" required>
        </div>
    </div>
</div>


<div class="col-md-6">
    <div class="mb-3">
        <label for="city" class="form-label">{{ __('business.city') }}:*</label>
        <div class="input-group input-group-sm">
            <span class="input-group-text">
                <i class="fa fa-map-marker"></i>
            </span>
            <input type="text" name="city" id="city" class="form-control form-control-sm" placeholder="{{ __('business.city') }}" required>
        </div>
    </div>
</div>


<div class="col-md-6">
    <div class="mb-3">
        <label for="zip_code" class="form-label">{{ __('business.zip_code') }}:*</label>
        <div class="input-group input-group-sm">
            <span class="input-group-text">
                <i class="fa fa-map-marker"></i>
            </span>
            <input type="text" name="zip_code" id="zip_code" class="form-control form-control-sm" placeholder="{{ __('business.zip_code_placeholder') }}" required>
        </div>
    </div>
</div>

<div class="col-md-6">
    <div class="mb-3">
        <label for="landmark" class="form-label">{{ __('business.landmark') }}:*</label>
        <div class="input-group input-group-sm">
            <span class="input-group-text">
                <i class="fa fa-map-marker"></i>
            </span>
            <input type="text" name="landmark" id="landmark" class="form-control form-control-sm" placeholder="{{ __('business.landmark') }}" required>
        </div>
    </div>
</div>

<div class="col-md-6">
    <div class="mb-3">
        <label for="time_zone" class="form-label">{{ __('business.time_zone') }}:*</label>
        <div class="input-group input-group-sm">
            <span class="input-group-text">
                <i class="fas fa-clock"></i>
            </span>
            <select name="time_zone" id="time_zone" class="form-select form-select-sm select2_register" required>
                <option value="">{{ __('business.time_zone') }}</option>
                @foreach ($timezone_list as $key => $value)
                    <option value="{{ $key }}" {{ config('app.timezone') == $key ? 'selected' : '' }}>{{ $value }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>


</fieldset>


@if(empty($is_admin))
    <h3 class="fs-5 fw-semibold">@lang('business.business_settings')</h3>

    <fieldset class="row gx-3 gy-2">
        <legend class="col-12">@lang('business.business_settings'):</legend>

        <div class="col-md-6">
            <div class="mb-3">
                <label for="tax_label_1" class="form-label">{{ __('business.tax_1_name') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-info"></i>
                    </span>
                    <input type="text" name="tax_label_1" id="tax_label_1" class="form-control form-control-sm" placeholder="{{ __('business.tax_1_placeholder') }}">
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="mb-3">
                <label for="tax_number_1" class="form-label">{{ __('business.tax_1_no') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-info"></i>
                    </span>
                    <input type="text" name="tax_number_1" id="tax_number_1" class="form-control form-control-sm">
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="mb-3">
                <label for="tax_label_2" class="form-label">{{ __('business.tax_2_name') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-info"></i>
                    </span>
                    <input type="text" name="tax_label_2" id="tax_label_2" class="form-control form-control-sm" placeholder="{{ __('business.tax_1_placeholder') }}">
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="mb-3">
                <label for="tax_number_2" class="form-label">{{ __('business.tax_2_no') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-info"></i>
                    </span>
                    <input type="text" name="tax_number_2" id="tax_number_2" class="form-control form-control-sm">
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="mb-3">
                <label for="fy_start_month" class="form-label">{{ __('business.fy_start_month') }}:*</label> 
                @show_tooltip(__('tooltip.fy_start_month'))
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-calendar"></i>
                    </span>
                    <select name="fy_start_month" id="fy_start_month" class="form-select form-select-sm select2_register" required style="width:100%;">
                        @foreach ($months as $key => $month)
                            <option value="{{ $key }}">{{ $month }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="col-sm-6">
            <div class="mb-3">
                <label for="accounting_method" class="form-label">{{ __('business.accounting_method') }}:*</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-calculator"></i>
                    </span>
                    <select name="accounting_method" id="accounting_method" class="form-select form-select-sm select2_register" required style="width:100%;">
                        @foreach ($accounting_methods as $key => $method)
                            <option value="{{ $key }}">{{ $method }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </fieldset>
@endif



@if(empty($is_admin))
    <h3 class="fs-5 fw-semibold">@lang('business.owner')</h3>
@endif

<fieldset class="row gx-3 gy-2">
<legend class="col-12">@lang('business.owner_info')</legend>

<div class="col-md-4">
    <div class="mb-3">
        <label for="surname" class="form-label">{{ __('business.prefix') }}:</label>
        <div class="input-group input-group-sm">
            <span class="input-group-text">
                <i class="fa fa-info"></i>
            </span>
            <input type="text" name="surname" id="surname" class="form-control form-control-sm" placeholder="{{ __('business.prefix_placeholder') }}">
        </div>
    </div>
</div>

<div class="col-md-4">
    <div class="mb-3">
        <label for="first_name" class="form-label">{{ __('business.first_name') }}:*</label>
        <div class="input-group input-group-sm">
            <span class="input-group-text">
                <i class="fa fa-info"></i>
            </span>
            <input type="text" name="first_name" id="first_name" class="form-control form-control-sm" placeholder="{{ __('business.first_name') }}" required>
        </div>
    </div>
</div>

<div class="col-md-4">
    <div class="mb-3">
        <label for="last_name" class="form-label">{{ __('business.last_name') }}:</label>
        <div class="input-group input-group-sm">
            <span class="input-group-text">
                <i class="fa fa-info"></i>
            </span>
            <input type="text" name="last_name" id="last_name" class="form-control form-control-sm" placeholder="{{ __('business.last_name') }}">
        </div>
    </div>
</div>

<div class="col-md-6">
    <div class="mb-3">
        <label for="username" class="form-label">{{ __('business.username') }}:*</label>
        <div class="input-group input-group-sm">
            <span class="input-group-text">
                <i class="fa fa-user"></i>
            </span>
            <input type="text" name="username" id="username" class="form-control form-control-sm" placeholder="{{ __('business.username') }}" required>
        </div>
    </div>
</div>

<div class="col-md-6">
    <div class="mb-3">
        <label for="email" class="form-label">{{ __('business.email') }}:</label>
        <div class="input-group input-group-sm">
            <span class="input-group-text">
                <i class="fa fa-envelope"></i>
            </span>
            <input type="text" name="email" id="email" class="form-control form-control-sm" placeholder="{{ __('business.email') }}">
        </div>
    </div>
</div>

<div class="col-md-6">
    <div class="mb-3">
        <label for="password" class="form-label">{{ __('business.password') }}:*</label>
        <div class="input-group input-group-sm">
            <span class="input-group-text">
                <i class="fa fa-lock"></i>
            </span>
            <input type="password" name="password" id="password" class="form-control form-control-sm" placeholder="{{ __('business.password') }}" required>
        </div>
    </div>
</div>

<div class="col-md-6">
    <div class="mb-3">
        <label for="confirm_password" class="form-label">{{ __('business.confirm_password') }}:*</label>
        <div class="input-group input-group-sm">
            <span class="input-group-text">
                <i class="fa fa-lock"></i>
            </span>
            <input type="password" name="confirm_password" id="confirm_password" class="form-control form-control-sm" placeholder="{{ __('business.confirm_password') }}" required>
        </div>
    </div>
</div>

<div class="col-md-6">
    @if(!empty($system_settings['superadmin_enable_register_tc']))
        <div class="mb-3">
            <div class="form-check">
                <input id="accept_tc" type="checkbox" name="accept_tc" class="form-check-input" required>
                <label class="form-check-label" for="accept_tc">
                    <a class="terms_condition cursor-pointer text-decoration-underline" data-bs-toggle="modal"
                        data-bs-target="#tc_modal">
                        @lang('lang_v1.accept_terms_and_conditions')
                    </a>
                </label>
            </div>
        </div>
        @include('business.partials.terms_conditions')
    @endif
</div>

</fieldset>
