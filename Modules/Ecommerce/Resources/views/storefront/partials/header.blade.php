@php
    $navigation = $frontendData['navigation'] ?? [];
    $biz        = $frontendData['business'] ?? [];
    $customer   = $frontendData['customer'] ?? [];
    $ai         = $frontendData['ai'] ?? [];
    $aiSupportEnabled = !empty($ai['installed']) && !empty($ai['supportEnabled']);
    $aiVisionEnabled  = !empty($ai['installed']) && !empty($ai['visionEnabled']);
    $homeUrl    = $navigation['homeUrl']    ?? url('/');
    $catalogUrl = $navigation['catalogUrl'] ?? url('/catalogo');
    $cartUrl    = $navigation['cartUrl']    ?? url('/carrito');
    $cartCount  = $navigation['cartCount']  ?? 0;
    $brandName  = $biz['name'] ?? 'Tienda Online';
    $whatsAppUrl = $biz['whatsAppUrl'] ?? null;
    $whatsAppLabel = $biz['whatsAppLabel'] ?? ($biz['contactPhone'] ?? null);
    $topCategories = $frontendData['navigationCategories'] ?? ($frontendData['categories'] ?? []);
    $searchQ = request('q', '');
@endphp

{{-- ═════════════════════════════════════════════════════════════════
     1. TOP UTILITY BAR (PowerTech Standard Header Strip)
══════════════════════════════════════════════════════════════════ --}}
<div style="background: #f8f9fa; border-bottom: 1px solid #e9ecef; font-size: 0.75rem; color: #495057;">
    <div style="max-width: 1320px; margin: 0 auto; padding: 6px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
        
        {{-- Left: Corporate / Multi-Department Badges --}}
        <div style="display: flex; align-items: center; gap: 16px;">
            <div style="display: inline-flex; align-items: center; gap: 6px; font-weight: 800; color: #0284c7;">
                <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #0284c7;"></span>
                <span>TIENDA OFICIAL</span>
            </div>
            <span class="hidden sm:inline" style="color: #dee2e6;">|</span>
            <span class="hidden sm:inline-flex" style="align-items: center; gap: 6px; color: #6c757d; font-weight: 600;">
                <i data-lucide="truck" style="width: 14px; height: 14px; color: #0284c7;"></i>
                <span>Despacho a todo el país y retiro en tienda</span>
            </span>
            <span class="hidden md:inline" style="color: #dee2e6;">|</span>
            <span class="hidden md:inline-flex" style="align-items: center; gap: 6px; color: #6c757d; font-weight: 600;">
                <i data-lucide="shield-check" style="width: 14px; height: 14px; color: #0284c7;"></i>
                <span>Garantía y compra protegida</span>
            </span>
        </div>

        {{-- Right: Direct Help & WhatsApp --}}
        <div style="display: flex; align-items: center; gap: 16px; margin-left: auto;">
            @if(!empty($whatsAppUrl))
                <a href="{{ $whatsAppUrl }}" target="_blank" rel="noopener noreferrer" style="color: #198754; text-decoration: none; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;" onmouseover="this.style.textDecoration='underline'" onmouseout="this.style.textDecoration='none'">
                    <i data-lucide="phone-call" style="width: 14px; height: 14px;"></i>
                    <span>Venta telefónica / WhatsApp: {{ $whatsAppLabel ?? '999 999 999' }}</span>
                </a>
            @endif
            <a href="{{ $catalogUrl }}" style="color: #495057; text-decoration: none; font-weight: 600;" onmouseover="this.style.color='#0284c7'" onmouseout="this.style.color='#495057'">
                Ayuda
            </a>
        </div>

    </div>
</div>

