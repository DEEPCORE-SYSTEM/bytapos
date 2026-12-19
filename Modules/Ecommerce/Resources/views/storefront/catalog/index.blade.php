@extends('ecommerce::layouts.store')
@section('store-content')
@php
    $catalog    = $frontendData['catalog'] ?? [];
    $products   = $catalog['products'] ?? [];
    $categories = $catalog['categories'] ?? [];
    $filters    = $catalog['filters'] ?? [];
    $pagination = $catalog['pagination'] ?? [];
    $currency   = $frontendData['currency'] ?? [];
    $sym        = $currency['symbol'] ?? 'S/';
    $prec       = $currency['precision'] ?? 2;
    $homeUrl    = $frontendData['navigation']['homeUrl'] ?? '#';
    $catalogUrl = $frontendData['navigation']['catalogUrl'] ?? '#';
    $searchQ    = $filters['query'] ?? '';
    $activeCat  = $filters['categoryId'] ?? null;
    $activeSort = $filters['sort'] ?? 'default';
    $enableCatalogSorting = !empty($frontendData['storeSettings']['enableCatalogSorting']);
    $total      = $pagination['total'] ?? 0;
    $curPage    = $pagination['currentPage'] ?? 1;
    $lastPage   = $pagination['lastPage'] ?? 1;
    $prevUrl    = $pagination['prevUrl'] ?? null;
    $nextUrl    = $pagination['nextUrl'] ?? null;
    $fromItem   = $pagination['from'] ?? 0;
    $toItem     = $pagination['to'] ?? 0;
@endphp

@php
    $brands      = $catalog['brands'] ?? [];
    $priceRanges = $catalog['priceRanges'] ?? [];
    $activeBrand = $filters['brandId'] ?? null;
    $activePrice = $filters['price'] ?? '';
    $priceMin    = $filters['priceMin'] ?? null;
    $priceMax    = $filters['priceMax'] ?? null;
    $hasPriceRange = !is_null($priceMin) || !is_null($priceMax);
    $fmtInput    = fn ($n) => is_null($n) ? '' : rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
    $sortActive  = $activeSort !== 'default' && $activeSort !== '';
    $hasFilters  = $searchQ || !is_null($activeCat) || $activeBrand || $activePrice !== '' || $hasPriceRange || $sortActive;
    $sortLabels  = ['newest' => 'Más recientes', 'price_asc' => 'Menor precio', 'price_desc' => 'Mayor precio', 'name_asc' => 'Nombre A - Z'];

    // Chips de filtros activos (celular): cada uno quita solo su filtro.
    $chipUrl = function (array $remove) use ($catalogUrl) {
        $query = request()->except(array_merge($remove, ['page']));
        $query = array_filter($query, fn ($v) => $v !== null && $v !== '');

        return $catalogUrl.($query ? '?'.http_build_query($query) : '');
    };
    $chips = [];
    if (!is_null($activeCat)) {
        $chips[] = ['label' => collect($categories)->firstWhere('id', $activeCat)['name'] ?? 'Categoría', 'url' => $chipUrl(['category_id'])];
    }
    if ($activeBrand) {
        $chips[] = ['label' => collect($brands)->firstWhere('id', (int) $activeBrand)['name'] ?? 'Marca', 'url' => $chipUrl(['brand_id'])];
    }
    if ($hasPriceRange) {
        $chips[] = ['label' => (is_null($priceMin) ? 'Hasta ' : $sym.' '.$fmtInput($priceMin)).(is_null($priceMax) ? ' o más' : (is_null($priceMin) ? '' : ' – ').$sym.' '.$fmtInput($priceMax)), 'url' => $chipUrl(['price_min', 'price_max'])];
    }
    if ($activePrice !== '') {
        $chips[] = ['label' => collect($priceRanges)->firstWhere('value', $activePrice)['label'] ?? 'Rango de precio', 'url' => $chipUrl(['price'])];
    }
    if ($sortActive && isset($sortLabels[$activeSort])) {
        $chips[] = ['label' => $sortLabels[$activeSort], 'url' => $chipUrl(['sort'])];
    }
