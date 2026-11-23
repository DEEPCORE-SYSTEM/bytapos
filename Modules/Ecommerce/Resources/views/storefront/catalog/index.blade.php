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

<div style="background: #ffffff; border-bottom: 1px solid #e5e7eb; padding: 24px 16px 20px;">
    <div class="mx-auto max-w-7xl">
        {{-- Breadcrumbs (PowerTech Style) --}}
        <div style="display: flex; align-items: center; gap: 8px; font-size: 0.75rem; font-weight: 700; color: #6c757d; margin-bottom: 0.85rem;">
            <a href="{{ $homeUrl }}" style="color: #6c757d; text-decoration: none; display: inline-flex; align-items: center; gap: 5px;" onmouseover="this.style.color='#0284c7'" onmouseout="this.style.color='#6c757d'">
                <i data-lucide="home" style="width: 14px; height: 14px;"></i> Inicio
            </a>
            <span style="color: #ced4da;">/</span>
            <span style="color: #0284c7; font-weight: 800;">Tienda Online</span>
            @if(!empty($activeCat))
                @php
                    $curCatObj = collect($categories)->firstWhere('id', $activeCat);
                @endphp
                @if($curCatObj)
                    <span style="color: #ced4da;">/</span>
                    <span style="color: #1a1a1a; font-weight: 800;">{{ $curCatObj['name'] }}</span>
                @endif
            @endif
        </div>

        <div style="display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 16px;">
            <div>
                <h1 style="font-size: clamp(1.8rem, 4vw, 2.4rem); font-weight: 900; color: #1a1a1a; line-height: 1.15; letter-spacing: -0.02em;">
                    Todos los Productos
                </h1>
                <p style="color: #6c757d; font-size: 0.92rem; font-weight: 500; margin-top: 4px; max-width: 600px;">
                    Encuentra las mejores marcas con precios exclusivos online, despacho a domicilio y retiro en tienda gratis.
                </p>
            </div>


        </div>
    </div>
</div>


