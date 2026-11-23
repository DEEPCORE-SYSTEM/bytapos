@extends('ecommerce::layouts.store')

@section('store-content')
@php
    $pageType = 'vision-ia';
    $visionEndpoint = route('ecommerce.storefront.ai.vision', [request()->route('business_id'), request()->route('location_id')]);
    $supportEndpoint = route('ecommerce.storefront.ai.support', [request()->route('business_id'), request()->route('location_id')]);
    $biz = $frontendData['business'] ?? [];
    $catalogUrl = $frontendData['navigation']['catalogUrl'] ?? '#';
    $cartUrl = $frontendData['navigation']['cartUrl'] ?? '#';
    $quotationEndpoint = $frontendData['ai']['quotationUrl'] ?? '#';
@endphp

<div class="min-h-screen font-sans" style="background: #f8fafc; color: #0f172a; padding-bottom: 4rem;">

    <div style="background: linear-gradient(135deg, #f0fdf4 0%, #ffffff 50%, #f8fafc 100%); border-bottom: 1px solid #e2e8f0; padding: 2.5rem 1rem 2rem; position: relative; overflow: hidden;">
        <div style="position: absolute; top: -60px; right: -60px; width: 350px; height: 350px; border-radius: 50%; background: rgba(0, 132, 61, 0.06); filter: blur(80px); pointer-events: none;"></div>

        <div class="max-w-4xl mx-auto px-4 relative z-10 text-center">
            <span style="display: inline-flex; align-items: center; gap: 8px; background: #dcfce7; border: 1px solid #bbf7d0; padding: 6px 16px; border-radius: 99px; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #006d32; margin-bottom: 1rem;">
                <i data-lucide="scan" style="width: 14px; height: 14px; color: #00843d;"></i>
                Visión IA · Reconocimiento Visual de Productos
            </span>
            <h1 style="font-size: clamp(1.8rem, 4vw, 2.75rem); font-weight: 900; color: #0f172a; line-height: 1.2; margin-bottom: 0.75rem; letter-spacing: -0.02em;">
                Análisis Inteligente de <span style="color: #00843d;">Productos y Artículos</span>
            </h1>
            <p style="color: #64748b; font-size: 0.95rem; font-weight: 500; max-width: 620px; margin: 0 auto; line-height: 1.6;">
                Sube una fotografía de cualquier producto o requerimiento para encontrarlo al instante en nuestra tienda online y realizar tu pedido con despacho o retiro en tienda.
            </p>
        </div>
    </div>

    <div class="max-w-4xl mx-auto px-4 py-8">

        {{-- Type of Analysis Selector --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
            @foreach([
                ['id' => 'identify', 'icon' => 'search', 'label' => 'Identificar Producto'],
                ['id' => 'part', 'icon' => 'layers', 'label' => 'Buscar por Imagen'],
                ['id' => 'support', 'icon' => 'message-square', 'label' => 'Asesoría de Compra']
            ] as $i => $opt)
                <button type="button" onclick="selectUsecase('{{ $opt['id'] }}')" id="btn-{{ $opt['id'] }}"
                        style="position: relative; padding: 18px 14px; border-radius: 16px; text-align: center; display: flex; flex-direction: column; align-items: center; gap: 8px; cursor: pointer; transition: all 0.2s;
                               background: {{ $i === 0 ? '#f0fdf4' : '#ffffff' }};
                               border: 2px solid {{ $i === 0 ? '#00843d' : '#e2e8f0' }};
                               box-shadow: {{ $i === 0 ? '0 4px 14px rgba(0, 132, 61, 0.12)' : '0 2px 4px rgba(0, 0, 0, 0.03)' }};">
                    <i data-lucide="{{ $opt['icon'] }}" style="width: 28px; height: 28px; color: {{ $i === 0 ? '#00843d' : '#64748b' }};" id="icon-{{ $opt['id'] }}"></i>
                    <span style="color: {{ $i === 0 ? '#006d32' : '#334155' }}; font-weight: 800; font-size: 0.85rem;" id="text-{{ $opt['id'] }}">{{ $opt['label'] }}</span>
                </button>
            @endforeach
        </div>

        {{-- Upload Container --}}
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 20px; padding: 24px; box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
            <div id="upload-zone" style="border: 2px dashed #cbd5e1; border-radius: 16px; padding: 2.5rem 1.5rem; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; min-height: 280px; background: #f8fafc; transition: border-color 0.2s;" ondragover="event.preventDefault(); this.style.borderColor='#00843d';" ondragleave="this.style.borderColor='#cbd5e1';">
                <input type="file" id="file-input" class="hidden" accept="image/jpeg,image/png,image/webp" onchange="handleFileSelect(event)">

                {{-- Default Upload State --}}
                <div id="state-upload" style="display: flex; flex-direction: column; align-items: center;">
                    <div style="width: 72px; height: 72px; border-radius: 50%; background: #f0fdf4; border: 1px solid #bbf7d0; display: flex; align-items: center; justify-content: center; margin-bottom: 1.25rem;">
                        <i data-lucide="image-plus" style="width: 32px; height: 32px; color: #00843d;"></i>
                    </div>
                    <h3 style="font-size: 1.15rem; font-weight: 800; color: #0f172a; margin-bottom: 6px;">Carga una foto para iniciar la búsqueda</h3>
                    <p style="color: #64748b; font-size: 0.85rem; max-width: 420px; margin-bottom: 1.5rem; line-height: 1.5;">
                        Formatos permitidos: JPG, PNG, WEBP. Asegúrate de que el producto se vea con claridad e iluminación.
                    </p>
                    <button type="button" onclick="document.getElementById('file-input').click()"
                            style="padding: 12px 26px; border-radius: 99px; font-size: 0.85rem; font-weight: 800; border: none; cursor: pointer;
                                   background: #00843d; color: #ffffff; box-shadow: 0 4px 12px rgba(0, 132, 61, 0.25); display: inline-flex; align-items: center; gap: 8px;"
                            onmouseover="this.style.background='#006d32'" onmouseout="this.style.background='#00843d'">
                        <i data-lucide="upload-cloud" style="width: 16px; height: 16px;"></i> Seleccionar Imagen
                    </button>
                </div>

                {{-- Preview State --}}
                <div id="state-preview" class="hidden" style="display: flex; flex-direction: column; align-items: center; width: 100%;">
                    <div style="position: relative; width: 100%; max-width: 440px; aspect-ratio: 16/9; border-radius: 14px; overflow: hidden; margin-bottom: 1.25rem; background: #0f172a; border: 1px solid #e2e8f0; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
                        <img id="image-preview" src="" alt="Vista previa de la imagen" style="width: 100%; height: 100%; object-fit: contain;">
                        <div id="scanning-line" class="hidden" style="position: absolute; top: 0; left: 0; right: 0; height: 3px; background: #00843d; box-shadow: 0 0 15px #00843d; z-index: 10; animation: scan 2s linear infinite;"></div>
                    </div>
                    <div style="display: flex; gap: 12px; flex-wrap: wrap; justify-content: center;">
                        <button type="button" onclick="resetUpload()"
                                style="padding: 10px 18px; border-radius: 99px; font-size: 0.82rem; font-weight: 700; background: #ffffff; border: 1px solid #cbd5e1; color: #475569; cursor: pointer; display: flex; align-items: center; gap: 6px;">
                            <i data-lucide="x" style="width: 16px; height: 16px;"></i> Cambiar Imagen
                        </button>
                        <button type="button" id="btn-analyze" onclick="startAnalysis()"
                                style="padding: 10px 24px; border-radius: 99px; font-size: 0.85rem; font-weight: 800; border: none; cursor: pointer;
                                       background: #00843d; color: #ffffff; box-shadow: 0 4px 12px rgba(0, 132, 61, 0.25); display: flex; align-items: center; gap: 8px;"
                                onmouseover="this.style.background='#006d32'" onmouseout="this.style.background='#00843d'">
                            <i data-lucide="cpu" style="width: 16px; height: 16px;"></i> Iniciar Análisis IA
                        </button>
                    </div>
                </div>

                {{-- Analyzing Progress State --}}
                <div id="state-analyzing" class="hidden" style="width: 100%; max-width: 400px; margin: 0 auto; text-align: left; padding: 1.5rem 0;">
                    <h3 style="color: #0f172a; font-weight: 800; text-align: center; margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: center; gap: 8px; font-size: 1.05rem;">
                        <i data-lucide="cpu" style="width: 20px; height: 20px; color: #00843d; animation: pulse 1.5s infinite;"></i> Procesando imagen con IA...
                    </h3>
                    <div style="display: flex; flex-direction: column; gap: 1.25rem;" id="stages-container">
                        @foreach([
                            ['id' => 'stage-detect', 'icon' => 'scan-face', 'text' => 'Detectando producto o muestra...'],
                            ['id' => 'stage-process', 'icon' => 'network', 'text' => 'Buscando en la tienda y stock...'],
                            ['id' => 'stage-compile', 'icon' => 'file-text', 'text' => 'Generando diagnóstico y recomendación...']
                        ] as $i => $stage)
                            <div style="display: flex; align-items: center; gap: 14px; opacity: {{ $i === 0 ? '1' : '0.35' }}; transition: opacity 0.5s;" id="{{ $stage['id'] }}">
                                <div style="width: 36px; height: 36px; border-radius: 50%; border: 1px solid #bbf7d0; display: flex; align-items: center; justify-content: center; background: #f0fdf4;">
                                    <i data-lucide="{{ $stage['icon'] }}" style="width: 18px; height: 18px; color: #00843d;"></i>
                                </div>
                                <div style="flex: 1;">
                                    <p style="color: #0f172a; font-size: 0.85rem; font-weight: 700;">{{ $stage['text'] }}</p>
                                    <div style="height: 4px; background: #e2e8f0; border-radius: 99px; margin-top: 6px; overflow: hidden; display: none;" id="{{ $stage['id'] }}-bar">
                                        <div style="height: 100%; background: #00843d; width: 0%; transition: width 1.5s linear;"></div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Results Container --}}
        <div id="state-results" class="hidden" style="margin-top: 2rem; display: flex; flex-direction: column; gap: 1.5rem;">
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 20px; padding: 1.75rem; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);">
                <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #e2e8f0; padding-bottom: 1rem; margin-bottom: 1.25rem;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <img id="result-thumb" src="" alt="Imagen analizada" style="width: 48px; height: 48px; border-radius: 10px; object-fit: cover; border: 1px solid #cbd5e1;">
                        <div>
                            <h3 style="color: #0f172a; font-weight: 800; font-size: 1.1rem; margin: 0;" id="result-title">Diagnóstico Visual Completado</h3>
                            <span style="font-size: 0.75rem; font-weight: 800; color: #00843d; text-transform: uppercase; letter-spacing: 0.05em;" id="result-usecase-label">Búsqueda en Tienda</span>
                        </div>
                    </div>
                    <button type="button" onclick="resetUpload()"
                            style="padding: 8px 16px; border-radius: 99px; font-size: 0.75rem; font-weight: 700; background: #f1f5f9; border: 1px solid #cbd5e1; color: #475569; cursor: pointer;">
                        Nuevo Análisis
                    </button>
                </div>

                <div style="color: #334155; font-size: 0.95rem; line-height: 1.7;" id="result-content"></div>

                <div id="vision-details" class="hidden" style="margin-top: 1.25rem; display: grid; gap: 1rem;">
                    <div id="process-section" class="hidden">
                        <h4 style="color: #0f172a; font-size: 0.85rem; font-weight: 800; margin-bottom: 8px;">Categorías / Características detectadas</h4>
                        <div id="process-list" style="display: flex; gap: 8px; flex-wrap: wrap;"></div>
                    </div>
                    <div id="findings-section" class="hidden">
                        <h4 style="color: #0f172a; font-size: 0.85rem; font-weight: 800; margin-bottom: 8px;">Detalles observados</h4>
                        <ul id="findings-list" style="color: #475569; margin: 0; padding-left: 1.25rem; line-height: 1.65;"></ul>
                    </div>
                    <div id="recommendations-section" class="hidden">
                        <h4 style="color: #0f172a; font-size: 0.85rem; font-weight: 800; margin-bottom: 8px;">Recomendación técnica</h4>
                        <ul id="recommendations-list" style="color: #475569; margin: 0; padding-left: 1.25rem; line-height: 1.65;"></ul>
                    </div>
                </div>
            </div>

            {{-- Products Recommendation Section --}}
            <div id="products-section" class="hidden" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 20px; padding: 1.75rem; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);">
                <h3 style="color: #0f172a; font-size: 1.1rem; font-weight: 800; margin-bottom: 4px;">Productos recomendados</h3>
                <p style="color: #64748b; font-size: 0.85rem; margin-bottom: 1.25rem;">Selecciona los artículos compatibles con tu requerimiento para agregarlos a tu orden o cotización.</p>
                <div id="products-list" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px;"></div>
                @if (empty($frontendData['customer']['authenticated']))
                    <div id="quote-customer-fields" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;margin-top:1.25rem;padding:16px;border-radius:14px;background:#f8fafc;border:1px solid #e2e8f0;">
                        <div style="grid-column:1/-1;color:#1e293b;font-size:.82rem;font-weight:700;">¿Dónde enviamos tu cotización? (Sin necesidad de registro previo)</div>
                        <input id="quote-customer-name" type="text" maxlength="255" autocomplete="name" placeholder="Nombre completo" style="padding:10px 14px;border-radius:99px;border:1px solid #cbd5e1;background:#fff;color:#0f172a;font-size:0.85rem;outline:none;">
                        <input id="quote-customer-email" type="email" maxlength="255" autocomplete="email" placeholder="Correo electrónico" style="padding:10px 14px;border-radius:99px;border:1px solid #cbd5e1;background:#fff;color:#0f172a;font-size:0.85rem;outline:none;">
                        <input id="quote-customer-phone" type="tel" maxlength="50" autocomplete="tel" placeholder="Teléfono / WhatsApp" style="padding:10px 14px;border-radius:99px;border:1px solid #cbd5e1;background:#fff;color:#0f172a;font-size:0.85rem;outline:none;">
                    </div>
                @endif
                <button type="button" id="quote-link" onclick="requestQuotation()" class="hidden" style="width:100%; margin-top: 1.25rem; padding: 13px 20px; border-radius: 99px; border:0; color: #ffffff; background: #00843d; font-size: 0.85rem; font-weight: 800; display: none; align-items: center; justify-content: center; gap: 8px; cursor:pointer; box-shadow: 0 4px 12px rgba(0, 132, 61, 0.25);" onmouseover="this.style.background='#006d32'" onmouseout="this.style.background='#00843d'">
                    <i data-lucide="file-text" style="width:18px;height:18px;"></i>
                    <span>Generar y Recibir Cotización</span>
                </button>
            </div>

            {{-- Assistant Follow-up Section --}}
            <div id="assistant-section" class="hidden" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 20px; padding: 1.5rem; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);">
                <h3 style="color: #0f172a; font-size: 1rem; font-weight: 800; margin-bottom: 6px;">¿Deseas afinar tu recomendación?</h3>
                <p id="assistant-question" style="color: #475569; font-size: 0.88rem; margin-bottom: 12px;"></p>
                <div id="assistant-answer" class="hidden" style="color: #006d32; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px; padding: 12px 16px; margin-bottom: 12px; font-size: 0.88rem; line-height: 1.55;"></div>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <input id="assistant-input" type="text" maxlength="500" placeholder="Ejemplo: características, medida o especificación..." style="flex: 1; min-width: 220px; padding: 11px 16px; border-radius: 99px; border: 1px solid #cbd5e1; background: #f8fafc; color: #0f172a; font-size: 0.85rem; outline: none;" onfocus="this.style.borderColor='#00843d'" onblur="this.style.borderColor='#cbd5e1'">
                    <button type="button" id="assistant-send" onclick="askAssistant()" style="padding: 11px 24px; border: 0; border-radius: 99px; background: #00843d; color: #fff; font-weight: 800; font-size: 0.85rem; cursor: pointer;" onmouseover="this.style.background='#006d32'" onmouseout="this.style.background='#00843d'">Consultar</button>
                </div>
            </div>
        </div>

    </div>
