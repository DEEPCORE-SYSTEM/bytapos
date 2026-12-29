{{-- Shared scanner presentation. Behaviour and styles live in dedicated frontend assets. --}}
<div class="modal fade" id="global_qr_scanner_modal" tabindex="-1"
    aria-labelledby="globalQrScannerTitle" aria-hidden="true" data-bs-backdrop="static"
    data-fallback-src="{{ frontend_asset('plugins/html5-qrcode/html5-qrcode.min.js') }}">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title" id="globalQrScannerTitle">
                    <i class="fas fa-camera me-2" aria-hidden="true"></i>Escanear código
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body bg-body-tertiary">
                <div id="global_qr_scanner_alert" class="alert alert-warning d-none" role="alert"></div>
                <div class="global-qr-viewport position-relative overflow-hidden rounded bg-black mx-auto">
                    <video id="global_qr_scanner_video" class="w-100 h-100 object-fit-cover" playsinline muted autoplay></video>
                    <div id="global_qr_reader" class="position-absolute top-0 start-0 w-100 h-100 d-none"></div>
                    <div id="global_qr_loading"
                        class="position-absolute top-0 start-0 w-100 h-100 d-flex flex-column align-items-center justify-content-center bg-black bg-opacity-75 text-white">
                        <div class="spinner-border text-light mb-2" role="status"></div>
                        <span>Iniciando cámara...</span>
                    </div>
                    <div class="global-qr-guide" aria-hidden="true"><span></span></div>
                </div>
                <div id="global_qr_status" class="small text-center text-muted mt-3" aria-live="polite">
                    Enfoca un código QR o código de barras dentro del recuadro.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" id="global_qr_retry" class="btn btn-sm btn-outline-primary d-none">
                    <i class="fas fa-redo me-1" aria-hidden="true"></i>Reintentar
                </button>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
<section id="pos_inline_scanner" class="d-none" aria-label="Escáner de productos">
    <button type="button" class="btn btn-light btn-sm pos-scan-keyboard">
        <i class="fas fa-keyboard me-1" aria-hidden="true"></i>Teclado
    </button>
</section>
<script data-prefixes='@json(\App\Utils\BarcodeSku::PREFIXES)' src="{{ frontend_asset('js/barcode-sku.js') }}"></script>
<script src="{{ frontend_asset('js/camera-scan-gate.js') }}"></script>
<script src="{{ frontend_asset('js/camera-scan-quantity.js') }}"></script>
<script src="{{ frontend_asset('js/camera-scanner.js') }}"></script>
