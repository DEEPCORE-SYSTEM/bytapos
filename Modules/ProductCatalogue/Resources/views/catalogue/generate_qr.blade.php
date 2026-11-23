@extends('layouts.app')
@section('title', __( 'productcatalogue::lang.catalogue_qr' ))

@section('css')
<style>
    .qr-standee-card {
        background: #ffffff;
        border: 2px solid #e2e8f0;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }
    .color-swatch-btn {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        border: 2px solid #ffffff;
        box-shadow: 0 2px 5px rgba(0,0,0,0.15);
        cursor: pointer;
        display: inline-block;
        transition: transform 0.2s ease;
    }
    .color-swatch-btn:hover, .color-swatch-btn.active {
        transform: scale(1.15);
        box-shadow: 0 0 0 2px #0f172a;
    }
    .instruction-step {
        display: flex;
        align-items: flex-start;
        gap: 14px;
        padding: 14px;
        border-radius: 12px;
        background: #f8fafc;
        border: 1px solid #f1f5f9;
    }
    .instruction-num {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: #0f172a;
        color: #ffffff;
        font-weight: 700;
        font-size: 0.85rem;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    /* Print styles for tabletop display */
    @media print {
        body * {
            visibility: hidden;
        }
        #print-standee-area, #print-standee-area * {
            visibility: visible;
        }
        #print-standee-area {
            position: absolute;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            width: 80%;
            max-width: 480px;
            border: 2px solid #0f172a !important;
            border-radius: 16px !important;
            padding: 30px !important;
            box-shadow: none !important;
        }
        .d-print-none {
            display: none !important;
        }
    }
</style>
@endsection

@section('content')

<section class="app-content-header bg-body-tertiary border-bottom py-3 py-lg-4 mb-4">
    <div class="container-fluid">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3">
                <span class="d-inline-flex align-items-center justify-content-center rounded-4 bg-dark text-white shadow-sm"
                    style="width: 52px; height: 52px; background-color: #0f172a !important;">
                    <i class="fas fa-qrcode fa-xl" aria-hidden="true"></i>
                </span>
                <div>
                    <h1 class="mb-0 fs-3 fw-bold text-dark">@lang('productcatalogue::lang.catalogue_qr')</h1>
                    <p class="mb-0 text-muted small">Genera, personaliza e imprime códigos QR para que tus clientes accedan al catálogo digital.</p>
                </div>
            </div>
            <div>
                <span class="badge rounded-pill bg-light text-dark border px-3 py-2 fw-semibold">
                    <i class="fas fa-mobile-screen-button me-1 text-primary"></i> Optimizado para Celulares
                </span>
            </div>
        </div>
    </div>
</section>

