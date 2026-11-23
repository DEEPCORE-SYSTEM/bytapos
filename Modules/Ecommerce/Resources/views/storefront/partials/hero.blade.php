@php
    $hero       = $frontendData['hero'] ?? [];
    $stats      = $frontendData['stats'] ?? [];
    $biz        = $frontendData['business'] ?? [];
    $heroProducts = $frontendData['heroProducts'] ?? [];
    $featuredProducts = $frontendData['featuredProducts'] ?? [];
    $catalogUrl = $frontendData['navigation']['catalogUrl'] ?? '#';
    $currency   = $frontendData['currency'] ?? ['symbol' => '$', 'precision' => 2];
    $symbol     = $currency['symbol'] ?? '$';
    $precision  = $currency['precision'] ?? 2;
    $whatsAppUrl = $biz['whatsAppUrl'] ?? null;

    $heroTitle  = trim((string) ($hero['title'] ?? ($biz['name'] ?? 'Tu Tienda Online')));
    $sampleProduct = $heroProducts[0] ?? ($featuredProducts[0] ?? null);
    $storeSettings = $frontendData['storeSettings'] ?? [];
    $enableHeroSlider = !empty($storeSettings['enableHeroSlider']);
@endphp

{{-- ═════════════════════════════════════════════════════════════════
     HERO BANNER — PowerTech Commercial Retail Standard
══════════════════════════════════════════════════════════════════ --}}
<section style="background: linear-gradient(135deg, #f4f6f8 0%, #ffffff 50%, #e0f2fe 100%); border-bottom: 1px solid #e5e7eb; padding: 40px 0 44px; position: relative;">
    <div style="max-width: 1320px; margin: 0 auto; padding: 0 16px;">
        <div class="grid gap-8 lg:grid-cols-12 lg:items-center">

            {{-- Left Column: PowerTech Commercial Headline & CTAs --}}
            <div class="space-y-5 lg:col-span-7">
                
                @if($enableHeroSlider)
                    {{-- PowerTech Promo Eyebrow (Orange / Green Badge) --}}
                    <div style="display: inline-flex; align-items: center; gap: 8px; background: #fff3e0; color: #e65100; padding: 6px 16px; border-radius: 99px; font-size: 0.78rem; font-weight: 900; text-transform: uppercase; letter-spacing: 0.05em; border: 1px solid #ffe0b2;">
                        <i data-lucide="flame" style="width: 16px; height: 16px; color: #f97316;"></i>
                        <span>OFERTAS DE TEMPORADA · HASTA 40% OFF</span>
                    </div>
                @endif

                {{-- Hero Heading (PowerTech Retail Typography) --}}
                <h1 style="font-size: clamp(2.2rem, 5vw, 3.4rem); line-height: 1.12; font-weight: 900; color: #1a1a1a; letter-spacing: -0.03em;">
                    {{ $heroTitle }}
                    <span style="display: block; color: #0284c7; margin-top: 4px;">
                        Los Mejores Precios Online
                    </span>
                </h1>

                {{-- Subtitle --}}
                <p style="color: #495057; font-size: 1.05rem; line-height: 1.6; max-width: 580px; font-weight: 500;">
                    {{ $hero['subtitle'] ?? 'Compra fácil con stock en tiempo real, despacho a todo el país, retiro en tienda gratis y garantía oficial.' }}
                </p>

                {{-- Action Buttons (PowerTech Green & Outlined style) --}}
                <div style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center; padding-top: 4px;">
                    <a href="{{ $catalogUrl }}" style="background: #0284c7; color: #ffffff; font-weight: 900; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.05em; padding: 14px 28px; border-radius: 99px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 14px rgba(2,132,199,0.28); transition: all 0.2s;" onmouseover="this.style.background='#0369a1'; this.style.transform='translateY(-1px)';" onmouseout="this.style.background='#0284c7'; this.style.transform='none';">
                        <i data-lucide="shopping-bag" style="width: 18px; height: 18px;"></i>
                        <span>Comprar Ahora</span>
                    </a>
                    @if(!empty($whatsAppUrl))
                        <a href="{{ $whatsAppUrl }}" target="_blank" rel="noopener noreferrer" style="background: #ffffff; border: 2px solid #dee2e6; color: #212529; font-weight: 800; font-size: 0.9rem; padding: 13px 24px; border-radius: 99px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.04); transition: all 0.2s;" onmouseover="this.style.background='#f8f9fa'; this.style.borderColor='#0284c7'; this.style.color='#0284c7';" onmouseout="this.style.background='#ffffff'; this.style.borderColor='#dee2e6'; this.style.color='#212529';">
                            <i data-lucide="message-circle" style="width: 18px; height: 18px; color: #198754;"></i>
                            <span>Atención WhatsApp</span>
                        </a>
                    @endif
                </div>

                {{-- PowerTech Retail Trust Badges --}}
                <div style="display: flex; flex-wrap: wrap; gap: 20px; padding-top: 16px; border-top: 1px solid #e9ecef; font-size: 0.82rem; font-weight: 700; color: #495057;">
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <i data-lucide="truck" style="width: 16px; height: 16px; color: #0284c7;"></i>
                        <span>Despacho a domicilio</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <i data-lucide="store" style="width: 16px; height: 16px; color: #0284c7;"></i>
                        <span>Retiro en tienda GRATIS</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <i data-lucide="shield-check" style="width: 16px; height: 16px; color: #0284c7;"></i>
                        <span>Garantía oficial</span>
                    </div>
                </div>

            </div>

            {{-- Right Column: PowerTech Spotlight Product Card --}}
            <div class="lg:col-span-5">
                <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 18px; padding: 22px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.07); position: relative;">
                    
                    {{-- Top Badges: PowerTech Discount & Stock --}}
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                        <span style="background: #f97316; color: #ffffff; font-weight: 900; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; padding: 4px 10px; border-radius: 6px;">
                            OFERTA EXCLUSIVA
                        </span>
                        <span style="background: #e0f2fe; color: #0369a1; font-weight: 800; font-size: 0.72rem; padding: 4px 10px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px;">
                            <span style="width: 6px; height: 6px; border-radius: 50%; background: #0284c7;"></span>
                            Llega Hoy
                        </span>
                    </div>

                    @if (!empty($sampleProduct))
                        {{-- Image Container --}}
                        <a href="{{ $sampleProduct['url'] ?? $catalogUrl }}" style="text-decoration: none; display: block;">
                            <div style="background: #f8f9fa; border-radius: 12px; padding: 18px; text-align: center; margin-bottom: 14px; display: flex; align-items: center; justify-content: center; min-height: 220px; overflow: hidden;">
                                @if (!empty($sampleProduct['imageUrl']))
                                    <img src="{{ $sampleProduct['imageUrl'] }}" alt="{{ $sampleProduct['name'] }}" style="max-height: 200px; width: 100%; object-fit: contain; margin: 0 auto; transition: transform 0.3s ease;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='none'" />
                                @else
                                    <div style="color: #adb5bd; display: flex; flex-direction: column; align-items: center;">
                                        <i data-lucide="package" style="width: 64px; height: 64px;"></i>
                                    </div>
                                @endif
                            </div>
                        </a>

                        <div>
                            @if(!empty($sampleProduct['brand']))
                                <span style="font-size: 0.72rem; font-weight: 800; color: #6c757d; text-transform: uppercase; letter-spacing: 0.06em; display: block; margin-bottom: 3px;">
                                    {{ $sampleProduct['brand'] }}
                                </span>
                            @elseif(!empty($sampleProduct['category']))
                                <span style="font-size: 0.72rem; font-weight: 800; color: #6c757d; text-transform: uppercase; letter-spacing: 0.06em; display: block; margin-bottom: 3px;">
                                    {{ $sampleProduct['category'] }}
                                </span>
                            @endif

                            <a href="{{ $sampleProduct['url'] ?? $catalogUrl }}" style="text-decoration: none;">
                                <h3 style="font-size: 1.15rem; font-weight: 800; color: #1a1a1a; line-height: 1.3; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                    {{ $sampleProduct['name'] }}
                                </h3>
                            </a>

                            {{-- Rating --}}
                            <div style="color: #f59e0b; font-size: 0.78rem; display: flex; align-items: center; gap: 4px; margin-top: 6px; font-weight: 700;">
                                ★ ★ ★ ★ ★ <span style="color: #6c757d; font-size: 0.72rem; font-weight: 600;">(4.9 · 150+ pedidos)</span>
                            </div>

                            {{-- PowerTech 3-Tier Price Display --}}
                            @php
                                $price = (float) ($sampleProduct['priceMin'] ?? 0);
                                $refPrice = $price > 0 ? $price * 1.25 : 0;
                            @endphp
                            <div style="margin-top: 12px; padding: 10px 14px; background: #f8f9fa; border-radius: 10px; border: 1px solid #e9ecef;">
                                <div style="display: flex; align-items: baseline; gap: 10px;">
                                    <span style="font-size: 1.65rem; font-weight: 900; color: #0284c7; letter-spacing: -0.02em;">
                                        {{ $symbol . number_format($price, $precision) }}
                                    </span>
                                    @if($refPrice > $price)
                                        <span style="font-size: 0.88rem; color: #868e96; text-decoration: line-through; font-weight: 600;">
                                            {{ $symbol . number_format($refPrice, $precision) }}
                                        </span>
                                        <span style="background: #ffebee; color: #c62828; font-size: 0.7rem; font-weight: 900; padding: 2px 6px; border-radius: 4px;">
                                            -20%
                                        </span>
                                    @endif
                                </div>
                                <div style="font-size: 0.72rem; color: #495057; font-weight: 600; margin-top: 2px;">
                                    Precio exclusivo online
                                </div>
                            </div>

                            {{-- Delivery Tags --}}
                            <div style="margin-top: 10px; display: flex; flex-direction: column; gap: 3px; font-size: 0.73rem; color: #495057; font-weight: 700;">
                                <div style="display: flex; align-items: center; gap: 5px; color: #0284c7;">
                                    <i data-lucide="truck" style="width: 14px; height: 14px;"></i>
                                    <span>Envío a domicilio disponible</span>
                                </div>
                                <div style="display: flex; align-items: center; gap: 5px; color: #495057;">
                                    <i data-lucide="store" style="width: 14px; height: 14px;"></i>
                                    <span>Retiro en tienda GRATIS</span>
                                </div>
                            </div>

                            {{-- Direct Add to Cart Button --}}
                            @if (!empty($sampleProduct['addToCart']))
                                <button type="button" onclick="addToCart({{ $sampleProduct['id'] }}, {{ $sampleProduct['addToCart']['variationId'] }}, 1, '{{ $sampleProduct['addToCart']['action'] }}')"
                                        id="add-to-cart-hero"
                                        style="width: 100%; margin-top: 14px; background: #0284c7; color: #ffffff; border: none; padding: 12px 20px; border-radius: 99px; font-weight: 900; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; transition: background 0.2s;"
                                        onmouseover="this.style.background='#0369a1'" onmouseout="this.style.background='#0284c7'">
                                    <i data-lucide="shopping-cart" style="width: 16px; height: 16px;"></i>
                                    <span>Agregar al Carrito</span>
                                </button>
                            @else
                                <a href="{{ $sampleProduct['url'] ?? $catalogUrl }}" style="width: 100%; box-sizing: border-box; margin-top: 14px; background: #0284c7; color: #ffffff; text-decoration: none; padding: 12px 20px; border-radius: 99px; font-weight: 900; font-size: 0.85rem; text-align: center; display: block; text-transform: uppercase; letter-spacing: 0.05em; transition: background 0.2s;" onmouseover="this.style.background='#0369a1'" onmouseout="this.style.background='#0284c7'">
                                    Ver Detalle
                                </a>
                            @endif

                        </div>
                    @else
                        <div style="text-align: center; padding: 40px 20px;">
                            <i data-lucide="shopping-bag" style="width: 48px; height: 48px; color: #0284c7; margin: 0 auto 12px;"></i>
                            <h3 style="font-size: 1.1rem; font-weight: 800; color: #1a1a1a;">Bienvenido a la Tienda</h3>
                            <p style="color: #6c757d; font-size: 0.85rem; margin-top: 4px;">Explora nuestros productos y realiza tu compra en línea.</p>
                            <a href="{{ $catalogUrl }}" style="display: inline-block; margin-top: 16px; background: #0284c7; color: #ffffff; font-weight: 800; padding: 10px 22px; border-radius: 99px; text-decoration: none; font-size: 0.85rem;">Explorar Tienda</a>
                        </div>
                    @endif

                </div>
            </div>

        </div>
    </div>
</section>
