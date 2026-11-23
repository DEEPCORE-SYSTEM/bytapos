@php
    $services = $frontendData['services'] ?? [];
    $contactUrl = $frontendData['navigation']['contactUrl'] ?? '#contacto';
@endphp

@if (!empty($services))
<section style="background: #ffffff; padding: 56px 0; border-bottom: 1px solid #e2e8f0;">
    <div style="max-width: 1280px; margin: 0 auto; padding: 0 16px;">
        
        {{-- Section Header --}}
        <div style="text-align: center; margin-bottom: 40px;">
            <span style="font-size: 0.75rem; font-weight: 800; color: #0284c7; text-transform: uppercase; letter-spacing: 0.05em; display: inline-block; background: #e0f2fe; padding: 4px 14px; border-radius: 99px; margin-bottom: 8px;">
                Soluciones Integrales
            </span>
            <h2 style="font-size: 2rem; font-weight: 900; color: #1a1a1a; letter-spacing: -0.02em;">
                Servicios y Atención Especializada
            </h2>
            <p style="color: #6c757d; font-size: 0.95rem; max-width: 600px; margin: 8px auto 0;">
                Servicios integrados para acompañar la venta, presupuestos a medida y respaldo continuo.
            </p>
        </div>

        {{-- Services Cards Grid --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 24px;">
            @foreach ($services as $i => $s)
                <div style="background: #ffffff; border: 1px solid #e9ecef; border-radius: 16px; padding: 26px; display: flex; flex-direction: column; justify-content: space-between; transition: all 0.2s ease; box-shadow: 0 2px 6px rgba(0,0,0,0.02);"
                     onmouseover="this.style.borderColor='#0284c7'; this.style.boxShadow='0 10px 25px rgba(2,132,199,0.08)';"
                     onmouseout="this.style.borderColor='#e9ecef'; this.style.boxShadow='0 2px 6px rgba(0,0,0,0.02)';">
                    
                    <div>
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px;">
                            <div style="width: 48px; height: 48px; border-radius: 12px; background: #0284c7; color: #ffffff; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(2,132,199,0.25);">
                                <i data-lucide="{{ \Illuminate\Support\Str::kebab($s['icon'] ?? 'wrench') }}" style="width: 24px; height: 24px;"></i>
                            </div>
                            <span style="font-size: 1.5rem; font-weight: 900; color: #dee2e6; font-family: monospace;">
                                {{ $s['id'] }}
                            </span>
                        </div>

                        <h3 style="font-size: 1.15rem; font-weight: 800; color: #1a1a1a; margin-bottom: 8px;">
                            {{ $s['title'] }}
                        </h3>
                        <p style="font-size: 0.85rem; color: #6c757d; line-height: 1.5; margin-bottom: 16px;">
                            {{ $s['description'] ?? '' }}
                        </p>

                        @if (!empty($s['features']))
                            <ul style="list-style: none; padding: 0; margin: 0 0 24px; display: flex; flex-direction: column; gap: 8px;">
                                @foreach ($s['features'] as $f)
                                    <li style="display: flex; align-items: center; gap: 8px; font-size: 0.8rem; font-weight: 600; color: #334155;">
                                        <i data-lucide="check" style="width: 14px; height: 14px; color: #0284c7; flex-shrink: 0;"></i>
                                        <span>{{ $f }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <a href="{{ $contactUrl }}" style="text-decoration: none; font-size: 0.8rem; font-weight: 800; color: #0284c7; text-transform: uppercase; letter-spacing: 0.05em; display: inline-flex; align-items: center; gap: 6px;">
                        <span>Solicitar Información</span>
                        <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
                    </a>
                </div>
            @endforeach
        </div>

    </div>
</section>
@endif
