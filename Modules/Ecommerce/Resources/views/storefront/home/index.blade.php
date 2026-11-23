@extends('ecommerce::layouts.store')

@section('store-content')
    @php
        $catalogUrl = $frontendData['navigation']['catalogUrl'] ?? '#';
        $biz = $frontendData['business'] ?? [];
        $whatsAppUrl = $biz['whatsAppUrl'] ?? null;
        $ai = $frontendData['ai'] ?? [];
        $aiSupportEnabled = !empty($ai['installed']) && !empty($ai['supportEnabled']);
        $aiVisionEnabled = !empty($ai['installed']) && !empty($ai['visionEnabled']);
    @endphp

    {{-- 1. Hero Banner Principal --}}
    @include('ecommerce::storefront.partials.powertech-hero')

    {{-- 2. Burbujas Circulares de Categorías (Acceso rápido para no perderse) --}}
    @include('ecommerce::storefront.partials.categories')

    {{-- 3. Vitrina de Productos Destacados y Ofertas --}}
    @include('ecommerce::storefront.partials.product-grid')



    {{-- 5. Sección de Asistencia IA (si está habilitada) --}}
    @if($aiSupportEnabled || $aiVisionEnabled)
        @include('ecommerce::storefront.partials.ai-section')
    @endif

    {{-- 6. Pilares de Confianza y Garantía (Justo antes del footer) --}}
    @include('ecommerce::storefront.partials.benefits')

@endsection
