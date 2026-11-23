@extends('ecommerce::layouts.store')

@section('store-content')
@php
    $pageType = 'soporte-ia';
    $supportEndpoint = route('ecommerce.storefront.ai.support', [request()->route('business_id'), request()->route('location_id')]);
    $biz = $frontendData['business'] ?? [];
    $catalogUrl = $frontendData['navigation']['catalogUrl'] ?? '#';
    $supportResources = $supportResources ?? [];
    $contactPhone = $biz['contactPhone'] ?? ($biz['whatsAppLabel'] ?? null);
    $contactPhoneUrl = $biz['contactPhoneUrl'] ?? ($biz['whatsAppUrl'] ?? null);
    $whatsAppUrl = $biz['whatsAppUrl'] ?? null;
    $whatsAppLabel = $biz['whatsAppLabel'] ?? null;
@endphp

<div class="min-h-screen font-sans" style="background: #f8fafc; color: #0f172a; padding-bottom: 4rem;">

    {{-- Hero Banner --}}
    <div style="background: linear-gradient(135deg, #f0fdf4 0%, #ffffff 50%, #f8fafc 100%); border-bottom: 1px solid #e2e8f0; padding: 2.5rem 1rem 2rem; position: relative; overflow: hidden;">
        <div style="position: absolute; top: -60px; right: -60px; width: 350px; height: 350px; border-radius: 50%; background: rgba(0, 132, 61, 0.06); filter: blur(80px); pointer-events: none;"></div>

        <div class="max-w-6xl mx-auto px-4 relative z-10">
            <div class="flex flex-col lg:flex-row items-center justify-between gap-6">
                <div>
                    <span style="display: inline-flex; align-items: center; gap: 8px; background: #dcfce7; border: 1px solid #bbf7d0; padding: 6px 16px; border-radius: 99px; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #006d32; margin-bottom: 0.75rem;">
                        <i data-lucide="headset" style="width: 14px; height: 14px; color: #00843d;"></i>
                        Asistente Virtual · Atención y Soporte 24/7
                    </span>
                    <h1 style="font-size: clamp(1.8rem, 4vw, 2.75rem); font-weight: 900; color: #0f172a; line-height: 1.15; margin-bottom: 0.5rem; letter-spacing: -0.02em;">
                        Centro de <span style="color: #00843d;">Soporte Inteligente</span>
                    </h1>
                    <p style="color: #64748b; font-size: 0.95rem; font-weight: 500; max-width: 600px; line-height: 1.5;">
                        Asistencia virtual inmediata para consultar productos, disponibilidad, pedidos y asesoría personalizada.
                    </p>
                </div>

                <div style="display: flex; align-items: center; gap: 14px; background: #ffffff; border: 1px solid #e2e8f0; padding: 14px 20px; border-radius: 16px; box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);">
                    <div style="width: 44px; height: 44px; border-radius: 12px; background: #00843d; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(0, 132, 61, 0.25);">
                        <i data-lucide="bot" style="width: 24px; height: 24px; color: #ffffff;"></i>
                    </div>
                    <div>
                        <div style="color: #0f172a; font-weight: 800; font-size: 0.95rem;">Asistente {{ $biz['name'] ?? 'Virtual' }}</div>
                        <div style="display: flex; align-items: center; gap: 6px; margin-top: 2px;">
                            <div style="width: 8px; height: 8px; border-radius: 50%; background: #10b981;"></div>
                            <span style="color: #059669; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em;">En línea</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="max-w-6xl mx-auto px-4 py-8">

        {{-- Navigation Tabs --}}
        <div style="display: flex; gap: 10px; margin-bottom: 1.5rem;">
            <button type="button" onclick="switchTab('chat')" id="tab-chat"
                style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border-radius: 99px; font-size: 0.85rem; font-weight: 800; border: none; cursor: pointer; transition: all 0.2s;
                       background: #00843d; color: #ffffff; box-shadow: 0 4px 12px rgba(0, 132, 61, 0.25);">
                <i data-lucide="message-circle" style="width: 16px; height: 16px;"></i> Consultar Asistente
            </button>
            <button type="button" onclick="switchTab('manuales')" id="tab-manuales"
                style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border-radius: 99px; font-size: 0.85rem; font-weight: 700; border: 1px solid #cbd5e1; cursor: pointer; transition: all 0.2s;
                       background: #ffffff; color: #475569;">
                <i data-lucide="book-open" style="width: 16px; height: 16px;"></i> Guías y Documentos
            </button>
        </div>

        {{-- Chat View --}}
        <div id="view-chat" class="grid lg:grid-cols-4 gap-6">
            {{-- Left Sidebar: Predefined Queries & Human Support --}}
            <div class="lg:col-span-1 flex flex-col gap-4">
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 18px; padding: 18px; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);">
                    <div style="color: #0f172a; font-weight: 800; font-size: 0.9rem; margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
                        <i data-lucide="zap" style="width: 16px; height: 16px; color: #00843d;"></i>
                        Consultas Rápidas
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        @foreach([
                            '¿Cómo realizo un pedido?',
                            '¿Cuáles son los medios de pago?',
                            'Información sobre envíos y entregas',
                            'Garantía y soporte postventa',
                            'Horarios de atención'
                        ] as $q)
                            <button type="button" onclick="sendPredefined('{{ $q }}')"
                                style="text-align: left; font-size: 0.8rem; font-weight: 600; padding: 10px 12px; border-radius: 10px;
                                       background: #f8fafc; color: #334155; border: 1px solid #e2e8f0; cursor: pointer; transition: all 0.2s;"
                                onmouseover="this.style.background='#f0fdf4'; this.style.color='#00843d'; this.style.borderColor='#bbf7d0';"
                                onmouseout="this.style.background='#f8fafc'; this.style.color='#334155'; this.style.borderColor='#e2e8f0';">
                                {{ $q }}
                            </button>
                        @endforeach
                    </div>
                </div>

                @if($whatsAppUrl || $contactPhoneUrl)
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 18px; padding: 18px; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);">
                    <div style="color: #0f172a; font-weight: 800; font-size: 0.9rem; margin-bottom: 6px; display: flex; align-items: center; gap: 8px;">
                        <i data-lucide="phone" style="width: 16px; height: 16px; color: #10b981;"></i>
                        Atención Personalizada
                    </div>
                    <p style="color: #64748b; font-size: 0.8rem; margin-bottom: 12px; line-height: 1.4;">¿Prefieres coordinar con un asesor humano directo?</p>
                    @if($whatsAppUrl)
                    <a href="{{ $whatsAppUrl }}" target="_blank"
                       style="display: flex; align-items: center; justify-content: center; gap: 8px; padding: 10px 14px; border-radius: 10px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #059669; font-size: 0.8rem; font-weight: 800; text-decoration: none; transition: all 0.2s;"
                       onmouseover="this.style.background='#d1fae5'" onmouseout="this.style.background='#ecfdf5'">
                        <i data-lucide="message-circle" style="width: 16px; height: 16px;"></i>
                        {{ $whatsAppLabel ?? 'Escribir por WhatsApp' }}
                    </a>
                    @endif
                </div>
                @endif
            </div>

            {{-- Main Chat Box --}}
            <div class="lg:col-span-3 flex flex-col overflow-hidden" style="height: 620px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 20px; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);">

                {{-- Chat Header --}}
                <div style="padding: 14px 20px; border-bottom: 1px solid #e2e8f0; background: #ffffff; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="position: relative; width: 36px; height: 36px; border-radius: 10px; background: #00843d; display: flex; align-items: center; justify-content: center;">
                            <i data-lucide="bot" style="width: 20px; height: 20px; color: #ffffff;"></i>
                            <div style="position: absolute; bottom: -2px; right: -2px; width: 9px; height: 9px; border-radius: 50%; background: #10b981; border: 2px solid #ffffff;"></div>
                        </div>
                        <div>
                            <div style="color: #0f172a; font-weight: 800; font-size: 0.9rem;">Asistente Virtual Inteligente</div>
                            <div style="color: #64748b; font-size: 0.75rem;" id="chat-status-text">Listo para atenderte</div>
                        </div>
                    </div>
                    <div>
                        <button type="button" onclick="resetChat()" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 99px; font-size: 0.75rem; font-weight: 700; background: #f8fafc; color: #475569; border: 1px solid #cbd5e1; cursor: pointer; transition: all 0.2s;"
                                onmouseover="this.style.background='#e2e8f0'" onmouseout="this.style.background='#f8fafc'">
                            <i data-lucide="rotate-ccw" style="width: 14px; height: 14px;"></i> Nueva consulta
                        </button>
                    </div>
                </div>

                {{-- Messages Container --}}
                <div id="chat-messages" style="flex: 1; overflow-y: auto; padding: 20px; display: flex; flex-direction: column; gap: 16px; background: #f8fafc; scroll-behavior: smooth;">

                    @php
                        $customerInfo = $frontendData['customer'] ?? [];
                        $customerName = !empty($customerInfo['name']) ? $customerInfo['name'] : null;
                        $customerFirstName = $customerName ? explode(' ', trim($customerName))[0] : null;
                    @endphp

                    {{-- Welcome Message --}}
                    <div style="display: flex; gap: 12px; justify-content: flex-start; align-items: flex-end;">
                        <div style="width: 34px; height: 34px; border-radius: 10px; background: #00843d; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <i data-lucide="bot" style="width: 18px; height: 18px; color: #ffffff;"></i>
                        </div>
                        <div style="max-width: 80%; display: flex; flex-direction: column; gap: 6px;">
                            <div style="padding: 14px 18px; border-radius: 16px; border-bottom-left-radius: 4px; font-size: 0.9rem; line-height: 1.6; background: #ffffff; color: #0f172a; border: 1px solid #e2e8f0; box-shadow: 0 2px 4px rgba(0,0,0,0.02);">
                                @if($customerFirstName)
                                    ¡Hola, <strong>{{ $customerFirstName }}</strong>! ¿En qué puedo ayudarte hoy? Puedes consultarme sobre productos, disponibilidad, pedidos o características de nuestra tienda online.
                                @else
                                    ¡Hola! Bienvenido a nuestra tienda en línea. ¿En qué te puedo asesorar hoy?
                                @endif
                            </div>
                        </div>
                    </div>

                </div>

                {{-- Input Bar --}}
                <div style="padding: 16px; border-top: 1px solid #e2e8f0; background: #ffffff; flex-shrink: 0;">
                    <div style="display: flex; gap: 10px; align-items: flex-end;">
                        <div style="position: relative; flex: 1;">
                            <textarea
                                id="chat-input"
                                rows="1"
                                placeholder="Escribe tu consulta o requerimiento aquí..."
                                style="width: 100%; padding: 12px 16px; border-radius: 99px; font-size: 0.88rem; line-height: 1.5; resize: none; background: #f8fafc; border: 1px solid #cbd5e1; color: #0f172a; outline: none; transition: border-color 0.2s;"
                                onfocus="this.style.borderColor='#00843d'; this.style.background='#ffffff';"
                                onblur="this.style.borderColor='#cbd5e1'; this.style.background='#f8fafc';"
                                oninput="autoResize(this)"
                                onkeydown="handleKey(event)"
                            ></textarea>
                        </div>
                        <button type="button" id="btn-mic" onclick="toggleVoice()" title="Dictar por voz"
                            style="width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; background: #f1f5f9; border: 1px solid #cbd5e1; color: #475569; cursor: pointer; transition: all 0.2s;">
                            <i data-lucide="mic" style="width: 18px; height: 18px;" id="mic-icon"></i>
                        </button>
                        <button type="button" id="btn-send" onclick="sendMessage()"
                            style="width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; background: #00843d; border: none; color: #ffffff; cursor: pointer; box-shadow: 0 4px 12px rgba(0, 132, 61, 0.25); transition: transform 0.2s;"
                            onmouseover="this.style.background='#006d32'" onmouseout="this.style.background='#00843d'">
                            <i data-lucide="send" style="width: 18px; height: 18px;"></i>
                        </button>
                    </div>
                    <p style="font-size: 0.7rem; color: #94a3b8; margin-top: 8px; text-align: center;">
                        Respuestas inmediatas conectadas a la tienda online oficial · Para atención humana también puedes escribirnos por WhatsApp
                    </p>
                </div>
            </div>
        </div>

        {{-- MANUALES TAB --}}
        <div id="view-manuales" class="hidden">
            @if(!empty($supportResources))
                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($supportResources as $resource)
                        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 18px; padding: 22px; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03); transition: transform 0.2s;"
                             onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='none'">
                            <div style="width: 44px; height: 44px; border-radius: 12px; background: #f0fdf4; display: flex; align-items: center; justify-content: center; margin-bottom: 14px; border: 1px solid #bbf7d0;">
                                <i data-lucide="book-open" style="width: 22px; height: 22px; color: #00843d;"></i>
                            </div>
                            <h3 style="color: #0f172a; font-weight: 800; font-size: 1.05rem; margin-bottom: 4px;">{{ $resource['name'] }}</h3>
                            <p style="color: #64748b; font-size: 0.8rem; margin-bottom: 12px;">
                                {{ $resource['sourceType'] }}
                                @if(!empty($resource['updatedAt'])) · Actualizado {{ $resource['updatedAt'] }} @endif
                            </p>
                            @if(!empty($resource['summary']))
                                <p style="color: #475569; font-size: 0.85rem; line-height: 1.5; margin-bottom: 16px;">{{ $resource['summary'] }}</p>
                            @endif
                            <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 16px;">
                                @forelse($resource['tags'] as $tag)
                                    <span style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; padding: 4px 10px; border-radius: 99px; background: #f0fdf4; color: #006d32; border: 1px solid #bbf7d0;">{{ $tag }}</span>
                                @empty
                                    <span style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; padding: 4px 10px; border-radius: 99px; background: #f0fdf4; color: #006d32; border: 1px solid #bbf7d0;">Tienda Oficial</span>
                                @endforelse
                            </div>
                            <button type="button" onclick='askAboutManual(@json($resource["name"]))'
                                    style="width: 100%; padding: 10px 14px; border-radius: 99px; font-size: 0.8rem; font-weight: 800; background: #00843d; color: #ffffff; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px; box-shadow: 0 4px 12px rgba(0, 132, 61, 0.2);">
                                <i data-lucide="message-square" style="width: 14px; height: 14px;"></i> Consultar sobre este documento
                            </button>
                        </div>
                    @endforeach
                </div>
            @else
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 18px; padding: 2.5rem; text-align: center; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);">
                    <div style="display: inline-flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                        <i data-lucide="database" style="width: 22px; height: 22px; color: #00843d;"></i>
                        <h3 style="color: #0f172a; font-weight: 800; font-size: 1.1rem; margin: 0;">Base de Conocimiento y Tienda Activa</h3>
                    </div>
                    <p style="color: #64748b; font-size: 0.9rem; margin-top: 6px;">El asistente virtual está preparado para responder consultas sobre productos, servicios y especificaciones.</p>
                </div>
            @endif
        </div>

    </div>