</div>

<style>
@keyframes scan { 0% { top: 0; } 100% { top: 100%; } }
@keyframes pulse { 0%,100% { opacity: 1; } 50% { opacity: 0.4; } }
</style>
@endsection

@section('store-scripts')
<script>
var VISION_ENDPOINT = @json($visionEndpoint);
var SUPPORT_ENDPOINT = @json($supportEndpoint);
var CART_URL = @json($cartUrl);
var QUOTATION_ENDPOINT = @json($quotationEndpoint);
var CURRENCY_SYMBOL = @json($frontendData['currency']['symbol'] ?? 'S/');
var currentUsecase = 'identify';
var selectedFile = null;
var lastVisionContext = '';
var lastVisionAnalysisId = null;

function selectUsecase(id) {
    currentUsecase = id;
    ['identify', 'part', 'support'].forEach(function(u) {
        var btn = document.getElementById('btn-' + u);
        var icon = document.getElementById('icon-' + u);
        var text = document.getElementById('text-' + u);
        if (u === id) {
            btn.style.background = '#f0fdf4';
            btn.style.borderColor = '#00843d';
            btn.style.boxShadow = '0 4px 14px rgba(0, 132, 61, 0.12)';
            if (icon) icon.style.color = '#00843d';
            if (text) text.style.color = '#006d32';
        } else {
            btn.style.background = '#ffffff';
            btn.style.borderColor = '#e2e8f0';
            btn.style.boxShadow = '0 2px 4px rgba(0, 0, 0, 0.03)';
            if (icon) icon.style.color = '#64748b';
            if (text) text.style.color = '#334155';
        }
    });
}

