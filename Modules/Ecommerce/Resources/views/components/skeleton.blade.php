{{-- 
  Componente Skeleton Loading reutilizable
  Uso: <x-ecommerce-skeleton type="product-card" />
--}}
@props([
    'type' => 'text', // text, card, product-card, image, line
    'count' => 1,
])

@php
    $type = $type ?? 'text';
@endphp

@if ($type === 'text')
    @for ($i = 0; $i < $count; $i++)
        <div class="h-4 bg-white/10 rounded animate-pulse mb-2"></div>
    @endfor
@elseif($type === 'line')
    <div class="h-2 bg-white/10 rounded-full animate-pulse" style="width: {{ 100 - $count * 5 }}%"></div>
@elseif($type === 'image')
    <div class="w-full aspect-square bg-white/10 rounded-lg animate-pulse"></div>
@elseif($type === 'product-card')
    <div class="rounded-xl border border-white/10 p-4 space-y-3">
        <div class="aspect-square bg-white/10 rounded-lg animate-pulse"></div>
        <div class="h-4 bg-white/10 rounded animate-pulse w-3/4"></div>
        <div class="h-3 bg-white/10 rounded animate-pulse w-1/2"></div>
        <div class="flex gap-2">
            <div class="h-10 bg-white/10 rounded-lg animate-pulse flex-1"></div>
            <div class="h-10 bg-white/10 rounded-lg animate-pulse w-12"></div>
        </div>
    </div>
@endif