</div>

<style>
@keyframes fadeUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
@keyframes pulse2 { 0%,80%,100% { transform:scale(0); } 40% { transform:scale(1); } }

.msg-enter { animation: fadeUp 0.25s ease-out forwards; }
.chip-suggestion {
    font-size: 0.75rem; font-weight: 700; padding: 6px 12px; border-radius: 99px;
    background: #f0fdf4; color: #006d32;
    border: 1px solid #bbf7d0; cursor: pointer;
    transition: all 0.2s; white-space: nowrap;
}
.chip-suggestion:hover { background: #dcfce7; color: #004d23; }

.typing-dot { width: 7px; height: 7px; border-radius: 50%; background: #00843d; display: inline-block; animation: pulse2 1.4s infinite ease-in-out both; }
.typing-dot:nth-child(1) { animation-delay: -0.32s; }
.typing-dot:nth-child(2) { animation-delay: -0.16s; }

.ai-product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 10px; margin-top: 10px; }
.ai-product-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px; overflow: hidden;
    transition: transform 0.2s, box-shadow 0.2s;
    cursor: pointer;
    box-shadow: 0 2px 4px rgba(0,0,0,0.03);
}
.ai-product-card:hover { transform: translateY(-2px); box-shadow: 0 6px 14px rgba(0,0,0,0.06); }
.ai-product-img { width: 100%; aspect-ratio: 1; object-fit: cover; background: #f8fafc; }
.ai-product-body { padding: 10px; }
.ai-product-name { font-size: 12px; font-weight: 800; color: #0f172a; line-height: 1.3; margin-bottom: 4px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.ai-product-cat { font-size: 10px; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 4px; }
.ai-product-price { font-size: 13px; font-weight: 900; color: #00843d; margin-bottom: 8px; }
.ai-product-price.range { font-size: 11px; }
.ai-add-btn {
    width: 100%; padding: 7px 10px; border-radius: 99px; font-size: 11px; font-weight: 800; text-transform: uppercase;
    background: #00843d; color: white;
    border: none; cursor: pointer; transition: opacity 0.15s;
    display: flex; align-items: center; justify-content: center; gap: 6px;
}
.ai-add-btn:hover { background: #006d32; }
.ai-add-btn:disabled { opacity: 0.5; cursor: not-allowed; }

#btn-mic.recording { color: #ef4444; background: #fee2e2; border-color: #fca5a5; }
</style>
@endsection

@section('store-scripts')
<script>
var SUPPORT_ENDPOINT = @json($supportEndpoint);
var CATALOG_URL = @json($catalogUrl);
var CUSTOMER_AUTHENTICATED = @json(!empty($frontendData['customer']['authenticated']));
var CHAT_HISTORY_ENDPOINT = @json(route('ecommerce.storefront.ai.history', [request()->route('business_id'), request()->route('location_id')]));
var NEW_CHAT_ENDPOINT = @json(route('ecommerce.storefront.ai.new-conversation', [request()->route('business_id'), request()->route('location_id')]));
var chatHistory = [];
var isLoading = false;
var isLoadingHistory = false;
var recognition = null;
var isRecording = false;

function saveChat() {
    // El servidor conserva el historial únicamente para clientes autenticados.
}

function loadChat() {
    if (!CUSTOMER_AUTHENTICATED) return;
    fetch(CHAT_HISTORY_ENDPOINT, {credentials:'same-origin', headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}})
        .then(function(response) { return response.ok ? response.json() : null; })
        .then(function(data) {
            var saved = data && Array.isArray(data.messages) ? data.messages : [];
            if (!saved.length) return;
            chatHistory = saved;
            var welcome = document.querySelector('#chat-messages > div');
            if (welcome) welcome.remove();
            isLoadingHistory = true;
            saved.forEach(function(msg) {
                if (msg.role === 'user') appendUser(msg.content);
                else appendBot(msg.content, null);
            });
            isLoadingHistory = false;
            scrollToBottom();
        }).catch(function() { chatHistory = []; isLoadingHistory = false; });
}

function switchTab(t) {
    var chat = document.getElementById('view-chat');
    var man = document.getElementById('view-manuales');
    var bChat = document.getElementById('tab-chat');
    var bMan = document.getElementById('tab-manuales');
    var active = 'display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border-radius: 99px; font-size: 0.85rem; font-weight: 800; border: none; cursor: pointer; transition: all 0.2s; background: #00843d; color: #ffffff; box-shadow: 0 4px 12px rgba(0, 132, 61, 0.25);';
    var idle = 'display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border-radius: 99px; font-size: 0.85rem; font-weight: 700; border: 1px solid #cbd5e1; cursor: pointer; transition: all 0.2s; background: #ffffff; color: #475569;';
    if (t === 'chat') {
        chat.classList.remove('hidden'); man.classList.add('hidden');
        bChat.style.cssText = active; bMan.style.cssText = idle;
    } else {
        chat.classList.add('hidden'); man.classList.remove('hidden');
        bMan.style.cssText = active; bChat.style.cssText = idle;
    }
}

function askAboutManual(title) {
    switchTab('chat');
    sendPredefined('¿Qué información tienes sobre el manual "' + title + '"?');
}

function resetChat() {
    chatHistory = [];
    if (!CUSTOMER_AUTHENTICATED) {
        location.reload();
        return;
    }
    fetch(NEW_CHAT_ENDPOINT, {
        method:'POST', credentials:'same-origin',
        headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':window.STORE_CSRF || ''}
    }).then(function() { location.reload(); }).catch(function() { showToast('No se pudo iniciar una conversación nueva.', true); });
}

function sendPredefined(txt) {
    var inp = document.getElementById('chat-input');
    inp.value = txt;
    sendMessage();
}

function handleKey(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage();
    }
}

function autoResize(el) {
    el.style.height = 'auto';
    el.style.height = Math.min(el.scrollHeight, 120) + 'px';
}

function scrollToBottom() {
    var c = document.getElementById('chat-messages');
    c.scrollTop = c.scrollHeight;
}

function appendUser(text) {
    var c = document.getElementById('chat-messages');
    var d = document.createElement('div');
    d.className = 'msg-enter';
    d.style.cssText = 'display: flex; gap: 12px; justify-content: flex-end; align-items: flex-end;';
    d.innerHTML = '<div style="max-width: 80%; padding: 12px 16px; border-radius: 16px; border-bottom-right-radius: 4px; font-size: 0.9rem; line-height: 1.5; background: #2563eb; color: #ffffff; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);">'
        + escHtml(text) + '</div>';
    c.appendChild(d);
    scrollToBottom();
}

function appendBot(text, action) {
    var c = document.getElementById('chat-messages');
    var d = document.createElement('div');
    d.className = 'msg-enter';
    d.style.cssText = 'display: flex; gap: 12px; justify-content: flex-start; align-items: flex-end;';

    var avatar = document.createElement('div');
    avatar.style.cssText = 'width: 34px; height: 34px; border-radius: 10px; background: #2563eb; display: flex; align-items: center; justify-content: center; flex-shrink: 0;';
    avatar.innerHTML = '<i data-lucide="bot" style="width: 18px; height: 18px; color: #ffffff;"></i>';

    var bubble = document.createElement('div');
    bubble.style.cssText = 'max-width: 80%; display: flex; flex-direction: column; gap: 6px;';
    var message = document.createElement('div');
    message.style.cssText = 'padding: 14px 18px; border-radius: 16px; border-bottom-left-radius: 4px; font-size: 0.9rem; line-height: 1.6; background: #ffffff; color: #0f172a; border: 1px solid #e2e8f0; box-shadow: 0 2px 4px rgba(0,0,0,0.02);';
    message.innerHTML = formatMarkdown(text);
    bubble.appendChild(message);

    if (action && action.type === 'show_products' && Array.isArray(action.products) && action.products.length > 0) {
        bubble.appendChild(renderProductGrid(action));
    }

    d.appendChild(avatar);
    d.appendChild(bubble);

    c.appendChild(d);
    if (window.lucide) lucide.createIcons();
    scrollToBottom();

    if (!isLoadingHistory && text) {
        speakText(text);
    }
}

function appendTyping() {
    var c = document.getElementById('chat-messages');
    var d = document.createElement('div');
    d.id = 'typing-indicator';
    d.className = 'msg-enter';
    d.style.cssText = 'display: flex; gap: 12px; justify-content: flex-start; align-items: flex-end;';
    d.innerHTML = '<div style="width: 34px; height: 34px; border-radius: 10px; background: #2563eb; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">'
        + '<i data-lucide="bot" style="width: 18px; height: 18px; color: #ffffff;"></i></div>'
        + '<div style="padding: 12px 18px; border-radius: 16px; border-bottom-left-radius: 4px; background: #ffffff; border: 1px solid #e2e8f0; display: flex; align-items: center; gap: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.02);">'
        + '<span class="typing-dot"></span><span class="typing-dot"></span><span class="typing-dot"></span></div>';
    c.appendChild(d);
    if (window.lucide) lucide.createIcons();
    scrollToBottom();
}

function removeTyping() {
    var t = document.getElementById('typing-indicator');
    if (t) t.remove();
}

function sendMessage() {
    var inp = document.getElementById('chat-input');
    var txt = inp.value.trim();
    if (!txt || isLoading) return;

    isLoading = true;
    inp.value = ''; autoResize(inp);
    document.getElementById('btn-send').disabled = true;

    appendUser(txt);
    chatHistory.push({ role: 'user', content: txt });
    saveChat();
    appendTyping();

    var convPayload = chatHistory.slice(-10).map(function(m) {
        return { role: m.role, content: m.content };
    });

    var body = new URLSearchParams();
    body.append('question', txt);
    body.append('mode', 'support');
    convPayload.slice(0, -1).forEach(function(m, i) {
        body.append('conversation[' + i + '][role]', m.role);
        body.append('conversation[' + i + '][content]', m.content);
    });

    fetch(SUPPORT_ENDPOINT, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': window.STORE_CSRF || ''
        },
        body: body.toString()
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        removeTyping();
        isLoading = false;
        document.getElementById('btn-send').disabled = false;

        var reply = data.answer || data.message || 'No pude obtener respuesta.';
        var structuredReply = parseStructuredReply(reply);
        reply = structuredReply.message;
        data.action = data.action || structuredReply.action;
        chatHistory.push({ role: 'assistant', content: reply });
        saveChat();

        appendBot(reply, data.action);
    })
    .catch(function() {
        removeTyping();
        isLoading = false;
        document.getElementById('btn-send').disabled = false;
        var err = 'Tuve un inconveniente al conectar con el soporte. Por favor intenta de nuevo.';
        appendBot(err, null);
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

function speakText(text) {
    if (!('speechSynthesis' in window)) return;
    try {
        window.speechSynthesis.cancel();
        var clean = cleanTextForSpeech(text);
        if (!clean) return;
        var utterance = new SpeechSynthesisUtterance(clean);
        utterance.lang = 'es-ES';
        utterance.rate = 1.0;
        window.speechSynthesis.speak(utterance);
    } catch(e) {}
}

function renderProductGrid(action) {
    var wrapper = document.createElement('div');
    wrapper.style.width = '100%';
    var heading = document.createElement('div');
    heading.style.cssText = 'display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;';
    var summary = document.createElement('span');
    summary.style.cssText = 'font-size: 0.75rem; color: #64748b;';
    summary.textContent = action.products.length + ' producto(s) para "' + String(action.query || '') + '"';
    var catalogLink = document.createElement('a');
    catalogLink.href = CATALOG_URL + '?q=' + encodeURIComponent(String(action.query || ''));
    catalogLink.textContent = 'Ver todos los productos →';
    catalogLink.style.cssText = 'font-size: 0.75rem; color: #2563eb; font-weight: 700; text-decoration: none;';
    heading.appendChild(summary);
    heading.appendChild(catalogLink);
    wrapper.appendChild(heading);

    var grid = document.createElement('div');
    grid.className = 'ai-product-grid';
    action.products.forEach(function(p) {
        var price = p.priceMin === p.priceMax
            ? formatCurrency(p.priceMin)
            : formatCurrency(p.priceMin) + ' – ' + formatCurrency(p.priceMax);
        var canBuy = p.addToCart && p.addToCart.canPurchase;
        var card = document.createElement('div');
        card.className = 'ai-product-card';
        var image = document.createElement('img');
        image.src = safeImageUrl(p.imageUrl);
        image.alt = String(p.name || '');
        image.className = 'ai-product-img';
        var body = document.createElement('div');
        body.className = 'ai-product-body';
        [['ai-product-cat', p.category || 'General'], ['ai-product-name', p.name || ''], ['ai-product-price', price]].forEach(function(entry) {
            var element = document.createElement('div');
            element.className = entry[0];
            element.textContent = String(entry[1]);
            body.appendChild(element);
        });
        if (canBuy) {
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'ai-add-btn';
            button.textContent = 'Agregar';
            button.addEventListener('click', function() {
                addToCartDirect(Number(p.id), Number(p.addToCart.variationId), safeSameOriginUrl(p.addToCart.action), button);
            });
            body.appendChild(button);
        } else {
            var detail = document.createElement('a');
            detail.href = safeSameOriginUrl(p.url);
            detail.className = 'ai-add-btn';
            detail.textContent = 'Ver detalle';
            detail.style.cssText = 'text-decoration:none; background:#f1f5f9; color:#1e293b; border:1px solid #cbd5e1;';
            body.appendChild(detail);
        }
        card.appendChild(image);
        card.appendChild(body);
        grid.appendChild(card);
    });
    wrapper.appendChild(grid);
    return wrapper;
}

function safeSameOriginUrl(value) {
    try {
        var url = new URL(String(value || ''), window.location.origin);
        return url.origin === window.location.origin && /^(https?:)$/.test(url.protocol) ? url.href : '#';
    } catch (e) {
        return '#';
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

function addToCartDirect(productId, variationId, actionUrl, btn) {
    if (!actionUrl || actionUrl === '#') {
        showToast('La acción del producto no es válida.', true);
        return;
    }
    btn.disabled = true;
    var orig = btn.innerHTML;
    btn.innerHTML = 'Agregando...';

    storeRequest(actionUrl, {
        method: 'POST',
        payload: { variation_id: variationId, quantity: 1 }
    }).then(function(data) {
        var count = (data.summary && data.summary.cartCount) || (data.navigation && data.navigation.cartCount) || 0;
        updateCartBadge(count);
        showToast('Producto agregado al carrito');
        btn.innerHTML = '¡Agregado!';
        btn.style.background = '#10b981';
        setTimeout(function() { btn.innerHTML = orig; btn.style.background = '#2563eb'; btn.disabled = false; if (window.lucide) lucide.createIcons(); }, 1800);
    }).catch(function(err) {
        showToast(err.message || 'Error al agregar', true);
        btn.innerHTML = orig; btn.disabled = false; if (window.lucide) lucide.createIcons();
    });
}

function toggleVoice() {
    if (!('webkitSpeechRecognition' in window) && !('SpeechRecognition' in window)) {
        showToast('Navegador no soporta dictado por voz', true);
        return;
    }
    if (isRecording) {
        if (recognition) recognition.stop();
        return;
    }
    var SR = window.SpeechRecognition || window.webkitSpeechRecognition;
    recognition = new SR();
    recognition.lang = 'es-ES';
    recognition.continuous = false;
    recognition.interimResults = false;

    recognition.onstart = function() {
        isRecording = true;
        document.getElementById('btn-mic').classList.add('recording');
        document.getElementById('chat-status-text').textContent = 'Escuchando...';
    };
    recognition.onresult = function(e) {
        var txt = e.results[0][0].transcript;
        if (txt) {
            document.getElementById('chat-input').value = txt;
            autoResize(document.getElementById('chat-input'));
            sendMessage();
        }
    };
    recognition.onerror = recognition.onend = function() {
        isRecording = false;
        document.getElementById('btn-mic').classList.remove('recording');
        document.getElementById('chat-status-text').textContent = 'Listo para atenderte';
    };

    recognition.start();
}

function escHtml(str) {
    return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function formatCurrency(n) {
    return 'S/ ' + (parseFloat(n) || 0).toFixed(2);
}

function formatMarkdown(t) {
    if (!t) return '';
    var s = escHtml(t);
    s = s.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
    s = s.replace(/\*(.*?)\*/g, '<em>$1</em>');
    s = s.replace(/`([^`]+)`/g, '<code style="background:#f1f5f9;padding:2px 6px;border-radius:4px;font-family:monospace;font-size:0.85em;color:#1e293b;">$1</code>');
    s = s.replace(/\n\n/g, '<br><br>');
    s = s.replace(/\n/g, '<br>');
    return s;
}

document.addEventListener('DOMContentLoaded', function() {
    loadChat();
});
</script>
@endsection
