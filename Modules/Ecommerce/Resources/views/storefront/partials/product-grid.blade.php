@php
    $featuredProducts = $frontendData['featuredProducts'] ?? [];
    $catalogUrl       = $frontendData['navigation']['catalogUrl'] ?? '#';
    $currency         = $frontendData['currency'] ?? ['symbol' => '$', 'precision' => 2];
    $sym  = $currency['symbol'] ?? '$';
    $prec = $currency['precision'] ?? 2;
@endphp

{{-- ═════════════════════════════════════════════════════════════════
     PRODUCT GRID — PowerTech Commercial Product Cards Standard
══════════════════════════════════════════════════════════════════ --}}
<section style="background: #ffffff; padding: 48px 0; border-bottom: 1px solid #e5e7eb;">
    <div style="max-width: 1320px; margin: 0 auto; padding: 0 16px;">
        
        {{-- Section Header (PowerTech Style) --}}
        <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 28px; flex-wrap: wrap; gap: 12px;">
            <div>
                <div class="store-products-eyebrow" style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.75rem; font-weight: 800; color: #f97316; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 4px;">
                    <i data-lucide="sparkles" style="width: 14px; height: 14px; color: #f97316;"></i>
                    <span>EXPLORA NUESTRO CATÁLOGO</span>
                </div>
                <h2 class="store-products-title" style="font-size: 1.85rem; font-weight: 900; color: #1a1a1a; letter-spacing: -0.02em;">
                    Productos Destacados
                </h2>
            </div>
            
            <a href="{{ $catalogUrl }}" class="store-products-view-all" style="background: #f8f9fa; border: 1px solid #dee2e6; color: #212529; padding: 10px 22px; border-radius: 99px; font-size: 0.82rem; font-weight: 800; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s;"
               onmouseover="this.style.background='#e0f2fe'; this.style.borderColor='#0284c7'; this.style.color='#0284c7';"
               onmouseout="this.style.background='#f8f9fa'; this.style.borderColor='#dee2e6'; this.style.color='#212529';">
                <span>Ver Todos los Productos</span>
                <i data-lucide="chevron-right" style="width: 16px; height: 16px;"></i>
            </a>
        </div>

        @if (!empty($featuredProducts))
            {{-- PowerTech Products Grid --}}
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px;">
                @foreach ($featuredProducts as $i => $product)
                    @php
                        $price = (float) ($product['priceMin'] ?? 0);
                        $refPrice = 0;
                    @endphp
                    <article class="store-product-card" style="background: #ffffff; border: 1px solid #e9ecef; border-radius: 14px; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; transition: all 0.2s ease; box-shadow: 0 2px 8px rgba(0,0,0,0.03);"
                             onmouseover="this.style.borderColor='#0284c7'; this.style.boxShadow='0 10px 26px rgba(0,0,0,0.09)'; this.style.transform='translateY(-3px)';"
                             onmouseout="this.style.borderColor='#e9ecef'; this.style.boxShadow='0 2px 8px rgba(0,0,0,0.03)'; this.style.transform='none';">
                        
                        <div>
                            {{-- Product Image Area --}}
                            <a class="store-product-media" href="{{ $product['url'] ?? '#' }}" style="display: flex; align-items: center; justify-content: center; background: #ffffff; padding: 16px; min-height: 210px; position: relative; text-decoration: none; overflow: hidden; border-bottom: 1px solid #f8f9fa;">
                                @if(!empty($product['imageUrl']))
                                    <img src="{{ $product['imageUrl'] }}" alt="{{ $product['name'] }}" style="max-height: 190px; width: 100%; object-fit: contain; margin: 0 auto; transition: transform 0.3s ease;" loading="lazy" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='none'" />
                                @else
                                    <div style="height: 190px; display: flex; align-items: center; justify-content: center; color: #adb5bd;">
                                        <i data-lucide="package" style="width: 64px; height: 64px;"></i>
                                    </div>
                                @endif



                                {{-- PowerTech Delivery Badge (Top Right) --}}
                                <div style="position: absolute; top: 10px; right: 10px;">
                                    <span class="store-product-badge" style="background: #e0f2fe; color: #0369a1; font-size: 0.68rem; font-weight: 800; padding: 4px 8px; border-radius: 5px; display: inline-flex; align-items: center; gap: 4px;">
                                        <span style="width: 5px; height: 5px; border-radius: 50%; background: #0284c7;"></span>
                                        Ver producto
                                    </span>
                                </div>
                            </a>

                            {{-- Product Content --}}
                            <div class="store-product-info" style="padding: 14px 16px 8px;">
                                {{-- Brand Line --}}
                                <span class="store-product-category" style="font-size: 0.72rem; font-weight: 800; color: #6c757d; text-transform: uppercase; letter-spacing: 0.06em; display: block; margin-bottom: 4px;">
                                    {{ $product['brand'] ?? ($product['category'] ?? 'TIENDA OFICIAL') }}
                                </span>

                                {{-- Title --}}
                                <a href="{{ $product['url'] ?? '#' }}" class="store-product-name" style="font-size: 0.95rem; font-weight: 800; color: #1a1a1a; text-decoration: none; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; line-height: 1.35; min-height: 2.7em; transition: color 0.15s;"
                                   onmouseover="this.style.color='#0284c7'" onmouseout="this.style.color='#1a1a1a'">
                                    {{ $product['name'] }}
                                </a>

                                {{-- Reviews --}}
                                <div style="color: #f59e0b; font-size: 0.75rem; display: flex; align-items: center; gap: 4px; margin-top: 6px; font-weight: 700;">
                                     <span style="color: #6c757d; font-weight: 600; font-size: 0.7rem;"></span>
                                </div>
                            </div>
                        </div>

                        {{-- Price & Add to Cart Area --}}
                        <div class="store-product-footer" style="padding: 0 16px 16px; margin-top: 6px;">
                            
                            {{-- PowerTech Pricing Box --}}
                            <div class="store-product-pricebox" style="background: #f8f9fa; border: 1px solid #f1f3f5; border-radius: 8px; padding: 8px 12px; margin-bottom: 10px;">
                                <div style="display: flex; align-items: baseline; gap: 8px;">
                                    <span class="store-product-price" style="font-size: 1.45rem; font-weight: 900; color: #0284c7; letter-spacing: -0.01em;">
                                        {{ $sym . number_format($price, $prec) }}
                                    </span>
                                    @if($refPrice > $price)
                                        <span style="font-size: 0.82rem; color: #868e96; text-decoration: line-through; font-weight: 600;">
                                            {{ $sym . number_format($refPrice, $prec) }}
                                        </span>
                                    @endif
                                </div>
                                <div class="store-product-price-note" style="font-size: 0.68rem; color: #6c757d; font-weight: 600; margin-top: 2px;">
                                    Precio exclusivo online
                                </div>
                            </div>

                            {{-- Logistics Indicators --}}
                            <div class="store-product-logistics" style="font-size: 0.7rem; color: #495057; font-weight: 700; margin-bottom: 12px; display: flex; flex-direction: column; gap: 3px;">
                                <div style="display: flex; align-items: center; gap: 4px; color: #0284c7;">
                                    <i data-lucide="truck" style="width: 13px; height: 13px;"></i>
                                    <span>Envío a domicilio disponible</span>
                                </div>
                                <div style="display: flex; align-items: center; gap: 4px; color: #6c757d;">
                                    <i data-lucide="store" style="width: 13px; height: 13px;"></i>
                                    <span>Retiro en tienda GRATIS</span>
                                </div>
                            </div>

                            {{-- Button (PowerTech Green / Black button) --}}
                            @if (!empty($product['addToCart']))
                                <button type="button" class="store-product-action" onclick="addToCart({{ $product['id'] }}, {{ $product['addToCart']['variationId'] }}, 1, '{{ $product['addToCart']['action'] }}')"
                                        id="add-to-cart-{{ $product['id'] }}"
                                        style="width: 100%; background: #0284c7; color: #ffffff; border: none; padding: 11px 16px; border-radius: 99px; font-weight: 900; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; transition: all 0.2s;"
                                        onmouseover="this.style.background='#0369a1'; this.style.boxShadow='0 4px 10px rgba(2,132,199,0.25)';"
                                        onmouseout="this.style.background='#0284c7'; this.style.boxShadow='none';">
                                    <i data-lucide="shopping-cart" style="width: 16px; height: 16px;"></i>
                                    <span>Agregar al Carrito</span>
                                </button>
                            @else
                                <a href="{{ $product['url'] ?? '#' }}" class="store-product-action" style="width: 100%; box-sizing: border-box; background: #0284c7; color: #ffffff; text-decoration: none; padding: 11px 16px; border-radius: 99px; font-size: 0.8rem; font-weight: 900; text-align: center; display: block; text-transform: uppercase; letter-spacing: 0.05em; transition: background 0.2s;"
                                   onmouseover="this.style.background='#0369a1'" onmouseout="this.style.background='#0284c7'">
                                    Ver Detalle
                                </a>
                            @endif
                        </div>

                    </article>
                @endforeach
            </div>
        @else
            {{-- Empty State --}}
            <div style="background: #f8f9fa; border: 1px dashed #ced4da; border-radius: 16px; padding: 48px 20px; text-align: center;">
                <i data-lucide="shopping-bag" style="width: 48px; height: 48px; color: #0284c7; margin: 0 auto 12px;"></i>
                <h3 style="font-size: 1.1rem; font-weight: 800; color: #1a1a1a;">Pronto agregaremos nuevos productos</h3>
                <p style="font-size: 0.85rem; color: #6c757d; margin-top: 4px;">Explora nuestra tienda online para conocer las novedades disponibles.</p>
            </div>
        @endif

    </div>
</section>
