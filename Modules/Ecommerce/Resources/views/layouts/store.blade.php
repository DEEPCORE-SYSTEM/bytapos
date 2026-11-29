@php
    $locale = session()->get('user.language', app()->getLocale() ?: config('app.locale'));
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">

    <head>
    <script src="{{ asset('js/cookie-consent.js') }}?v=1"></script>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description"
            content="{{ $pageTitle ?? ($frontendData['business']['description'] ?? 'Tienda online') }}">

        <title>{{ $pageTitle ?? ($frontendData['business']['name'] ?? 'Tienda') }}</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link
            href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;700&display=swap"
            rel="stylesheet">
        <script src="https://cdn.tailwindcss.com"></script>

        @php
            $manifest = json_decode(@file_get_contents(public_path('build-ecommerce/manifest.json')), true);
            $cssStylesFile = $manifest['Resources/assets/css/styles/index.css']['file'] ?? null;
            $perfJsFile = $manifest['Resources/assets/js/performance.js']['file'] ?? null;
        @endphp
        @if ($cssStylesFile)
            <link rel="stylesheet" href="/build-ecommerce/{{ $cssStylesFile }}">
        @endif
    </head>

    <body class="powertech-store">
        @include('ecommerce::storefront.partials.powertech-theme')
        <div class="min-h-screen flex flex-col">
            @include('ecommerce::storefront.partials.header')

            <main class="flex-1 store-main">
                @yield('store-content')
            </main>

            @include('ecommerce::storefront.partials.footer')
        </div>

        {{-- Sin barra de navegación inferior en móvil: el encabezado ya tiene buscador,
             categorías, cuenta y carrito. Solo las páginas con barra de pago propia
             (producto, carrito) reservan espacio abajo. --}}
        @sectionMissing('hide-mobile-nav')
            <style>@media (max-width: 767px) { .store-main { padding-bottom: env(safe-area-inset-bottom, 0px) !important; } }</style>
        @endif

        @include('ecommerce::storefront.partials.whatsapp-float', ['waFloatRaised' => View::hasSection('hide-mobile-nav')])

        <script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js" defer></script>
        @if ($perfJsFile ?? null)
            <script src="/build-ecommerce/{{ $perfJsFile }}" defer></script>
        @endif

        <script>
            var STORE_CSRF = '{{ csrf_token() }}';
            var STORE_CURRENCY = @json($frontendData['currency'] ?? ['symbol' => '$', 'precision' => 2]);
            var STORE_LOCALE = '{{ $locale }}';
            var STORE_FLASH = @json($frontendData['flash'] ?? null);

            function formatMoney(value) {
                var amount = Number(value || 0);
                var symbol = STORE_CURRENCY.symbol || '$';
                var precision = STORE_CURRENCY.precision || 2;
                return symbol + amount.toLocaleString(undefined, {
                    minimumFractionDigits: precision,
                    maximumFractionDigits: precision
                });
            }

            function storeRequest(url, options) {
                options = options || {};
                var method = options.method || 'POST';
                var headers = {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': STORE_CSRF
                };
                var body;

                if (options.formData) {
                    options.formData.set('_token', STORE_CSRF);
                    body = options.formData;
                } else {
                    headers['Content-Type'] = 'application/x-www-form-urlencoded; charset=UTF-8';
                    var params = new URLSearchParams();
                    params.set('_token', STORE_CSRF);
                    if (options.payload) {
                        Object.keys(options.payload).forEach(function(key) {
                            params.set(key, options.payload[key]);
                        });
                    }
                    body = params.toString();
                }

                if (method === 'DELETE') {
                    headers['Content-Type'] = 'application/x-www-form-urlencoded; charset=UTF-8';
                    body = '_token=' + encodeURIComponent(STORE_CSRF) + '&_method=DELETE';
                    method = 'POST';
                }

                return fetch(url, {
                    method: method,
                    headers: headers,
                    body: body,
                    credentials: 'same-origin'
                }).then(function(response) {
                    return response.json().then(function(data) {
                        if (!response.ok) {
                            var err = new Error(data.message || 'La solicitud falló.');
                            err.status = response.status;
                            err.data = data;
                            throw err;
                        }
                        return data;
                    });
                }).catch(function(error) {
                    console.error('Request error:', error);
                    throw error;
                });
            }

            function addToCart(productId, variationId, quantity, actionUrl) {
                var btn = document.getElementById('add-to-cart-' + productId);
                var original = btn ? btn.innerHTML : null;
                if (btn) {
                    btn.disabled = true;
                    btn.innerHTML = 'Agregando...';
                }

                storeRequest(actionUrl, {
                    method: 'POST',
                    payload: {
                        variation_id: variationId,
                        quantity: quantity
                    }
                }).then(function(data) {
                    var count = (data.summary && data.summary.cartCount) || (data.navigation && data.navigation
                        .cartCount) || 0;
                    updateCartBadge(count);
                    showToast('Producto agregado al carrito');
                    if (btn) {
                        btn.innerHTML = '¡Agregado!';
                        setTimeout(function() {
                            btn.innerHTML = original;
                            btn.disabled = false;
                            if (window.lucide) lucide.createIcons();
                        }, 2000);
                    }
                }).catch(function(err) {
                    showToast(err.message || 'Error al agregar', true);
                    if (btn) {
                        btn.innerHTML = original;
                        btn.disabled = false;
                    }
                });
            }

            function updateCartBadge(count) {
                var badges = document.querySelectorAll('[data-cart-count]');
                badges.forEach(function(badge) {
                    badge.textContent = count;
                    badge.style.display = count > 0 ? 'flex' : 'none';
                });
                window.dispatchEvent(new CustomEvent('cart-updated', {
                    detail: {
                        count: count
                    }
                }));
            }

            function showToast(msg, isError, duration = 3000) {
                var existing = document.getElementById('store-toast');
                if (existing) existing.remove();

                var toast = document.createElement('div');
                toast.id = 'store-toast';
                toast.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:9999;' +
                    'padding:12px 20px;font-size:13px;font-weight:700;color:#fff;border-radius:99px;' +
                    'border:1px solid ' + (isError ? '#dc2626' : '#00843d') + ';' +
                    'background:' + (isError ? '#dc2626' : '#00843d') + ';box-shadow: 0 10px 25px rgba(0,0,0,0.18);';
                toast.textContent = msg;
                document.body.appendChild(toast);

                setTimeout(function() {
                    toast.remove();
                }, duration);
            }

            document.addEventListener('DOMContentLoaded', function() {
                if (STORE_FLASH && STORE_FLASH.message) {
                    showToast(STORE_FLASH.message, !STORE_FLASH.success, 4200);
                }
                if (window.lucide) lucide.createIcons();
            });
        </script>

        @yield('store-scripts')

        @php
            $_widgetSupportUrl = null;
            $_widgetCatalogUrl = null;
            $_widgetBizName = $frontendData['business']['name'] ?? 'Tienda';
            $_widgetCustomerAuthenticated = !empty($frontendData['customer']['authenticated']);
            $_widgetHistoryUrl = null;
            $_widgetNewConversationUrl = null;
            try {
                if (!empty($frontendData['ai']['installed']) && !empty($frontendData['ai']['supportEnabled']) && request()->route('business_id') && request()->route('location_id')) {
                    $_widgetSupportUrl = route('ecommerce.storefront.ai.support', [
                        request()->route('business_id'),
                        request()->route('location_id'),
                    ]);
                    $_widgetCatalogUrl = route('ecommerce.storefront.catalog', [
                        request()->route('business_id'),
                        request()->route('location_id'),
                    ]);
                    $_widgetHistoryUrl = route('ecommerce.storefront.ai.history', [request()->route('business_id'), request()->route('location_id')]);
                    $_widgetNewConversationUrl = route('ecommerce.storefront.ai.new-conversation', [request()->route('business_id'), request()->route('location_id')]);
                }
            } catch (\Throwable $e) {
            }
        @endphp

        @if ($_widgetSupportUrl)
            {{-- Asistente IA — widget flotante --}}
            <style>
                #ai-widget * {
                    box-sizing: border-box;
                }

                #ai-widget {
                    position: fixed;
                    bottom: 24px;
                    right: 24px;
                    z-index: 9990;
                    pointer-events: none;
                }

                #ai-widget>* {
                    pointer-events: auto;
                }

                #ai-widget-btn {
                    width: 56px;
                    height: 56px;
                    border-radius: 50%;
                    background: var(--gold-500);
                    border: none;
                    cursor: pointer;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    transition: background 0.2s ease, transform 0.2s ease;
                }

                #ai-widget-btn:hover {
                    transform: translateY(-1px);
                }

                #ai-widget-btn.open {
                    background: var(--sky-500);
                }

                #ai-widget-panel {
                    position: absolute;
                    bottom: 68px;
                    right: 0;
                    width: 340px;
                    max-height: 520px;
                    display: flex;
                    flex-direction: column;
                    background: var(--bg-card);
                    border: 1px solid var(--border-color);
                    border-radius: var(--radius-lg);
                    overflow: hidden;
                    opacity: 0;
                    visibility: hidden;
                    pointer-events: none;
                    transform: translateY(12px) scale(0.98);
                    transition: opacity 0.2s ease, transform 0.2s ease, visibility 0.2s ease;
                }

                #ai-widget-panel.is-open {
                    opacity: 1;
                    visibility: visible;
                    pointer-events: auto;
                    transform: translateY(0) scale(1);
                }

                #ai-wgt-header {
                    display: flex;
                    align-items: center;
                    gap: 12px;
                    padding: 14px 16px;
                    border-bottom: 1px solid var(--border-color);
                }

                .aiwgt-avatar-face {
                    width: 40px;
                    height: 40px;
                    border-radius: 50%;
                    background: var(--bg-surface);
                    border: 1px solid var(--gold-500);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 20px;
                }

                .aiwgt-name {
                    color: var(--text-primary);
                    font-weight: 700;
                    font-size: 13px;
                }

                .aiwgt-status {
                    font-size: 11px;
                    color: var(--text-secondary);
                    margin-top: 2px;
                }

                #ai-wgt-close {
                    width: 28px;
                    height: 28px;
                    border-radius: 50%;
                    background: transparent;
                    border: 1px solid var(--border-color);
                    cursor: pointer;
                    color: var(--text-secondary);
                    margin-left: auto;
                }

                #ai-wgt-messages {
                    flex: 1;
                    overflow-y: auto;
                    padding: 12px 16px;
                    display: flex;
                    flex-direction: column;
                    gap: 8px;
                    min-height: 160px;
                    max-height: 280px;
                }

                .aiwgt-bubble {
                    max-width: 86%;
                    padding: 8px 12px;
                    border-radius: 10px;
                    font-size: 13px;
                    line-height: 1.5;
                    color: var(--text-primary);
                }

                .aiwgt-bubble.user {
                    align-self: flex-end;
                    background: var(--gold-500);
                    color: #ffffff;
                }

                .aiwgt-bubble.assistant,
                .aiwgt-bubble.thinking {
                    align-self: flex-start;
                    background: var(--bg-surface);
                    border: 1px solid var(--border-color);
                }

                #ai-wgt-input-area {
                    padding: 10px 14px 14px;
                    border-top: 1px solid var(--border-color);
                }

                #ai-wgt-status {
                    text-align: center;
                    font-size: 11px;
                    color: var(--text-disabled);
                    margin-bottom: 8px;
                    min-height: 15px;
                }

                .aiwgt-actions {
                    display: flex;
                    align-items: center;
                    gap: 8px;
                }

                #ai-mic-btn {
                    flex-shrink: 0;
                    width: 44px;
                    height: 44px;
                    border-radius: 50%;
                    background: var(--gold-500);
                    border: none;
                    cursor: pointer;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }

                #ai-mic-btn.listening {
                    background: var(--danger-500);
                }

                #ai-mic-btn:disabled {
                    opacity: 0.45;
                    cursor: default;
                }

                .aiwgt-text-row {
                    display: flex;
                    gap: 6px;
                    flex: 1;
                }

                #ai-text-input {
                    flex: 1;
                }

                #ai-send-btn {
                    width: 40px;
                    height: 40px;
                    border-radius: 50%;
                    flex-shrink: 0;
                    background: var(--bg-surface);
                    border: 1px solid var(--gold-500);
                    cursor: pointer;
                    color: var(--gold-400);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }

                #ai-send-btn:disabled {
                    opacity: 0.4;
                    cursor: default;
                }

                .aiwgt-no-voice {
                    font-size: 10px;
                    color: var(--text-disabled);
                    text-align: center;
                    margin-top: 6px;
                }

                .aiwgt-product-grid {
                    display: grid;
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                    gap: 8px;
                    margin-top: 4px;
                }

                .aiwgt-product-card {
                    background: var(--bg-surface);
                    border: 1px solid var(--border-color);
                    border-radius: 8px;
                    overflow: hidden;
                    display: flex;
                    flex-direction: column;
                }

                .aiwgt-product-img {
                    width: 100%;
                    height: 70px;
                    object-fit: cover;
                }

                .aiwgt-product-info {
                    padding: 6px 8px 4px;
                    flex: 1;
                }

                .aiwgt-product-name {
                    font-size: 11px;
                    font-weight: 700;
                    color: var(--text-primary);
                    margin: 0 0 2px;
                }

                .aiwgt-product-price {
                    font-size: 12px;
                    font-weight: 900;
                    color: var(--gold-400);
                    margin: 0 0 3px;
                }

                .aiwgt-product-status {
                    font-size: 9px;
                    font-weight: 600;
                    text-transform: uppercase;
                    padding: 2px 6px;
                    border-radius: 20px;
                }

                .aiwgt-product-status.in-stock {
                    color: var(--success-400);
                }

                .aiwgt-product-status.out-stock {
                    color: var(--danger-400);
                }

                .aiwgt-add-btn {
                    margin: 6px 8px 8px;
                    padding: 5px 8px;
                    font-size: 10px;
                    font-weight: 700;
                    background: transparent;
                    border: 1px solid var(--gold-500);
                    color: var(--gold-400);
                    border-radius: 6px;
                    cursor: pointer;
                }

                .aiwgt-catalog-link {
                    display: inline-flex;
                    margin-top: 8px;
                    padding: 6px 12px;
                    font-size: 10px;
                    font-weight: 700;
                    border: 1px solid var(--sky-500);
                    color: var(--sky-400);
                    border-radius: 8px;
                    text-decoration: none;
                }

                .aiwgt-history-actions { margin-left:auto; display:flex; gap:6px; }
                .aiwgt-history-actions button { border:1px solid rgba(255,255,255,.25); background:transparent; color:#fff; border-radius:8px; padding:5px 8px; font-size:10px; cursor:pointer; }

                @media(max-width:767px) {
                    #ai-widget {
                        bottom: calc(var(--bottom-nav-h, 60px) + env(safe-area-inset-bottom, 0px) + 12px);
                        right: 12px;
                    }

                    #ai-widget-panel {
                        width: calc(100vw - 24px);
                        max-height: 60vh;
                    }
                }
            </style>

            <div id="ai-widget">
                <div id="ai-widget-panel" aria-hidden="true">
                    <div id="ai-wgt-header">
                        <div class="aiwgt-avatar-face" id="ai-avatar-face">🤖</div>
                        <div>
                            <div class="aiwgt-name">Asistente IA · {{ $_widgetBizName }}</div>
                            <div class="aiwgt-status" id="ai-status-lbl">En línea</div>
                        </div>
                        @if($_widgetCustomerAuthenticated)
                            <div class="aiwgt-history-actions"><button id="ai-wgt-new" type="button" title="Nueva conversación">Nuevo</button></div>
                        @endif
                        <button id="ai-wgt-close" title="Cerrar" type="button">✕</button>
                    </div>
                    <div id="ai-wgt-messages"></div>
                    <div id="ai-wgt-input-area">
                        <div id="ai-wgt-status">Presiona el micrófono para hablar</div>
                        <div class="aiwgt-actions">
                            <button id="ai-mic-btn" title="Hablar con el asistente" type="button">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none"
                                    viewBox="0 0 24 24" stroke="white" stroke-width="2">
                                    <rect x="9" y="1" width="6" height="11" rx="3" />
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M19 11a7 7 0 0 1-14 0M12 19v4M8 23h8" />
                                </svg>
                            </button>
                            <div class="aiwgt-text-row">
                                <input id="ai-text-input" type="text" placeholder="o escríbeme aquí..."
                                    autocomplete="off" />
                                <button id="ai-send-btn" title="Enviar" type="button">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M22 2 11 13M22 2 15 22l-4-9-9-4 20-7z" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <button id="ai-widget-btn" title="Abrir asistente IA" type="button">
                    <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" fill="none"
                        viewBox="0 0 24 24" stroke="white" stroke-width="1.8">
                        <rect x="3" y="11" width="18" height="11" rx="2" />
                        <path stroke-linecap="round" d="M7 11V7a5 5 0 0 1 10 0v4" />
                        <circle cx="9" cy="16" r="1.3" fill="white" stroke="none" />
                        <circle cx="15" cy="16" r="1.3" fill="white" stroke="none" />
                        <path stroke-linecap="round" d="M9.5 19.5q2.5 1.5 5 0" />
                    </svg>
                </button>
            </div>

            <script>
                (function() {
                    'use strict';

                    var SUPPORT_URL = @json($_widgetSupportUrl);
                    var CATALOG_URL = @json($_widgetCatalogUrl);
                    var BIZ_NAME = @json($_widgetBizName);
                    var CUSTOMER_AUTHENTICATED = @json($_widgetCustomerAuthenticated);
                    var HISTORY_URL = @json($_widgetHistoryUrl);
                    var NEW_CONVERSATION_URL = @json($_widgetNewConversationUrl);

                    var state = {
                        isOpen: false,
                        hasGreeted: false,
                        gestureReady: false,
                        isListening: false,
                        isSpeaking: false,
                        isThinking: false,
                        conversation: [],
                        recognition: null,
                        listenTimeout: null
                    };

                    var dom = {
                        panel: document.getElementById('ai-widget-panel'),
                        triggerBtn: document.getElementById('ai-widget-btn'),
                        closeBtn: document.getElementById('ai-wgt-close'),
                        messages: document.getElementById('ai-wgt-messages'),
                        micBtn: document.getElementById('ai-mic-btn'),
                        textInput: document.getElementById('ai-text-input'),
                        sendBtn: document.getElementById('ai-send-btn'),
                        statusDiv: document.getElementById('ai-wgt-status'),
                        statusLbl: document.getElementById('ai-status-lbl'),
                        avatarFace: document.getElementById('ai-avatar-face'),
                        inputArea: document.getElementById('ai-wgt-input-area')
                    };
                    dom.newBtn = document.getElementById('ai-wgt-new');

                    var SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
                    var canListen = !!SpeechRec;
                    var speechVoices = [];

                    function getSpeechVoices() {
                        if (!window.speechSynthesis) {
                            return [];
                        }
                        if (speechVoices.length) {
                            return speechVoices;
                        }
                        speechVoices = window.speechSynthesis.getVoices().filter(function(voice) {
                            return voice.lang && voice.lang.toLowerCase().indexOf('es') === 0;
                        });
                        return speechVoices;
                    }

                    if (!canListen) {
                        dom.inputArea.insertAdjacentHTML('beforeend',
                            '<div class="aiwgt-no-voice">Tu navegador no soporta voz — usa el texto</div>');
                        dom.micBtn.style.opacity = '0.4';
                        dom.micBtn.title = 'Reconocimiento de voz no disponible en este navegador';
                    }

                    if (window.speechSynthesis) {
                        getSpeechVoices();
                        window.speechSynthesis.addEventListener('voiceschanged', getSpeechVoices, {
                            once: true
                        });
                    }

                    function setStatus(statusType, text) {
                        dom.statusDiv.textContent = text || (state.gestureReady ?
                            'Presiona el micrófono para hablar' : 'Toca en cualquier parte para activar');
                        if (statusType === 'listening') {
                            dom.avatarFace.textContent = '👂';
                            dom.statusLbl.textContent = 'Escuchando...';
                        } else if (statusType === 'thinking') {
                            dom.avatarFace.textContent = '🤔';
                            dom.statusLbl.textContent = 'Procesando tu consulta...';
                        } else if (statusType === 'speaking') {
                            dom.avatarFace.textContent = '🗣️';
                            dom.statusLbl.textContent = 'Respondiendo...';
                        } else {
                            dom.avatarFace.textContent = '🤖';
                            dom.statusLbl.textContent = 'En línea';
                        }
                    }

                    function addBubble(role, text) {
                        var bubble = document.createElement('div');
                        bubble.className = 'aiwgt-bubble ' + role;
                        bubble.textContent = text;
                        dom.messages.appendChild(bubble);
                        dom.messages.scrollTop = dom.messages.scrollHeight;
                        return bubble;
                    }

                    function addThinking() {
                        var bubble = document.createElement('div');
                        bubble.className = 'aiwgt-bubble thinking';
                        bubble.textContent = '...';
                        dom.messages.appendChild(bubble);
                        dom.messages.scrollTop = dom.messages.scrollHeight;
                        return bubble;
                    }

                    function restoreHistory() {
                        if (!CUSTOMER_AUTHENTICATED || !HISTORY_URL) return Promise.resolve();
                        return fetch(HISTORY_URL, {headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin'})
                            .then(function(response) { return response.ok ? response.json() : null; })
                            .then(function(data) {
                                if (!data || !Array.isArray(data.messages) || !data.messages.length) return;
                                dom.messages.innerHTML = '';
                                state.conversation = data.messages.slice(-12);
                                state.conversation.forEach(function(message) { addBubble(message.role, message.content); });
                                state.hasGreeted = true;
                            }).catch(function() {});
                    }

                    function inviteGuestNaturally() {
                        if (CUSTOMER_AUTHENTICATED) return;
                        try {
                            var key = 'ai_guest_pages_{{ request()->route("business_id") }}_{{ request()->route("location_id") }}';
                            var pages = parseInt(sessionStorage.getItem(key) || '0', 10) + 1;
                            sessionStorage.setItem(key, String(Math.min(pages, 10)));
                            if (pages === 3) {
                                addBubble('assistant', 'Crea una cuenta y podré orientarte mejor según lo que necesitas.');
                                state.hasGreeted = true;
                            }
                        } catch (e) {}
                    }

                    function cleanTextForSpeech(text) {
                        if (!text || typeof text !== 'string') return '';
                        try {
                            return text
                                .replace(/<[^>]*>/g, '')
                                .replace(/\[([^\]]+)\]\([^)]+\)/g, '$1')
                                .replace(/(^|\s)[\-\*\+]\s+/g, '$1, ')
                                .replace(/[\*\#\`\~\_\=\|]/g, '')
                                .replace(/[\p{Extended_Pictographic}\p{Emoji_Presentation}\uFE0F\u200D]/gu, '')
                                .replace(/([\u2700-\u27BF]|[\uE000-\uF8FF]|\uD83C[\uDC00-\uDFFF]|\uD83D[\uDC00-\uDFFF]|[\u2000-\u32FF]|\uD83E[\uDD00-\uDDFF])/g, '')
                                .replace(/[\s,]{2,}/g, ', ')
                                .replace(/\s+/g, ' ')
                                .trim();
                        } catch (e) {
                            return text.replace(/[\*\#\`\~\_\=\|]/g, '').trim();
                        }
                    }

                    function speak(text, onEnd) {
                        if (!window.speechSynthesis) {
                            if (onEnd) onEnd();
                            return;
                        }
                        window.speechSynthesis.cancel();

                        var cleanText = cleanTextForSpeech(text);
                        if (!cleanText) {
                            state.isSpeaking = false;
                            setStatus('', '');
                            if (onEnd) onEnd();
                            return;
                        }

                        state.isSpeaking = true;
                        setStatus('speaking', 'Hablando...');

                        var utterance = new SpeechSynthesisUtterance(cleanText);
                        utterance.lang = 'es-ES';
                        utterance.rate = 1.0;
                        utterance.pitch = 1.05;

                        var esVoice = getSpeechVoices().find(function(voice) {
                            return voice.lang && voice.lang.toLowerCase().indexOf('es') === 0;
                        });
                        if (esVoice) {
                            utterance.voice = esVoice;
                        }

                        utterance.onend = utterance.onerror = function() {
                            state.isSpeaking = false;
                            setStatus('', '');
                            if (onEnd) {
                                onEnd();
                            }
                        };
                        window.speechSynthesis.speak(utterance);
                    }

                    function greetAndListen() {
                        if (state.hasGreeted) {
                            startListening();
                            return;
                        }
                        state.hasGreeted = true;
                        var greeting = '¡Hola! Bienvenido a ' + BIZ_NAME +
                            '. Soy tu asistente virtual. ¿En qué te puedo ayudar hoy?';
                        addBubble('assistant', greeting);
                        speak(greeting, function() {
                            startListening();
                        });
                    }

                    var DISMISSAL =
                        /\b(no|nada|luego|después|ahorita|todavía|gracias|bye|chau|adiós|adios|no gracias|no todavía)\b/i;

                    function clearListenTimeout() {
                        if (state.listenTimeout) {
                            window.clearTimeout(state.listenTimeout);
                            state.listenTimeout = null;
                        }
                    }

                    function startListening() {
                        if (!canListen || state.isListening || state.isThinking || state.isSpeaking) {
                            return;
                        }

                        state.recognition = new SpeechRec();
                        state.recognition.lang = 'es-ES';
                        state.recognition.continuous = false;
                        state.recognition.interimResults = true;

                        state.isListening = true;
                        dom.micBtn.classList.add('listening');
                        setStatus('listening', 'Escuchando...');
                        dom.textInput.value = '';
                        dom.textInput.placeholder = 'Escuchando...';

                        state.recognition.onresult = function(event) {
                            clearListenTimeout();
                            var transcript = '';
                            for (var i = event.resultIndex; i < event.results.length; i++) {
                                transcript += event.results[i][0].transcript;
                            }
                            dom.textInput.value = transcript;
                        };

                        state.recognition.onend = function() {
                            clearListenTimeout();
                            state.isListening = false;
                            dom.micBtn.classList.remove('listening');
                            dom.textInput.placeholder = 'o escríbeme aquí...';
                            var finalText = dom.textInput.value.trim();
                            dom.textInput.value = '';

                            if (!finalText) {
                                setStatus('', '');
                                return;
                            }

                            if (DISMISSAL.test(finalText) && finalText.split(' ').length <= 5) {
                                addBubble('user', finalText);
                                var farewell = 'Entendido, aquí estaré cuando me necesites.';
                                addBubble('assistant', farewell);
                                speak(farewell, function() {
                                    closePanel();
                                });
                                return;
                            }

                            sendMessage(finalText);
                        };

                        state.recognition.onerror = function(event) {
                            clearListenTimeout();
                            state.isListening = false;
                            dom.micBtn.classList.remove('listening');
                            dom.textInput.placeholder = 'o escríbeme aquí...';
                            setStatus('', event.error !== 'aborted' ? 'No se captó audio — intenta de nuevo' : '');
                        };

                        state.recognition.start();

                        state.listenTimeout = window.setTimeout(function() {
                            if (state.isListening && state.recognition) {
                                state.recognition.stop();
                            }
                        }, 8000);
                    }

                    function stopListening() {
                        clearListenTimeout();
                        if (state.recognition && state.isListening) {
                            state.recognition.stop();
                        }
                    }

                    function sendMessage(text) {
                        if (!text || !text.trim() || state.isThinking) {
                            return;
                        }
                        text = text.trim();

                        addBubble('user', text);
                        var thinking = addThinking();

                        state.conversation.push({
                            role: 'user',
                            content: text
                        });
                        state.isThinking = true;
                        dom.micBtn.disabled = true;
                        dom.sendBtn.disabled = true;
                        setStatus('thinking', 'Pensando...');

                        var params = new URLSearchParams();
                        params.set('_token', window.STORE_CSRF || '');
                        params.set('question', text);
                        params.set('mode', 'chatbot');
                        state.conversation.slice(0, -1).slice(-10).forEach(function(message, index) {
                            params.set('conversation[' + index + '][role]', message.role);
                            params.set('conversation[' + index + '][content]', message.content);
                        });

                        fetch(SUPPORT_URL, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded',
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'X-CSRF-TOKEN': window.STORE_CSRF || ''
                                },
                                body: params.toString(),
                                credentials: 'same-origin'
                            })
                            .then(function(response) {
                                return response.json();
                            })
                            .then(function(data) {
                                thinking.remove();
                                state.isThinking = false;
                                dom.micBtn.disabled = false;
                                dom.sendBtn.disabled = false;

                                var reply = data.answer || data.message || data.response || data.text ||
                                    'No pude obtener una respuesta en este momento.';
                                var structuredReply = parseStructuredReply(reply);
                                reply = structuredReply.message;
                                data.action = data.action || structuredReply.action;
                                state.conversation.push({
                                    role: 'assistant',
                                    content: reply
                                });
                                addBubble('assistant', reply);

                                if (data.action && data.action.type === 'show_products') {
                                    renderProductAction(data.action);
                                }

                                speak(reply, function() {
                                    startListening();
                                });
                            })
                            .catch(function() {
                                thinking.remove();
                                state.isThinking = false;
                                dom.micBtn.disabled = false;
                                dom.sendBtn.disabled = false;
                                var err = 'Lo siento, tuve un problema al conectarme. Intenta de nuevo.';
                                addBubble('assistant', err);
                                speak(err, function() {
                                    startListening();
                                });
                            });
                    }

                    function parseStructuredReply(reply) {
                        if (typeof reply !== 'string') {
                            return { message: String(reply || ''), action: null };
                        }

                        var candidate = reply.trim().replace(/^```(?:json)?\s*/i, '').replace(/\s*```$/i, '');
                        try {
                            var parsed;
                            try {
                                parsed = JSON.parse(candidate);
                            } catch (e) {
                                parsed = JSON.parse(extractFirstJsonObject(candidate));
                            }
                            if (typeof parsed === 'string') parsed = JSON.parse(parsed);
                            if (parsed && typeof parsed.message === 'string') {
                                return { message: parsed.message, action: parsed.action || null };
                            }
                        } catch (e) {}

                        return { message: reply, action: null };
                    }

                    function extractFirstJsonObject(value) {
                        var start = value.indexOf('{');
                        if (start < 0) throw new Error('No JSON object found');
                        var depth = 0, insideString = false, escaped = false;
                        for (var i = start; i < value.length; i++) {
                            var character = value[i];
                            if (insideString) {
                                if (escaped) escaped = false;
                                else if (character === '\\') escaped = true;
                                else if (character === '"') insideString = false;
                                continue;
                            }
                            if (character === '"') insideString = true;
                            else if (character === '{') depth++;
                            else if (character === '}' && --depth === 0) return value.slice(start, i + 1);
                        }
                        throw new Error('Incomplete JSON object');
                    }

                    function renderProductAction(action) {
                        var products = Array.isArray(action.products) ? action.products : [];
                        var query = action.query || '';
                        var sym = (window.STORE_CURRENCY || {}).symbol || '$';
                        var prec = (window.STORE_CURRENCY || {}).precision || 2;
                        var catalogSearch = CATALOG_URL && query ?
                            CATALOG_URL + '?q=' + encodeURIComponent(query) :
                            CATALOG_URL || '';

                        var wrapper = document.createElement('div');

                        if (products.length > 0) {
                            var grid = document.createElement('div');
                            grid.className = 'aiwgt-product-grid';

                            products.forEach(function(product) {
                                var card = document.createElement('div');
                                card.className = 'aiwgt-product-card';

                                if (product.imageUrl) {
                                    var img = document.createElement('img');
                                    img.className = 'aiwgt-product-img';
                                    img.src = product.imageUrl;
                                    img.alt = '';
                                    img.loading = 'lazy';
                                    card.appendChild(img);
                                }

                                var info = document.createElement('div');
                                info.className = 'aiwgt-product-info';

                                var name = document.createElement('p');
                                name.className = 'aiwgt-product-name';
                                name.textContent = product.name || '';
                                info.appendChild(name);

                                var price = document.createElement('p');
                                price.className = 'aiwgt-product-price';
                                price.textContent = sym + parseFloat(product.priceMin || 0).toFixed(prec);
                                info.appendChild(price);

                                var status = document.createElement('span');
                                status.className = 'aiwgt-product-status ' + (product.inStock ? 'in-stock' :
                                    'out-stock');
                                status.textContent = product.inStock ? 'Disponible' : 'Sin stock';
                                info.appendChild(status);
                                card.appendChild(info);

                                if (product.addToCart && product.addToCart.canPurchase) {
                                    var addBtn = document.createElement('button');
                                    addBtn.className = 'aiwgt-add-btn';
                                    addBtn.type = 'button';
                                    addBtn.textContent = '+ Añadir';
                                    addBtn.addEventListener('click', function() {
                                        aiWidgetAddToCart(product.addToCart.variationId, product.addToCart
                                            .action);
                                    });
                                    card.appendChild(addBtn);
                                }

                                grid.appendChild(card);
                            });

                            wrapper.appendChild(grid);
                        }

                        if (catalogSearch) {
                            var link = document.createElement('a');
                            link.className = 'aiwgt-catalog-link';
                            link.href = catalogSearch;
                            link.textContent = 'Ver en la tienda';
                            wrapper.appendChild(link);
                        }

                        if (wrapper.childNodes.length) {
                            dom.messages.appendChild(wrapper);
                            dom.messages.scrollTop = dom.messages.scrollHeight;
                        }
                    }

                    function aiWidgetAddToCart(variationId, actionUrl) {
                        var params = new URLSearchParams();
                        params.set('_token', window.STORE_CSRF || '');
                        params.set('variation_id', variationId);
                        params.set('quantity', '1');
                        fetch(actionUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': window.STORE_CSRF || ''
                            },
                            body: params.toString(),
                            credentials: 'same-origin'
                        }).then(function(response) {
                            return response.json();
                        }).then(function() {
                            var ok = 'Producto añadido al carrito.';
                            addBubble('assistant', ok);
                            speak(ok, function() {
                                startListening();
                            });
                        }).catch(function() {
                            var err = 'No pude añadirlo al carrito. Intenta desde el catálogo.';
                            addBubble('assistant', err);
                        });
                    }

                    function openPanel(withGesture) {
                        state.isOpen = true;
                        dom.panel.classList.add('is-open');
                        dom.panel.setAttribute('aria-hidden', 'false');
                        dom.triggerBtn.classList.add('open');

                        if (withGesture) {
                            state.gestureReady = true;
                            greetAndListen();
                        } else {
                            setStatus('', 'Toca en cualquier parte para activar');
                        }
                    }

                    function closePanel() {
                        state.isOpen = false;
                        dom.panel.classList.remove('is-open');
                        dom.panel.setAttribute('aria-hidden', 'true');
                        dom.triggerBtn.classList.remove('open');
                        if (window.speechSynthesis) {
                            window.speechSynthesis.cancel();
                        }
                        stopListening();
                        setStatus('', '');
                    }

                    function initWidget() {
                        restoreHistory();
                        inviteGuestNaturally();
                        if (sessionStorage.getItem('ai_welcomed')) {
                            return;
                        }

                        function onFirstInteraction() {
                            document.removeEventListener('click', onFirstInteraction, true);
                            document.removeEventListener('touchstart', onFirstInteraction, true);
                            document.removeEventListener('scroll', onFirstInteraction, true);
                            if (sessionStorage.getItem('ai_welcomed')) {
                                return;
                            }
                            sessionStorage.setItem('ai_welcomed', '1');
                            state.hasGreeted = true;
                            var greeting = '¡Hola! Bienvenido a ' + BIZ_NAME +
                                '.Toca mi ícono si necesitas ayuda.';
                            speak(greeting, null);
                        }

                        document.addEventListener('click', onFirstInteraction, {
                            once: true,
                            capture: true
                        });
                        document.addEventListener('touchstart', onFirstInteraction, {
                            once: true,
                            capture: true
                        });
                        document.addEventListener('scroll', onFirstInteraction, {
                            once: true,
                            capture: true
                        });
                    }

                    dom.triggerBtn.addEventListener('click', function() {
                        if (state.isOpen) {
                            closePanel();
                        } else {
                            state.gestureReady = true;
                            openPanel(true);
                        }
                    });

                    dom.closeBtn.addEventListener('click', closePanel);

                    if (dom.newBtn) {
                        dom.newBtn.addEventListener('click', function() {
                            fetch(NEW_CONVERSATION_URL, {
                                method:'POST', credentials:'same-origin',
                                headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':window.STORE_CSRF || ''}
                            }).then(function(response){ return response.json(); }).then(function(){
                                state.conversation = [];
                                state.hasGreeted = false;
                                dom.messages.innerHTML = '';
                                greetAndListen();
                            }).catch(function(){ addBubble('assistant', 'No pude iniciar una conversación nueva. Intenta otra vez.'); });
                        });
                    }

                    dom.micBtn.addEventListener('click', function() {
                        if (!canListen) {
                            return;
                        }
                        if (state.isSpeaking) {
                            window.speechSynthesis.cancel();
                        }
                        state.isListening ? stopListening() : startListening();
                    });

                    dom.sendBtn.addEventListener('click', function() {
                        var value = dom.textInput.value.trim();
                        if (value) {
                            dom.textInput.value = '';
                            sendMessage(value);
                        }
                    });

                    dom.textInput.addEventListener('keydown', function(event) {
                        if (event.key === 'Enter' && !event.shiftKey) {
                            event.preventDefault();
                            var value = dom.textInput.value.trim();
                            if (value) {
                                dom.textInput.value = '';
                                sendMessage(value);
                            }
                        }
                    });

                    if (document.readyState === 'loading') {
                        document.addEventListener('DOMContentLoaded', initWidget, {
                            once: true
                        });
                    } else {
                        initWidget();
                    }
                }());
            </script>
        @endif
    @include('legal.consent', ['showCookiePreferenceLink' => false])
</body>

</html>