function handleFileSelect(e) {
    var file = e.target.files[0];
    if (!file) return;
    selectedFile = file;

    var reader = new FileReader();
    reader.onload = function(evt) {
        document.getElementById('image-preview').src = evt.target.result;
        document.getElementById('state-upload').classList.add('hidden');
        document.getElementById('state-preview').classList.remove('hidden');
    };
    reader.readAsDataURL(file);
}

function resetUpload() {
    selectedFile = null;
    document.getElementById('file-input').value = '';
    document.getElementById('state-preview').classList.add('hidden');
    document.getElementById('state-analyzing').classList.add('hidden');
    document.getElementById('state-results').classList.add('hidden');
    document.getElementById('state-upload').classList.remove('hidden');
    document.getElementById('scanning-line').classList.add('hidden');
    document.getElementById('products-section').classList.add('hidden');
    document.getElementById('assistant-section').classList.add('hidden');
}

function startAnalysis() {
    if (!selectedFile) return;

    document.getElementById('state-preview').classList.add('hidden');
    document.getElementById('state-analyzing').classList.remove('hidden');

    var formData = new FormData();
    formData.append('image', selectedFile);
    formData.append('use_case', currentUsecase);

    runStageAnimation(function() {
        fetch(VISION_ENDPOINT, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': window.STORE_CSRF || ''
            },
            body: formData
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            document.getElementById('state-analyzing').classList.add('hidden');
            document.getElementById('state-results').classList.remove('hidden');
            document.getElementById('result-thumb').src = document.getElementById('image-preview').src;

            renderVisionResult(data);

            var labelMap = { identify: 'Identificación de Producto', part: 'Repuesto o Pieza', support: 'Consulta Técnica' };
            document.getElementById('result-usecase-label').textContent = labelMap[currentUsecase] || 'Análisis Visión';
            if (window.lucide) lucide.createIcons();
        })
        .catch(function(err) {
            document.getElementById('state-analyzing').classList.add('hidden');
            showToast('Error al procesar la imagen', true);
            resetUpload();
        });
    });
}

