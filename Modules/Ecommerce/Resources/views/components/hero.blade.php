{{-- 
  Componente Hero Section reutilizable
  Uso: <x-ecommerce-hero title="Título" subtitle="Subtítulo" image="url" />
--}}
@props([
    'title' => '',
    'subtitle' => '',
    'image' => null,
    'badges' => [],
])

<div class="relative min-h-[300px] md:min-h-[400px] rounded-2xl overflow-hidden">
    {{-- Background gradient --}}
    <div
        class="absolute inset-0 bg-gradient-to-br from-[var(--color-primary-500)]/20 via-[var(--color-secondary-500)]/20 to-transparent">
    </div>

    {{-- Background image if provided --}}
    @if ($image)
        <img src="{{ $image }}" alt=""
            class="absolute inset-0 w-full h-full object-cover opacity-40 mix-blend-multiply">
    @endif

    {{-- Animated blobs --}}
    <div class="absolute -top-40 -right-40 w-80 h-80 bg-[var(--color-primary-500)]/10 rounded-full blur-3xl"></div>
    <div class="absolute -bottom-20 -left-20 w-60 h-60 bg-[var(--color-secondary-500)]/10 rounded-full blur-3xl"></div>

    {{-- Content --}}
    <div class="relative h-full flex flex-col justify-center px-6 md:px-12 py-12 md:py-20">
        {{-- Badges --}}
        @if (count($badges) > 0)
            <div class="flex flex-wrap gap-2 mb-4">
                @foreach ($badges as $badge)
                    <span class="inline-flex items-center font-semibold rounded-full tracking-wide px-2.5 py-1 text-xs bg-[var(--color-primary-500)]/20 text-[var(--color-primary-500)] border border-[var(--color-primary-500)]/30">
                        {{ $badge }}
                    </span>
                @endforeach
            </div>
        @endif

        {{-- Title --}}
        @if ($title)
            <h1 class="text-3xl md:text-5xl font-black text-white tracking-tight mb-3 leading-tight">
                {{ $title }}
            </h1>
        @endif

        {{-- Subtitle --}}
        @if ($subtitle)
            <p class="text-lg md:text-xl text-white/80 max-w-2xl leading-relaxed">
                {{ $subtitle }}
            </p>
        @endif

        {{-- Slot for additional content (buttons, etc) --}}
        @if ($slot->isNotEmpty())
            <div class="flex flex-wrap gap-3 mt-6">
                {{ $slot }}
            </div>
        @endif
    </div>
</div>
