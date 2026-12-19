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
{{-- Estilos antes del HTML: si van después, el menú se pinta visible un instante al cargar. --}}
<style>
.store-cat-sidebar-header { display:none; }
#store-cat-dropdown { display:none; }
#store-cat-dropdown.is-open { display:block; }
#store-cat-backdrop { display:none; }
.store-cat-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:2px 8px; padding-top:8px; }
@media(max-width:900px) { .store-cat-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
@media(max-width:767px) {
    body.store-sidebar-open { overflow:hidden; }
    .store-header-row { justify-content:flex-start!important; gap:8px!important; }
    .store-header-row > a:first-of-type {
        order:2;
        min-width:0;
        max-width:calc(100% - 150px);
    }
    .store-header-row > a:first-of-type span { overflow-wrap:anywhere; }
    .store-header-row > a:first-of-type > div > span:first-child { font-size:1.275rem!important; }
    .store-categories { order:1; width:auto; position:static!important; }
    .store-header-actions { order:3; margin-left:auto; gap:4px!important; }
    .store-categories #store-cat-btn {
        width:42px;
        height:42px;
        padding:0!important;
        gap:0!important;
        justify-content:center;
        border-radius:10px!important;
    }
    .store-categories .store-cat-label,
    .store-categories .store-cat-chevron { display:none!important; }
    #store-cat-backdrop {
        display:block;
        position:fixed;
        inset:0;
        z-index:1190;
        background:rgba(15, 23, 42, 0.48);
        opacity:0;
        visibility:hidden;
        transition:opacity .25s ease, visibility .25s ease;
    }
    #store-cat-backdrop.is-open { opacity:1; visibility:visible; }
    #store-cat-dropdown,
    #store-cat-dropdown.is-open {
        display:flex!important;
        flex-direction:column;
        position:fixed!important;
        inset:0 auto 0 0!important;
        width:min(86vw, 360px)!important;
        height:100vh;
        height:100dvh;
        max-height:none!important;
        padding:0 14px 20px!important;
        border:0!important;
        border-radius:0 18px 18px 0!important;
        box-shadow:12px 0 36px rgba(15, 23, 42, .22)!important;
        overflow-y:auto;
        z-index:1200!important;
        transform:translateX(-105%);
        visibility:hidden;
        transition:transform .28s ease, visibility .28s ease;
    }
    #store-cat-dropdown.is-open { transform:translateX(0); visibility:visible; }
    .store-cat-sidebar-header {
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:12px;
        position:sticky;
        top:0;
        z-index:1;
        margin:0 -14px 8px;
        padding:18px 16px 14px;
        background:#fff;
        border-bottom:1px solid #e5e7eb;
    }
    .store-cat-sidebar-header strong { display:block; color:#0f172a; font-size:.925rem; }
    .store-cat-sidebar-header span { display:block; margin-top:2px; color:#64748b; font-size:.72rem; }
    .store-cat-sidebar-header button {
        display:flex;
        align-items:center;
        justify-content:center;
        width:38px;
        height:38px;
        flex:0 0 auto;
        border:1px solid #e2e8f0;
        border-radius:10px;
        background:#f8fafc;
        color:#334155;
        cursor:pointer;
    }
    .store-cat-grid { grid-template-columns:1fr; }
    .store-cat-grid > a { font-size:.725rem!important; }
    header input[name="q"] { min-width:0; width:1%; font-size:.725rem!important; }
}
</style>

{{-- Barra superior (Tienda oficial / WhatsApp / Ayuda) retirada: el contacto por
     WhatsApp está en el botón flotante y en el pie de página. --}}

{{-- ═════════════════════════════════════════════════════════════════
     2. MAIN POWERTECH HEADER (Clean White, Green Accents, Categories Button)
══════════════════════════════════════════════════════════════════ --}}
<header style="background: #ffffff; border-bottom: 1px solid #e5e7eb; position: sticky; top: 0; z-index: 1000; box-shadow: 0 2px 10px rgba(0,0,0,0.04);">
    <div style="max-width: 1320px; margin: 0 auto; padding: 12px 16px;">
        <div class="store-header-row" style="display: flex; align-items: center; justify-content: space-between; gap: 16px;">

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
                <button type="button" id="store-cat-btn" onclick="toggleCategoriesMenu()" aria-expanded="false" aria-controls="store-cat-dropdown" aria-label="Categorías"
                        style="display: flex; align-items: center; gap: 8px; background: #f8f9fa; border: 1px solid #dee2e6; color: #212529; font-size: 0.85rem; font-weight: 800; padding: 11px 18px; border-radius: 99px; cursor: pointer; transition: all 0.2s;"
                        onmouseover="this.style.background='#e9ecef'; this.style.borderColor='#ced4da';"
                        onmouseout="this.style.background='#f8f9fa'; this.style.borderColor='#dee2e6';">
                    <i data-lucide="menu" style="width: 18px; height: 18px; color: #0284c7;"></i>
                    <span class="store-cat-label">Categorías</span>
                    <i data-lucide="chevron-down" class="store-cat-chevron" style="width: 14px; height: 14px; color: #6c757d;"></i>
                </button>

                <div id="store-cat-backdrop" onclick="closeCategoriesMenu()" aria-hidden="true"></div>

                {{-- Dropdown en escritorio / sidebar en móvil --}}
                <div id="store-cat-dropdown" aria-hidden="true" style="position: absolute; top: calc(100% + 10px); left: 0; width: min(900px, calc(100vw - 32px)); max-height: calc(100vh - 120px); overflow-y: auto; background: #ffffff; border: 1px solid #e5e7eb; border-radius: 14px; box-shadow: 0 12px 30px rgba(0,0,0,0.12); padding: 12px; z-index: 1100;">
                    <div class="store-cat-sidebar-header">
                        <div>
                            <strong>Categorías</strong>
                            <span>Explora nuestros productos</span>
                        </div>
                        <button type="button" onclick="closeCategoriesMenu()" aria-label="Cerrar categorías">
                            <i data-lucide="x" style="width: 21px; height: 21px;"></i>
                        </button>
                    </div>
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
            <div class="store-header-actions" style="display: flex; align-items: center; gap: 14px; flex-shrink: 0;">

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
        if (!dropdown) return;

        if (dropdown.classList.contains('is-open')) {
            closeCategoriesMenu();
        } else {
            openCategoriesMenu();
        }
    }

    function openCategoriesMenu() {
        var dropdown = document.getElementById('store-cat-dropdown');
        var backdrop = document.getElementById('store-cat-backdrop');
        var btn = document.getElementById('store-cat-btn');
        if (!dropdown || !btn) return;

        dropdown.classList.add('is-open');
        dropdown.setAttribute('aria-hidden', 'false');
        btn.setAttribute('aria-expanded', 'true');
        if (backdrop) backdrop.classList.add('is-open');
        if (window.matchMedia('(max-width: 767px)').matches) {
            document.body.classList.add('store-sidebar-open');
        }
    }

    function closeCategoriesMenu() {
        var dropdown = document.getElementById('store-cat-dropdown');
        var backdrop = document.getElementById('store-cat-backdrop');
        var btn = document.getElementById('store-cat-btn');
        if (!dropdown) return;

        dropdown.classList.remove('is-open');
        dropdown.setAttribute('aria-hidden', 'true');
        if (btn) btn.setAttribute('aria-expanded', 'false');
        if (backdrop) backdrop.classList.remove('is-open');
        document.body.classList.remove('store-sidebar-open');
    }

    document.addEventListener('click', function(e) {
        var btn = document.getElementById('store-cat-btn');
        var dropdown = document.getElementById('store-cat-dropdown');
        if (dropdown && btn && dropdown.classList.contains('is-open') &&
            !btn.contains(e.target) && !dropdown.contains(e.target) &&
            !window.matchMedia('(max-width: 767px)').matches) {
            closeCategoriesMenu();
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeCategoriesMenu();
    });
</script>
