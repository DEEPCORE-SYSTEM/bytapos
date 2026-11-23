{{-- 
  Componente Button reutilizable
  Uso: <x-ecommerce-button variant="primary" size="md">Texto</x-ecommerce-button>
--}}
@props([
    'variant' => 'primary', // primary, secondary, outline, danger
    'size' => 'md', // sm, md, lg
    'icon' => null,
    'loading' => false,
    'disabled' => false,
    'type' => 'button',
    'class' => '',
])

@php
    $baseClasses =
        'inline-flex items-center justify-center font-semibold transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 rounded-lg';

    $variantClasses = match ($variant) {
        'primary'
            => 'bg-[var(--color-primary-500)] text-white hover:bg-[var(--color-primary-600)] focus:ring-[var(--color-primary-300)]',
        'secondary' => 'bg-white/10 text-white border border-white/20 hover:bg-white/20 hover:border-white/30',
        'outline'
            => 'border-2 border-[var(--color-primary-500)] text-[var(--color-primary-500)] hover:bg-[var(--color-primary-50)]/5',
        'danger' => 'bg-[var(--color-danger)] text-white hover:bg-red-600',
    };

    $sizeClasses = match ($size) {
        'sm' => 'px-3 py-1.5 text-sm gap-1.5',
        'md' => 'px-5 py-2.5 text-base gap-2',
        'lg' => 'px-6 py-3 text-lg gap-2.5',
    };

    $disabledClasses = $disabled ? 'opacity-50 cursor-not-allowed' : '';
    $loadingClasses = $loading ? 'opacity-75 pointer-events-none' : '';
@endphp

<button type="{{ $type }}" {{ $disabled ? 'disabled' : '' }}
    {{ $attributes->merge(['class' => "$baseClasses $variantClasses $sizeClasses $disabledClasses $loadingClasses $class"]) }}>
    @if ($loading)
        <svg class="animate-spin -ml-1 mr-2 h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor"
                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
            </path>
        </svg>
    @endif

    @if ($icon && !$loading)
        <svg class="w-5 h-5" data-lucide="{{ $icon }}"></svg>
    @endif

    {{ $slot }}
</button>
