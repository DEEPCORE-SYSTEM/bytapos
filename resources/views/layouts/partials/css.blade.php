@inject('vite', 'Illuminate\Foundation\Vite')
@if ($vite->isRunningHot())
    <script type="module" src="{{ $vite->asset('@' . 'vite/client') }}"></script>
@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="{{ frontend_asset('css/vendor.css') }}">
@if (in_array(session()->get('user.language', config('app.locale')), config('constants.langs_rtl')))
    <link rel="stylesheet" href="{{ frontend_asset('css/rtl.css') }}">
@endif
<link rel="stylesheet" href="{{ frontend_asset('css/app.css') }}">
<link rel="stylesheet" href="{{ frontend_asset('css/camera-scanner.css') }}">
<style type="text/css">
    .native-table-scroll {
        overflow: auto;
        max-height: 75vh;
    }
    .native-table-scroll:has(tbody .dropdown-menu.show):not(:has(tbody tr:nth-child(4))) {
        overflow: visible;
    }
    .native-table-scroll > table {
        width: 100%;
        margin: 0 !important;
    }
    .native-table-scroll > table > thead,
    .native-table-scroll > table > tfoot {
        position: sticky;
        z-index: 1;
        background-color: var(--bs-body-bg, white);
    }
    .native-table-scroll > table > thead { top: 0; }
    .native-table-scroll > table > tfoot { bottom: 0; }

    .patt-wrap {
        z-index: 10;
    }

    .patt-circ.hovered {
        background-color: #cde2f2;
        border: none;
    }

    .patt-circ.hovered .patt-dots {
        display: none;
    }

    .patt-circ.dir {
        background-image: url("{{ asset('/img/pattern-directionicon-arrow.png') }}");
        background-position: center;
        background-repeat: no-repeat;
    }

    .patt-circ.e {
        -webkit-transform: rotate(0);
        transform: rotate(0);
    }

    .patt-circ.s-e {
        -webkit-transform: rotate(45deg);
        transform: rotate(45deg);
    }

    .patt-circ.s {
        -webkit-transform: rotate(90deg);
        transform: rotate(90deg);
    }

    .patt-circ.s-w {
        -webkit-transform: rotate(135deg);
        transform: rotate(135deg);
    }

    .patt-circ.w {
        -webkit-transform: rotate(180deg);
        transform: rotate(180deg);
    }

    .patt-circ.n-w {
        -webkit-transform: rotate(225deg);
        transform: rotate(225deg);
    }

    .patt-circ.n {
        -webkit-transform: rotate(270deg);
        transform: rotate(270deg);
    }

    .patt-circ.n-e {
        -webkit-transform: rotate(315deg);
        transform: rotate(315deg);
    }

</style>
@if (!empty($__system_settings['additional_css']))
    {!! $__system_settings['additional_css'] !!}
@endif
@yield('css')
