@php
    $ai = $frontendData['ai'] ?? [];
    $aiSupportEnabled = !empty($ai['installed']) && !empty($ai['supportEnabled']);
    $aiVisionEnabled = !empty($ai['installed']) && !empty($ai['visionEnabled']);
    $visionUrl = $aiVisionEnabled ? route('ecommerce.storefront.vision-ia', request()->route()->parameters()) : '#';
    $soporteUrl = $aiSupportEnabled ? route('ecommerce.storefront.soporte-ia', request()->route()->parameters()) : '#';
@endphp

@if($aiSupportEnabled || $aiVisionEnabled)
<section style="background: #ffffff; padding: 48px 0; border-bottom: 1px solid #e5e7eb;">
    <div style="max-width: 1320px; margin: 0 auto; padding: 0 16px;">
        
        <div style="text-align: center; margin-bottom: 36px;">
            <span style="font-size: 0.75rem; font-weight: 800; color: #0284c7; text-transform: uppercase; letter-spacing: 0.05em; display: inline-block; background: #e0f2fe; padding: 5px 16px; border-radius: 99px; margin-bottom: 8px;">
                Tecnología e Innovación
            </span>
            <h2 style="font-size: 2rem; font-weight: 900; color: #1a1a1a; letter-spacing: -0.02em;">
                Compra Asistida con Inteligencia Artificial
            </h2>
            <p style="color: #6c757d; font-size: 0.95rem; max-width: 600px; margin: 8px auto 0;">
                Asistencia inmediata 24/7 y reconocimiento visual para encontrar exactamente lo que necesitas en la tienda.
            </p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 24px;">
            
            {{-- AI Support Card --}}
            @if($aiSupportEnabled)
            <div style="background: #ffffff; border: 1px solid #e9ecef; border-radius: 16px; padding: 28px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); display: flex; flex-direction: column; justify-content: space-between; transition: all 0.2s;"
                 onmouseover="this.style.borderColor='#0284c7'; this.style.boxShadow='0 10px 25px rgba(2,132,199,0.08)';"
                 onmouseout="this.style.borderColor='#e9ecef'; this.style.boxShadow='0 4px 15px rgba(0,0,0,0.03)';">
                <div>
                    <div style="width: 52px; height: 52px; border-radius: 14px; background: #0284c7; color: #ffffff; display: flex; align-items: center; justify-content: center; margin-bottom: 18px; box-shadow: 0 4px 12px rgba(2,132,199,0.25);">
                        <i data-lucide="bot" style="width: 26px; height: 26px;"></i>
                    </div>
                    <span style="background: #e0f2fe; color: #0369a1; padding: 4px 12px; border-radius: 99px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em;">
                        Atención 24/7
                    </span>
                    <h3 style="font-size: 1.3rem; font-weight: 800; color: #1a1a1a; margin-top: 10px;">Chat de Asistencia IA</h3>
                    <p style="font-size: 0.85rem; color: #6c757d; margin-top: 8px; line-height: 1.5;">
                        Resuelve dudas sobre stock, envíos o especificaciones de productos con respuestas instantáneas.
                    </p>

                    <ul style="margin-top: 18px; display: flex; flex-direction: column; gap: 8px; font-size: 0.8rem; color: #334155; font-weight: 600; list-style: none; padding: 0;">
                        <li style="display: flex; align-items: center; gap: 8px;">
                            <i data-lucide="check-circle" style="width: 16px; height: 16px; color: #0284c7;"></i>
                            <span>Atención inmediata las 24 horas</span>
                        </li>
                        <li style="display: flex; align-items: center; gap: 8px;">
                            <i data-lucide="check-circle" style="width: 16px; height: 16px; color: #0284c7;"></i>
                            <span>Orientación sobre productos y pedidos online</span>
                        </li>
                    </ul>
                </div>

                <a href="{{ $soporteUrl }}" style="background: #0284c7; color: #ffffff; font-weight: 900; font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.05em; padding: 13px 24px; border-radius: 99px; text-decoration: none; text-align: center; display: inline-flex; align-items: center; justify-content: center; gap: 8px; margin-top: 24px; transition: background 0.2s;" onmouseover="this.style.background='#0369a1'" onmouseout="this.style.background='#0284c7'">
                    <i data-lucide="message-square" style="width: 16px; height: 16px;"></i>
                    Abrir Asistente IA
                </a>
            </div>
            @endif

            {{-- Vision AI Card --}}
            @if($aiVisionEnabled)
            <div style="background: #ffffff; border: 1px solid #e9ecef; border-radius: 16px; padding: 28px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); display: flex; flex-direction: column; justify-content: space-between; transition: all 0.2s;"
                 onmouseover="this.style.borderColor='#f97316'; this.style.boxShadow='0 10px 25px rgba(255,95,0,0.08)';"
                 onmouseout="this.style.borderColor='#e9ecef'; this.style.boxShadow='0 4px 15px rgba(0,0,0,0.03)';">
                <div>
                    <div style="width: 52px; height: 52px; border-radius: 14px; background: #f97316; color: #ffffff; display: flex; align-items: center; justify-content: center; margin-bottom: 18px; box-shadow: 0 4px 12px rgba(255,95,0,0.25);">
                        <i data-lucide="camera" style="width: 26px; height: 26px;"></i>
                    </div>
                    <span style="background: #fff3e0; color: #e65100; padding: 4px 12px; border-radius: 99px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em;">
                        Búsqueda Visual
                    </span>
                    <h3 style="font-size: 1.3rem; font-weight: 800; color: #1a1a1a; margin-top: 10px;">Escáner de Visión IA</h3>
                    <p style="font-size: 0.85rem; color: #6c757d; margin-top: 8px; line-height: 1.5;">
                        Sube una foto de cualquier producto, pieza o artículo para identificarlo al instante en nuestra tienda.
                    </p>

                    <ul style="margin-top: 18px; display: flex; flex-direction: column; gap: 8px; font-size: 0.8rem; color: #334155; font-weight: 600; list-style: none; padding: 0;">
                        <li style="display: flex; align-items: center; gap: 8px;">
                            <i data-lucide="check-circle" style="width: 16px; height: 16px; color: #f97316;"></i>
                            <span>Búsqueda por fotografía o captura</span>
                        </li>
                        <li style="display: flex; align-items: center; gap: 8px;">
                            <i data-lucide="check-circle" style="width: 16px; height: 16px; color: #f97316;"></i>
                            <span>Identificación rápida de artículos y accesorios</span>
                        </li>
                    </ul>
                </div>

                <a href="{{ $visionUrl }}" style="background: #f97316; color: #ffffff; font-weight: 900; font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.05em; padding: 13px 24px; border-radius: 99px; text-decoration: none; text-align: center; display: inline-flex; align-items: center; justify-content: center; gap: 8px; margin-top: 24px; transition: background 0.2s;" onmouseover="this.style.background='#e65100'" onmouseout="this.style.background='#f97316'">
                    <i data-lucide="scan" style="width: 16px; height: 16px;"></i>
                    Abrir Escáner Visión
                </a>
            </div>
            @endif

        </div>

    </div>
</section>
@endif