<section class="app-content">
    <div class="container-fluid">
        <div class="row g-4">
            <!-- CONFIGURATION PANEL -->
            <div class="col-lg-7 d-print-none">
                <div class="card border-0 rounded-4 shadow-sm mb-4">
                    <div class="card-header bg-white border-0 px-4 pt-4 pb-0">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-dark rounded-circle p-2" style="background-color: #0f172a !important;">
                                <i class="fas fa-sliders text-white" style="font-size: 0.75rem;"></i>
                            </span>
                            <div>
                                <h2 class="h5 fw-bold mb-0 text-dark">Personalizar Código QR</h2>
                                <p class="text-muted small mb-0">Selecciona la sucursal y el estilo visual del catálogo.</p>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="location_id" class="form-label fw-semibold text-dark">
                                    <i class="fas fa-location-dot text-primary me-1"></i> @lang('purchase.business_location') <span class="text-danger">*</span>:
                                </label>
                                <select name="location_id" id="location_id" class="form-select form-select-lg rounded-3 border">
                                    <option value="">@lang('messages.please_select')</option>
                                    @foreach($business_locations as $id => $name)
                                        <option value="{{ $id }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <span class="form-label fw-semibold text-dark d-block">
                                    <i class="fas fa-palette text-primary me-1"></i> Color del QR:
                                </span>
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <button type="button" class="color-swatch-btn active" data-color="#0f172a" style="background: #0f172a;" title="Negro Carbón"></button>
                                    <button type="button" class="color-swatch-btn" data-color="#1e40af" style="background: #1e40af;" title="Azul Zafiro"></button>
                                    <button type="button" class="color-swatch-btn" data-color="#059669" style="background: #059669;" title="Verde Esmeralda"></button>
                                    <button type="button" class="color-swatch-btn" data-color="#475569" style="background: #475569;" title="Gris Pizarra"></button>
                                    <button type="button" class="color-swatch-btn" data-color="#e11d48" style="background: #e11d48;" title="Terracota / Rose"></button>
                                </div>
                                <input type="color" name="color" id="color" class="form-control form-control-color rounded-3 border" value="#0f172a" title="Seleccionar color del QR">
                            </div>

                            <div class="col-md-6">
                                <label for="title" class="form-label fw-semibold text-dark">
                                    <i class="fas fa-heading text-primary me-1"></i> Título principal:
                                </label>
                                <input type="text" name="title" id="title" class="form-control rounded-3 border" value="{{ $business->name }}">
                            </div>

                            <div class="col-12">
                                <label for="subtitle" class="form-label fw-semibold text-dark">
                                    <i class="fas fa-align-left text-primary me-1"></i> Subtítulo / Instrucción:
                                </label>
                                <input type="text" name="subtitle" id="subtitle" class="form-control rounded-3 border" value="Escanea para ver nuestro menú y catálogo digital">
                            </div>

                            <div class="col-12">
                                <div class="p-3 bg-light rounded-3 border">
                                    <div class="form-check form-switch mb-0">
                                        <input type="checkbox" name="add_logo" id="show_logo" class="form-check-input" checked role="switch">
                                        <label class="form-check-label fw-semibold text-dark" for="show_logo">
                                            <i class="fas fa-image text-primary me-1"></i> @lang('productcatalogue::lang.show_business_logo_on_qrcode')
                                        </label>
                                        <small class="text-muted d-block">Muestra el logo de la empresa centrado dentro del código QR para un acabado profesional.</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 pt-2">
                            <button type="button" class="btn btn-dark btn-lg rounded-pill px-4 shadow-sm" id="generate_qr" style="background-color: #0f172a;">
                                <i class="fas fa-wand-magic-sparkles me-2" aria-hidden="true"></i>@lang('productcatalogue::lang.generate_qr')
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PREVIEW PANEL (STANDEE) -->
            <div class="col-lg-5">
                <div class="sticky-lg-top" style="top: 1.5rem;">
                    <div class="card border-0 rounded-4 shadow-sm overflow-hidden" id="print-standee-area">
                        <div class="card-header bg-dark text-white border-0 text-center py-3" style="background-color: #0f172a !important;">
                            <h2 class="h6 fw-bold mb-0"><i class="fas fa-eye me-2"></i>Vista previa del exhibidor</h2>
                        </div>
                        <div class="card-body text-center p-4 bg-white">
                            <!-- Placeholder -->
                            <div id="qr_placeholder" class="rounded-4 bg-light border border-2 border-dashed py-5 px-3 text-muted">
                                <i class="fas fa-qrcode fa-4x mb-3 text-secondary opacity-30" aria-hidden="true"></i>
                                <h3 class="h6 fw-bold text-dark mb-1">Aún no se ha generado el código</h3>
                                <p class="small text-muted mb-0">Selecciona una sucursal en el panel izquierdo y pulsa "Generar Código QR".</p>
                            </div>

                            <!-- Generated QR container -->
                            <div id="standee_card" class="d-none">
                                <div class="p-4 bg-light rounded-4 border mb-3">
                                    @php
                                        $resolved_logo = $logo_url ?? (!empty($business->logo) ? asset('uploads/business_logos/' . rawurlencode($business->logo)) : null);
                                    @endphp
                                    @if(!empty($resolved_logo))
                                        <img src="{{ $resolved_logo }}"
                                            alt="{{ $business->name }}" class="mb-3" style="max-height: 52px; object-fit: contain;">
                                    @endif
                                    <h3 class="h5 fw-bold text-dark mb-1" id="preview_title">{{ $business->name }}</h3>
                                    <p class="small text-muted mb-3" id="preview_subtitle">Escanea para ver nuestro catálogo</p>

                                    <div id="qrcode" class="d-flex justify-content-center p-2 bg-white rounded-3 shadow-sm mx-auto" style="max-width: 270px;"></div>

                                    <div class="mt-3 text-muted small">
                                        <i class="fas fa-camera text-secondary me-1"></i> Apunta tu cámara hacia el código
                                    </div>
                                </div>
                            </div>

                            <div id="catalogue_link" class="mt-3 d-print-none"></div>

                            <!-- ACTION BUTTONS -->
                            <div class="d-flex flex-column gap-2 mt-3 d-print-none">
                                <div class="d-flex gap-2 justify-content-center">
                                    <a href="#" class="btn btn-success rounded-pill px-3 py-2 flex-grow-1 d-none" id="download_image" download="catalogo-qr.png" style="background-color: #059669; border-color: #059669;">
                                        <i class="fas fa-download me-2"></i>Descargar PNG
                                    </a>
                                    <button type="button" class="btn btn-dark rounded-pill px-3 py-2 d-none" id="btn_print_standee" style="background-color: #0f172a;">
                                        <i class="fas fa-print me-2"></i>Imprimir Exhibidor
                                    </button>
                                </div>
                                <a href="#" class="btn btn-outline-dark rounded-pill px-3 py-2 d-none" id="open_catalogue" target="_blank" rel="noopener">
                                    <i class="fas fa-arrow-up-right-from-square me-2"></i>Abrir catálogo en nueva pestaña
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@stop

