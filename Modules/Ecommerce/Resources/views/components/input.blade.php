{{-- 
  Componente Input reutilizable
  Uso: <x-ecommerce-input name="email" type="email" placeholder="tu@email.com" />
--}}
@props([
    'name',
    'type' => 'text',
    'label' => null,
    'placeholder' => '',
    'error' => null,
    'disabled' => false,
    'required' => false,
    'size' => 'md',
])

@php
    $sizeClasses = match ($size) {
        'sm' => 'px-3 py-1.5 text-sm',
        'md' => 'px-4 py-2 text-base',
        'lg' => 'px-5 py-3 text-lg',
    };

    $baseClasses =
        'w-full rounded-lg font-mono transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[var(--color-secondary-500)]';
    $inputClasses =
        'bg-[var(--color-dark-surface)] border border-white/10 text-white placeholder:text-white/30 hover:border-white/20 focus:border-[var(--color-secondary-500)]';
    $disabledClasses = $disabled ? 'opacity-50 cursor-not-allowed' : '';
    $errorClasses = $error ? 'border-[var(--color-danger)] focus:ring-[var(--color-danger)]' : '';
@endphp

<div class="w-full">
    @if ($label)
        <label for="{{ $name }}" class="block text-sm font-semibold text-white mb-2">
            {{ $label }}
            @if ($required)
                <span class="text-[var(--color-danger)]">*</span>
            @endif
        </label>
    @endif

    <input type="{{ $type }}" name="{{ $name }}" id="{{ $name }}" placeholder="{{ $placeholder }}"
        {{ $disabled ? 'disabled' : '' }} {{ $required ? 'required' : '' }}
        {{ $attributes->merge(['class' => "$baseClasses $sizeClasses $inputClasses $disabledClasses $errorClasses"]) }} />

    @if ($error)
        <p class="mt-1.5 text-sm text-[var(--color-danger)] flex items-center gap-1">
            <svg class="w-4 h-4" data-lucide="alert-circle"></svg>
            {{ $error }}
        </p>
    @endif
</div>
