@php
    $categories = $frontendData['categories'] ?? [];
    $catalogUrl = $frontendData['navigation']['catalogUrl'] ?? '#';
@endphp

@if (!empty($categories))
{{-- ═════════════════════════════════════════════════════════════════
     CATEGORIES — PowerTech Circular Category Bubbles
══════════════════════════════════════════════════════════════════ --}}
<section style="background: #ffffff; padding: 36px 0 32px; border-bottom: 1px solid #e5e7eb;">
    <div style="max-width: 1320px; margin: 0 auto; padding: 0 16px;">
        
        {{-- Section Header --}}
        <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 22px; flex-wrap: wrap; gap: 12px;">
            <div>
                <span style="font-size: 0.75rem; font-weight: 800; color: #0284c7; text-transform: uppercase; letter-spacing: 0.06em; display: block; margin-bottom: 3px;">
                    Departamentos
                </span>
                <h2 style="font-size: 1.6rem; font-weight: 900; color: #1a1a1a; letter-spacing: -0.02em;">
                    Compra por Categoría
                </h2>
            </div>
            <a href="{{ $catalogUrl }}" style="font-size: 0.82rem; font-weight: 800; color: #0284c7; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; transition: color 0.15s;" onmouseover="this.style.color='#0369a1'" onmouseout="this.style.color='#0284c7'">
                <span>Ver todos los departamentos</span>
                <i data-lucide="chevron-right" style="width: 16px; height: 16px;"></i>
            </a>
        </div>

        {{-- PowerTech Circular Category Carousel / Grid --}}
        <div style="display: flex; gap: 18px; overflow-x: auto; padding: 6px 2px 14px; scrollbar-width: none;">
            @foreach ($categories as $i => $cat)
                @php
                    $iconName = \Illuminate\Support\Str::kebab($cat['icon'] ?? 'package');
                @endphp
                <a href="{{ $cat['url'] ?? ($catalogUrl.'?category_id='.$cat['id']) }}" 
                   style="display: flex; flex-direction: column; align-items: center; text-align: center; text-decoration: none; flex-shrink: 0; width: 110px; transition: transform 0.2s ease;"
                   onmouseover="this.style.transform='translateY(-4px)';"
                   onmouseout="this.style.transform='none';">
                    
                    {{-- Circular Bubble (PowerTech Style) --}}
                    <div style="width: 78px; height: 78px; border-radius: 50%; background: #f8f9fa; border: 2px solid #e9ecef; display: flex; align-items: center; justify-content: center; margin-bottom: 10px; transition: all 0.2s ease; box-shadow: 0 2px 6px rgba(0,0,0,0.03);"
                         onmouseover="this.style.borderColor='#0284c7'; this.style.boxShadow='0 0 0 3px rgba(2,132,199,0.18)'; this.style.background='#ffffff';"
                         onmouseout="this.style.borderColor='#e9ecef'; this.style.boxShadow='0 2px 6px rgba(0,0,0,0.03)'; this.style.background='#f8f9fa';">
                        @if(!empty($cat['imageUrl']))
                            <img src="{{ $cat['imageUrl'] }}" alt="{{ $cat['name'] }}" style="width: 48px; height: 48px; object-fit: contain; border-radius: 50%;">
                        @else
                            <i data-lucide="{{ $iconName }}" style="width: 32px; height: 32px; color: #0284c7;"></i>
                        @endif
                    </div>

                    {{-- Category Label --}}
                    <span style="font-size: 0.82rem; font-weight: 700; color: #212529; line-height: 1.25; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; min-height: 2em;">
                        {{ $cat['name'] }}
                    </span>

                </a>
            @endforeach
        </div>

    </div>
</section>
@endif
