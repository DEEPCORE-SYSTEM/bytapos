{{-- 
  Componente Alert reutilizable
  Uso: <x-ecommerce-alert type="success" closeable>Tu mensaje</x-ecommerce-alert>
--}}
@props([
    'type' => 'info', // success, warning, danger, info
    'closeable' => true,
    'icon' => true,
])

@php
    $typeClasses = match ($type) {
        'success' => 'bg-[var(--color-success)]/10 border-[var(--color-success)]/30 text-[var(--color-success)]',
        'warning' => 'bg-[var(--color-warning)]/10 border-[var(--color-warning)]/30 text-[var(--color-warning)]',
        'danger' => 'bg-[var(--color-danger)]/10 border-[var(--color-danger)]/30 text-[var(--color-danger)]',
        'info' => 'bg-[var(--color-info)]/10 border-[var(--color-info)]/30 text-[var(--color-info)]',
    };

    $iconName = match ($type) {
        'success' => 'check-circle',
        'warning' => 'alert-circle',
        'danger' => 'x-circle',
        'info' => 'info',
    };
@endphp

<div x-data="{ open: true }" x-show="open" x-transition
    {{ $attributes->merge(['class' => "flex items-start gap-3 p-4 rounded-lg border $typeClasses"]) }}>
    @if ($icon)
        <svg class="w-5 h-5 mt-0.5 flex-shrink-0" data-lucide="{{ $iconName }}"></svg>
    @endif

    <div class="flex-1">
        {{ $slot }}
    </div>

    @if ($closeable)
        <button type="button" @click="open = false" aria-label="Cerrar"
            class="flex-shrink-0 ml-2 hover:opacity-70 transition-opacity">
            <svg class="w-5 h-5" data-lucide="x"></svg>
        </button>
    @endif
</div>
