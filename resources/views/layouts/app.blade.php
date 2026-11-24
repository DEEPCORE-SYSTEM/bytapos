@inject('request', 'Illuminate\Http\Request')
@if ($request->segment(1) == 'pos' && ($request->segment(2) == 'create' || $request->segment(3) == 'edit'))
    @php
        $pos_layout = true;
    @endphp
@else
    @php
        $pos_layout = false;
    @endphp
@endif
@php
    $whitelist = ['127.0.0.1', '::1'];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="light"
    dir="{{ in_array(session()->get('user.language', config('app.locale')), config('constants.langs_rtl')) ? 'rtl' : 'ltr' }}">

    <head>
    <script src="{{ asset('js/cookie-consent.js') }}?v=1"></script>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title') - {{ Session::get('business.name') }}</title>
        @include('layouts.partials.pwa-head')
        @if ($pos_layout)
            <script>
                window.__VUE_OPTIONS_API__ = true;
                window.__VUE_PROD_DEVTOOLS__ = window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';
                window.__VUE_PROD_HYDRATION_MISMATCH_DETAILS__ = false;
            </script>
        @endif
        @include('layouts.partials.css')
        @if (request()->routeIs('product.*') || request()->routeIs('products.*'))
            <x-head.tinymce-config />
        @elseif (request()->routeIs('project.*') ||
                request()->routeIs('*project*') ||
                request()->routeIs('essentials.*') ||
                request()->routeIs('*essentials*') ||
                Module::has('Essentials'))
            {{-- Usar CDN de jsDelivr para TinyMCE --}}
            <script src="https://cdn.jsdelivr.net/npm/tinymce@8.10.1/tinymce.min.js" referrerpolicy="origin" crossorigin="anonymous">
            </script>
            <script>
                if (typeof tinymce !== 'undefined') {
                    tinymce.baseURL = 'https://cdn.jsdelivr.net/npm/tinymce@8.10.1';
                }
            </script>
        @endif
        @yield('css')
    </head>

    <body class="@if ($pos_layout) hold-transition lockscreen @else layout-fixed sidebar-expand-lg bg-body-tertiary compact-mode @endif">
        <div class="@if ($pos_layout) wrapper pos-wrapper thetop @else app-wrapper @endif">
            <script type="text/javascript">
                if (localStorage.getItem("upos_sidebar_collapse") == 'true') {
                    var body = document.getElementsByTagName("body")[0];
                    body.className += " sidebar-collapse";
                }
            </script>
            @if (!$pos_layout)
                @include('layouts.partials.header')
                @include('layouts.partials.sidebar')
            @else
                @include('layouts.partials.header-pos')
            @endif
            @if (in_array($_SERVER['REMOTE_ADDR'], $whitelist))
                <input type="hidden" id="__is_localhost" value="true">
            @endif
            <main @class(['app-main' => !$pos_layout]) id="main">
                <div id="app">
                    @yield('vue')
                </div>
                <input type="hidden" id="__code"
                    value="{{ session('currency') ? session('currency')['code'] : '' }}">
                <input type="hidden" id="__symbol"
                    value="{{ session('currency') ? session('currency')['symbol'] : '' }}">
                <input type="hidden" id="__thousand"
                    value="{{ session('currency') ? session('currency')['thousand_separator'] : '' }}">
                <input type="hidden" id="__decimal"
                    value="{{ session('currency') ? session('currency')['decimal_separator'] : '' }}">
                <input type="hidden" id="__symbol_placement"
                    value="{{ session('business.currency_symbol_placement') }}">
                <input type="hidden" id="__precision" value="{{ config('constants.currency_precision', 2) }}">
                <input type="hidden" id="__quantity_precision"
                    value="{{ config('constants.quantity_precision', 2) }}">
                @if (session('status'))
                    <input type="hidden" id="status_span" data-status="{{ session('status.success') }}"
                        data-msg="{{ session('status.msg') }}">
                @endif
                @yield('content')
                <div class='scrolltop d-print-none'>
                    <div class='scroll icon'><i class="fas fa-angle-up"></i></div>
                </div>
                @if (config('constants.iraqi_selling_price_adjustment'))
                    <input type="hidden" id="iraqi_selling_price_adjustment">
                @endif
                <section class="invoice print_section" id="receipt_section">
                </section>
            </main>
            @include('home.todays_profit_modal')
            @if (!$pos_layout)
                @include('layouts.partials.footer')
            @else
                @include('layouts.partials.footer_pos')
            @endif
            <audio id="success-audio">
                <source src="{{ asset('/audio/success.ogg?v=' . $asset_v) }}" type="audio/ogg">
                <source src="{{ asset('/audio/success.mp3?v=' . $asset_v) }}" type="audio/mpeg">
            </audio>
            <audio id="error-audio">
                <source src="{{ asset('/audio/error.ogg?v=' . $asset_v) }}" type="audio/ogg">
                <source src="{{ asset('/audio/error.mp3?v=' . $asset_v) }}" type="audio/mpeg">
            </audio>
            <audio id="warning-audio">
                <source src="{{ asset('/audio/warning.ogg?v=' . $asset_v) }}" type="audio/ogg">
                <source src="{{ asset('/audio/warning.mp3?v=' . $asset_v) }}" type="audio/mpeg">
            </audio>
        </div>
        @if (!empty($__additional_html))
            {!! $__additional_html !!}
        @endif
        @include('layouts.partials.javascripts')
        @include('layouts.partials.pwa-install')
        @include('layouts.partials.global_qr_scanner')
        <div class="modal fade view_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel"></div>
        @if (!empty($__additional_views) && is_array($__additional_views))
            @foreach ($__additional_views as $additional_view)
                @includeIf($additional_view)
            @endforeach
        @endif
    </body>

</html>
