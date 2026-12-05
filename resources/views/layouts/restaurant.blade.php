@inject('request', 'Illuminate\Http\Request')
@php
$pos_layout = true;
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}"
    dir="{{in_array(session()->get('user.language', config('app.locale')), config('constants.langs_rtl')) ? 'rtl' : 'ltr'}}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') - {{ Session::get('business.name') }}</title>
    @include('layouts.partials.css')
    @yield('css')
</head>

<body class="compact-mode hold-transition lockscreen bg-body-tertiary">
    <div class="wrapper pos-wrapper">
        <script type="text/javascript">
            if (localStorage.getItem("bytapos_sidebar_collapse") == 'true') {
                var body = document.getElementsByTagName("body")[0];
                body.className += " sidebar-collapse";
            }
        </script>
        <div class="container-fluid">
            @include('layouts.partials.header-restaurant')
            <input type="hidden" id="__code" value="{{session('currency')['code']}}">
            <input type="hidden" id="__symbol" value="{{session('currency')['symbol']}}">
            <input type="hidden" id="__thousand" value="{{session('currency')['thousand_separator']}}">
            <input type="hidden" id="__decimal" value="{{session('currency')['decimal_separator']}}">
            <input type="hidden" id="__symbol_placement" value="{{session('business.currency_symbol_placement')}}">
            <input type="hidden" id="__orders_refresh_interval"
                value="{{config('constants.orders_refresh_interval', 600)}}">
            @if (session('status'))
            <input type="hidden" id="status_span" data-status="{{ session('status.success') }}"
                data-msg="{{ session('status.msg') }}">
            @endif
            @yield('content')
            @if(config('constants.iraqi_selling_price_adjustment'))
            <input type="hidden" id="iraqi_selling_price_adjustment">
            @endif
            <section class="invoice print_section" id="receipt_section">
            </section>
        </div>
        @include('home.todays_profit_modal')
        @include('layouts.partials.footer-restaurant')
    </div>
    @include('layouts.partials.javascripts')
    <script src="{{ frontend_asset('js/restaurant.js') }}"></script>
    <div class="modal fade view_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel"></div>
</body>

</html>
