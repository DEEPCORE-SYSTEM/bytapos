{{-- 
  Componente Badge reutilizable
  Uso: <x-ecommerce-badge variant="success" size="sm">Etiqueta</x-ecommerce-badge>
--}}
@props([
    'variant' => 'primary', // primary, secondary, success, warning, danger, info
    'size' => 'md',
])

@php
    $baseClasses = 'inline-flex items-center font-semibold rounded-full tracking-wide';

    $variantClasses = match ($variant) {
        'primary'
            => 'bg-[var(--color-primary-500)]/20 text-[var(--color-primary-500)] border border-[var(--color-primary-500)]/30',
        'secondary'
            => 'bg-[var(--color-secondary-500)]/20 text-[var(--color-secondary-500)] border border-[var(--color-secondary-500)]/30',
        'success' => 'bg-[var(--color-success)]/20 text-[var(--color-success)] border border-[var(--color-success)]/30',
        'warning' => 'bg-[var(--color-warning)]/20 text-[var(--color-warning)] border border-[var(--color-warning)]/30',
        'danger' => 'bg-[var(--color-danger)]/20 text-[var(--color-danger)] border border-[var(--color-danger)]/30',
        'info' => 'bg-[var(--color-info)]/20 text-[var(--color-info)] border border-[var(--color-info)]/30',
    };

    $sizeClasses = match ($size) {
        'xs' => 'px-2 py-0.5 text-xs',
        'sm' => 'px-2.5 py-1 text-xs',
        'md' => 'px-3 py-1.5 text-sm',
        'lg' => 'px-4 py-2 text-base',
    };
@endphp

<span {{ $attributes->merge(['class' => "$baseClasses $variantClasses $sizeClasses"]) }}>
    {{ $slot }}
</span>
