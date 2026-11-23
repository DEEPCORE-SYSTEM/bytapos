<div class="mt-2" id="product-ocr" data-url="{{ route('productocr.analyze') }}" data-clean-url="{{ route('productocr.clean') }}">
    @php $ocrIncluded = app(\App\Utils\ModuleUtil::class)->hasThePermissionInSubscription((int) session('user.business_id'), 'productocr_module'); @endphp
    <button type="button" id="product-ocr-button" class="btn btn-sm btn-outline-primary" @disabled(!$ocrIncluded)>Analizar etiqueta de la foto</button>
    <button type="button" id="product-ocr-clean" class="btn btn-sm btn-outline-secondary" @disabled(!$ocrIncluded || !config('productocr.gemini_key')) title="La edición de imagen requiere un modelo de imagen configurado">Quitar etiqueta de la imagen</button>
    @unless($ocrIncluded)<div class="small text-muted mt-1">OCR de productos no está incluido en la suscripción activa.</div>@endunless
    <div id="product-ocr-status" class="small mt-1" role="status" aria-live="polite"></div>
    <div id="product-ocr-preview" class="mt-2 d-none">
        <img class="rounded border" alt="Vista previa de la imagen sin etiqueta" style="max-width:180px;max-height:180px;object-fit:contain">
        <div class="mt-1"><button type="button" id="product-ocr-use" class="btn btn-sm btn-primary">Usar esta imagen</button></div>
    </div>
</div>
