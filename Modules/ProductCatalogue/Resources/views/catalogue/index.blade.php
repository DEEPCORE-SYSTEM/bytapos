@extends('layouts.guest')
@section('title', $business->name . ' - ' . __('productcatalogue::lang.product_catalogue'))

@section('guest-app-css')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

<style>
    /* ==========================================================================
       SISTEMA VISUAL UNIFICADO & ARMONÍA CROMÁTICA PARA EL CLIENTE
       Inspirado en e-commerce moderno de alta gama (Clean Luxury / Mobile First)
       ========================================================================== */
    :root {
        --font-primary: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
        --font-heading: 'Outfit', -apple-system, BlinkMacSystemFont, sans-serif;

        /* Paleta Cromática Cohesiva (Modern Obsidian & Emerald E-Commerce) */
        --c-canvas: #f8fafc;        /* Fondo general suave y limpio */
        --c-surface: #ffffff;       /* Tarjetas y modales blancos puros */
        --c-surface-soft: #f8fafc;  /* Superficies secundarias */
        --c-surface-hover: #f1f5f9;
        
        --c-text-primary: #0f172a;  /* Títulos y precios en carbón profundo (Slate 900) */
        --c-text-secondary: #334155;/* Textos de cuerpo y etiquetas (Slate 700) */
        --c-text-muted: #64748b;    /* Subtítulos, SKU y metadatos (Slate 500) */
        --c-text-light: #94a3b8;    /* Placeholders e iconos tenues (Slate 400) */

        --c-border: #e2e8f0;        /* Bordes estructurales (Slate 200) */
        --c-border-subtle: #f1f5f9; /* Bordes interiores (Slate 100) */
        --c-border-focus: #2563eb;

        /* Acento Primario de Marca */
        --c-brand: #0f172a;         /* Deep Slate para acciones principales */
        --c-brand-hover: #1e293b;
        --c-brand-subtle: #eff6ff;  /* Azul suave para etiquetas interactivas */
        --c-brand-accent: #2563eb;  /* Azul para detalles y foco */

        /* Acento WhatsApp & Conversión */
        --c-wa: #10b981;            /* Esmeralda limpio y armónico */
        --c-wa-hover: #059669;
        --c-wa-bg: #ecfdf5;
        --c-wa-border: #a7f3d0;
        --c-wa-text: #065f46;

        /* Ofertas / Descuentos (Rose armonizado) */
        --c-offer: #e11d48;
        --c-offer-bg: #fff1f2;
        --c-offer-border: #fecdd3;

        /* Bordes redondeados */
        --r-xs: 6px;
        --r-sm: 10px;
        --r-md: 14px;
        --r-lg: 16px;
        --r-xl: 24px;
        --r-pill: 9999px;

        /* Sombras suaves de profundidad */
        --sh-subtle: 0 1px 3px rgba(15, 23, 42, 0.04), 0 1px 2px rgba(15, 23, 42, 0.02);
        --sh-card: 0 2px 8px -2px rgba(15, 23, 42, 0.05), 0 1px 4px -1px rgba(15, 23, 42, 0.02);
        --sh-card-hover: 0 12px 24px -4px rgba(15, 23, 42, 0.08), 0 4px 8px -2px rgba(15, 23, 42, 0.03);
        --sh-floating: 0 20px 45px -10px rgba(15, 23, 42, 0.35);
    }

    body {
        font-family: var(--font-primary);
        background-color: var(--c-canvas);
        color: var(--c-text-secondary);
        -webkit-font-smoothing: antialiased;
        margin: 0;
        padding: 0;
        overflow-x: hidden;
    }

    h1, h2, h3, h4, h5, h6 {
        font-family: var(--font-heading);
        color: var(--c-text-primary);
        letter-spacing: -0.015em;
    }

    /* ==========================================================================
       CABECERA DE LA TIENDA (Clean Storefront Header)
       ========================================================================== */
    .store-hero {
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        border-bottom: 1px solid var(--c-border);
        padding: 24px 0 22px;
        position: relative;
    }

    .store-identity {
        display: flex;
        align-items: center;
        gap: 16px;
    }
    .store-logo-box {
        width: 72px;
        height: 72px;
        border-radius: var(--r-lg);
        background: #ffffff;
        border: 1px solid var(--c-border);
        box-shadow: var(--sh-subtle);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 8px;
        flex-shrink: 0;
    }
    .store-logo-box img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }
    .store-logo-monogram {
        width: 100%;
        height: 100%;
        border-radius: 12px;
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        color: #ffffff;
        font-family: var(--font-heading);
        font-weight: 800;
        font-size: 1.35rem;
        display: flex;
        align-items: center;
        justify-content: center;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        box-shadow: inset 0 1px 2px rgba(255, 255, 255, 0.15);
    }

    .store-badge-live {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: var(--c-wa-bg);
        border: 1px solid var(--c-wa-border);
        color: var(--c-wa-text);
        font-size: 0.74rem;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: var(--r-pill);
    }
    .store-pulse-dot {
        width: 7px;
        height: 7px;
        background: var(--c-wa);
        border-radius: 50%;
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
        animation: pulseLive 2s infinite;
    }
    @keyframes pulseLive {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }

    .store-meta-tag {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.82rem;
        color: var(--c-text-secondary);
        background: #ffffff;
        border: 1px solid var(--c-border);
        padding: 4px 12px;
        border-radius: var(--r-pill);
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .store-meta-tag:hover {
        color: var(--c-text-primary);
        background: var(--c-surface-hover);
        border-color: #cbd5e1;
    }
    .store-meta-tag.tag-whatsapp {
        background: var(--c-wa-bg);
        border-color: var(--c-wa-border);
        color: var(--c-wa-text);
        font-weight: 600;
    }
    .store-meta-tag.tag-whatsapp:hover {
        background: #d1fae5;
    }

    /* Buscador Integrado en la Cabecera */
    .store-search-bar {
        background: #ffffff;
        border: 1.5px solid var(--c-border);
        border-radius: var(--r-pill);
        padding: 7px 12px 7px 18px;
        display: flex;
        align-items: center;
        gap: 10px;
        transition: all 0.2s ease;
        box-shadow: var(--sh-subtle);
    }
    .store-search-bar:focus-within {
        border-color: var(--c-brand-accent);
        box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12);
    }
    .store-search-input {
        border: none;
        outline: none;
        background: transparent;
        font-family: var(--font-primary);
        font-size: 0.94rem;
        color: var(--c-text-primary);
        width: 100%;
        box-shadow: none !important;
    }
    .store-search-input::placeholder {
        color: var(--c-text-light);
    }

    /* ==========================================================================
       BARRA DE CATEGORÍAS ADHERENTE (Sticky Glassmorphic Nav)
       ========================================================================== */
    .catalog-nav-sticky {
        position: sticky;
        top: 0;
        z-index: 1020;
        background: rgba(255, 255, 255, 0.94);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border-bottom: 1px solid var(--c-border);
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    }
    .nav-chips-container {
        display: flex;
        align-items: center;
        gap: 8px;
        overflow-x: auto;
        padding: 10px 0;
        scrollbar-width: none;
    }
    .nav-chips-container::-webkit-scrollbar {
        display: none;
    }
    .nav-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 16px;
        border-radius: var(--r-pill);
        font-family: var(--font-heading);
        font-size: 0.88rem;
        font-weight: 600;
        color: var(--c-text-secondary);
        background: #ffffff;
        border: 1px solid var(--c-border);
        text-decoration: none;
        white-space: nowrap;
        flex-shrink: 0;
        transition: all 0.15s ease;
        cursor: pointer;
    }
    .nav-chip:hover {
        color: var(--c-text-primary);
        background: var(--c-surface-hover);
        border-color: #cbd5e1;
    }
    .nav-chip.active {
        color: #ffffff;
        background: var(--c-text-primary);
        border-color: var(--c-text-primary);
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.18);
    }
    .nav-chip .chip-badge {
        font-size: 0.72rem;
        padding: 2px 7px;
        border-radius: var(--r-pill);
        background: var(--c-surface-hover);
        color: var(--c-text-muted);
    }
    .nav-chip.active .chip-badge {
        background: rgba(255, 255, 255, 0.22);
        color: #ffffff;
    }

    /* Chip de Ofertas */
    .nav-chip[data-target="offers"] {
        color: var(--c-offer);
        border-color: var(--c-offer-border);
        background: var(--c-offer-bg);
    }
    .nav-chip[data-target="offers"].active {
        background: var(--c-offer);
        border-color: var(--c-offer);
        color: #ffffff;
    }

    /* ==========================================================================
       TARJETAS DE PRODUCTO (E-Commerce Moderno)
       ========================================================================== */
    .product-grid-card {
        background: var(--c-surface);
        border: 1px solid var(--c-border);
        border-radius: var(--r-lg);
        box-shadow: var(--sh-card);
        display: flex;
        flex-direction: column;
        height: 100%;
        overflow: hidden;
        position: relative;
        transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1),
                    box-shadow 0.25s cubic-bezier(0.16, 1, 0.3, 1),
                    border-color 0.2s ease;
    }
    .product-grid-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--sh-card-hover);
        border-color: #cbd5e1;
    }

    .card-photo-box {
        position: relative;
        background: var(--c-surface-soft);
        aspect-ratio: 1 / 1;
        width: 100%;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        border-bottom: 1px solid var(--c-border-subtle);
        cursor: pointer;
    }
    .card-photo-box img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        padding: 14px;
        transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .product-grid-card:hover .card-photo-box img {
        transform: scale(1.05);
    }
    .card-photo-empty {
        color: var(--c-text-light);
        font-size: 2.8rem;
    }

    /* Badges Sobre la Foto */
    .badge-offer-pill {
        position: absolute;
        top: 10px;
        right: 10px;
        background: var(--c-offer);
        color: #ffffff;
        font-family: var(--font-heading);
        font-size: 0.72rem;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: var(--r-pill);
        box-shadow: 0 2px 6px rgba(225, 29, 72, 0.25);
        display: flex;
        align-items: center;
        gap: 4px;
        z-index: 2;
    }
    .badge-variant-pill {
        position: absolute;
        top: 10px;
        left: 10px;
        background: rgba(15, 23, 42, 0.78);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        color: #ffffff;
        font-family: var(--font-heading);
        font-size: 0.70rem;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: var(--r-pill);
        z-index: 2;
    }
    .badge-in-cart-indicator {
        position: absolute;
        bottom: 8px;
        left: 8px;
        background: var(--c-wa);
        color: #ffffff;
        font-family: var(--font-heading);
        font-size: 0.68rem;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: var(--r-pill);
        box-shadow: 0 2px 6px rgba(16, 185, 129, 0.3);
        display: inline-flex;
        align-items: center;
        gap: 4px;
        z-index: 2;
    }

    .card-content-box {
        padding: 14px 16px 16px;
        display: flex;
        flex-direction: column;
        flex-grow: 1;
    }

    .card-cat-name {
        font-size: 0.70rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--c-text-muted);
        margin-bottom: 5px;
    }

    .card-item-title {
        font-family: var(--font-heading);
        font-size: 0.96rem;
        font-weight: 700;
        line-height: 1.35;
        color: var(--c-text-primary);
        margin-bottom: 6px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 2.7em;
        cursor: pointer;
        transition: color 0.15s ease;
    }
    .card-item-title:hover {
        color: var(--c-brand-accent);
    }

    .card-sku-meta {
        font-size: 0.72rem;
        color: var(--c-text-light);
        display: flex;
        align-items: center;
        gap: 5px;
        margin-bottom: 12px;
    }

    .card-action-bar {
        margin-top: auto;
        padding-top: 12px;
        border-top: 1px dashed var(--c-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .card-price-value {
        font-family: var(--font-heading);
        font-size: 1.22rem;
        font-weight: 800;
        color: var(--c-text-primary);
        line-height: 1;
    }

    /* Botón Acción "+ Añadir" en la Tarjeta */
    .btn-add-cart {
        background: var(--c-text-primary);
        color: #ffffff;
        border: 1px solid var(--c-text-primary);
        border-radius: var(--r-pill);
        padding: 6px 14px;
        font-family: var(--font-heading);
        font-size: 0.82rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        cursor: pointer;
        box-shadow: 0 2px 4px rgba(15, 23, 42, 0.08);
    }
    .btn-add-cart:hover {
        background: #1e293b;
        border-color: #1e293b;
        color: #ffffff;
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(15, 23, 42, 0.16);
    }
    .btn-add-cart:active {
        transform: scale(0.96);
    }

    .btn-view-options {
        background: var(--c-brand-subtle);
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        border-radius: var(--r-pill);
        padding: 6px 13px;
        font-family: var(--font-heading);
        font-size: 0.82rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.2s ease;
        cursor: pointer;
        text-decoration: none;
    }
    .btn-view-options:hover {
        background: #dbeafe;
        color: #1e40af;
        border-color: #93c5fd;
        transform: translateY(-1px);
    }

    /* ==========================================================================
       BARRA FLOTANTE DE PEDIDO POR WHATSAPP (Bottom Floating CTA)
       ========================================================================== */
    .order-floating-bar {
        position: fixed;
        bottom: 22px;
        left: 50%;
        transform: translateX(-50%) translateY(140px);
        width: calc(100% - 32px);
        max-width: 540px;
        background: rgba(15, 23, 42, 0.94);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.15);
        color: #ffffff;
        border-radius: var(--r-pill);
        padding: 8px 10px 8px 18px;
        box-shadow: var(--sh-floating);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        z-index: 1050;
        transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .order-floating-bar.active {
        transform: translateX(-50%) translateY(0);
    }
    .bar-counter-pill {
        background: var(--c-wa);
        color: #ffffff;
        font-family: var(--font-heading);
        font-weight: 800;
        font-size: 0.82rem;
        width: 26px;
        height: 26px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .bar-total-amount {
        font-family: var(--font-heading);
        font-size: 1.15rem;
        font-weight: 800;
        color: #ffffff;
    }
    .btn-view-cart-drawer {
        background: rgba(255, 255, 255, 0.12);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: var(--r-pill);
        padding: 8px 14px;
        font-family: var(--font-heading);
        font-size: 0.82rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s ease;
        cursor: pointer;
        white-space: nowrap;
    }
    .btn-view-cart-drawer:hover {
        background: rgba(255, 255, 255, 0.22);
        color: #ffffff;
    }
    .btn-submit-wa {
        background: var(--c-wa);
        color: #ffffff;
        font-family: var(--font-heading);
        font-weight: 700;
        font-size: 0.86rem;
        padding: 8px 18px;
        border-radius: var(--r-pill);
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.35);
        transition: background 0.2s ease, transform 0.15s ease;
        white-space: nowrap;
        cursor: pointer;
    }
    .btn-submit-wa:hover {
        background: var(--c-wa-hover);
        color: #ffffff;
        transform: scale(1.02);
    }

    /* Drawer de Pedido */
    .drawer-modal-card {
        border-radius: var(--r-xl);
        border: 1px solid var(--c-border);
        box-shadow: var(--sh-floating);
    }
    .drawer-item-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 0;
        border-bottom: 1px solid var(--c-border-subtle);
    }
    .btn-step-qty {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        border: 1px solid var(--c-border);
        background: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        color: var(--c-text-primary);
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .btn-step-qty:hover {
        background: var(--c-surface-hover);
        border-color: #cbd5e1;
    }

    @media (max-width: 768px) {
        .store-hero {
            padding: 16px 0 16px;
        }
        .store-logo-box {
            width: 56px;
            height: 56px;
            border-radius: 14px;
        }
        .card-content-box {
            padding: 12px;
        }
        .card-item-title {
            font-size: 0.88rem;
        }
        .card-price-value {
            font-size: 1.05rem;
        }
        .btn-add-cart {
            padding: 5px 11px;
            font-size: 0.78rem;
        }
        .btn-view-options {
            padding: 5px 10px;
            font-size: 0.78rem;
        }
    }

    @media (max-width: 480px) {
        .order-floating-bar {
            bottom: 12px;
            width: calc(100% - 16px);
            padding: 6px 8px 6px 14px;
            gap: 8px;
        }
        .bar-total-amount {
            font-size: 1.02rem;
        }
        .btn-view-cart-drawer {
            padding: 6px 10px;
            font-size: 0.78rem;
        }
        .btn-submit-wa {
            padding: 6px 12px;
            font-size: 0.80rem;
        }
    }
</style>
@endsection

@section('content')
@php
    $total_products = $products->sum(fn ($group) => $group->count());
    $total_categories = $products->count();
    $contact_number = !empty($business_location->mobile) ? preg_replace('/[^0-9]/', '', $business_location->mobile) : '';
    $clean_address = strip_tags($business_location->location_address ?? '');
@endphp

<!-- ==========================================
     CABECERA DE LA TIENDA (Storefront Header)
     ========================================== -->
<header class="store-hero">
    <div class="container">
        <div class="row align-items-center g-3">
            <!-- Logo & Datos del Negocio -->
            <div class="col-lg-7">
                <div class="store-identity">
                    <div class="store-logo-box">
                        @php
                            $computed_logo = $logo_url ?? (!empty($business->logo) ? asset('uploads/business_logos/' . rawurlencode($business->logo)) : null);
                            $business_initials = mb_strtoupper(mb_substr(preg_replace('/[^A-Za-z0-9]/', '', $business->name ?? 'CW'), 0, 2));
                        @endphp
                        @if(!empty($computed_logo))
                            <img src="{{ $computed_logo }}" alt="{{ $business->name }}"
                                onerror="this.style.display='none'; document.getElementById('store-brand-fallback').classList.remove('d-none');">
                            <div id="store-brand-fallback" class="store-logo-monogram d-none">
                                {{ $business_initials ?: 'CW' }}
                            </div>
                        @else
                            <div class="store-logo-monogram">
                                {{ $business_initials ?: 'CW' }}
                            </div>
                        @endif
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="store-badge-live">
                                <span class="store-pulse-dot"></span>
                                <span>Atendiendo</span>
                            </span>
                        </div>
                        <h1 class="h4 fw-bold mb-1 text-dark">{{ $business->name }}</h1>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="store-meta-tag">
                                <i class="fas fa-location-dot text-primary"></i>
                                <span>{{ $business_location->name }}</span>
                            </span>
                            @if(!empty($clean_address))
                                <span class="store-meta-tag d-none d-sm-inline-flex" title="{{ $clean_address }}">
                                    <i class="fas fa-map-pin text-secondary"></i>
                                    <span>{{ \Illuminate\Support\Str::limit($clean_address, 32) }}</span>
                                </span>
                            @endif
                            @if(!empty($business_location->mobile))
                                <a href="https://wa.me/{{ $contact_number }}" target="_blank" rel="noopener" class="store-meta-tag tag-whatsapp">
                                    <i class="fab fa-whatsapp"></i>
                                    <span>{{ $business_location->mobile }}</span>
                                </a>
                            @endif
                            <button type="button" class="store-meta-tag border-0 cursor-pointer" id="btn-share-top" title="Compartir catálogo">
                                <i class="fas fa-share-nodes text-muted"></i>
                                <span>Compartir</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Buscador Integrado -->
            <div class="col-lg-5">
                <div class="store-search-bar">
                    <i class="fas fa-magnifying-glass text-secondary"></i>
                    <input type="search" id="catalog-search-input" class="store-search-input"
                        placeholder="Buscar productos o servicios..." autocomplete="off">
                    <button type="button" class="btn btn-sm btn-light rounded-circle p-1 d-none" id="btn-clear-search"
                        style="width: 26px; height: 26px;">
                        <i class="fas fa-times text-secondary" style="font-size: 0.72rem;"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- ==========================================
     BARRA DE CATEGORÍAS ADHERENTE (Sticky Nav)
     ========================================== -->
@if($products->isNotEmpty())
<nav class="catalog-nav-sticky" aria-label="Categorías de productos">
    <div class="container">
        <div class="nav-chips-container">
            <button type="button" class="nav-chip active" data-target="all">
                <i class="fas fa-border-all me-1"></i>
                <span>Todos</span>
                <span class="chip-badge">{{ $total_products }}</span>
            </button>
            <button type="button" class="nav-chip" data-target="offers">
                <i class="fas fa-tag me-1"></i>
                <span>En Oferta</span>
            </button>
            @foreach($products as $category_id => $product_category)
                @php
                    $category_name = $product_category->first()->category->name ?? __('lang_v1.uncategorized');
                @endphp
                <button type="button" class="nav-chip" data-target="cat-{{ $category_id ?: 0 }}">
                    <span>{{ $category_name }}</span>
                    <span class="chip-badge">{{ $product_category->count() }}</span>
                </button>
            @endforeach
        </div>
    </div>
</nav>
@endif

<!-- ==========================================
     LISTADO DE PRODUCTOS (Grid)
     ========================================== -->
<main class="container py-4 mb-5" id="catalog-content">
    <span id="visible-count-label" class="d-none">{{ $total_products }}</span>

    <!-- Mensaje cuando la búsqueda no da resultados -->
    <div id="catalog-empty-search" class="card border rounded-4 text-center py-4 px-3 d-none bg-white mb-4">
        <i class="fas fa-magnifying-glass fa-2x text-muted mb-2 opacity-40"></i>
        <h3 class="h6 fw-bold mb-2 text-dark">No se encontraron productos</h3>
        <button type="button" class="btn btn-sm btn-dark rounded-pill px-3 mx-auto" id="btn-reset-filters">
            Ver todos
        </button>
    </div>

    <!-- Bloques de Categorías y Tarjetas -->
    @forelse($products as $category_id => $product_category)
        @php
            $category_name = $product_category->first()->category->name ?? __('lang_v1.uncategorized');
        @endphp
        <section class="category-block mb-5" id="cat-{{ $category_id ?: 0 }}" data-category-id="{{ $category_id ?: 0 }}">
            <div class="d-flex align-items-center justify-content-between pb-2 mb-3 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <h3 class="h5 fw-bold mb-0 text-dark">{{ $category_name }}</h3>
                </div>
                <span class="badge bg-white text-muted border rounded-pill">{{ $product_category->count() }} @lang('sale.products')</span>
            </div>

            <div class="row g-3 g-lg-4">
                @foreach($product_category as $product)
                    @php
                        $discount = $discounts->firstWhere('brand_id', $product->brand_id)
                            ?? $discounts->firstWhere('category_id', $product->category_id);
                        $max_price = $product->variations->max('sell_price_inc_tax');
                        $min_price = $product->variations->min('sell_price_inc_tax');
                        $details_url = action('\Modules\ProductCatalogue\Http\Controllers\ProductCatalogueController@show', [$business->id, $product->id]) . '?location_id=' . $business_location->id;
                        $first_var = $product->variations->first();
                        $unit_price = $first_var ? $first_var->sell_price_inc_tax : 0;
                    @endphp
                    <div class="col-6 col-md-4 col-lg-3 product-item-col"
                        data-has-discount="{{ !empty($discount) ? '1' : '0' }}"
                        data-search="{{ mb_strtolower($product->name . ' ' . $product->sku . ' ' . $category_name) }}"
                        data-category="{{ $category_id ?: 0 }}">
                        
                        <article class="product-grid-card">
                            <!-- Foto del Producto -->
                            <div class="card-photo-box show-product-modal" data-href="{{ $details_url }}">
                                @if(!empty($discount))
                                    <span class="badge-offer-pill">
                                        <i class="fas fa-tag" style="font-size: 0.65rem;"></i>
                                        -{{ @num_format($discount->discount_amount) }}%
                                    </span>
                                @endif

                                @if($product->type == 'variable')
                                    <span class="badge-variant-pill">
                                        <i class="fas fa-sliders me-1"></i>Opciones
                                    </span>
                                @elseif($product->type == 'combo')
                                    <span class="badge-variant-pill">
                                        <i class="fas fa-boxes-stacked me-1"></i>Combo
                                    </span>
                                @endif

                                <!-- Indicador Dinámico de Productos en Carrito -->
                                <span class="badge-in-cart-indicator d-none" data-product-id="{{ $product->id }}">
                                    <i class="fas fa-check"></i> <span class="in-cart-qty">0</span> en lista
                                </span>

                                @if(!empty($product->image_url))
                                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy">
                                @else
                                    <div class="card-photo-empty">
                                        <i class="fas fa-box-open"></i>
                                    </div>
                                @endif
                            </div>

                            <!-- Información -->
                            <div class="card-content-box">
                                <span class="card-cat-name">{{ $category_name }}</span>
                                <h4 class="card-item-title show-product-modal" data-href="{{ $details_url }}" title="{{ $product->name }}">
                                    {{ $product->name }}
                                </h4>

                                <div class="card-sku-meta">
                                    <i class="fas fa-barcode"></i>
                                    <span>SKU: {{ $product->sku }}</span>
                                </div>

                                <div class="card-action-bar">
                                    <div>
                                        <div class="card-price-value">
                                            <span class="display_currency" data-currency_symbol="true">{{ $min_price }}</span>
                                            @if($max_price != $min_price)
                                                <small class="text-muted fw-normal fs-6">–</small>
                                                <span class="display_currency" data-currency_symbol="true">{{ $max_price }}</span>
                                            @endif
                                        </div>
                                    </div>

                                    @if($product->type == 'single' || $product->type == 'combo')
                                        <button type="button" class="btn-add-cart add-to-order-btn"
                                            data-id="{{ $product->id }}"
                                            data-name="{{ $product->name }}"
                                            data-sku="{{ $product->sku }}"
                                            data-price="{{ $unit_price }}"
                                            title="Añadir a mi selección">
                                            <i class="fas fa-plus"></i> Añadir
                                        </button>
                                    @else
                                        <button type="button" class="btn-view-options show-product-modal"
                                            data-href="{{ $details_url }}"
                                            title="Ver opciones">
                                            <i class="fas fa-sliders"></i> Opciones
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        </section>
    @empty
        <div class="card border rounded-4 text-center py-5 px-3 bg-white">
            <div class="py-5">
                <i class="fas fa-box-open fa-3x text-muted mb-3 opacity-30"></i>
                <h3 class="h5 fw-bold mb-1 text-dark">@lang('lang_v1.no_products_to_display')</h3>
                <p class="text-muted">Aún no hay productos disponibles para esta sucursal.</p>
            </div>
        </div>
    @endforelse
</main>

<!-- ==========================================
     BARRA FLOTANTE DE PEDIDO POR WHATSAPP (Bottom Bar)
     ========================================== -->
<div class="order-floating-bar" id="floatingOrderBar">
    <div class="d-flex align-items-center gap-3">
        <span class="bar-counter-pill" id="orderBarCount">0</span>
        <div>
            <small class="text-white-50 d-block" style="font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.04em;">Total</small>
            <div class="bar-total-amount">
                <span id="orderBarTotalDisplay">{{ $business->currency->symbol }} 0.00</span>
            </div>
        </div>
    </div>
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn-view-cart-drawer" id="btn-review-order">
            <i class="fas fa-list-check me-1"></i> Ver lista
        </button>
        <button type="button" class="btn-submit-wa" id="btn-send-whatsapp-order">
            <i class="fab fa-whatsapp fs-5"></i> Pedir por WhatsApp
        </button>
    </div>
</div>

<!-- ==========================================
     MODAL DE MI SELECCIÓN / RESUMEN
     ========================================== -->
<div class="modal fade" id="orderDrawerModal" tabindex="-1" aria-labelledby="orderDrawerTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content drawer-modal-card bg-white">
            <div class="modal-header border-bottom px-4 py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-success rounded-circle p-2">
                        <i class="fab fa-whatsapp text-white"></i>
                    </span>
                    <div>
                        <h5 class="modal-title fw-bold mb-0 text-dark" id="orderDrawerTitle">Mi Pedido</h5>
                        <small class="text-muted">{{ $business_location->name }}</small>
                    </div>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-4">
                <div id="orderItemsContainer"></div>

                <div id="orderEmptyState" class="text-center py-4 d-none">
                    <i class="fas fa-shopping-basket fa-2x text-muted opacity-30 mb-2"></i>
                    <p class="text-muted mb-0 small">No hay productos seleccionados.</p>
                </div>

                <div class="mt-4 pt-3 border-top">
                    <label for="orderCustomerNotes" class="form-label fw-semibold small text-muted">
                        <i class="fas fa-pen me-1"></i> Indicaciones / Placa:
                    </label>
                    <textarea id="orderCustomerNotes" class="form-control rounded-3 border" rows="2"
                        placeholder="Placa, mesa o indicaciones especiales..."></textarea>
                </div>

                <div class="mt-3 p-3 bg-light rounded-3 d-flex align-items-center justify-content-between border">
                    <span class="fw-semibold text-dark">Total:</span>
                    <span class="fs-4 fw-bolder text-dark" id="drawerGrandTotal">
                        {{ $business->currency->symbol }} 0.00
                    </span>
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-3 d-flex justify-content-between">
                <button type="button" class="btn btn-outline-danger btn-sm rounded-pill" id="btn-clear-entire-order">
                    <i class="fas fa-trash-can me-1"></i> Vaciar
                </button>
                <button type="button" class="btn btn-success rounded-pill px-4 py-2 fw-bold" id="btn-confirm-send-whatsapp"
                    style="background-color: var(--c-wa); border-color: var(--c-wa);">
                    <i class="fab fa-whatsapp me-2 fs-5"></i> Enviar a WhatsApp
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ==========================================
     MODAL COMPARTIR CATÁLOGO
     ========================================== -->
<div class="modal fade" id="shareModal" tabindex="-1" aria-labelledby="shareModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border shadow-sm bg-white">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-dark" id="shareModalTitle">Compartir Catálogo</h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="input-group mb-3">
                    <input type="text" id="shareUrlInput" class="form-control text-center bg-light border" readonly value="{{ url()->current() }}">
                    <button class="btn btn-dark px-3" type="button" id="btnCopyShareUrl">
                        <i class="fas fa-copy me-1"></i> Copiar
                    </button>
                </div>
                @if(!empty($contact_number))
                    <a href="https://api.whatsapp.com/send?text={{ urlencode('¡Hola! Te comparto nuestro catálogo de productos: ' . url()->current()) }}"
                        target="_blank" rel="noopener" class="btn btn-success rounded-pill w-100 py-2 fw-semibold"
                        style="background-color: var(--c-wa); border-color: var(--c-wa);">
                        <i class="fab fa-whatsapp me-2"></i> Enviar por WhatsApp
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- CONFIGURACIÓN DE MONEDA -->
<input type="hidden" id="__code" value="{{$business->currency->code}}">
<input type="hidden" id="__symbol" value="{{$business->currency->symbol}}">
<input type="hidden" id="__thousand" value="{{$business->currency->thousand_separator}}">
<input type="hidden" id="__decimal" value="{{$business->currency->decimal_separator}}">
<input type="hidden" id="__symbol_placement" value="{{$business->currency->currency_symbol_placement}}">
<input type="hidden" id="__precision" value="{{config('constants.currency_precision', 2)}}">
<input type="hidden" id="__quantity_precision" value="{{config('constants.quantity_precision', 2)}}">

<!-- MODAL CONTENEDOR DE DETALLE DE PRODUCTO -->
<div class="modal fade product_modal" tabindex="-1" role="dialog" aria-hidden="true"></div>

@stop

@section('javascript')
<script type="text/javascript">
(function($) {
    "use strict";

    var cartItems = {};
    var currencySymbol = $('input#__symbol').val() || '$';
    var whatsappPhone = "{{ $contact_number }}";
    var businessName = "{{ addslashes($business->name) }}";
    var locationName = "{{ addslashes($business_location->name) }}";

    $(document).ready(function() {
        __currency_symbol = $('input#__symbol').val();
        __currency_thousand_separator = $('input#__thousand').val();
        __currency_decimal_separator = $('input#__decimal').val();
        __currency_symbol_placement = $('input#__symbol_placement').val();
        __currency_precision = $('input#__precision').length > 0 ? $('input#__precision').val() : 2;
        __quantity_precision = $('input#__quantity_precision').length > 0 ? $('input#__quantity_precision').val() : 2;

        __currency_convert_recursively($('#catalog-content'));
    });

    // 1. CARGA MODAL DETALLE DE PRODUCTO
    $(document).on('click', '.show-product-modal', function(e) {
        e.preventDefault();
        var url = $(this).data('href');
        var modal = $('.product_modal');

        modal.html(
            '<div class="modal-dialog modal-dialog-centered modal-lg">' +
            '  <div class="modal-content border-0 rounded-4 shadow p-5 text-center bg-white">' +
            '    <div class="spinner-border text-dark mx-auto mb-3" role="status" style="width: 2.5rem; height: 2.5rem;"></div>' +
            '    <h5 class="fw-bold text-muted">Cargando producto...</h5>' +
            '  </div>' +
            '</div>'
        );

        if (typeof window.showBootstrapModal === 'function') {
            window.showBootstrapModal(modal);
        } else {
            modal.modal('show');
        }

        $.ajax({
            url: url,
            dataType: 'html',
            success: function(result) {
                modal.html(result);
                __currency_convert_recursively(modal);
            },
            error: function() {
                modal.find('.modal-content').html(
                    '<div class="modal-body text-center p-5">' +
                    '  <i class="fas fa-triangle-exclamation text-warning fa-3x mb-3"></i>' +
                    '  <h5 class="fw-bold">No se pudo cargar el producto</h5>' +
                    '  <p class="text-muted">Por favor revisa tu conexión e inténtalo nuevamente.</p>' +
                    '  <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cerrar</button>' +
                    '</div>'
                );
            }
        });
    });

    // Control de stepper en modal de producto
    $(document).on('click', '.btn-modal-qty-plus', function() {
        var input = $(this).siblings('.modal-qty-input');
        var val = parseInt(input.val()) || 1;
        input.val(val + 1);
    });
    $(document).on('click', '.btn-modal-qty-minus', function() {
        var input = $(this).siblings('.modal-qty-input');
        var val = parseInt(input.val()) || 1;
        if (val > 1) {
            input.val(val - 1);
        }
    });

    // 2. BUSCADOR & FILTRADO
    function filterProducts() {
        var term = $('#catalog-search-input').val().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
        var activeTarget = $('.nav-chip.active').data('target') || 'all';
        var visibleCount = 0;

        $('.product-item-col').each(function() {
            var searchStr = String($(this).data('search') || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
            var matchesSearch = !term || searchStr.indexOf(term) !== -1;
            var isOffer = String($(this).data('has-discount')) === '1';
            var catId = 'cat-' + $(this).data('category');

            var matchesCategory = true;
            if (activeTarget === 'offers') {
                matchesCategory = isOffer;
            } else if (activeTarget !== 'all') {
                matchesCategory = (catId === activeTarget);
            }

            var isVisible = matchesSearch && matchesCategory;
            $(this).toggleClass('d-none', !isVisible);
            if (isVisible) visibleCount++;
        });

        // Ocultar categorías vacías
        $('.category-block').each(function() {
            var hasVisible = $(this).find('.product-item-col:not(.d-none)').length > 0;
            $(this).toggleClass('d-none', !hasVisible);
        });

        $('#visible-count-label').text(visibleCount);
        $('#catalog-empty-search').toggleClass('d-none', visibleCount !== 0);
        $('#btn-clear-search').toggleClass('d-none', !$('#catalog-search-input').val());
    }

    $('#catalog-search-input').on('input', filterProducts);

    $('#btn-clear-search, #btn-reset-filters').on('click', function() {
        $('#catalog-search-input').val('');
        $('.nav-chip').removeClass('active');
        $('.nav-chip[data-target="all"]').addClass('active');
        filterProducts();
        $('#catalog-search-input').focus();
    });

    // Pestañas de categoría
    $(document).on('click', '.nav-chip', function() {
        $('.nav-chip').removeClass('active');
        $(this).addClass('active');
        filterProducts();

        var target = $(this).data('target');
        if (target && target.startsWith('cat-') && $('#' + target).length) {
            $('html, body').animate({
                scrollTop: Math.max($('#' + target).offset().top - 80, 0)
            }, 300);
        }
    });

    // 3. CARRITO / SELECCIÓN DE PEDIDO
    function updateCartUI() {
        var totalQty = 0;
        var grandTotal = 0;

        $.each(cartItems, function(id, item) {
            totalQty += item.qty;
            grandTotal += (item.qty * item.price);
        });

        var formattedTotal = currencySymbol + ' ' + grandTotal.toFixed(2);

        // Barra flotante
        if (totalQty > 0) {
            $('#orderBarCount').text(totalQty);
            $('#orderBarTotalDisplay').text(formattedTotal);
            $('#floatingOrderBar').addClass('active');
            $('.order-items-counter').text(totalQty).removeClass('d-none');
        } else {
            $('#floatingOrderBar').removeClass('active');
            $('.order-items-counter').addClass('d-none');
        }

        // Indicadores dinámicos en tarjetas
        $('.badge-in-cart-indicator').addClass('d-none');
        $.each(cartItems, function(id, item) {
            var indicator = $('.badge-in-cart-indicator[data-product-id="' + id + '"]');
            if (indicator.length && item.qty > 0) {
                indicator.find('.in-cart-qty').text(item.qty);
                indicator.removeClass('d-none');
            }
        });

        // Render modal lista
        $('#drawerGrandTotal').text(formattedTotal);
        var container = $('#orderItemsContainer');
        container.empty();

        if (totalQty === 0) {
            $('#orderEmptyState').removeClass('d-none');
        } else {
            $('#orderEmptyState').addClass('d-none');
            $.each(cartItems, function(id, item) {
                var itemSubtotal = (item.qty * item.price).toFixed(2);
                var rowHtml = 
                    '<div class="drawer-item-row" data-id="' + id + '">' +
                    '  <div style="max-width: 60%;">' +
                    '    <h6 class="fw-bold mb-0 text-dark" style="font-size: 0.94rem;">' + item.name + '</h6>' +
                    '    <small class="text-muted">SKU: ' + item.sku + ' | ' + currencySymbol + ' ' + item.price.toFixed(2) + ' c/u</small>' +
                    '  </div>' +
                    '  <div class="d-flex align-items-center gap-2">' +
                    '    <button type="button" class="btn-step-qty btn-decrease-qty" data-id="' + id + '">-</button>' +
                    '    <span class="fw-bold px-1 text-dark" style="min-width: 20px; text-align: center;">' + item.qty + '</span>' +
                    '    <button type="button" class="btn-step-qty btn-increase-qty" data-id="' + id + '">+</button>' +
                    '    <span class="fw-bold text-dark ms-2" style="min-width: 65px; text-align: right;">' + currencySymbol + ' ' + itemSubtotal + '</span>' +
                    '  </div>' +
                    '</div>';
                container.append(rowHtml);
            });
        }
    }

    // Añadir al pedido desde tarjeta o modal
    $(document).on('click', '.add-to-order-btn', function(e) {
        e.stopPropagation();
        var id = $(this).data('id');
        var name = $(this).data('name');
        var sku = $(this).data('sku');
        var price = parseFloat($(this).data('price')) || 0;

        // Leer cantidad seleccionada en modal si aplica
        var qtyToAdd = 1;
        var modalQtyInput = $(this).closest('.modal-content').find('.modal-qty-input');
        if (modalQtyInput.length > 0) {
            qtyToAdd = parseInt(modalQtyInput.val()) || 1;
        }

        if (cartItems[id]) {
            cartItems[id].qty += qtyToAdd;
        } else {
            cartItems[id] = {
                id: id,
                name: name,
                sku: sku,
                price: price,
                qty: qtyToAdd
            };
        }

        // Feedback animación botón
        var btn = $(this);
        var originalHtml = btn.html();
        btn.html('<i class="fas fa-check text-success"></i> Añadido');
        setTimeout(function() {
            btn.html(originalHtml);
        }, 1200);

        updateCartUI();
    });

    // Control de cantidades en modal de pedido
    $(document).on('click', '.btn-increase-qty', function() {
        var id = $(this).data('id');
        if (cartItems[id]) {
            cartItems[id].qty += 1;
            updateCartUI();
        }
    });

    $(document).on('click', '.btn-decrease-qty', function() {
        var id = $(this).data('id');
        if (cartItems[id]) {
            cartItems[id].qty -= 1;
            if (cartItems[id].qty <= 0) {
                delete cartItems[id];
            }
            updateCartUI();
        }
    });

    $('#btn-clear-entire-order').on('click', function() {
        cartItems = {};
        updateCartUI();
        $('#orderDrawerModal').modal('hide');
    });

    $('#btn-review-order, #btn-open-order-drawer').on('click', function() {
        $('#orderDrawerModal').modal('show');
    });

    // 4. GENERAR MENSAJE Y ENVIAR POR WHATSAPP
    function sendWhatsAppOrder() {
        var totalQty = 0;
        var grandTotal = 0;
        var itemsText = "";

        $.each(cartItems, function(id, item) {
            totalQty += item.qty;
            var sub = (item.qty * item.price).toFixed(2);
            grandTotal += (item.qty * item.price);
            itemsText += "• " + item.qty + "x " + item.name + " (" + currencySymbol + " " + item.price.toFixed(2) + " c/u = " + currencySymbol + " " + sub + ")\n";
        });

        if (totalQty === 0) {
            if (typeof toastr !== 'undefined') {
                toastr.warning("Por favor agrega al menos un producto a tu selección.");
            } else {
                alert("Por favor agrega al menos un producto a tu selección.");
            }
            return;
        }

        var customerNotes = $('#orderCustomerNotes').val().trim();
        var message = "👋 ¡Hola! Quisiera realizar el siguiente pedido:\n\n" +
                      "🏢 *Negocio:* " + businessName + " (" + locationName + ")\n\n" +
                      "📦 *Productos:*\n" + itemsText + "\n" +
                      "💰 *Total:* " + currencySymbol + " " + grandTotal.toFixed(2) + "\n";

        if (customerNotes) {
            message += "📝 *Notas:* " + customerNotes + "\n";
        }

        var waUrl = "https://api.whatsapp.com/send?text=" + encodeURIComponent(message);
        if (whatsappPhone) {
            waUrl = "https://api.whatsapp.com/send?phone=" + whatsappPhone + "&text=" + encodeURIComponent(message);
        }

        window.open(waUrl, '_blank');
    }

    $('#btn-send-whatsapp-order, #btn-confirm-send-whatsapp').on('click', function() {
        sendWhatsAppOrder();
    });

    // 5. COMPARTIR
    $('#btn-share-top').on('click', function() {
        if (navigator.share) {
            navigator.share({
                title: businessName + " - Catálogo Digital",
                text: "Mira el catálogo de productos de " + businessName + ":",
                url: window.location.href
            }).catch(function() {
                $('#shareModal').modal('show');
            });
        } else {
            $('#shareModal').modal('show');
        }
    });

    $('#btnCopyShareUrl').on('click', function() {
        var input = document.getElementById("shareUrlInput");
        input.select();
        navigator.clipboard.writeText(input.value).then(function() {
            $('#btnCopyShareUrl').html('<i class="fas fa-check me-1"></i> ¡Copiado!');
            setTimeout(function() {
                $('#btnCopyShareUrl').html('<i class="fas fa-copy me-1"></i> Copiar');
            }, 2000);
        });
    });

})(jQuery);
</script>
@endsection
