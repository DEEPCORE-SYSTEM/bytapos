@extends('ecommerce::layouts.store')

{{-- La barra sticky de compra reemplaza a la bottom nav en esta página --}}
@section('hide-mobile-nav', '1')

@section('store-content')
@php
    $product = $frontendData['product'] ?? [];
    $related = $frontendData['relatedProducts'] ?? [];
    $currency = $frontendData['currency'] ?? [];
    $sym = $currency['symbol'] ?? 'S/';
    $prec = $currency['precision'] ?? 2;
    $homeUrl = $frontendData['navigation']['homeUrl'] ?? '#';
    $catalogUrl = $frontendData['navigation']['catalogUrl'] ?? '#';
    $variations = $product['variations'] ?? [];
    $specs = $product['specs'] ?? [];
    $biz = $frontendData['business'] ?? [];
    $whatsAppUrl = $biz['whatsAppUrl'] ?? null;
    $contactPhoneUrl = $biz['contactPhoneUrl'] ?? null;
    $price = (float) ($product['priceMin'] ?? 0);
    $refPrice = 0;
    $storeSettings = $frontendData['storeSettings'] ?? [];
    $enableWhatsappBuyButton = !empty($storeSettings['enableWhatsappBuyButton']);
@endphp

<div style="background: #f8f9fa; min-height: 100vh; padding-bottom: 5rem;">

    {{-- Breadcrumb (PowerTech Style) --}}
    <div style="background: #ffffff; border-bottom: 1px solid #e5e7eb; padding: 12px 16px;">
        <div class="max-w-7xl mx-auto flex items-center gap-2 text-xs font-semibold text-slate-500 overflow-hidden">
            <a href="{{ $homeUrl }}" class="hover:text-emerald-700 transition-colors shrink-0">Inicio</a>
            <span class="shrink-0 text-slate-300">/</span>
            <a href="{{ $catalogUrl }}" class="hover:text-emerald-700 transition-colors shrink-0">Tienda</a>
            <span class="shrink-0 text-slate-300">/</span>
            <span class="text-emerald-700 shrink-0 font-bold">{{ $product['category'] ?? 'General' }}</span>
            <span class="shrink-0 text-slate-300">/</span>
            <span class="text-slate-900 font-bold truncate">{{ $product['name'] ?? '' }}</span>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 sm:py-8">
        {{-- Back link --}}
        <a href="{{ $catalogUrl }}" class="pdp-back" style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.82rem; font-weight: 800; color: #0284c7; text-decoration: none; margin-bottom: 1.5rem;" onmouseover="this.style.color='#0369a1'" onmouseout="this.style.color='#0284c7'">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Volver a la tienda
        </a>

        {{-- Main Product Card (PowerTech PDP Layout) --}}
        <div class="pdp-card" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; padding: 24px; box-shadow: 0 4px 16px rgba(0,0,0,0.03); margin-bottom: 1rem;">
            <div class="pdp-grid">
                
                {{-- Left: Image Gallery Container --}}
                <div class="pdp-gallery">
                    <div class="pdp-image" style="background: #ffffff; border: 1px solid #e9ecef; border-radius: 14px; padding: 24px; display: flex; align-items: center; justify-content: center; min-height: 400px; position: relative;">
                        @if(!empty($product['imageUrl']))
                            <img src="{{ $product['imageUrl'] }}" alt="{{ $product['name'] ?? '' }}" style="max-height: 360px; width: 100%; object-fit: contain; margin: 0 auto; transition: transform 0.3s;" onmouseover="this.style.transform='scale(1.03)'" onmouseout="this.style.transform='none'">
                        @else
                            <div style="color: #adb5bd; text-align: center;">
                                <i data-lucide="package" style="width: 80px; height: 80px; margin: 0 auto;"></i>
                            </div>
                        @endif



                        {{-- PowerTech Delivery Badge --}}
                        <div style="position: absolute; top: 14px; right: 14px; background: #e0f2fe; color: #0369a1; padding: 4px 10px; border-radius: 6px; font-size: 0.72rem; font-weight: 800; display: inline-flex; align-items: center; gap: 4px;">
                            <span style="width: 6px; height: 6px; border-radius: 50%; background: #0284c7;"></span>
                            Ver producto
                        </div>
                    </div>

                    {{-- PowerTech PDP Trust Badges --}}
                    <div class="pdp-trust-badges" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-top: 14px;">
                        <div style="padding: 10px; background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 10px; text-align: center;">
                            <i data-lucide="shield-check" style="width: 18px; height: 18px; color: #0284c7; margin: 0 auto 3px;"></i>
                            <div style="font-size: 0.65rem; font-weight: 700; color: #6c757d; text-transform: uppercase;">Garantía</div>
                            <div style="font-size: 0.78rem; font-weight: 800; color: #1a1a1a;">Oficial</div>
                        </div>
                        <div style="padding: 10px; background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 10px; text-align: center;">
                            <i data-lucide="truck" style="width: 18px; height: 18px; color: #0284c7; margin: 0 auto 3px;"></i>
                            <div style="font-size: 0.65rem; font-weight: 700; color: #6c757d; text-transform: uppercase;">Despacho</div>
                            <div style="font-size: 0.78rem; font-weight: 800; color: #1a1a1a;">A Domicilio</div>
                        </div>
                        <div style="padding: 10px; background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 10px; text-align: center;">
                            <i data-lucide="store" style="width: 18px; height: 18px; color: #0284c7; margin: 0 auto 3px;"></i>
                            <div style="font-size: 0.65rem; font-weight: 700; color: #6c757d; text-transform: uppercase;">Retiro</div>
                            <div style="font-size: 0.78rem; font-weight: 800; color: #1a1a1a;">En Tienda</div>
                        </div>
                    </div>
                </div>

                {{-- Right: Product Details & Purchase --}}
                <div class="pdp-buy-panel" style="display: flex; flex-direction: column; justify-content: space-between;">
                    <div class="pdp-details-stack">
                        {{-- Brand Line --}}
                        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                            <span style="font-size: 0.8rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; color: #0284c7;">
                                {{ $product['brand'] ?? ($biz['name'] ?? 'TIENDA OFICIAL') }}
                            </span>
                        </div>

                        {{-- Title --}}
                        <h1 class="pdp-title" style="font-size: clamp(1.5rem, 3.5vw, 2.1rem); font-weight: 900; color: #1a1a1a; line-height: 1.25; margin-bottom: 10px;">
                            {{ $product['name'] ?? '' }}
                        </h1>

                        {{-- Rating --}}
                        <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 18px;">
                            <div style="color: #f59e0b; font-size: 0.85rem; font-weight: 800;"></div>
                            <span style="font-size: 0.8rem; font-weight: 700; color: #6c757d;"></span>
                        </div>

                        {{-- PowerTech Pricing Card --}}
                        <div class="pdp-pricing" style="background: #f8f9fa; border: 1px solid #e9ecef; padding: 18px; border-radius: 14px; margin-bottom: 20px;">
                            <div style="display: flex; align-items: baseline; gap: 10px;">
                                <span style="font-size: 2.3rem; font-weight: 900; color: #0284c7; letter-spacing: -0.02em;" id="product-price">
                                    {{ $sym . ' ' . number_format($price, $prec) }}
                                </span>
                                @if($refPrice > $price)
                                    <span style="font-size: 1rem; color: #868e96; text-decoration: line-through; font-weight: 600;">
                                        {{ $sym . ' ' . number_format($refPrice, $prec) }}
                                    </span>
                                    <span style="background: #ffebee; color: #c62828; font-size: 0.72rem; font-weight: 900; padding: 3px 8px; border-radius: 4px;">
                                        
                                    </span>
                                @endif
                            </div>
                            <div style="font-size: 0.75rem; color: #495057; font-weight: 600; margin-top: 4px;">
                                Precio exclusivo con cualquier medio de pago
                            </div>

                            <div class="pdp-code">Código: {{ $product['sku'] ?? '—' }}</div>

                            {{-- Stock Indicator --}}
                            <div style="display: flex; align-items: center; gap: 8px; margin-top: 10px; padding-top: 10px; border-top: 1px solid #dee2e6;">
                                @if ($product['inStock'])
                                    <span style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.75rem; font-weight: 800; color: #0369a1;">
                                        <span style="width: 8px; height: 8px; border-radius: 50%; background: #0284c7;"></span>
                                        En Stock — Disponible para entrega inmediata
                                    </span>
                                @else
                                    <span style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.75rem; font-weight: 800; color: #c62828;">
                                        <span style="width: 8px; height: 8px; border-radius: 50%; background: #c62828;"></span>
                                        Consultar disponibilidad
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- PowerTech Delivery Options Box (Signature PowerTech!) --}}
                        <div class="pdp-warranty">
                            <i data-lucide="shield-check"></i>
                            <div>
                                <strong>Garantía del producto</strong>
                                <span>{{ $product['warranty'] ?? 'Consulta las condiciones con la tienda' }}</span>
                            </div>
                        </div>

                        <div class="pdp-delivery">
                            <div class="pdp-delivery-heading">
                                Entrega en <u>{{ $biz['locationName'] ?? 'tu zona' }}</u>
                            </div>
                            <div class="pdp-delivery-options">
                                <div class="pdp-delivery-row">
                                    <i data-lucide="store"></i>
                                    <div>
                                        <strong>{{ $product['inStock'] ? 'Disponible en tienda' : 'Sin stock en tienda' }}</strong>
                                        <span>{{ $biz['address'] ?? ($biz['locationName'] ?? '') }}</span>
                                    </div>
                                    <i data-lucide="chevron-right" class="pdp-chevron"></i>
                                </div>
                                <div class="pdp-delivery-row">
                                    <i data-lucide="truck"></i>
                                    <div>
                                        <strong>Despacho a domicilio</strong>
                                        <span>Coordina cobertura y fecha de entrega</span>
                                    </div>
                                    <i data-lucide="chevron-right" class="pdp-chevron"></i>
                                </div>
                                <div class="pdp-delivery-row">
                                    <i data-lucide="package-check"></i>
                                    <div>
                                        <strong>Retira tu compra</strong>
                                        <span>Recojo coordinado en tienda</span>
                                    </div>
                                    <i data-lucide="chevron-right" class="pdp-chevron"></i>
                                </div>
                            </div>
                        </div>

                        @if(!empty($whatsAppUrl) || !empty($contactPhoneUrl))
                            <a class="pdp-help" href="{{ $whatsAppUrl ?: $contactPhoneUrl }}" target="{{ !empty($whatsAppUrl) ? '_blank' : '_self' }}" rel="{{ !empty($whatsAppUrl) ? 'noopener noreferrer' : '' }}">
                                <i data-lucide="headphones"></i>
                                <span><strong>¿Necesitas ayuda?</strong><small>Te asesoramos por chat o teléfono</small></span>
                                <i data-lucide="chevron-right" class="pdp-chevron"></i>
                            </a>
                        @endif

                        {{-- Variations Selector (if available) --}}
                        @if (count($variations) > 1)
                            <div class="pdp-variations" style="margin-bottom: 20px;">
                                <label for="variation-select" style="display: block; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #495057; margin-bottom: 8px;">
                                    Seleccionar Opción / Modelo:
                                </label>
                                <select id="variation-select" onchange="onVariationChange()"
                                        style="width: 100%; padding: 12px 14px; border-radius: 10px; background: #ffffff; border: 1px solid #ced4da; font-weight: 700; font-size: 0.9rem; color: #1a1a1a; outline: none;">
                                    @foreach ($variations as $v)
                                        <option value="{{ $v['id'] }}" data-price="{{ $v['price'] }}">
                                            {{ $v['name'] }} — {{ $sym . ' ' . number_format($v['price'], $prec) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        {{-- Quantity Selector --}}
                        <div class="pdp-quantity" style="display: flex; align-items: center; gap: 14px; margin-bottom: 22px;">
                            <span style="font-size: 0.78rem; font-weight: 800; text-transform: uppercase; color: #495057;">Cantidad:</span>
                            <div style="display: inline-flex; align-items: center; border: 1px solid #ced4da; border-radius: 99px; background: #ffffff; overflow: hidden;">
                                <button type="button" onclick="changeQty(-1)" style="border: none; background: #f8f9fa; padding: 8px 16px; font-weight: 900; font-size: 1rem; cursor: pointer; color: #1a1a1a;">−</button>
                                <input type="number" id="product-qty" value="1" min="1" max="99" style="width: 50px; text-align: center; border: none; font-weight: 800; font-size: 0.95rem; color: #1a1a1a; outline: none;" />
                                <button type="button" onclick="changeQty(1)" style="border: none; background: #f8f9fa; padding: 8px 16px; font-weight: 900; font-size: 1rem; cursor: pointer; color: #1a1a1a;">+</button>
                            </div>
                        </div>
                    </div>

                    {{-- Actions (Add to Cart & WhatsApp) --}}
                    <div class="pdp-actions" style="display: flex; flex-direction: column; gap: 10px;">
                        @if (!empty($product['addToCartAction']) && $product['inStock'])
                            <button type="button" id="add-to-cart-btn" onclick="addProductToCart()"
                                    style="width: 100%; padding: 16px 24px; border-radius: 99px; border: none; font-size: 0.9rem; font-weight: 900; text-transform: uppercase; letter-spacing: 0.05em; cursor: pointer;
                                           background: #0284c7; color: #ffffff; display: flex; align-items: center; justify-content: center; gap: 10px; box-shadow: 0 4px 14px rgba(2,132,199,0.28); transition: all 0.2s;"
                                    onmouseover="this.style.background='#0369a1'; this.style.transform='translateY(-1px)';" onmouseout="this.style.background='#0284c7'; this.style.transform='none';">
                                <i data-lucide="shopping-cart" style="width: 20px; height: 20px;"></i>
                                Agregar al Carrito
                            </button>
                        @endif

                        @if($enableWhatsappBuyButton)
                            @php
                                $quoteMessage = urlencode('Hola, estoy interesado en el producto: ' . ($product['name'] ?? '') . '. ¿Podrían darme más información?');
                                $quoteUrl = !empty($whatsAppUrl)
                                    ? ($whatsAppUrl . (str_contains($whatsAppUrl, '?') ? '&' : '?') . 'text=' . $quoteMessage)
                                    : (!empty($contactPhoneUrl) ? $contactPhoneUrl : ($homeUrl . '#contacto'));
                            @endphp

                            <a href="{{ $quoteUrl }}" target="_blank" rel="noopener noreferrer"
                               style="width: 100%; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center; gap: 10px; padding: 13px 20px; border-radius: 99px; font-size: 0.85rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; text-decoration: none;
                                      background: #ffffff; border: 2px solid #dee2e6; color: #212529; transition: all 0.2s;"
                               onmouseover="this.style.background='#f8f9fa'; this.style.borderColor='#0284c7'; this.style.color='#0284c7';"
                               onmouseout="this.style.background='#ffffff'; this.style.borderColor='#dee2e6'; this.style.color='#212529';">
                                <i data-lucide="message-circle" style="width: 18px; height: 18px; color: #198754;"></i>
                                Consultar o Cotizar por WhatsApp
                            </a>
                        @endif

                        <div style="font-size: 0.72rem; color: #6c757d; text-align: center; margin-top: 4px;">
                            Vendido y despachado por <strong>{{ $biz['name'] ?? 'Tienda Oficial' }}</strong>@if (!empty($product['warranty'])) · Garantía: {{ $product['warranty'] }}@endif
                        </div>
                    </div>
                </div>

            </div>
        </div>

        {{-- Acordeones inspirados en la referencia: compra protegida e información real --}}
        <div class="pdp-accordions">
            <details class="pdp-accordion">
                <summary>
                    <span>Satisfacción garantizada</span>
                    <i data-lucide="chevron-down"></i>
                </summary>
                <div class="pdp-accordion-body">
                    Tu compra es atendida directamente por <strong>{{ $biz['name'] ?? 'la tienda' }}</strong>.
                    Puedes solicitar orientación antes de comprar y coordinar cualquier consulta posterior por nuestros canales de atención.
                </div>
            </details>

            @if (!empty($product['description']) || count($specs) > 0)
                <details class="pdp-accordion pd-details">
                    <summary>
                        <span>Información adicional</span>
                        <i data-lucide="chevron-down"></i>
                    </summary>
                    <div class="pdp-accordion-body">
                        @if (!empty($product['description']))
                            <div class="pd-description">
                                {!! $product['description'] !!}
                            </div>
                        @endif

                        @if (count($specs) > 0)
                            <h4 class="pdp-specs-title">Especificaciones</h4>
                            <dl class="pdp-specs">
                                @foreach ($specs as $label => $value)
                                    <div>
                                        <dt>{{ $label }}</dt>
                                        <dd>{{ $value }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                    </div>
                </details>
            @endif
        </div>

        {{-- Related Products Grid --}}
        @if (count($related) > 0)
            <div>
                <div style="margin-bottom: 20px;">
                    <span style="font-size: 0.75rem; font-weight: 800; color: #f97316; text-transform: uppercase; letter-spacing: 0.05em;">Sugerencias para ti</span>
                    <h3 style="font-size: 1.5rem; font-weight: 900; color: #1a1a1a; margin-top: 4px;">Productos Relacionados</h3>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 16px;">
                    @foreach ($related as $rp)
                        <a href="{{ $rp['url'] }}" style="text-decoration: none; display: flex; flex-direction: column; justify-content: space-between; border-radius: 14px; overflow: hidden; background: #ffffff; border: 1px solid #e9ecef; transition: all 0.2s ease; box-shadow: 0 2px 6px rgba(0,0,0,0.02);"
                           onmouseover="this.style.borderColor='#0284c7'; this.style.transform='translateY(-3px)'; this.style.boxShadow='0 10px 25px rgba(0,0,0,0.08)';"
                           onmouseout="this.style.borderColor='#e9ecef'; this.style.transform='none'; this.style.boxShadow='0 2px 6px rgba(0,0,0,0.02)';">
                            <div style="aspect-ratio: 1/1; overflow: hidden; position: relative; background: #ffffff; padding: 16px; display: flex; align-items: center; justify-content: center; border-bottom: 1px solid #f8f9fa;">
                                <img src="{{ $rp['imageUrl'] }}" alt="{{ $rp['name'] }}" style="max-height: 160px; width: 100%; object-fit: contain;" loading="lazy">
                                <div style="position: absolute; top: 8px; left: 8px; background: #f97316; color: #ffffff; font-size: 0.65rem; font-weight: 900; padding: 2px 6px; border-radius: 4px;">
                                    OFERTA
                                </div>
                            </div>
                            <div style="padding: 14px 16px;">
                                <div style="font-size: 0.7rem; font-weight: 700; color: #6c757d; text-transform: uppercase; margin-bottom: 3px;">{{ $rp['category'] }}</div>
                                <h4 style="font-size: 0.92rem; font-weight: 800; color: #1a1a1a; margin-bottom: 8px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; min-height: 2.5em;">{{ $rp['name'] }}</h4>
                                <div style="display: flex; align-items: baseline; justify-content: space-between;">
                                    <span style="font-size: 1.25rem; font-weight: 900; color: #0284c7;">{{ $sym . ' ' . number_format($rp['priceMin'] ?? 0, $prec) }}</span>
                                    <span style="font-size: 0.75rem; font-weight: 800; color: #0284c7;">Ver detalle →</span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

    </div>
</div>

{{-- STICKY MOBILE CTA (PowerTech Style Bottom Bar) --}}
<div id="pdp-sticky-cta" class="md:hidden" aria-hidden="true">
    <div style="display: flex; flex-direction: column;">
        <span style="font-size: 0.65rem; color: #6c757d; text-transform: uppercase; font-weight: 800;">Precio online</span>
        <span id="sticky-price" style="font-size: 1.2rem; font-weight: 900; color: #0284c7;">{{ $sym . ' ' . number_format($product['priceMin'] ?? 0, $prec) }}</span>
    </div>
    <button type="button" id="sticky-add-btn"
            onclick="addProductToCart()"
            style="flex: 1; min-height: 44px; border-radius: 99px; font-weight: 900; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; border: none; cursor: pointer;
                   background: #0284c7; color: #ffffff; display: flex; align-items: center; justify-content: center; gap: 8px; {{ !$product['inStock'] ? 'opacity: 0.5; cursor: not-allowed;' : '' }}"
            {{ !$product['inStock'] ? 'disabled' : '' }}>
        <i data-lucide="shopping-cart" style="width: 16px; height: 16px;"></i>
        {{ $product['inStock'] ? 'Agregar al Carrito' : 'Consultar Stock' }}
    </button>
</div>

<style>
.pdp-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.35fr) minmax(360px, .8fr);
    gap: 36px;
    align-items: start;
}
.pdp-code {
    margin-top: 12px;
    padding-top: 10px;
    border-top: 1px solid #dee2e6;
    color: #6b7280;
    font-size: .72rem;
    font-weight: 600;
}
.pdp-warranty {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-bottom: 16px;
    padding: 12px 0;
    border-bottom: 1px solid #e5e7eb;
}
.pdp-warranty > svg { width: 20px; height: 20px; flex: 0 0 auto; color: #374151; }
.pdp-warranty strong, .pdp-warranty span { display: block; }
.pdp-warranty strong { color: #262626; font-size: .84rem; }
.pdp-warranty span { margin-top: 2px; color: #6b7280; font-size: .75rem; }
.pdp-delivery { margin-bottom: 18px; border-top: 1px solid #e5e7eb; }
.pdp-delivery-heading { padding: 15px 0 10px; color: #303030; font-size: .84rem; font-weight: 800; }
.pdp-delivery-options { border-bottom: 1px solid #e5e7eb; }
.pdp-delivery-row {
    display: grid;
    grid-template-columns: 24px minmax(0, 1fr) 18px;
    align-items: center;
    gap: 10px;
    min-height: 62px;
    padding: 10px 2px;
    border-top: 1px solid #f0f0f0;
}
.pdp-delivery-row > svg { width: 22px; height: 22px; color: #3f3f46; }
.pdp-delivery-row .pdp-chevron { width: 17px; height: 17px; }
.pdp-delivery-row strong, .pdp-delivery-row span { display: block; }
.pdp-delivery-row strong { color: #3f3f46; font-size: .82rem; }
.pdp-delivery-row span { margin-top: 2px; color: #737373; font-size: .72rem; line-height: 1.3; }
.pdp-help {
    display: grid;
    grid-template-columns: 30px minmax(0, 1fr) 18px;
    align-items: center;
    gap: 12px;
    min-height: 66px;
    margin-bottom: 18px;
    padding: 10px 12px;
    color: #303030;
    text-decoration: none;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
}
.pdp-help > svg { width: 26px; height: 26px; }
.pdp-help .pdp-chevron { width: 17px; height: 17px; }
.pdp-help strong, .pdp-help small { display: block; }
.pdp-help strong { font-size: .9rem; }
.pdp-help small { margin-top: 1px; color: #666; font-size: .76rem; }
.pdp-accordions { width: calc(65% - 18px); margin: 0 0 2.5rem; }
.pdp-accordion {
    overflow: hidden;
    margin-bottom: 10px;
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
}
.pdp-accordion summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    min-height: 52px;
    padding: 13px 16px;
    color: #3f3f46;
    font-size: .84rem;
    font-weight: 800;
    cursor: pointer;
    list-style: none;
}
.pdp-accordion summary::-webkit-details-marker { display: none; }
.pdp-accordion summary svg { width: 16px; height: 16px; transition: transform .2s ease; }
.pdp-accordion[open] summary svg { transform: rotate(180deg); }
.pdp-accordion[open] summary { border-bottom: 1px solid #e5e7eb; }
.pdp-accordion-body { padding: 18px 20px; color: #52525b; font-size: .86rem; line-height: 1.65; }
.pd-description ul, .pd-description ol { padding-left: 1.25rem; margin: .5rem 0; }
.pd-description ul { list-style: disc; }
.pd-description ol { list-style: decimal; }
.pd-description p { margin: 0 0 .7rem; }
.pd-description table { width: 100%; border-collapse: collapse; margin: .75rem 0; }
.pd-description th, .pd-description td { border: 1px solid #e5e7eb; padding: 7px 9px; text-align: left; }
.pdp-specs-title { margin: 18px 0 8px; color: #27272a; font-size: .75rem; font-weight: 900; text-transform: uppercase; letter-spacing: .05em; }
.pdp-specs { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin: 0; }
.pdp-specs > div { padding: 10px 12px; background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 8px; }
.pdp-specs dt { color: #71717a; font-size: .66rem; font-weight: 800; text-transform: uppercase; }
.pdp-specs dd { margin: 2px 0 0; color: #27272a; font-size: .82rem; font-weight: 650; }
#pdp-sticky-cta {
    position: fixed;
    left: 0; right: 0; bottom: 0;
    z-index: 9980;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 16px calc(10px + env(safe-area-inset-bottom, 0px));
    background: #ffffff;
    border-top: 1px solid #e5e7eb;
    box-shadow: 0 -4px 15px rgba(0,0,0,0.06);
    transform: translateY(110%);
    transition: transform 0.28s ease;
}
#pdp-sticky-cta.visible { transform: translateY(0); }

@media (max-width: 767px) {
    .pdp-back { display: none!important; }
    .pdp-card { margin: 0 -16px 10px!important; padding: 0 16px 8px!important; border: 0!important; border-radius: 0!important; box-shadow: none!important; }
    .pdp-grid { grid-template-columns: 1fr; gap: 16px; }
    .pdp-image { min-height: 265px!important; padding: 12px!important; border: 0!important; border-radius: 0!important; }
    .pdp-image img { max-height: 245px!important; }
    .pdp-trust-badges { display: none!important; }
    .pdp-buy-panel { padding: 0 10px; }
    .pdp-details-stack { display: contents; }
    .pdp-title { font-size: 1.08rem!important; line-height: 1.3!important; margin-bottom: 6px!important; }
    .pdp-pricing { margin-bottom: 4px!important; padding: 10px 0!important; background: transparent!important; border: 0!important; border-radius: 0!important; }
    .pdp-pricing { order: 3; }
    .pdp-variations { order: 4; }
    #product-price { font-size: 1.75rem!important; }
    .pdp-code { margin-top: 10px; color: #737373; font-size: .66rem; }
    .pdp-quantity { order: 5; }
    .pdp-actions { order: 6; }
    .pdp-warranty { order: 7; margin-bottom: 2px; padding: 14px 2px; }
    .pdp-delivery { order: 8; margin-bottom: 0; }
    .pdp-delivery-heading { padding: 14px 2px 9px; }
    .pdp-delivery-row { min-height: 58px; padding: 9px 2px; }
    .pdp-help { order: 9; margin: 14px -10px 4px; padding: 10px 14px; border-width: 1px 0; border-radius: 0; }
    .pdp-quantity { margin: 14px 0!important; }
    .pdp-actions { margin-bottom: 6px; }
    .pdp-actions > a { display: none!important; }
    .pdp-actions > div { font-size: .65rem!important; }
    .pdp-accordions { width: auto; margin: 0 -16px 1.75rem; }
    .pdp-accordion { margin: 0; border-width: 1px 0 0; border-radius: 0; }
    .pdp-accordion:last-child { border-bottom-width: 1px; }
    .pdp-accordion summary { min-height: 56px; padding: 14px 16px; font-size: .8rem; }
    .pdp-accordion-body { padding: 16px; font-size: .8rem; }
    .pdp-specs { grid-template-columns: 1fr; }
}
</style>
@endsection

@section('store-scripts')
<script>
var productAddUrl = @json($product['addToCartAction'] ?? '');
var productVariations = @json($variations);

function onVariationChange() {
    var sel = document.getElementById('variation-select');
    if(!sel) return;
    var opt = sel.options[sel.selectedIndex];
    var price = parseFloat(opt.dataset.price || 0);
    document.getElementById('product-price').textContent = formatMoney(price);
    var sticky = document.getElementById('sticky-price');
    if (sticky) sticky.textContent = formatMoney(price);
}

(function () {
    var bar = document.getElementById('pdp-sticky-cta');
    var mainBtn = document.getElementById('add-to-cart-btn');
    if (!bar || !mainBtn || !('IntersectionObserver' in window)) return;
    new IntersectionObserver(function (entries) {
        var e = entries[0];
        var passed = !e.isIntersecting && e.boundingClientRect.top < 0;
        bar.classList.toggle('visible', passed);
        bar.setAttribute('aria-hidden', passed ? 'false' : 'true');
    }, { threshold: 0 }).observe(mainBtn);
})();

function changeQty(delta) {
    var input = document.getElementById('product-qty');
    var val = Math.max(1, parseInt(input.value || 1) + delta);
    input.value = val;
}

function addProductToCart() {
    var sel = document.getElementById('variation-select');
    var variationId = sel ? parseInt(sel.value) : (productVariations.length > 0 ? productVariations[0].id : 0);
    var qty = parseInt(document.getElementById('product-qty').value || 1);
    if (!productAddUrl || !variationId) return;

    var btn = document.getElementById('add-to-cart-btn');
    var stickyBtn = document.getElementById('sticky-add-btn');
    if (btn) btn.disabled = true;
    if (stickyBtn) stickyBtn.disabled = true;
    var originalHtml = btn ? btn.innerHTML : '';
    if (btn) btn.innerHTML = '<i data-lucide="loader" style="width: 18px; height: 18px;"></i> Agregando...';

    storeRequest(productAddUrl, {
        method: 'POST',
        payload: { variation_id: variationId, quantity: qty }
    }).then(function(data) {
        var count = (data.summary && data.summary.cartCount) || (data.navigation && data.navigation.cartCount) || 0;
        updateCartBadge(count);
        showToast('Producto agregado al carrito');
        if (btn) btn.innerHTML = '<i data-lucide="check" style="width: 18px; height: 18px;"></i> ¡Agregado!';
        setTimeout(function() {
            if (btn) {
                btn.innerHTML = originalHtml;
                btn.disabled = false;
            }
            if (stickyBtn) stickyBtn.disabled = false;
            lucide.createIcons();
        }, 2000);
    }).catch(function(err) {
        showToast(err.message || 'Error al agregar', true);
        if (btn) {
            btn.innerHTML = originalHtml;
            btn.disabled = false;
        }
        if (stickyBtn) stickyBtn.disabled = false;
        lucide.createIcons();
    });
}
</script>
@endsection