<div style="position: sticky; top: 70px; z-index: 80; background: #ffffff; border-bottom: 1px solid #e5e7eb; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
    <div class="mx-auto max-w-7xl" style="padding: 12px 16px;">
        <form method="GET" action="{{ $catalogUrl }}" id="catalog-filter-form">
            <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">


                <div style="position: relative; flex: 1; min-width: 220px;">
                    <i data-lucide="search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: #6c757d; pointer-events: none;"></i>
                    <input type="text" name="q" id="catalog-search" value="{{ $searchQ }}"
                           placeholder="Buscar por producto, marca o modelo..."
                           style="width: 100%; padding: 10px 14px 10px 40px; border-radius: 99px; font-size: 0.85rem; font-weight: 600;
                                  background: #f8f9fa; border: 1px solid #dee2e6;
                                  color: #1a1a1a; outline: none; transition: all 0.2s;"
                           onfocus="this.style.borderColor='#0284c7'; this.style.background='#ffffff'; this.style.boxShadow='0 0 0 3px rgba(2,132,199,0.15)';"
                           onblur="this.style.borderColor='#dee2e6'; this.style.background='#f8f9fa'; this.style.boxShadow='none';">
                </div>


                <div class="cat-chips" style="display: flex; gap: 6px; overflow-x: auto; flex-wrap: nowrap; padding-bottom: 2px; scrollbar-width: none;">
                    <a href="{{ $catalogUrl }}{{ $searchQ ? '?q='.urlencode($searchQ) : '' }}"
                       style="padding: 8px 16px; border-radius: 99px; font-size: 0.78rem; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; transition: all 0.2s;
                              {{ is_null($activeCat) ? 'background: #0284c7; color: #ffffff; font-weight: 900; box-shadow: 0 2px 6px rgba(2,132,199,0.25);' : 'background: #f8f9fa; color: #495057; font-weight: 600; border: 1px solid #dee2e6;' }}">
                        <i data-lucide="grid" style="width: 14px; height: 14px;"></i>
                        Todos los Productos
                    </a>
                    @foreach($categories as $cat)
                        <a href="{{ $cat['url'] }}{{ $searchQ ? '&q='.urlencode($searchQ) : '' }}"
                           style="padding: 8px 16px; border-radius: 99px; font-size: 0.78rem; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; transition: all 0.2s;
                                  {{ $activeCat === $cat['id'] ? 'background: #0284c7; color: #ffffff; font-weight: 900; box-shadow: 0 2px 6px rgba(2,132,199,0.25);' : 'background: #f8f9fa; color: #495057; font-weight: 600; border: 1px solid #dee2e6;' }}">
                            {{ $cat['name'] }}
                        </a>
                    @endforeach
                </div>

                @if(!is_null($activeCat))
                    <input type="hidden" name="category_id" value="{{ $activeCat }}">
                @endif

                @if($enableCatalogSorting)
                    <div style="position: relative;">
                        <select name="sort" onchange="document.getElementById('catalog-filter-form').submit()"
                                style="padding: 9px 32px 9px 16px; border-radius: 99px; font-size: 0.8rem; font-weight: 800;
                                       background: #ffffff; border: 1.5px solid #0284c7; color: #0284c7; outline: none; cursor: pointer;
                                       appearance: none; -webkit-appearance: none; background-image: url('data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%2214%22%20height%3D%2214%22%20viewBox%3D%220%200%2024%2024%22%20fill%3D%22none%22%20stroke%3D%22%2300843d%22%20stroke-width%3D%222.5%22%20stroke-linecap%3D%22round%22%20stroke-linejoin%3D%22round%22%3E%3Cpolyline%20points%3D%226%209%2012%2015%2018%209%22%3E%3C%2Fpolyline%3E%3C%2Fsvg%3E'); background-repeat: no-repeat; background-position: right 12px center;">
                            <option value="default" {{ $activeSort === 'default' ? 'selected' : '' }}>Ordenar: Destacados</option>
                            <option value="price_asc" {{ $activeSort === 'price_asc' ? 'selected' : '' }}>Menor precio</option>
                            <option value="price_desc" {{ $activeSort === 'price_desc' ? 'selected' : '' }}>Mayor precio</option>
                            <option value="name_asc" {{ $activeSort === 'name_asc' ? 'selected' : '' }}>Nombre A - Z</option>
                        </select>
                    </div>
                @endif

                <button type="submit" class="hidden sm:flex" style="padding: 10px 20px; border-radius: 99px; font-size: 0.8rem; font-weight: 900; text-transform: uppercase; letter-spacing: 0.05em;
                                             background: #0284c7; color: #ffffff; border: none; cursor: pointer;
                                             align-items: center; gap: 6px; transition: background 0.2s;"
                        onmouseover="this.style.background='#0369a1'" onmouseout="this.style.background='#0284c7'">
                    <i data-lucide="filter" style="width: 14px; height: 14px;"></i>
                    Filtrar
                </button>
            </div>
        </form>
    </div>
</div>