function renderVisionResult(data) {
    lastVisionAnalysisId = data.id || null;
    var analysisText = data.analysis || data.message || 'No se pudo completar el análisis visual.';
    document.getElementById('result-content').textContent = analysisText;

    renderList('findings-section', 'findings-list', data.hallazgos || []);
    renderList('recommendations-section', 'recommendations-list', data.recomendaciones || []);

    var processes = Array.isArray(data.procesos) ? data.procesos : [];
    var processSection = document.getElementById('process-section');
    var processList = document.getElementById('process-list');
    processList.innerHTML = '';
    processes.forEach(function(process) {
        var badge = document.createElement('span');
        badge.textContent = String(process).replace(/_/g, ' ');
        badge.style.cssText = 'padding:5px 12px;border-radius:99px;background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;font-size:.75rem;font-weight:700;text-transform:capitalize';
        processList.appendChild(badge);
    });
    processSection.classList.toggle('hidden', processes.length === 0);
    document.getElementById('vision-details').classList.remove('hidden');

    renderProducts(data.products || []);

    lastVisionContext = [
        'Producto identificado: ' + (data.producto || 'no identificado'),
        'Etapa actual: ' + (data.etapa || 'no determinada'),
        'Diagnóstico: ' + analysisText,
        'Procesos recomendados: ' + processes.join(', '),
        'Productos recomendados: ' + (data.products || []).map(function(p) { return p.name; }).join(', ')
    ].join('\n');

    var question = data.pregunta_asistente || '¿Tienes algún requerimiento específico de capacidad o uso para este producto?';
    document.getElementById('assistant-question').textContent = question;
    document.getElementById('assistant-section').classList.remove('hidden');
    if (window.lucide) lucide.createIcons();
}