@section('javascript')
<script src="{{ asset('modules/productcatalogue/plugins/easy.qrcode.min.js') }}"></script>
<script type="text/javascript">
(function($) {
    "use strict";

    // Swatches rápidos con paleta armónica
    $('.color-swatch-btn').on('click', function() {
        var selectedColor = $(this).data('color');
        $('.color-swatch-btn').removeClass('active');
        $(this).addClass('active');
        $('#color').val(selectedColor).trigger('change');
    });

    $(document).on('click', '#generate_qr', function(e) {
        var locationId = $('#location_id').val();
        if (!locationId) {
            toastr.error("{{ __('productcatalogue::lang.select_business_location') }}");
            return;
        }

        $('#qrcode').html('');
        var link = "{{ url('catalogue/' . session('business.id')) }}/" + locationId;
        var color = $('#color').val().trim() || '#0f172a';
        var titleText = $('#title').val().trim();
        var subtitleText = $('#subtitle').val().trim();

        $('#preview_title').text(titleText || '{{ addslashes($business->name) }}');
        $('#preview_subtitle').text(subtitleText || 'Escanea para ver nuestro catálogo');

        var opts = {
            text: link,
            margin: 4,
            width: 256,
            height: 256,
            quietZone: 16,
            colorDark: color,
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.H
        };

        @if(!empty($resolved_logo))
        if ($('#show_logo').is(':checked')) {
            opts.logo = "{{ $resolved_logo }}";
            opts.logoWidth = 56;
            opts.logoHeight = 56;
            opts.logoBackgroundColor = '#ffffff';
            opts.logoBackgroundTransparent = false;
        }
        @endif

        new QRCode(document.getElementById("qrcode"), opts);

        $('#qr_placeholder').addClass('d-none');
        $('#standee_card').removeClass('d-none');

        $('#catalogue_link').html(
            '<div class="input-group shadow-sm rounded-pill overflow-hidden border">' +
            '  <input type="text" class="form-control text-center bg-light border-0 ps-3" readonly value="' + link + '" id="input_cat_link">' +
            '  <button type="button" class="btn btn-dark px-3" id="copy_catalogue_link" data-link="' + link + '" title="Copiar enlace">' +
            '    <i class="fas fa-copy me-1"></i> Copiar' +
            '  </button>' +
            '</div>'
        );

        $('#download_image').removeClass('d-none');
        $('#btn_print_standee').removeClass('d-none');
        $('#open_catalogue').attr('href', link).removeClass('d-none');

        toastr.success('¡Código QR generado con éxito!');
    });

    $('#download_image').on('click', function(e) {
        var img = $("#qrcode").find("img").attr("src");
        if (img) {
            $(this).attr("href", img);
        } else {
            var canvas = $("#qrcode").find("canvas")[0];
            if (canvas) {
                $(this).attr("href", canvas.toDataURL("image/png"));
            }
        }
    });

    $('#btn_print_standee').on('click', function() {
        window.print();
    });

    $(document).on('click', '#copy_catalogue_link', function() {
        var link = $(this).data('link');
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(link).then(function() {
                toastr.success('Enlace copiado al portapapeles');
            });
        } else {
            var input = document.getElementById('input_cat_link');
            input.select();
            document.execCommand('copy');
            toastr.success('Enlace copiado al portapapeles');
        }
    });

})(jQuery);
</script>
@endsection
