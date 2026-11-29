@php
    $ptNavigation = $frontendData['navigation'] ?? [];
    $ptBusiness = $frontendData['business'] ?? [];
    $ptHero = $frontendData['hero'] ?? [];
    $ptCatalog = $ptNavigation['catalogUrl'] ?? '#';
    $ptBanners = $frontendData['heroBanners'] ?? [];
@endphp

@if (count($ptBanners) > 0)
    {{-- Carrusel de banners a todo el ancho (se configura en Ecommerce → Configuración) --}}
    <style>
        .hb-carousel { position: relative; width: 100%; overflow: hidden; background: #0b1329; }
        .hb-track { display: flex; transition: transform .6s ease; will-change: transform; }
        .hb-slide { flex: 0 0 100%; position: relative; }
        .hb-slide a, .hb-slide > span { display: block; }
        .hb-slide img { display: block; width: 100%; aspect-ratio: 4 / 1; max-height: 420px; min-height: 130px; object-fit: cover; }
        .hb-arrow { position: absolute; top: 50%; transform: translateY(-50%); width: 44px; height: 44px; border-radius: 9999px; border: 0;
            background: rgba(255,255,255,.88); color: #0f172a; display: flex; align-items: center; justify-content: center; cursor: pointer;
            box-shadow: 0 2px 10px rgba(0,0,0,.18); z-index: 2; transition: background .15s; }
        .hb-arrow:hover { background: #ffffff; }
        .hb-prev { left: 16px; } .hb-next { right: 16px; }
        .hb-dots { position: absolute; left: 50%; bottom: 12px; transform: translateX(-50%); display: flex; gap: 6px; padding: 5px 8px;
            border-radius: 9999px; background: rgba(15,23,42,.35); z-index: 2; }
        .hb-dot { width: 8px; height: 8px; border-radius: 9999px; border: 0; padding: 0; background: rgba(255,255,255,.6); cursor: pointer; transition: width .25s, background .25s; }
        .hb-dot.is-active { width: 22px; background: #ffffff; }
        @media (max-width: 767px) { .hb-arrow { display: none; } .hb-dots { bottom: 8px; } }
        @media (prefers-reduced-motion: reduce) { .hb-track { transition: none; } }
    </style>
    <section class="hb-carousel" aria-roledescription="carrusel" aria-label="Promociones de {{ $ptBusiness['name'] ?? 'la tienda' }}" data-hb-carousel>
        <div class="hb-track">
            @foreach ($ptBanners as $index => $banner)
                <div class="hb-slide" role="group" aria-roledescription="diapositiva" aria-label="{{ $index + 1 }} de {{ count($ptBanners) }}">
                    @if (!empty($banner['link']))
                        <a href="{{ $banner['link'] }}" @if (\Illuminate\Support\Str::startsWith($banner['link'], ['http://', 'https://'])) target="_blank" rel="noopener noreferrer" @endif>
                            <img src="{{ $banner['url'] }}" alt="{{ $banner['alt'] }}" @if ($index > 0) loading="lazy" @else fetchpriority="high" @endif>
                        </a>
                    @else
                        <span><img src="{{ $banner['url'] }}" alt="{{ $banner['alt'] }}" @if ($index > 0) loading="lazy" @else fetchpriority="high" @endif></span>
                    @endif
                </div>
            @endforeach
        </div>

        @if (count($ptBanners) > 1)
            <button type="button" class="hb-arrow hb-prev" aria-label="Anterior" data-hb-prev>
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            </button>
            <button type="button" class="hb-arrow hb-next" aria-label="Siguiente" data-hb-next>
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
            </button>
            <div class="hb-dots">
                @foreach ($ptBanners as $index => $banner)
                    <button type="button" class="hb-dot {{ $index === 0 ? 'is-active' : '' }}" aria-label="Ir al banner {{ $index + 1 }}" data-hb-dot="{{ $index }}"></button>
                @endforeach
            </div>
        @endif
    </section>

    @if (count($ptBanners) > 1)
        <script>
            (function () {
                var root = document.querySelector('[data-hb-carousel]');
                if (!root) return;
                var track = root.querySelector('.hb-track');
                var dots = root.querySelectorAll('[data-hb-dot]');
                var total = dots.length, current = 0, timer = null, startX = null;
                var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                function go(index) {
                    current = (index + total) % total;
                    track.style.transform = 'translateX(-' + (current * 100) + '%)';
                    dots.forEach(function (dot, i) { dot.classList.toggle('is-active', i === current); });
                }
                function play() { if (!reduceMotion) { stop(); timer = setInterval(function () { go(current + 1); }, 5000); } }
                function stop() { if (timer) { clearInterval(timer); timer = null; } }

                root.querySelector('[data-hb-prev]').addEventListener('click', function () { go(current - 1); play(); });
                root.querySelector('[data-hb-next]').addEventListener('click', function () { go(current + 1); play(); });
                dots.forEach(function (dot) { dot.addEventListener('click', function () { go(parseInt(dot.dataset.hbDot, 10)); play(); }); });
                root.addEventListener('mouseenter', stop);
                root.addEventListener('mouseleave', play);
                root.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; stop(); }, { passive: true });
                root.addEventListener('touchend', function (e) {
                    if (startX === null) return;
                    var dx = e.changedTouches[0].clientX - startX;
                    if (Math.abs(dx) > 40) { go(current + (dx < 0 ? 1 : -1)); }
                    startX = null; play();
                });
                document.addEventListener('visibilitychange', function () { document.hidden ? stop() : play(); });
                play();
            })();
        </script>
    @endif
@else
<section class="pt-wrap" aria-label="Presentación de la tienda">
    <div class="pt-hero-grid">
        <div class="pt-banner">
            <span class="pt-eyebrow">{{ $ptBusiness['name'] ?? 'Tienda online' }} · Tienda oficial</span>
            <h1>{{ $ptHero['title'] ?? 'Todo lo que necesitas, en un solo lugar.' }}</h1>
            <p>{{ $ptHero['subtitle'] ?? 'Explora nuestro catálogo y encuentra productos para tus proyectos.' }}</p>
            <a class="pt-cta" href="{{ $ptCatalog }}">Explorar productos <span aria-hidden="true">→</span></a>
        </div>
        <div class="pt-promos">
            <a class="pt-promo" href="{{ $ptCatalog }}"><span>Explora nuestra tienda</span><h3>Catálogo de productos</h3><small>Encuentra lo que necesitas →</small></a>
            <a class="pt-promo" href="{{ $ptBusiness['whatsAppUrl'] ?? ($ptNavigation['contactUrl'] ?? '#contacto') }}"><span>Atención personalizada</span><h3>Asesoría para tu compra</h3><small>Consulta con nuestro equipo →</small></a>
            <a class="pt-promo" href="{{ $ptNavigation['accountUrl'] ?? '#' }}"><span>Todo en un lugar</span><h3>Mi cuenta y pedidos</h3><small>Consulta tus compras →</small></a>
        </div>
    </div>
</section>
@endif