<div class="mx-auto max-w-7xl" style="padding: 2rem 1rem 3.5rem;">

    @if($searchQ || !is_null($activeCat))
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
                <article id="cp-{{ $product['id'] }}"
                         style="background: #ffffff; border: 1px solid #e9ecef; border-radius: 14px; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; transition: all 0.2s ease; box-shadow: 0 2px 6px rgba(0,0,0,0.02);"
                         onmouseover="this.style.borderColor='#0284c7'; this.style.boxShadow='0 10px 24px rgba(0,0,0,0.08)'; this.style.transform='translateY(-3px)';"
                         onmouseout="this.style.borderColor='#e9ecef'; this.style.boxShadow='0 2px 6px rgba(0,0,0,0.02)'; this.style.transform='none';">

                    <div>
                        {{-- Image Container --}}
                        <a href="{{ $product['url'] ?? '#' }}" style="display: flex; align-items: center; justify-content: center; background: #ffffff; padding: 16px; min-height: 200px; position: relative; text-decoration: none; overflow: hidden; border-bottom: 1px solid #f8f9fa;">
                            <img src="{{ $product['imageUrl'] ?? '' }}" alt="{{ $product['name'] }}"
                                 style="max-height: 180px; width: 100%; object-fit: contain; margin: 0 auto; transition: transform 0.3s ease;"
                                 loading="lazy" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='none'">



                            {{-- PowerTech Stock Status Badge --}}
                            <div style="position: absolute; top: 10px; right: 10px;">
                                <span style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px; border-radius: 5px; font-size: 0.68rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em;
                                             {{ ($product['inStock'] ?? true) ? 'background: #e0f2fe; color: #0369a1;' : 'background: #ffebee; color: #c62828;' }}">
                                    <span style="width: 5px; height: 5px; border-radius: 50%; background: {{ ($product['inStock'] ?? true) ? '#0284c7' : '#c62828' }};"></span>
                                    {{ $product['statusLabel'] ?? 'Disponible' }}
                                </span>
                            </div>
                        </a>

                        {{-- Product Info --}}
                        <div style="padding: 14px 16px 8px;">
                            {{-- Brand Line --}}
                            <span style="font-size: 0.72rem; font-weight: 800; color: #6c757d; text-transform: uppercase; letter-spacing: 0.06em; display: block; margin-bottom: 4px;">
                                {{ $product['brand'] ?? ($product['category'] ?? 'TIENDA OFICIAL') }}
                            </span>

                            <a href="{{ $product['url'] ?? '#' }}" style="text-decoration: none;">
                                <h3 style="font-size: 0.95rem; font-weight: 800; color: #1a1a1a; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; min-height: 2.6em; transition: color 0.15s;"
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
                    <div style="padding: 0 16px 16px; margin-top: 6px;">

                        {{-- PowerTech Pricing Box --}}
                        <div style="background: #f8f9fa; border: 1px solid #f1f3f5; border-radius: 8px; padding: 8px 12px; margin-bottom: 8px;">
                            <div style="display: flex; align-items: baseline; gap: 8px;">
                                <span style="font-size: 1.4rem; font-weight: 900; color: #0284c7; letter-spacing: -0.01em;">
                                    {{ $sym . ' ' . number_format($price, $prec) }}
                                </span>
                                @if($refPrice > $price)
                                    <span style="font-size: 0.82rem; color: #868e96; text-decoration: line-through; font-weight: 600;">
                                        {{ $sym . ' ' . number_format($refPrice, $prec) }}
                                    </span>
                                @endif
                            </div>
                            <div style="font-size: 0.68rem; color: #6c757d; font-weight: 600; margin-top: 2px;">
                                Precio exclusivo online
                            </div>
                        </div>

                        {{-- Logistics Tag --}}
                        <div style="font-size: 0.7rem; color: #495057; font-weight: 700; margin-bottom: 10px; display: flex; align-items: center; gap: 4px; color: #0284c7;">
                            <i data-lucide="truck" style="width: 13px; height: 13px;"></i>
                            <span>Envío a domicilio disponible</span>
                        </div>

                        <div style="display: flex; gap: 8px;">
                            @if(!empty($product['addToCart']) && ($product['addToCart']['canPurchase'] ?? false))
                                <button type="button" onclick="addToCart({{ $product['id'] }}, {{ $product['addToCart']['variationId'] }}, 1, '{{ $product['addToCart']['action'] }}')"
                                        id="add-to-cart-{{ $product['id'] }}"
                                        style="flex: 1; display: flex; align-items: center; justify-content: center; gap: 6px; padding: 10px 14px; border-radius: 99px; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 900; cursor: pointer; border: none;
                                               background: #0284c7; color: #ffffff; transition: background 0.2s;"
                                        onmouseover="this.style.background='#0369a1'" onmouseout="this.style.background='#0284c7'">
                                    <i data-lucide="shopping-cart" style="width: 15px; height: 15px;"></i>
                                    Agregar
                                </button>
                            @else
                                <a href="{{ $product['url'] ?? '#' }}"
                                   style="flex: 1; display: flex; align-items: center; justify-content: center; gap: 6px; padding: 10px 14px; border-radius: 99px; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 900; text-decoration: none;
                                          background: #0284c7; color: #ffffff; transition: all 0.2s;"
                                   onmouseover="this.style.background='#0369a1'"
                                   onmouseout="this.style.background='#0284c7'">
                                    Ver Detalle
                                </a>
                            @endif
                            <a href="{{ $product['url'] ?? '#' }}"
                               title="Ver Detalle" style="display: flex; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 50%; text-decoration: none; flex-shrink: 0;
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
