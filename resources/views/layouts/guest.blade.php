@php
    $locale = session()->get('user.language', app()->getLocale() ?: config('app.locale'));
    $businessDateFormat = session('business.date_format', config('constants.default_date_format'));
    $businessTimeFormat = session('business.time_format');
    $datepickerDateFormat = str_replace(['d', 'm', 'Y'], ['dd', 'mm', 'yyyy'], $businessDateFormat);
    $momentDateFormat = str_replace(['d', 'm', 'Y'], ['DD', 'MM', 'YYYY'], $businessDateFormat);
    $momentTimeFormat = ($businessTimeFormat == 12) ? 'hh:mm A' : 'HH:mm';
    $langPath = 'js/lang/' . $locale . '.js';
    $langUrl = frontend_asset(frontend_asset_exists($langPath) ? $langPath : 'js/lang/en.js');
    $assetVersion = $asset_v ?? time();
@endphp
<!DOCTYPE html>
<html>

        <head>
            <meta charset="utf-8">
            <meta http-equiv="X-UA-Compatible" content="IE=edge">
            <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
            <meta name="csrf-token" content="{{ csrf_token() }}">
            <title>@yield('title')</title>
            @include('layouts.partials.pwa-head')
            @inject('vite', 'Illuminate\Foundation\Vite')
            @if ($vite->isRunningHot())
                <script type="module" src="{{ $vite->asset('@' . 'vite/client') }}"></script>
            @endif
            <link rel="stylesheet" href="{{ frontend_asset('css/vendor.css') }}">
            @hasSection('guest-app-css')
                @yield('guest-app-css')
            @else
                <link rel="stylesheet" href="{{ frontend_asset('css/app.css') }}">
            @endif
            <!--[if lt IE 9]>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html5shiv/3.7.3/html5shiv.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/respond.js/1.4.2/respond.min.js"></script>
<![endif]-->
        </head>

        <body>
            <div id="app"></div>
            @if (session('status'))
                <input type="hidden" id="status_span" data-status="{{ session('status.success') }}"
                    data-msg="{{ session('status.msg') }}">
            @endif
            @yield('content')
            <script type="text/javascript">
                base_path = "{{ url('/') }}";
                var datepicker_date_format = "{{ $datepickerDateFormat }}";
                var moment_date_format = "{{ $momentDateFormat }}";
                var moment_time_format = "{{ $momentTimeFormat }}";
                var app_locale = "{{ $locale }}";
                var __default_datatable_page_entries = "25";
                var __new_notification_count_interval = "{{ config('constants.new_notification_count_interval', 60) . '000' }}";
                var non_utf8_languages = [
                    @foreach (config('constants.non_utf8_languages') as $const)
                        "{{ $const }}",
                    @endforeach
                ];
                window.LANG = window.LANG || {};
            </script>
            <script src="{{ frontend_asset('js/vendor.js') }}"></script>
            <script src="{{ $langUrl . '?v=' . $assetVersion }}"></script>
            <script type="text/javascript">
                var financial_year = {
                    start: moment(@json(Session::get('financial_year.start', now()->startOfYear()->format('Y-m-d')))),
                    end: moment(@json(Session::get('financial_year.end', now()->endOfYear()->format('Y-m-d'))))
                };

                if (moment.tz && "{{ Session::get('business.time_zone') }}") {
                    moment.tz.setDefault("{{ Session::get('business.time_zone') }}");
                }
            </script>
            <script src="{{ frontend_asset('js/functions.js') }}"></script>
            <script src="{{ frontend_asset('js/common.js') }}"></script>
            @yield('javascript')
            @include('layouts.partials.pwa-install')
        </body>

</html>