{{-- ═════════════════════════════════════════════════════════════════
     2. MAIN POWERTECH HEADER (Clean White, Green Accents, Categories Button)
══════════════════════════════════════════════════════════════════ --}}
<header style="background: #ffffff; border-bottom: 1px solid #e5e7eb; position: sticky; top: 0; z-index: 1000; box-shadow: 0 2px 10px rgba(0,0,0,0.04);">
    <div style="max-width: 1320px; margin: 0 auto; padding: 12px 16px;">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 16px;">

            {{-- Brand Logo (PowerTech Style with Emerald / Lime accent) --}}
            <a href="{{ $homeUrl }}" style="text-decoration: none; display: flex; align-items: center; gap: 10px; flex-shrink: 0;" aria-label="{{ $brandName }}">
                @if(!empty($biz['logo']))
                    <img src="{{ $biz['logo'] }}" alt="{{ $brandName }}" style="max-height: 46px; width: auto; object-fit: contain;">
                @else
                    <div style="width: 44px; height: 44px; border-radius: 10px; background: #0284c7; color: #ffffff; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(2,132,199,0.25);">
                        <i data-lucide="shopping-bag" style="width: 24px; height: 24px;"></i>
                    </div>
                    <div>
                        <span style="font-size: 1.4rem; font-weight: 900; color: #1a1a1a; line-height: 1; display: block; letter-spacing: -0.03em;">
                            {{ $brandName }}
                        </span>
                        <span style="font-size: 0.65rem; font-weight: 800; color: #0284c7; text-transform: uppercase; letter-spacing: 0.08em; display: flex; align-items: center; gap: 4px; margin-top: 2px;">
                            <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: #0284c7;"></span>
                            Tienda Oficial
                        </span>
                    </div>
                @endif
            </a>

            {{-- Signature PowerTech "Categorías" Button --}}
            <div class="store-categories" style="position: relative; flex-shrink: 0;">
                <button type="button" id="store-cat-btn" onclick="toggleCategoriesMenu()" aria-expanded="false" aria-controls="store-cat-dropdown" 
                        style="display: flex; align-items: center; gap: 8px; background: #f8f9fa; border: 1px solid #dee2e6; color: #212529; font-size: 0.85rem; font-weight: 800; padding: 11px 18px; border-radius: 99px; cursor: pointer; transition: all 0.2s;"
                        onmouseover="this.style.background='#e9ecef'; this.style.borderColor='#ced4da';"
                        onmouseout="this.style.background='#f8f9fa'; this.style.borderColor='#dee2e6';">
                    <i data-lucide="menu" style="width: 18px; height: 18px; color: #0284c7;"></i>
                    <span>Categorías</span>
                    <i data-lucide="chevron-down" style="width: 14px; height: 14px; color: #6c757d;"></i>
                </button>

                {{-- Dropdown Menu --}}
                <div id="store-cat-dropdown" style="display: none; position: absolute; top: calc(100% + 10px); left: 0; width: min(900px, calc(100vw - 32px)); max-height: calc(100vh - 120px); overflow-y: auto; background: #ffffff; border: 1px solid #e5e7eb; border-radius: 14px; box-shadow: 0 12px 30px rgba(0,0,0,0.12); padding: 12px; z-index: 1100;">
                    <a href="{{ $catalogUrl }}" style="display: flex; align-items: center; justify-content: space-between; padding: 10px 12px; color: #0284c7; font-weight: 800; font-size: 0.85rem; text-decoration: none; border-bottom: 1px solid #f1f5f9;">
                        <span>Ver Todos los Productos</span>
                        <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
                    </a>
                    <div class="store-cat-grid">
                        @foreach($topCategories as $cat)
                            <a href="{{ $cat['url'] ?? ($catalogUrl.'?category_id='.$cat['id']) }}"
                               style="display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 10px 12px; color: #334155; font-size: 0.85rem; font-weight: 600; text-decoration: none; border-radius: 8px; transition: background 0.15s;"
                               onmouseover="this.style.background='#f8fafc'; this.style.color='#0284c7';"
                               onmouseout="this.style.background='transparent'; this.style.color='#334155';">
                                <span>{{ $cat['name'] }}</span>
                                <i data-lucide="chevron-right" style="width: 14px; height: 14px; color: #cbd5e1; flex-shrink: 0;"></i>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Signature PowerTech Center Search Bar --}}
            <form action="{{ $catalogUrl }}" method="GET" class="hidden md:flex" style="flex: 1; max-width: 640px; margin: 0 8px; position: relative;">
                <div style="display: flex; width: 100%; border: 2px solid #0284c7; border-radius: 99px; overflow: hidden; background: #ffffff; box-shadow: 0 2px 6px rgba(2,132,199,0.06);">
                    <input type="text" name="q" value="{{ $searchQ }}"
                           placeholder="¿Qué estás buscando hoy? Busca por producto o marca..."
                           style="flex: 1; border: none; background: transparent; padding: 11px 20px; font-size: 0.88rem; color: #1a1a1a; outline: none; font-weight: 500;">
                    <button type="submit" style="background: #0284c7; color: #ffffff; border: none; padding: 0 24px; font-weight: 800; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; gap: 8px; transition: background 0.2s;" onmouseover="this.style.background='#0369a1'" onmouseout="this.style.background='#0284c7'">
                        <i data-lucide="search" style="width: 18px; height: 18px;"></i>
                        <span class="hidden lg:inline">Buscar</span>
                    </button>
                </div>
            </form>

            {{-- Right Actions (PowerTech Style: User Account, Orders, Cart) --}}
            <div style="display: flex; align-items: center; gap: 14px; flex-shrink: 0;">

                {{-- Account / Login (PowerTech Multi-line button) --}}
                @if (!empty($customer['authenticated']))
                    <a href="{{ $customer['accountUrl'] ?? '#' }}" style="text-decoration: none; display: flex; align-items: center; gap: 8px; color: #212529; padding: 6px 10px; border-radius: 8px; transition: background 0.15s;" onmouseover="this.style.background='#f8f9fa'" onmouseout="this.style.background='transparent'">
                        <div style="width: 36px; height: 36px; border-radius: 50%; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center;">
                            <i data-lucide="user" style="width: 18px; height: 18px;"></i>
                        </div>
                        <div class="hidden sm:block" style="text-align: left; line-height: 1.2;">
                            <span style="font-size: 0.65rem; color: #6c757d; font-weight: 600; display: block;">Hola, bienvenido</span>
                            <span style="font-size: 0.8rem; font-weight: 800; color: #1a1a1a;">Mi Cuenta ▾</span>
                        </div>
                    </a>
                    <form action="{{ $customer['logoutUrl'] ?? '#' }}" method="POST" style="display:contents;">
                        @csrf
                        <button type="submit" title="Cerrar sesión" style="background: none; border: none; cursor: pointer; color: #adb5bd; padding: 6px; border-radius: 8px;" onmouseover="this.style.color='#dc3545'" onmouseout="this.style.color='#adb5bd'">
                            <i data-lucide="log-out" style="width: 18px; height: 18px;"></i>
                        </button>
                    </form>
                @else
                    <a href="{{ $customer['loginUrl'] ?? '#' }}" style="text-decoration: none; display: flex; align-items: center; gap: 8px; color: #212529; padding: 6px 10px; border-radius: 8px; transition: background 0.15s;" onmouseover="this.style.background='#f8f9fa'" onmouseout="this.style.background='transparent'">
                        <div style="width: 36px; height: 36px; border-radius: 50%; background: #f1f3f5; color: #495057; display: flex; align-items: center; justify-content: center;">
                            <i data-lucide="user" style="width: 18px; height: 18px;"></i>
                        </div>
                        <div class="hidden sm:block" style="text-align: left; line-height: 1.2;">
                            <span style="font-size: 0.65rem; color: #6c757d; font-weight: 600; display: block;">Hola, inicia sesión</span>
                            <span style="font-size: 0.8rem; font-weight: 800; color: #1a1a1a;">Ingresar ▾</span>
                        </div>
                    </a>
                @endif

                {{-- PowerTech Shopping Cart Button --}}
                <a href="{{ $cartUrl }}" style="text-decoration: none; display: flex; align-items: center; gap: 10px; padding: 8px 16px; border-radius: 99px; background: #0284c7; color: #ffffff; font-size: 0.85rem; font-weight: 800; position: relative; box-shadow: 0 4px 12px rgba(2,132,199,0.25); transition: all 0.2s;" onmouseover="this.style.background='#0369a1'; this.style.transform='translateY(-1px)';" onmouseout="this.style.background='#0284c7'; this.style.transform='none';">
                    <i data-lucide="shopping-cart" style="width: 20px; height: 20px;"></i>
                    <span class="hidden sm:inline">Mi Carrito</span>
                    <span id="header-cart-badge" data-cart-count style="background: #f97316; color: #ffffff; font-size: 0.72rem; font-weight: 900; border-radius: 99px; padding: 3px 8px; line-height: 1; box-shadow: 0 2px 4px rgba(0,0,0,0.2); {{ $cartCount > 0 ? '' : 'display:none;' }}">
                        {{ $cartCount }}
                    </span>
                </a>

            </div>

        </div>

        {{-- Mobile Search Bar --}}
        <div class="md:hidden" style="margin-top: 10px;">
            <form action="{{ $catalogUrl }}" method="GET" style="display: flex; width: 100%; border: 2px solid #0284c7; border-radius: 99px; overflow: hidden; background: #ffffff;">
                <input type="text" name="q" value="{{ $searchQ }}"
                       placeholder="¿Qué estás buscando hoy?..."
                       style="flex: 1; border: none; background: transparent; padding: 9px 16px; font-size: 0.85rem; color: #1a1a1a; outline: none;">
                <button type="submit" style="background: #0284c7; color: #ffffff; border: none; padding: 0 18px; cursor: pointer; display: flex; align-items: center;">
                    <i data-lucide="search" style="width: 18px; height: 18px;"></i>
                </button>
            </form>
        </div>
    </div>


    {{-- ═════════════════════════════════════════════════════════════════
         3. AI ACCESS BAR (Asistente IA & Visión IA)
    ══════════════════════════════════════════════════════════════════ --}}
    @if($aiSupportEnabled || $aiVisionEnabled)
        <nav class="hidden md:block" style="background: #ffffff; border-top: 1px solid #f1f3f5; border-bottom: 1px solid #e9ecef;">
            <div style="max-width: 1320px; margin: 0 auto; padding: 6px 16px; display: flex; align-items: center; justify-content: flex-end; gap: 8px;">
                @if($aiSupportEnabled)
                    <a href="{{ route('ecommerce.storefront.soporte-ia', request()->route()->parameters()) }}" style="text-decoration: none; padding: 5px 12px; border-radius: 99px; background: #e0f2fe; border: 1px solid #bae6fd; color: #0284c7; font-size: 0.75rem; font-weight: 800; display: inline-flex; align-items: center; gap: 5px; transition: background 0.15s;" onmouseover="this.style.background='#bae6fd'" onmouseout="this.style.background='#e0f2fe'">
                        <i data-lucide="bot" style="width: 14px; height: 14px; color: #0284c7;"></i>
                        <span>Asistente IA</span>
                    </a>
                @endif
                @if($aiVisionEnabled)
                    <a href="{{ route('ecommerce.storefront.vision-ia', request()->route()->parameters()) }}" style="text-decoration: none; padding: 5px 12px; border-radius: 99px; background: #fff3e0; border: 1px solid #ffe0b2; color: #e65100; font-size: 0.75rem; font-weight: 800; display: inline-flex; align-items: center; gap: 5px; transition: background 0.15s;" onmouseover="this.style.background='#ffe0b2'" onmouseout="this.style.background='#fff3e0'">
                        <i data-lucide="scan" style="width: 14px; height: 14px; color: #e65100;"></i>
                        <span>Visión IA</span>
                    </a>
                @endif
            </div>
        </nav>
    @endif
