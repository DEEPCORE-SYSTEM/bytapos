@inject('vite', 'Illuminate\Foundation\Vite')
@if ($vite->isRunningHot())
    <script type="module" src="{{ $vite->asset('@' . 'vite/client') }}"></script>
@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ frontend_asset('css/vendor.css') }}">
@if (in_array(session()->get('user.language', config('app.locale')), config('constants.langs_rtl')))
    <link rel="stylesheet" href="{{ frontend_asset('css/rtl.css') }}">
@endif
@yield('css')
<link rel="stylesheet" href="{{ frontend_asset('css/app.css') }}">
<link rel="stylesheet" href="{{ frontend_asset('css/camera-scanner.css') }}">
@if (isset($pos_layout) && $pos_layout)
    <style type="text/css">
        .content {
            padding-bottom: 0px !important;
        }
        /* Garantizar que la barra de acciones POS permanezca fixed y accesible en móviles */
        @media only screen and (max-width: 600px) {
            .pos-form-actions {
                position: fixed !important;
                bottom: 0 !important;
                left: 0 !important;
                right: 0 !important;
                width: 100% !important;
                z-index: 1040 !important;
            }
        }
    </style>
@endif
<style type="text/css">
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

    /* ==========================================================================
       DATATABLES ULTRA-COMPACT PAGINATION (18px, 8px font, arrow icons)
       ========================================================================== */
    .dataTables_wrapper {
        position: relative;
        clear: both;
        width: 100% !important;
    }

    .dataTables_wrapper::after {
        content: "";
        display: table;
        clear: both;
    }

    /* Texto informativo ultra-compacto: "Mostrando 1 a 5 de 5 entradas" */
    .dataTables_info,
    div.dataTables_info,
    .dataTables_wrapper .dataTables_info {
        color: #64748b !important;
        font-size: 0.72rem !important;
        font-weight: 500 !important;
        padding-top: 0.25rem !important;
        padding-bottom: 0.2rem !important;
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif !important;
        line-height: 1.3 !important;
    }

    /* Contenedor de paginación ultra-compacto */
    .dataTables_paginate,
    div.dataTables_paginate,
    .dataTables_wrapper .dataTables_paginate {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-end !important;
        flex-wrap: wrap !important;
        gap: 3px !important;
        margin-top: 0.2rem !important;
        margin-bottom: 0.2rem !important;
        padding: 0 !important;
        white-space: nowrap !important;
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif !important;
    }

    /* Reset total de contenedores ul y li para eliminar bordes y cajas anidadas */
    .dataTables_paginate ul,
    .dataTables_wrapper .dataTables_paginate ul,
    .dataTables_paginate ul.pagination,
    .dataTables_wrapper .dataTables_paginate ul.pagination,
    ul.pagination {
        display: inline-flex !important;
        align-items: center !important;
        gap: 3px !important;
        margin: 0 !important;
        padding: 0 !important;
        list-style: none !important;
        border: none !important;
        background: transparent !important;
        box-shadow: none !important;
    }

    .dataTables_paginate ul li,
    .dataTables_paginate ul li.page-item,
    .dataTables_paginate ul li.paginate_button,
    .dataTables_wrapper .dataTables_paginate ul li,
    .dataTables_wrapper .dataTables_paginate ul li.page-item,
    .dataTables_wrapper .dataTables_paginate ul li.paginate_button,
    ul.pagination li,
    ul.pagination li.page-item,
    ul.pagination li.paginate_button {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        background: transparent !important;
        background-color: transparent !important;
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
        margin: 0 !important;
        min-width: 0 !important;
        height: auto !important;
        line-height: normal !important;
    }

    /* Botones de paginación: EXACTAMENTE 18px x 18px y tipografía a 8px */
    .dataTables_paginate .page-link,
    .dataTables_wrapper .dataTables_paginate .page-link,
    ul.pagination .page-link,
    .dataTables_paginate > a.paginate_button,
    .dataTables_wrapper .dataTables_paginate > a.paginate_button {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        box-sizing: border-box !important;
        width: 18px !important;
        min-width: 18px !important;
        max-width: 18px !important;
        height: 18px !important;
        min-height: 18px !important;
        max-height: 18px !important;
        padding: 0 !important;
        margin: 0 !important;
        font-size: 8px !important;
        font-weight: 700 !important;
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif !important;
        color: #475569 !important;
        background-color: #ffffff !important;
        background: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 4px !important;
        text-decoration: none !important;
        cursor: pointer !important;
        transition: all 0.12s ease-in-out !important;
        user-select: none !important;
        line-height: 16px !important;
        text-align: center !important;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04) !important;
    }

    /* Botón Anterior: flecha vector izquierda ultra-limpia (18px x 18px) */
    .dataTables_paginate .previous .page-link,
    .dataTables_wrapper .dataTables_paginate .previous .page-link,
    .dataTables_paginate > a.paginate_button.previous,
    .dataTables_wrapper .dataTables_paginate > a.paginate_button.previous,
    .dataTables_paginate li.previous .page-link,
    ul.pagination li.previous .page-link {
        font-size: 0 !important;
        color: transparent !important;
        width: 18px !important;
        min-width: 18px !important;
        max-width: 18px !important;
        height: 18px !important;
        padding: 0 !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23475569' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='15 18 9 12 15 6'%3E%3C/polyline%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: center !important;
        background-size: 8px 8px !important;
    }

    /* Botón Siguiente: flecha vector derecha ultra-limpia (18px x 18px) */
    .dataTables_paginate .next .page-link,
    .dataTables_wrapper .dataTables_paginate .next .page-link,
    .dataTables_paginate > a.paginate_button.next,
    .dataTables_wrapper .dataTables_paginate > a.paginate_button.next,
    .dataTables_paginate li.next .page-link,
    ul.pagination li.next .page-link {
        font-size: 0 !important;
        color: transparent !important;
        width: 18px !important;
        min-width: 18px !important;
        max-width: 18px !important;
        height: 18px !important;
        padding: 0 !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23475569' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='9 18 15 12 9 6'%3E%3C/polyline%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: center !important;
        background-size: 8px 8px !important;
    }

    /* Hover en botones */
    .dataTables_paginate .page-link:hover:not(.disabled),
    .dataTables_wrapper .dataTables_paginate .page-link:hover:not(.disabled),
    ul.pagination .page-link:hover,
    .dataTables_paginate > a.paginate_button:hover:not(.disabled) {
        color: #1d4ed8 !important;
        background-color: #f1f5f9 !important;
        background: #f1f5f9 !important;
        border-color: #94a3b8 !important;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.12) !important;
        text-decoration: none !important;
    }

    /* Hover en flechas */
    .dataTables_paginate .previous .page-link:hover:not(.disabled),
    .dataTables_wrapper .dataTables_paginate .previous .page-link:hover:not(.disabled),
    .dataTables_paginate > a.paginate_button.previous:hover:not(.disabled) {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%231d4ed8' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='15 18 9 12 15 6'%3E%3C/polyline%3E%3C/svg%3E") !important;
        background-color: #f1f5f9 !important;
        border-color: #94a3b8 !important;
    }

    .dataTables_paginate .next .page-link:hover:not(.disabled),
    .dataTables_wrapper .dataTables_paginate .next .page-link:hover:not(.disabled),
    .dataTables_paginate > a.paginate_button.next:hover:not(.disabled) {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%231d4ed8' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='9 18 15 12 9 6'%3E%3C/polyline%3E%3C/svg%3E") !important;
        background-color: #f1f5f9 !important;
        border-color: #94a3b8 !important;
    }

    /* Botón actual / activo (Página actual: 18px x 18px con texto 8px blanco) */
    .dataTables_paginate li.active .page-link,
    .dataTables_paginate li.current .page-link,
    .dataTables_wrapper .dataTables_paginate li.active .page-link,
    .dataTables_wrapper .dataTables_paginate li.current .page-link,
    ul.pagination li.active .page-link,
    .dataTables_paginate > a.paginate_button.current,
    .dataTables_wrapper .dataTables_paginate > a.paginate_button.current {
        color: #ffffff !important;
        background-color: #2563eb !important;
        background: #2563eb !important;
        border-color: #2563eb !important;
        font-size: 8px !important;
        font-weight: 700 !important;
        line-height: 16px !important;
        box-shadow: 0 1px 3px rgba(37, 99, 235, 0.3) !important;
        cursor: default !important;
        text-decoration: none !important;
    }

    /* Botones deshabilitados */
    .dataTables_paginate li.disabled .page-link,
    .dataTables_wrapper .dataTables_paginate li.disabled .page-link,
    ul.pagination li.disabled .page-link,
    .dataTables_paginate > a.paginate_button.disabled,
    .dataTables_wrapper .dataTables_paginate > a.paginate_button.disabled {
        color: #94a3b8 !important;
        background-color: #f8fafc !important;
        background: #f8fafc !important;
        border-color: #e2e8f0 !important;
        cursor: not-allowed !important;
        box-shadow: none !important;
        opacity: 0.6 !important;
        pointer-events: none !important;
        text-decoration: none !important;
    }

    /* Flechas deshabilitadas */
    .dataTables_paginate li.disabled .previous .page-link,
    .dataTables_wrapper .dataTables_paginate li.disabled .previous .page-link,
    .dataTables_paginate li.disabled.previous .page-link,
    .dataTables_wrapper .dataTables_paginate li.disabled.previous .page-link,
    .dataTables_paginate > a.paginate_button.disabled.previous {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='15 18 9 12 15 6'%3E%3C/polyline%3E%3C/svg%3E") !important;
        background-color: #f8fafc !important;
        border-color: #e2e8f0 !important;
        opacity: 0.55 !important;
        cursor: not-allowed !important;
    }

    .dataTables_paginate li.disabled .next .page-link,
    .dataTables_wrapper .dataTables_paginate li.disabled .next .page-link,
    .dataTables_paginate li.disabled.next .page-link,
    .dataTables_wrapper .dataTables_paginate li.disabled.next .page-link,
    .dataTables_paginate > a.paginate_button.disabled.next {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='9 18 15 12 9 6'%3E%3C/polyline%3E%3C/svg%3E") !important;
        background-color: #f8fafc !important;
        border-color: #e2e8f0 !important;
        opacity: 0.55 !important;
        cursor: not-allowed !important;
    }

    @media (min-width: 768px) {
        .dataTables_info,
        div.dataTables_info,
        .dataTables_wrapper .dataTables_info {
            float: left !important;
            text-align: left !important;
            clear: none !important;
        }
        .dataTables_paginate,
        div.dataTables_paginate,
        .dataTables_wrapper .dataTables_paginate {
            float: right !important;
            text-align: right !important;
            clear: none !important;
        }
    }

    @media (max-width: 767.98px) {
        .dataTables_info,
        div.dataTables_info,
        .dataTables_wrapper .dataTables_info {
            float: none !important;
            width: 100% !important;
            text-align: center !important;
        }
        .dataTables_paginate,
        div.dataTables_paginate,
        .dataTables_wrapper .dataTables_paginate {
            float: none !important;
            width: 100% !important;
            justify-content: center !important;
            text-align: center !important;
        }
    }

    /* Fix Select2 inside Bootstrap 5 input-group */
    .input-group.flex-nowrap,
    .input-group:has(.select2-container) {
        flex-wrap: nowrap !important;
    }

    .input-group > .select2-container {
        position: relative;
        flex: 1 1 auto !important;
        width: 1% !important;
        min-width: 0 !important;
    }

    .input-group > .select2-container .select2-selection--single {
        height: 100% !important;
        min-height: calc(1.5em + 0.5rem + 2px);
        display: flex !important;
        align-items: center !important;
        border-top-left-radius: 0 !important;
        border-bottom-left-radius: 0 !important;
    }
</style>
@if (!empty($__system_settings['additional_css']))
    {!! $__system_settings['additional_css'] !!}
@endif
    
