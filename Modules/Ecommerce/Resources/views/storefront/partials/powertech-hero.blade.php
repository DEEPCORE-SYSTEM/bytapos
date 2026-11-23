@php
    $ptNavigation = $frontendData['navigation'] ?? [];
    $ptBusiness = $frontendData['business'] ?? [];
    $ptHero = $frontendData['hero'] ?? [];
    $ptCatalog = $ptNavigation['catalogUrl'] ?? '#';
@endphp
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
