@extends('layouts.auth2')
@section('title', __('lang_v1.login'))
@section('content')
    @php
        $username = old('username');
        $password = null;
        $demo_types = [];

        if (config('app.env') == 'demo') {
            $username = 'admin';
            $password = '123456';
            $demo_types = [
                'all_in_one' => 'admin',
                'super_market' => 'admin',
                'pharmacy' => 'admin-pharmacy',
                'electronics' => 'admin-electronics',
                'services' => 'admin-services',
                'restaurant' => 'admin-restaurant',
                'superadmin' => 'superadmin',
                'essentials' => 'admin-essentials',
                'manufacturing' => 'manufacturer-demo',
            ];

            if (!empty($_GET['demo_type']) && array_key_exists($_GET['demo_type'], $demo_types)) {
                $username = $demo_types[$_GET['demo_type']];
            }
        }
    @endphp

    <div class="auth-modern-card">
        <div class="auth-card-header">
            <span class="auth-card-kicker">{{ __('home.welcome_message', ['name' => config('app.name', 'POS')]) }}</span>
            <h2 class="auth-card-title">@lang('lang_v1.login')</h2>
            <p class="auth-card-subtitle">
                {{ config('constants.app_title') ?: __('business.sign_in') }}
            </p>
        </div>

        <form method="POST"
            action="{{ route('login') }}@if (!empty(request()->lang)){{ '?lang=' . request()->lang }}@endif"
            id="login-form" class="auth-form-stack">
            {{ csrf_field() }}
            <input type="hidden" name="language" value="{{ old('language', app()->getLocale()) }}">

            <div class="mb-3 auth-form-group {{ $errors->has('username') ? 'has-error' : '' }}">
                <label for="username" class="auth-label">@lang('lang_v1.username')</label>
                <div class="auth-input-shell">
                    <span class="auth-input-icon"><i class="fa fa-user"></i></span>
                    <input id="username" type="text" class="form-control auth-input" name="username"
                        value="{{ $username }}" required autofocus autocomplete="username"
                        placeholder="@lang('lang_v1.username')">
                </div>
                @if ($errors->has('username'))
                    <span class="form-text auth-help-block">
                        <strong>{{ $errors->first('username') }}</strong>
                    </span>
                @endif
            </div>

            <div class="mb-3 auth-form-group {{ $errors->has('password') ? 'has-error' : '' }}">
                <label for="password" class="auth-label">@lang('lang_v1.password')</label>
                <div class="auth-input-shell">
                    <span class="auth-input-icon"><i class="fa fa-lock"></i></span>
                    <input id="password" type="password" class="form-control auth-input" name="password"
                        value="{{ $password }}" required autocomplete="current-password"
                        placeholder="@lang('lang_v1.password')">
                </div>
                @if ($errors->has('password'))
                    <span class="form-text auth-help-block">
                        <strong>{{ $errors->first('password') }}</strong>
                    </span>
                @endif
            </div>

            <div class="auth-form-row">
                <div class="auth-checkbox-wrap">
                    <div class="form-check mb-0">
                        <input id="remember" type="checkbox" class="form-check-input" name="remember"
                            {{ old('remember') ? 'checked' : '' }}>
                        <label class="form-check-label auth-checkbox-label" for="remember">
                            @lang('lang_v1.remember_me')
                        </label>
                    </div>
                </div>

                @if (config('app.env') != 'demo')
                    <a href="{{ route('password.request') }}" class="auth-inline-link">
                        @lang('lang_v1.forgot_your_password')
                    </a>
                @endif
            </div>

            <button type="submit" class="btn auth-submit-btn">@lang('lang_v1.login')</button>
        </form>
    </div>

    @if (config('app.env') == 'demo')
        <div class="auth-modern-card auth-modern-card-secondary">
            <div class="auth-card-header auth-card-header-compact">
                <h3 class="auth-card-title auth-card-title-small fs-6 fw-semibold mb-0">{{ __('lang_v1.demo_shops') }}</h3>
                <p class="auth-card-subtitle">{{ __('lang_v1.demo_shops_subtitle') }}</p>
            </div>

            <div class="auth-demo-grid">
                <a href="?demo_type=all_in_one" class="auth-demo-button demo-login" data-bs-toggle="tooltip"
                    title="{{ __('lang_v1.demo_all_in_one_tooltip') }}" data-admin="{{ $demo_types['all_in_one'] }}">
                    <i class="fas fa-star"></i>
                    <span>{{ __('lang_v1.demo_all_in_one') }}</span>
                </a>
                <a href="?demo_type=pharmacy" class="auth-demo-button demo-login" data-bs-toggle="tooltip"
                    title="{{ __('lang_v1.demo_pharmacy_tooltip') }}" data-admin="{{ $demo_types['pharmacy'] }}">
                    <i class="fas fa-medkit"></i>
                    <span>{{ __('lang_v1.demo_pharmacy') }}</span>
                </a>
                <a href="?demo_type=services" class="auth-demo-button demo-login" data-bs-toggle="tooltip"
                    title="{{ __('lang_v1.demo_services_tooltip') }}"
                    data-admin="{{ $demo_types['services'] }}">
                    <i class="fas fa-wrench"></i>
                    <span>{{ __('lang_v1.demo_services') }}</span>
                </a>
                <a href="?demo_type=electronics" class="auth-demo-button demo-login" data-bs-toggle="tooltip"
                    title="{{ __('lang_v1.demo_electronics_tooltip') }}" data-admin="{{ $demo_types['electronics'] }}">
                    <i class="fas fa-laptop"></i>
                    <span>{{ __('lang_v1.demo_electronics') }}</span>
                </a>
                <a href="?demo_type=super_market" class="auth-demo-button demo-login" data-bs-toggle="tooltip"
                    title="{{ __('lang_v1.demo_super_market_tooltip') }}" data-admin="{{ $demo_types['super_market'] }}">
                    <i class="fas fa-shopping-cart"></i>
                    <span>{{ __('lang_v1.demo_super_market') }}</span>
                </a>
                <a href="?demo_type=restaurant" class="auth-demo-button demo-login" data-bs-toggle="tooltip"
                    title="{{ __('lang_v1.demo_restaurant_tooltip') }}"
                    data-admin="{{ $demo_types['restaurant'] }}">
                    <i class="fas fa-utensils"></i>
                    <span>{{ __('lang_v1.demo_restaurant') }}</span>
                </a>
            </div>

            <div class="auth-demo-divider"></div>

            <div class="auth-card-header auth-card-header-compact">
                <h3 class="auth-card-title auth-card-title-small fs-6 fw-semibold mb-0">{{ __('lang_v1.premium_modules') }}</h3>
            </div>

            <div class="auth-demo-grid">
                <a href="?demo_type=superadmin" class="auth-demo-button demo-login" data-bs-toggle="tooltip"
                    title="{{ __('lang_v1.demo_superadmin_tooltip') }}" data-admin="{{ $demo_types['superadmin'] }}">
                    <i class="fas fa-university"></i>
                    <span>{{ __('lang_v1.demo_superadmin') }}</span>
                </a>
                <a href="?demo_type=essentials" class="auth-demo-button demo-login" data-bs-toggle="tooltip"
                    title="{{ __('lang_v1.demo_essentials_tooltip') }}"
                    data-admin="{{ $demo_types['essentials'] }}">
                    <i class="fas fa-check-circle"></i>
                    <span>{{ __('lang_v1.demo_essentials') }}</span>
                </a>
                <a href="?demo_type=manufacturing" class="auth-demo-button demo-login" data-bs-toggle="tooltip"
                    title="{{ __('lang_v1.demo_manufacturing_tooltip') }}" data-admin="{{ $demo_types['manufacturing'] }}">
                    <i class="fas fa-industry"></i>
                    <span>{{ __('lang_v1.demo_manufacturing') }}</span>
                </a>
                <a href="?demo_type=superadmin" class="auth-demo-button demo-login" data-bs-toggle="tooltip"
                    title="{{ __('lang_v1.demo_project_tooltip') }}" data-admin="{{ $demo_types['superadmin'] }}">
                    <i class="fas fa-project-diagram"></i>
                    <span>{{ __('lang_v1.demo_project') }}</span>
                </a>
                <a href="?demo_type=services" class="auth-demo-button demo-login" data-bs-toggle="tooltip"
                    title="{{ __('lang_v1.demo_advance_repair_tooltip') }}" data-admin="{{ $demo_types['services'] }}">
                    <i class="fas fa-tools"></i>
                    <span>{{ __('lang_v1.demo_advance_repair') }}</span>
                </a>
                <a href="{{ url('docs') }}" target="_blank" class="auth-demo-button" data-bs-toggle="tooltip"
                    title="{{ __('lang_v1.demo_api_docs_tooltip') }}">
                    <i class="fas fa-network-wired"></i>
                    <span>{{ __('lang_v1.demo_api_docs') }}</span>
                </a>
            </div>
        </div>
    @endif
@stop
@section('javascript')
    <script type="text/javascript">
        $(document).ready(function() {
            $('a.demo-login').click(function(e) {
                e.preventDefault();
                $('#username').val($(this).data('admin'));
                $('#password').val("{{ $password }}");
                $('form#login-form').submit();
            });
        })
    </script>
@endsection
