{{-- 
  Componente Card reutilizable con glass effect
  Uso: <x-ecommerce-card variant="glass" padding="lg">Contenido</x-ecommerce-card>
--}}
@props([
    'variant' => 'glass', // glass, solid, outline, elevated
    'padding' => 'md',
    'class' => '',
    'hoverable' => false,
])

@php
    $baseClasses = 'rounded-xl overflow-hidden transition-all duration-300';

    $variantClasses = match ($variant) {
        'glass' => 'bg-white/5 backdrop-blur-md border border-white/10 hover:bg-white/10 hover:border-white/20',
        'solid' => 'bg-[var(--color-neutral-800)] border border-[var(--color-neutral-700)]',
        'outline' => 'border-2 border-[var(--color-primary-500)] bg-transparent hover:bg-[var(--color-primary-500)]/5',
        'elevated' => 'bg-white/10 backdrop-blur-lg shadow-lg border border-white/20',
    };

    $paddingClasses = match ($padding) {
        'none' => 'p-0',
        'sm' => 'p-3',
        'md' => 'p-5',
        'lg' => 'p-6',
        'xl' => 'p-8',
    };

    $hoverClasses = $hoverable ? 'cursor-pointer hover:scale-105' : '';
@endphp

<div {{ $attributes->merge(['class' => "$baseClasses $variantClasses $paddingClasses $hoverClasses $class"]) }}>
    {{ $slot }}
</div>
