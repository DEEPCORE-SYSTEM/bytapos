<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
    <script src="{{ asset('js/cookie-consent.js') }}?v=1"></script>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title') - {{ config('app.name', 'POS') }}</title>
        @include('layouts.partials.pwa-head')
        @include('layouts.partials.css')
    </head>
    <body class="hold-transition auth-modern-body">
        @inject('request', 'Illuminate\Http\Request')

        @php
            $isRegistration = request()->is('business/register*');
            $isFullWidth = $isRegistration || $__env->hasSection('auth_full_width');
        @endphp

        @if (session('status'))
            <input type="hidden" id="status_span" data-status="{{ session('status.success') }}"
                data-msg="{{ session('status.msg') }}">
        @endif

        <div class="auth-modern-page">
            <header class="auth-modern-toolbar">
                <a href="/" class="auth-toolbar-brand d-inline-flex align-items-center gap-2">
                    <span>BYTAPOS</span>
                    <img src="{{ asset('img/bytahex-brand.png') }}" alt="BYTAHEX"
                        style="height: 28px; width: 28px; object-fit: contain; border-radius: 5px;">
                </a>

                <div class="auth-toolbar-actions">
                 <div class="auth-language-wrap">
                        <select class="form-select form-control-sm auth-language-select" id="change_lang">
                            @foreach (config('constants.langs') as $key => $val)
                                <option value="{{ $key }}"
                                    @if ((empty(request()->lang) && config('app.locale') == $key) || request()->lang == $key) selected @endif>
                                    {{ $val['full_name'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if (app(\App\Utils\BusinessUtil::class)->isBusinessRegistrationOpen() && !request()->is('business/register*'))
                        <a href="{{ route('business.getRegister') }}@if (!empty(request()->lang)){{ '?lang=' . request()->lang }}@endif"
                            class="auth-toolbar-link auth-toolbar-link-primary">
                            {{ __('business.register_now') }}
                        </a>
                    @endif

                    @if (Route::has('pricing') && config('app.env') != 'demo' && !request()->routeIs('pricing'))
                        <a href="{{ route('pricing') }}" class="auth-toolbar-link">
                            @lang('superadmin::lang.pricing')
                        </a>
                    @endif

                    @if ($request->segment(1) != 'login')
                        <a href="{{ route('login') }}@if (!empty(request()->lang)){{ '?lang=' . request()->lang }}@endif"
                            class="auth-toolbar-link">
                            @lang('lang_v1.login')
                        </a>
                    @endif
                </div>
            </header>

            <main class="auth-modern-grid {{ $isRegistration ? 'auth-registration-grid' : '' }} $isFullWidth 'auth-full-width-grid'">
                @unless ($isFullWidth)
                    <section class="auth-brand-panel">
                        <div class="auth-brand-panel-inner">
                            <p class="auth-brand-kicker">Sistema ERP</p>
                            <p class="auth-brand-description">Gestión integral para tu negocio</p>

                            <div class="auth-brand-logo-area">
                                <img src="{{ asset('img/erp-login-illustration.png') }}" alt="Ilustración de un sistema ERP que conecta inventario, ventas, facturación y clientes" class="auth-brand-logo" style="max-width: min(100%, 360px); max-height: 360px; border-radius: 12px;">
                            </div>
                        </div>
                    </section>
                @endunless

                <section class="auth-form-panel">
                    <div class="auth-form-panel-inner">
                        @yield('content')
                    </div>
                </section>
            </main>
            @if (request()->routeIs('login'))
                @include('legal.links')
                @include('legal.consent')
            @endif
        </div>

        @include('layouts.partials.auth-javascripts')
        @include('layouts.partials.pwa-install')
        @yield('javascript')
    </body>
</html>