@endphp
<style>
    .cf-bar { background: #ffffff; border-bottom: 1px solid #e5e7eb; box-shadow: 0 2px 8px rgba(0,0,0,0.04); }
    .cf-select { width: 100%; padding: 9px 32px 9px 14px; border-radius: 12px; font-size: 0.82rem; font-weight: 700; color: #1a1a1a;
        background: #f8f9fa url('data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%2214%22%20height%3D%2214%22%20viewBox%3D%220%200%2024%2024%22%20fill%3D%22none%22%20stroke%3D%22%230284c7%22%20stroke-width%3D%222.5%22%20stroke-linecap%3D%22round%22%20stroke-linejoin%3D%22round%22%3E%3Cpolyline%20points%3D%226%209%2012%2015%2018%209%22%3E%3C%2Fpolyline%3E%3C%2Fsvg%3E') no-repeat right 12px center;
        border: 1px solid #dee2e6; outline: none; cursor: pointer; appearance: none; -webkit-appearance: none; transition: border-color .15s, background-color .15s; }
    .cf-select:focus { border-color: #0284c7; background-color: #ffffff; box-shadow: 0 0 0 3px rgba(2,132,199,0.15); }
    .cf-select.is-active { border-color: #0284c7; background-color: #e0f2fe; color: #0369a1; }
    .cf-select:disabled { cursor: not-allowed; opacity: .7; }
    .cf-field { position: relative; }
    .cf-field > label { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
    .cf-price { display: flex; align-items: center; gap: 4px; }
    .cf-price-input { width: 78px; min-width: 0; padding: 9px 10px; border-radius: 12px; font-size: 0.82rem; font-weight: 700; color: #1a1a1a;
        background: #f8f9fa; border: 1px solid #dee2e6; outline: none; -moz-appearance: textfield; }
    .cf-price-input::-webkit-outer-spin-button, .cf-price-input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    .cf-price-input:focus { border-color: #0284c7; background-color: #ffffff; box-shadow: 0 0 0 3px rgba(2,132,199,0.15); }
    .cf-price-input.is-active { border-color: #0284c7; background-color: #e0f2fe; color: #0369a1; }
    .cf-price-sep { font-size: 0.8rem; font-weight: 800; color: #6c757d; }
    .cf-price-btn { flex: 0 0 auto; padding: 9px 12px; border-radius: 12px; border: 0; background: #0284c7; color: #fff; font-size: 0.75rem; font-weight: 900; cursor: pointer; }
    .cf-price-btn:hover { background: #0369a1; }
    .cf-clear { display: inline-flex; align-items: center; gap: 4px; padding: 9px 14px; font-size: 0.75rem; font-weight: 900; color: #d32f2f; text-decoration: none; text-transform: uppercase; letter-spacing: 0.04em; white-space: nowrap; }

    /* Piezas solo del celular. */
    .cf-mobilebar, .cf-chips, .cf-sheet-head, .cf-sheet-foot, .cf-backdrop { display: none; }

    /* Escritorio: una fila con todos los filtros. */
    @media (min-width: 768px) {
        .cf-bar { position: sticky; top: 70px; z-index: 80; }
        .cf-grid { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
        .cf-field { width: 170px; }
        .cf-field.cf-price-field { width: auto; }
    }

    /* Celular: el botón ☰ del encabezado abre un sidebar con los filtros; en la página solo quedan los chips activos. */
    @media (max-width: 767px) {
        .cf-bar > div { padding: 8px 12px !important; }
        .cf-bar.cf-bar--empty { border-bottom: 0; box-shadow: none; }
        .cf-bar.cf-bar--empty > div { padding: 0 !important; }
        .cf-chips { display: flex; gap: 6px; overflow-x: auto; scrollbar-width: none; }
        .cf-chips::-webkit-scrollbar { display: none; }
        .cf-chip { flex: 0 0 auto; display: inline-flex; align-items: center; gap: 4px; height: 26px; padding: 0 8px 0 10px; border-radius: 99px;
            background: #f1f5f9; color: #334155; font-size: 0.72rem; font-weight: 600; text-decoration: none; white-space: nowrap; }
        .cf-chip i, .cf-chip svg { width: 12px; height: 12px; }
        .cf-chip-clear { background: transparent; color: #d32f2f; font-weight: 700; }

        .cf-backdrop { display: block; position: fixed; inset: 0; z-index: 10000; background: rgba(15,23,42,.48); opacity: 0; pointer-events: none; transition: opacity .25s; }
        .cf-sheet { position: fixed; top: 0; bottom: 0; left: 0; z-index: 10001; display: flex; flex-direction: column;
            width: min(86vw, 360px); height: 100vh; height: 100dvh; background: #fff; border-radius: 0 18px 18px 0;
            box-shadow: 12px 0 36px rgba(15,23,42,.22); transform: translateX(-105%); visibility: hidden; transition: transform .28s ease, visibility .28s ease; }
        .cf-open .cf-sheet { transform: translateX(0); visibility: visible; }
        .cf-open .cf-backdrop { opacity: 1; pointer-events: auto; }
        .cf-sheet-head { display: flex; align-items: center; justify-content: space-between; padding: 14px 16px; border-bottom: 1px solid #e5e7eb; }
        .cf-sheet-head strong { font-size: 1rem; }
        .cf-sheet-close { width: 32px; height: 32px; border: 0; background: transparent; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; color: #334155; }
        .cf-grid { flex: 1 1 auto; display: flex; flex-direction: column; gap: 14px; padding: 16px; overflow-y: auto; }
        .cf-field { width: 100%; }
        .cf-field > label { position: static; width: auto; height: auto; clip: auto; display: block; margin: 0 0 6px; font-size: 0.72rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: .04em; }
        .cf-select { height: 42px; padding: 0 32px 0 12px; font-weight: 500; border-radius: 10px; background-color: #fff; }
        .cf-price-wrap { display: flex; align-items: center; gap: 6px; }
        .cf-price-input { flex: 1 1 0; width: auto; height: 42px; padding: 0 12px; font-weight: 500; border-radius: 10px; background: #fff; }
        .cf-grid .cf-price-btn, .cf-grid .cf-clear { display: none; }
        .cf-sheet-foot { display: flex; gap: 10px; padding: 12px 16px calc(12px + env(safe-area-inset-bottom, 0px)); border-top: 1px solid #e5e7eb; }
        .cf-sheet-foot a, .cf-sheet-foot button { flex: 1 1 0; height: 42px; border-radius: 99px; font-size: 0.85rem; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; cursor: pointer; }
        .cf-foot-clear { border: 1px solid #d1d5db; background: #fff; color: #1f2937; }
        .cf-foot-apply { border: 0; background: #0284c7; color: #fff; }
        body.cf-lock { overflow: hidden; }
    }
</style>

<div class="cf-bar {{ count($chips) === 0 ? 'cf-bar--empty' : '' }}" id="cf-root">
    <div class="mx-auto max-w-7xl" style="padding: 12px 16px;">
        <form method="GET" action="{{ $catalogUrl }}" id="catalog-filter-form">
            {{-- La búsqueda se hace con el buscador del encabezado; se conserva al filtrar. --}}
            @if(!empty($searchQ))
                <input type="hidden" name="q" value="{{ $searchQ }}">
            @endif

            @if(count($chips) > 0)
                <div class="cf-chips">
                    @foreach($chips as $chip)
                        <a href="{{ $chip['url'] }}" class="cf-chip">{{ $chip['label'] }} <i data-lucide="x"></i></a>
                    @endforeach
                    <a href="{{ $catalogUrl }}{{ $searchQ ? '?'.http_build_query(['q' => $searchQ]) : '' }}" class="cf-chip cf-chip-clear">Limpiar todo</a>
                </div>
            @endif

            <div class="cf-backdrop" data-cf-close></div>
            <div class="cf-sheet" role="dialog" aria-modal="true" aria-label="Filtros">
                <div class="cf-sheet-head">
                    <strong>Filtros</strong>
                    <button type="button" class="cf-sheet-close" data-cf-close aria-label="Cerrar"><i data-lucide="x"></i></button>
                </div>

                <div class="cf-grid">
                    <div class="cf-field">
                        <label for="cf-category">Categoría</label>
                        <select id="cf-category" name="category_id" class="cf-select {{ !is_null($activeCat) ? 'is-active' : '' }}" data-cf-auto>
                            <option value="">{{ is_null($activeCat) ? 'Categoría' : 'Todas las categorías' }}</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat['id'] }}" {{ $activeCat === $cat['id'] ? 'selected' : '' }}>{{ $cat['name'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="cf-field">
                        <label for="cf-brand">Marca</label>
                        <select id="cf-brand" name="brand_id" class="cf-select {{ $activeBrand ? 'is-active' : '' }}" data-cf-auto @disabled(count($brands) === 0 && !$activeBrand)>
                            <option value="">{{ count($brands) > 0 ? ($activeBrand ? 'Todas las marcas' : 'Marca') : 'Sin marcas' }}</option>
                            @foreach($brands as $brand)
                                <option value="{{ $brand['id'] }}" {{ (int) $activeBrand === $brand['id'] ? 'selected' : '' }}>{{ $brand['name'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="cf-field cf-price-field" role="group" aria-labelledby="cf-price-label">
                        <label id="cf-price-label" for="cf-price-min">Precio</label>
                        <div class="cf-price-wrap cf-price">
                            <input type="number" id="cf-price-min" name="price_min" min="0" step="0.01" inputmode="decimal"
                                class="cf-price-input {{ !is_null($priceMin) ? 'is-active' : '' }}"
                                value="{{ $fmtInput($priceMin) }}" placeholder="{{ $sym }} Mín" aria-label="Precio mínimo">
                            <span class="cf-price-sep">–</span>
                            <input type="number" name="price_max" min="0" step="0.01" inputmode="decimal"
                                class="cf-price-input {{ !is_null($priceMax) ? 'is-active' : '' }}"
                                value="{{ $fmtInput($priceMax) }}" placeholder="{{ $sym }} Máx" aria-label="Precio máximo">
                            <button type="submit" class="cf-price-btn" title="Aplicar rango de precios">Ir</button>
                        </div>
                    </div>

                    @if(count($priceRanges) > 0 || $activePrice !== '')
                        <div class="cf-field">
                            <label for="cf-price">Rangos sugeridos</label>
                            <select id="cf-price" name="price" class="cf-select {{ $activePrice !== '' ? 'is-active' : '' }}" data-cf-auto>
                                <option value="">Rangos sugeridos</option>
                                @foreach($priceRanges as $range)
                                    <option value="{{ $range['value'] }}" {{ $activePrice === $range['value'] ? 'selected' : '' }}>{{ $range['label'] }}</option>
                                @endforeach
                                @if($activePrice !== '' && !collect($priceRanges)->contains('value', $activePrice))
                                    <option value="{{ $activePrice }}" selected>Rango seleccionado</option>
                                @endif
                            </select>
                        </div>
                    @endif

                    @if($enableCatalogSorting)
                        <div class="cf-field">
                            <label for="cf-sort">Ordenar por</label>
                            <select id="cf-sort" name="sort" class="cf-select {{ $sortActive ? 'is-active' : '' }}" data-cf-auto>
                                <option value="default" {{ $activeSort === 'default' ? 'selected' : '' }}>Ordenar</option>
                                @foreach($sortLabels as $value => $label)
                                    <option value="{{ $value }}" {{ $activeSort === $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    @if($hasFilters)
                        <a href="{{ $catalogUrl }}" class="cf-clear"><i data-lucide="x" style="width: 14px; height: 14px;"></i> Limpiar</a>
                    @endif
                </div>

                <div class="cf-sheet-foot">
                    <a href="{{ $catalogUrl }}{{ $searchQ ? '?'.http_build_query(['q' => $searchQ]) : '' }}" class="cf-foot-clear">Limpiar</a>
                    <button type="submit" class="cf-foot-apply">Ver resultados</button>
                </div>
            </div>

            <noscript><button type="submit" style="margin-top: 8px;">Filtrar</button></noscript>
        </form>
    </div>
</div>

<script>
    (function () {
        var root = document.getElementById('cf-root');
        if (!root) return;
        var form = document.getElementById('catalog-filter-form');
        var desktop = window.matchMedia('(min-width: 768px)');

        function open(focusId) {
            root.classList.add('cf-open');
            document.body.classList.add('cf-lock');
            if (focusId) {
                var el = document.getElementById(focusId);
                if (el) setTimeout(function () { el.focus(); }, 260);
            }
        }
        function close() {
            root.classList.remove('cf-open');
            document.body.classList.remove('cf-lock');
        }

        // En el catálogo, el botón ☰ del encabezado abre los filtros (que ya incluyen las categorías).
        // Se intercepta en fase de captura para que no se abra también el menú de categorías.
        var menuBtn = document.getElementById('store-cat-btn');
        if (menuBtn) {
            document.addEventListener('click', function (e) {
                if (desktop.matches || !menuBtn.contains(e.target)) return;
                e.preventDefault();
                e.stopPropagation();
                open();
            }, true);
            var syncLabel = function () { menuBtn.setAttribute('aria-label', desktop.matches ? 'Categorías' : 'Filtros'); };
            syncLabel();
            if (desktop.addEventListener) desktop.addEventListener('change', syncLabel);
        }
        root.querySelectorAll('[data-cf-close]').forEach(function (btn) {
            btn.addEventListener('click', close);
        });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });

        // En escritorio los selectores aplican al instante; en celular se aplican con "Ver resultados".
        root.querySelectorAll('[data-cf-auto]').forEach(function (sel) {
            sel.addEventListener('change', function () { if (desktop.matches) form.submit(); });
        });
    })();
</script>


<div class="mx-auto max-w-7xl" style="padding: 2rem 1rem 3.5rem;">

    @if($searchQ)
        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 1.5rem; padding: 12px 18px; background: #e0f2fe; border: 1px solid #bae6fd; border-radius: 12px;">
            <i data-lucide="info" style="width: 16px; height: 16px; color: #0284c7; flex-shrink: 0;"></i>
            <span style="font-size: 0.85rem; font-weight: 600; color: #0369a1;">
                @if($searchQ && !is_null($activeCat))
                    {{ $total }} resultado(s) para "<strong>{{ $searchQ }}</strong>" en la categoría seleccionada
                @elseif($searchQ)
                    {{ $total }} resultado(s) para "<strong>{{ $searchQ }}</strong>"
                @else
                    {{ $total }} producto(s) disponible(s) en la categoría seleccionada
                @endif
            </span>
            <a href="{{ $catalogUrl }}" style="margin-left: auto; font-size: 0.75rem; font-weight: 900; color: #d32f2f; text-decoration: none; text-transform: uppercase; letter-spacing: 0.05em; display: flex; align-items: center; gap: 4px; flex-shrink: 0;">
                <i data-lucide="x" style="width: 14px; height: 14px;"></i> Limpiar filtros
            </a>
        </div>
    @endif

    @if(count($products) > 0)
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.25rem;">
            <span style="font-size: 0.78rem; font-weight: 800; color: #6c757d; text-transform: uppercase; letter-spacing: 0.05em;">
                Mostrando {{ $fromItem }}–{{ $toItem }} de {{ $total }} productos
            </span>
            <span style="font-size: 0.78rem; font-weight: 800; color: #6c757d; text-transform: uppercase; letter-spacing: 0.05em;">
                Página {{ $curPage }} de {{ $lastPage }}
            </span>
        </div>

        {{-- PRODUCTS GRID (PowerTech Clean Cards) --}}
        <div id="catalog-grid">
            @foreach($products as $i => $product)
                @php
                    $price = (float) ($product['priceMin'] ?? 0);
                    $refPrice = 0;
                @endphp
                <article id="cp-{{ $product['id'] }}" class="store-product-card"
                         style="background: #ffffff; border: 1px solid #e9ecef; border-radius: 14px; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; transition: all 0.2s ease; box-shadow: 0 2px 6px rgba(0,0,0,0.02);"
                         onmouseover="this.style.borderColor='#0284c7'; this.style.boxShadow='0 10px 24px rgba(0,0,0,0.08)'; this.style.transform='translateY(-3px)';"
                         onmouseout="this.style.borderColor='#e9ecef'; this.style.boxShadow='0 2px 6px rgba(0,0,0,0.02)'; this.style.transform='none';">

                    <div>
                        {{-- Image Container --}}
                        <a class="store-product-media" href="{{ $product['url'] ?? '#' }}" style="display: flex; align-items: center; justify-content: center; background: #ffffff; padding: 16px; min-height: 200px; position: relative; text-decoration: none; overflow: hidden; border-bottom: 1px solid #f8f9fa;">
                            <img src="{{ $product['imageUrl'] ?? '' }}" alt="{{ $product['name'] }}"
                                 style="max-height: 180px; width: 100%; object-fit: contain; margin: 0 auto; transition: transform 0.3s ease;"
                                 loading="lazy" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='none'">



                            {{-- PowerTech Stock Status Badge --}}
                            <div style="position: absolute; top: 10px; right: 10px;">
                                <span class="store-product-badge" style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px; border-radius: 5px; font-size: 0.68rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em;
                                             {{ ($product['inStock'] ?? true) ? 'background: #e0f2fe; color: #0369a1;' : 'background: #ffebee; color: #c62828;' }}">
                                    <span style="width: 5px; height: 5px; border-radius: 50%; background: {{ ($product['inStock'] ?? true) ? '#0284c7' : '#c62828' }};"></span>
                                    {{ $product['statusLabel'] ?? 'Disponible' }}
                                </span>
                            </div>
                        </a>

                        {{-- Product Info --}}
                        <div class="store-product-info" style="padding: 14px 16px 8px;">
                            {{-- Brand Line --}}
                            <span class="store-product-category" style="font-size: 0.72rem; font-weight: 800; color: #6c757d; text-transform: uppercase; letter-spacing: 0.06em; display: block; margin-bottom: 4px;">
                                {{ $product['brand'] ?? ($product['category'] ?? 'TIENDA OFICIAL') }}
                            </span>

                            <a href="{{ $product['url'] ?? '#' }}" style="text-decoration: none;">
                                <h3 class="store-product-name" style="font-size: 0.95rem; font-weight: 800; color: #1a1a1a; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; min-height: 2.6em; transition: color 0.15s;"
                                   onmouseover="this.style.color='#0284c7'" onmouseout="this.style.color='#1a1a1a'">
                                    {{ $product['name'] }}
                                </h3>
                            </a>

                            <div style="color: #f59e0b; font-size: 0.75rem; display: flex; align-items: center; gap: 3px; margin-top: 6px; font-weight: 700;">
                                 <span style="color: #6c757d; font-weight: 600; font-size: 0.7rem;"></span>
                            </div>
                        </div>
                    </div>

                    {{-- Pricing + Action Buttons --}}
                    <div class="store-product-footer" style="padding: 0 16px 16px; margin-top: 6px;">

                        {{-- PowerTech Pricing Box --}}
                        <div class="store-product-pricebox" style="background: #f8f9fa; border: 1px solid #f1f3f5; border-radius: 8px; padding: 8px 12px; margin-bottom: 8px;">
                            <div style="display: flex; align-items: baseline; gap: 8px;">
                                <span class="store-product-price" style="font-size: 1.4rem; font-weight: 900; color: #0284c7; letter-spacing: -0.01em;">
                                    {{ $sym . ' ' . number_format($price, $prec) }}
                                </span>
                                @if($refPrice > $price)
                                    <span style="font-size: 0.82rem; color: #868e96; text-decoration: line-through; font-weight: 600;">
                                        {{ $sym . ' ' . number_format($refPrice, $prec) }}
                                    </span>
                                @endif
                            </div>
                            <div class="store-product-price-note" style="font-size: 0.68rem; color: #6c757d; font-weight: 600; margin-top: 2px;">
                                Precio exclusivo online
                            </div>
                        </div>

                        {{-- Logistics Tag --}}
                        <div class="store-product-logistics" style="font-size: 0.7rem; color: #495057; font-weight: 700; margin-bottom: 10px; display: flex; align-items: center; gap: 4px; color: #0284c7;">
                            <i data-lucide="truck" style="width: 13px; height: 13px;"></i>
                            <span>Envío a domicilio disponible</span>
                        </div>

                        <div style="display: flex; gap: 8px;">
                            @if(!empty($product['addToCart']) && ($product['addToCart']['canPurchase'] ?? false))
                                <button type="button" class="store-product-action" onclick="addToCart({{ $product['id'] }}, {{ $product['addToCart']['variationId'] }}, 1, '{{ $product['addToCart']['action'] }}')"
                                        id="add-to-cart-{{ $product['id'] }}"
                                        style="flex: 1; display: flex; align-items: center; justify-content: center; gap: 6px; padding: 10px 14px; border-radius: 99px; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 900; cursor: pointer; border: none;
                                               background: #0284c7; color: #ffffff; transition: background 0.2s;"
                                        onmouseover="this.style.background='#0369a1'" onmouseout="this.style.background='#0284c7'">
                                    <i data-lucide="shopping-cart" style="width: 15px; height: 15px;"></i>
                                    Agregar
                                </button>
                            @else
                                <a href="{{ $product['url'] ?? '#' }}" class="store-product-action"
                                   style="flex: 1; display: flex; align-items: center; justify-content: center; gap: 6px; padding: 10px 14px; border-radius: 99px; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 900; text-decoration: none;
                                          background: #0284c7; color: #ffffff; transition: all 0.2s;"
                                   onmouseover="this.style.background='#0369a1'"
                                   onmouseout="this.style.background='#0284c7'">
                                    Ver Detalle
                                </a>
                            @endif
                            <a href="{{ $product['url'] ?? '#' }}"
                               title="Ver Detalle" class="store-product-detail" style="display: flex; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 50%; text-decoration: none; flex-shrink: 0;
                                                   background: #f8f9fa; border: 1px solid #dee2e6; color: #495057; transition: all 0.2s;"
                               onmouseover="this.style.background='#e0f2fe'; this.style.color='#0284c7'; this.style.borderColor='#0284c7';"
                               onmouseout="this.style.background='#f8f9fa'; this.style.color='#495057'; this.style.borderColor='#dee2e6';">
                                <i data-lucide="arrow-right" style="width: 16px; height: 16px;"></i>
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- PAGINATION --}}
        @if($lastPage > 1)
            <div style="display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 3rem; flex-wrap: wrap;">
                @if($prevUrl)
                    <a href="{{ $prevUrl }}" style="padding: 10px 18px; border-radius: 99px; background: #ffffff; border: 1px solid #dee2e6; color: #1a1a1a; text-decoration: none; font-weight: 800; font-size: 0.82rem; display: flex; align-items: center; gap: 4px; transition: all 0.2s;"
                       onmouseover="this.style.borderColor='#0284c7'; this.style.color='#0284c7';" onmouseout="this.style.borderColor='#dee2e6'; this.style.color='#1a1a1a';">
                        <i data-lucide="chevron-left" style="width: 16px; height: 16px;"></i> Anterior
                    </a>
                @endif
                <span style="padding: 10px 18px; font-size: 0.82rem; font-weight: 900; color: #0284c7; background: #e0f2fe; border-radius: 99px;">
                    Página {{ $curPage }} de {{ $lastPage }}
                </span>
                @if($nextUrl)
                    <a href="{{ $nextUrl }}" style="padding: 10px 18px; border-radius: 99px; background: #ffffff; border: 1px solid #dee2e6; color: #1a1a1a; text-decoration: none; font-weight: 800; font-size: 0.82rem; display: flex; align-items: center; gap: 4px; transition: all 0.2s;"
                       onmouseover="this.style.borderColor='#0284c7'; this.style.color='#0284c7';" onmouseout="this.style.borderColor='#dee2e6'; this.style.color='#1a1a1a';">
                        Siguiente <i data-lucide="chevron-right" style="width: 16px; height: 16px;"></i>
                    </a>
                @endif
            </div>
        @endif

    @else
        {{-- Empty Catalog State --}}
        <div style="background: #ffffff; border: 1px dashed #dee2e6; border-radius: 18px; padding: 4rem 1.5rem; text-align: center; max-width: 500px; margin: 2rem auto;">
            <div style="width: 64px; height: 64px; border-radius: 50%; background: #e0f2fe; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; color: #0284c7;">
                <i data-lucide="package-search" style="width: 32px; height: 32px;"></i>
            </div>
            <h3 style="font-size: 1.25rem; font-weight: 900; color: #1a1a1a; margin-bottom: 6px;">
                No se encontraron productos
            </h3>
            <p style="color: #6c757d; font-size: 0.9rem; line-height: 1.5; margin-bottom: 24px;">
                @if($searchQ)
                    No hay resultados para "{{ $searchQ }}". Prueba con otro término de búsqueda o limpia los filtros.
                @else
                    No hay productos disponibles en esta categoría en este momento.
                @endif
            </p>
            <a href="{{ $catalogUrl }}" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; border-radius: 99px; font-size: 0.85rem; font-weight: 900; text-transform: uppercase; letter-spacing: 0.05em; background: #0284c7; color: #ffffff; text-decoration: none;">
                <i data-lucide="refresh-cw" style="width: 16px; height: 16px;"></i> Ver Todos los Productos
            </a>
        </div>
    @endif

</div>

<style>
#catalog-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 20px;
}
@media (max-width: 640px) {
    #catalog-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }
}
</style>
@endsection
