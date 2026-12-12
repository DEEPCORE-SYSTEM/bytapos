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
        <label for="state" class="form-label">{{ __('business.region') }}:*</label>
        <div class="input-group input-group-sm">
            <span class="input-group-text">
                <i class="fa fa-map-marker"></i>
            </span>
            <input type="text" name="state" id="state" class="form-control form-control-sm" placeholder="{{ __('business.region') }}" required>
        </div>
    </div>
</div>


<div class="col-md-6">
    <div class="mb-3">
        <label for="city" class="form-label">{{ __('business.province') }}:*</label>
        <div class="input-group input-group-sm">
            <span class="input-group-text">
                <i class="fa fa-map-marker"></i>
            </span>
            <input type="text" name="city" id="city" class="form-control form-control-sm" placeholder="{{ __('business.province') }}" required>
        </div>
    </div>
</div>


<div class="col-md-6">
    <div class="mb-3">
        <label for="district" class="form-label">{{ __('business.district') }}:*</label>
        <div class="input-group input-group-sm">
            <span class="input-group-text">
                <i class="fa fa-map-marker"></i>
            </span>
            <input type="text" name="district" id="district" class="form-control form-control-sm" placeholder="{{ __('business.district') }}" required>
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
        <label for="address_line" class="form-label">{{ __('business.address') }}:*</label>
        <div class="input-group input-group-sm">
            <span class="input-group-text">
                <i class="fa fa-map-marker"></i>
            </span>
            <input type="text" name="address_line" id="address_line" class="form-control form-control-sm" placeholder="{{ __('business.address') }}" required>
        </div>
        {{-- Sin columna "distrito" en BD: se guarda "Dirección, Distrito" en landmark --}}
        <input type="hidden" name="landmark" id="landmark">
    </div>
</div>
<script>
    (function () {
        function syncLandmark() {
            var address = (document.getElementById('address_line') || {}).value || '';
            var district = (document.getElementById('district') || {}).value || '';
            var landmark = document.getElementById('landmark');
            if (landmark) {
                landmark.value = [address.trim(), district.trim()].filter(Boolean).join(', ');
            }
        }
        document.addEventListener('input', function (e) {
            if (e.target && (e.target.id === 'address_line' || e.target.id === 'district')) {
                syncLandmark();
            }
        });
    })();
</script>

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
            <input type="password" name="password" id="password" class="form-control form-control-sm" placeholder="{{ __('business.password') }}" autocomplete="new-password" aria-describedby="pwd_requirements" required>
            <button type="button" class="btn btn-outline-secondary pwd-toggle" data-target="#password" title="{{ __('business.pwd_toggle') }}" aria-label="{{ __('business.pwd_toggle') }}">
                <i class="fa fa-eye"></i>
            </button>
        </div>
        <div id="pwd_requirements" class="pwd-requirements mt-2" aria-live="polite">
            <div class="small fw-semibold text-muted mb-1">{{ __('business.pwd_requirements') }}</div>
            <ul class="list-unstyled small mb-2">
                <li data-rule="length"><i class="fa fa-times-circle"></i> <span class="pwd-missing">{{ __('business.pwd_missing') }}:</span> {{ __('business.pwd_rule_length') }}</li>
                <li data-rule="case"><i class="fa fa-times-circle"></i> <span class="pwd-missing">{{ __('business.pwd_missing') }}:</span> {{ __('business.pwd_rule_case') }}</li>
                <li data-rule="number"><i class="fa fa-times-circle"></i> <span class="pwd-missing">{{ __('business.pwd_missing') }}:</span> {{ __('business.pwd_rule_number') }}</li>
                <li data-rule="symbol"><i class="fa fa-times-circle"></i> <span class="pwd-missing">{{ __('business.pwd_missing') }}:</span> {{ __('business.pwd_rule_symbol') }}</li>
            </ul>
            <div class="d-flex align-items-center gap-2 small">
                <span class="text-muted">{{ __('business.pwd_strength') }}:</span>
                <div class="progress flex-grow-1" style="height: 6px;">
                    <div class="progress-bar pwd-strength-bar" role="progressbar" style="width: 0%"></div>
                </div>
                <span class="pwd-strength-label text-muted" style="min-width: 48px;"></span>
            </div>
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
            <input type="password" name="confirm_password" id="confirm_password" class="form-control form-control-sm" placeholder="{{ __('business.confirm_password') }}" autocomplete="new-password" required>
            <button type="button" class="btn btn-outline-secondary pwd-toggle" data-target="#confirm_password" title="{{ __('business.pwd_toggle') }}" aria-label="{{ __('business.pwd_toggle') }}">
                <i class="fa fa-eye"></i>
            </button>
        </div>
        <div id="pwd_match" class="small mt-2 d-none" aria-live="polite"></div>
    </div>