function requestQuotation() {
    var button = document.getElementById('quote-link');
    var nameInput = document.getElementById('quote-customer-name');
    var emailInput = document.getElementById('quote-customer-email');
    var phoneInput = document.getElementById('quote-customer-phone');
    var customer = {
        customer_name: nameInput ? nameInput.value.trim() : null,
        customer_email: emailInput ? emailInput.value.trim() : null,
        customer_phone: phoneInput ? phoneInput.value.trim() : null
    };

    if (nameInput && (!customer.customer_name || !customer.customer_email || !customer.customer_phone)) {
        showToast('Completa tu nombre, correo y teléfono para recibir la cotización.', true);
        return;
    }

    button.disabled = true;
    button.textContent = 'Generando...';
    fetch(QUOTATION_ENDPOINT, {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': window.STORE_CSRF || ''},
        body: JSON.stringify(Object.assign({vision_analysis_id: lastVisionAnalysisId, notes: lastVisionContext.slice(0, 1000)}, customer))
    }).then(function(response) {
        return response.json().then(function(data) { return {ok: response.ok, data: data}; });
    }).then(function(result) {
        if (!result.ok) {
            var validationErrors = result.data.errors ? Object.values(result.data.errors).flat() : [];
            throw new Error(validationErrors[0] || result.data.message || 'No se pudo generar la cotización');
        }
        window.location.href = result.data.quotationUrl;
    }).catch(function(error) {
        button.disabled = false;
        button.textContent = 'Generar cotización';
        showToast(error.message || 'No se pudo generar la cotización', true);
    });
}

