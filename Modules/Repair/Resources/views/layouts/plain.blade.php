@inject('request', 'Illuminate\Http\Request')

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{in_array(session()->get('user.language', config('app.locale')), config('constants.langs_rtl')) ? 'rtl' : 'ltr'}}">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        
        <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">

        
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title') - {{ Session::get('business.name') }}</title> 

        <script src="{{ frontend_asset('plugins/pace/pace.min.js') }}"></script>
        <link rel="stylesheet" href="{{ frontend_asset('plugins/pace/pace.min.css') }}">

        @include('layouts.partials.css')

        @yield('css')
    </head>

    <body class="hold-transition">
        <div class="wrapper">
            <script type="text/javascript">
                if(localStorage.getItem("bytapos_sidebar_collapse") == 'true'){
                    var body = document.getElementsByTagName("body")[0];
                    body.className += " sidebar-collapse";
                }
            </script>
        
            
            <div class="container-fluid">
                @yield('content')
                
                <section class="invoice print_section" id="receipt_section">
                </section>
                
            </div>

        </div>

        @include('layouts.partials.javascripts')
    </body>

</html>