</div>

<style>
    .pwd-requirements li { color: #dc3545; transition: color .15s; }
    .pwd-requirements li.ok { color: #198754; }
    .pwd-requirements li.ok .pwd-missing { display: none; }
</style>
<script>
(function () {
    // Mismas reglas que Password::defaults() en AppServiceProvider (min 8, mayús/minús, número, símbolo).
    var TXT = {
        weak: @json(__('business.pwd_weak')),
        medium: @json(__('business.pwd_medium')),
        strong: @json(__('business.pwd_strong')),
        match: @json(__('business.pwd_match')),
        noMatch: @json(__('business.pwd_no_match')),
        notValid: @json(__('business.pwd_not_valid'))
    };
    var RULES = {
        length: function (v) { return Array.from(v).length >= 8; },
        'case': function (v) { return /\p{Ll}/u.test(v) && /\p{Lu}/u.test(v); },
        number: function (v) { return /\p{N}/u.test(v); },
        symbol: function (v) { return /[\p{Z}\p{S}\p{P}]/u.test(v); }
    };

    function init() {
        var pwd = document.getElementById('password');
        var conf = document.getElementById('confirm_password');
        var box = document.getElementById('pwd_requirements');
        var matchBox = document.getElementById('pwd_match');
        if (!pwd || !conf || !box) return;
        var form = pwd.form;
        var bar = box.querySelector('.pwd-strength-bar');
        var label = box.querySelector('.pwd-strength-label');

        function checkPassword() {
            var v = pwd.value, passed = 0;
            Object.keys(RULES).forEach(function (rule) {
                var ok = RULES[rule](v);
                if (ok) passed++;
                var li = box.querySelector('li[data-rule="' + rule + '"]');
                li.classList.toggle('ok', ok);
                li.querySelector('i').className = ok ? 'fa fa-check-circle' : 'fa fa-times-circle';
            });
            var pct = v.length ? passed * 25 : 0;
            bar.style.width = pct + '%';
            bar.className = 'progress-bar pwd-strength-bar ' + (passed === 4 ? 'bg-success' : passed >= 2 ? 'bg-warning' : 'bg-danger');
            label.textContent = v.length ? (passed === 4 ? TXT.strong : passed >= 2 ? TXT.medium : TXT.weak) : '';
            label.className = 'pwd-strength-label ' + (passed === 4 ? 'text-success' : passed >= 2 ? 'text-warning' : 'text-danger');
            return passed === 4;
        }

        function checkMatch() {
            if (!conf.value) { matchBox.classList.add('d-none'); return false; }
            var ok = conf.value === pwd.value;
            matchBox.classList.remove('d-none');
            matchBox.className = 'small mt-2 ' + (ok ? 'text-success' : 'text-danger');
            matchBox.innerHTML = '<i class="fa ' + (ok ? 'fa-check-circle' : 'fa-times-circle') + '"></i> ' + (ok ? TXT.match : TXT.noMatch);
            return ok;
        }

        pwd.addEventListener('input', function () { checkPassword(); checkMatch(); });
        conf.addEventListener('input', checkMatch);

        document.querySelectorAll('.pwd-toggle').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.querySelector(btn.getAttribute('data-target'));
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.querySelector('i').className = show ? 'fa fa-eye-slash' : 'fa fa-eye';
            });
        });

        // Bloquea el envío (antes que jQuery Validate) si la contraseña no cumple o no coincide.
        if (form) {
            document.addEventListener('submit', function (e) {
                if (e.target !== form) return;
                var validPwd = checkPassword();
                var validMatch = checkMatch();
                if (validPwd && validMatch) return;
                e.preventDefault();
                e.stopImmediatePropagation();
                if (!conf.value) { matchBox.classList.remove('d-none'); matchBox.className = 'small mt-2 text-danger'; matchBox.innerHTML = '<i class="fa fa-times-circle"></i> ' + TXT.noMatch; }
                var target = validPwd ? conf : pwd;
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                target.focus({ preventScroll: true });
                if (window.toastr) toastr.error(TXT.notValid);
            }, true);
        }

        checkPassword();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
</script>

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