function renderList(sectionId, listId, values) {
    var section = document.getElementById(sectionId);
    var list = document.getElementById(listId);
    list.innerHTML = '';
    (Array.isArray(values) ? values : []).forEach(function(value) {
        var item = document.createElement('li');
        item.textContent = value;
        list.appendChild(item);
    });
    section.classList.toggle('hidden', !values || values.length === 0);
}

function renderProducts(products) {
    var section = document.getElementById('products-section');
    var list = document.getElementById('products-list');
    list.innerHTML = '';
    section.classList.toggle('hidden', !products.length);

    products.forEach(function(product) {
        var card = document.createElement('article');
        card.style.cssText = 'background:#ffffff;border:1px solid #e2e8f0;border-radius:14px;padding:12px;display:flex;flex-direction:column;gap:8px;box-shadow:0 2px 4px rgba(0,0,0,0.03);';
        var price = Number(product.priceMin || 0).toFixed(2);
        var image = document.createElement('img');
        image.src = safeImageUrl(product.imageUrl);
        image.alt = String(product.name || '');
        image.style.cssText = 'width:100%;height:120px;object-fit:cover;border-radius:8px;background:#f8fafc;';
        card.appendChild(image);

        var name = document.createElement('strong');
        name.textContent = String(product.name || '');
        name.style.cssText = 'color:#0f172a;font-size:.85rem;line-height:1.3;';
        card.appendChild(name);

        var category = document.createElement('span');
        category.textContent = String(product.category || '');
        category.style.cssText = 'color:#64748b;font-size:.75rem;';
        card.appendChild(category);

        var priceElement = document.createElement('span');
        priceElement.textContent = String(CURRENCY_SYMBOL) + ' ' + price;
        priceElement.style.cssText = 'color:#00843d;font-weight:900;font-size:0.95rem;';
        card.appendChild(priceElement);

        if (product.addToCart && product.addToCart.canPurchase) {
            var button = document.createElement('button');
            button.type = 'button';
            button.textContent = 'Agregar al Carrito';
            button.style.cssText = 'padding:9px 14px;border:0;border-radius:99px;background:#00843d;color:#fff;font-weight:800;font-size:0.8rem;cursor:pointer;box-shadow:0 2px 8px rgba(0,132,61,0.25);';
            button.addEventListener('click', function() {
                addRecommendedProduct(button, Number(product.addToCart.variationId), safeSameOriginUrl(product.addToCart.action));
            });
            card.appendChild(button);
        } else {
            var unavailable = document.createElement('span');
            unavailable.textContent = 'Consultar disponibilidad';
            unavailable.style.cssText = 'color:#ff5f00;font-size:.75rem;font-weight:800;text-align:center;';
            card.appendChild(unavailable);
        }
        list.appendChild(card);
    });
}