</header>

<script>
    function toggleCategoriesMenu() {
        var dropdown = document.getElementById('store-cat-dropdown');
        if (dropdown) {
            dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
            document.getElementById('store-cat-btn').setAttribute('aria-expanded', String(dropdown.style.display === 'block'));
        }
    }
    document.addEventListener('click', function(e) {
        var btn = document.getElementById('store-cat-btn');
        var dropdown = document.getElementById('store-cat-dropdown');
        if (dropdown && btn && !btn.contains(e.target) && !dropdown.contains(e.target)) {
            dropdown.style.display = 'none';
        }
    });
</script>

<style>
.store-cat-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:2px 8px; padding-top:8px; }
@media(max-width:900px) { .store-cat-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
@media(max-width:767px) {
header > div > div:first-child { flex-wrap:wrap; gap:8px!important; }
header > div > div:first-child > a:first-child { max-width:55%; }
header > div > div:first-child > a:first-child span { overflow-wrap:anywhere; }
.store-categories { order:3; width:100%; }
#store-cat-btn { width:100%; justify-content:center; border-radius:12px!important; }
#store-cat-dropdown { width:100%!important; max-height:calc(100vh - 180px)!important; overflow-y:auto; }
.store-cat-grid { grid-template-columns:1fr; }
header input[name="q"] { min-width:0; width:1%; }
}
</style>
