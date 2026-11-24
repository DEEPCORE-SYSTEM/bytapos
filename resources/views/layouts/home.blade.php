<!doctype html>
<html lang="{{ config('app.locale') }}">

    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title')</title>
        @include('layouts.partials.pwa-head')
        @inject('vite', 'Illuminate\Foundation\Vite')
        @if ($vite->isRunningHot())
            <script type="module" src="{{ $vite->asset('@' . 'vite/client') }}"></script>
        @endif
        <link rel="stylesheet" href="{{ frontend_asset('css/vendor.css') }}">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    </head>

    <body class="bg-body-tertiary">
        @include('layouts.partials.home_header')
        @yield('content')
        @include('layouts.partials.javascripts')
        @include('layouts.partials.pwa-install')
        <script src="{{ frontend_asset('js/login.js') }}"></script>
        @yield('javascript')
    </body>

</html>