function addRecommendedProduct(button, variationId, action) {
    if (!action) {
        showToast('La acción del producto no es válida.', true);
        return;
    }
    button.disabled = true;
    fetch(action, {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': window.STORE_CSRF || ''},
        body: JSON.stringify({variation_id: variationId, quantity: 1})
    }).then(function(response) {
        if (!response.ok) throw new Error('No se pudo agregar');
        return response.json();
    }).then(function(data) {
        button.textContent = '¡Agregado!';
        button.style.background = '#10b981';
        var quoteLink = document.getElementById('quote-link');
        quoteLink.style.display = 'flex';
        quoteLink.classList.remove('hidden');
        window.dispatchEvent(new CustomEvent('cart-updated', {detail: data}));
    }).catch(function() {
        button.disabled = false;
        showToast('No se pudo agregar el producto', true);
    });
}

function askAssistant() {
    var input = document.getElementById('assistant-input');
    var question = input.value.trim();
    if (!question) return;
    var button = document.getElementById('assistant-send');
    button.disabled = true;
    button.textContent = 'Consultando...';

    fetch(SUPPORT_ENDPOINT, {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': window.STORE_CSRF || ''},
        body: JSON.stringify({question: question, mode: 'support', conversation: [{role: 'user', content: lastVisionContext}]})
    }).then(function(response) { return response.json(); })
      .then(function(data) {
          var answer = data.answer || data.message || 'No se pudo responder en este momento.';
          var box = document.getElementById('assistant-answer');
          box.textContent = answer;
          box.classList.remove('hidden');
          input.value = '';
      }).catch(function() {
          showToast('No se pudo consultar al asistente', true);
      }).finally(function() {
          button.disabled = false;
          button.textContent = 'Consultar';
      });
}

function escapeHtml(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function(char) {
        return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char];
    });
}

function escapeAttribute(value) {
    return escapeHtml(value).replace(/`/g, '&#096;');
}

function safeSameOriginUrl(value) {
    try {
        var url = new URL(String(value || ''), window.location.origin);
        return url.origin === window.location.origin && /^(https?:)$/.test(url.protocol) ? url.href : '';
    } catch (e) {
        return '';
    }
}

function safeImageUrl(value) {
    try {
        var raw = String(value || '');
        if (/^data:image\/(?:png|jpe?g|gif|webp);base64,/i.test(raw)) return raw;
        var url = new URL(raw, window.location.origin);
        return /^(https?:|blob:)$/.test(url.protocol) ? url.href : '';
    } catch (e) {
        return '';
    }
}

function runStageAnimation(onComplete) {
    var stages = ['stage-detect', 'stage-process', 'stage-compile'];
    var idx = 0;

    function step() {
        if (idx >= stages.length) {
            if (onComplete) onComplete();
            return;
        }
        var curr = document.getElementById(stages[idx]);
        if (curr) curr.style.opacity = '1';
        var barContainer = document.getElementById(stages[idx] + '-bar');
        if (barContainer) {
            barContainer.style.display = 'block';
            var innerBar = barContainer.querySelector('div');
            setTimeout(function() { if (innerBar) innerBar.style.width = '100%'; }, 50);
        }
        idx++;
        setTimeout(step, 800);
    }
    step();
}
</script>
@endsection
