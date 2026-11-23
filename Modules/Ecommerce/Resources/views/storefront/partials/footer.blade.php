@php
    $homeUrl    = $frontendData['navigation']['homeUrl'] ?? url('/');
    $catalogUrl = $frontendData['navigation']['catalogUrl'] ?? url('/catalogo');
    $ai = $frontendData['ai'] ?? [];
    $aiSupportEnabled = !empty($ai['installed']) && !empty($ai['supportEnabled']);
    $aiVisionEnabled = !empty($ai['installed']) && !empty($ai['visionEnabled']);
    $contactUrl = $frontendData['navigation']['contactUrl'] ?? url('/contacto');
    $customer   = $frontendData['customer'] ?? [];
    $biz        = $frontendData['business'] ?? [];
    $contactPhone = $biz['contactPhone'] ?? ($biz['whatsAppLabel'] ?? null);
    $contactPhoneUrl = $biz['contactPhoneUrl'] ?? ($biz['whatsAppUrl'] ?? null);
    $contactEmail = $biz['contactEmail'] ?? null;
    $brandName  = $biz['name'] ?? 'Tienda Online';
    $facebookUrl = $biz['facebookUrl'] ?? null;
    $footerCats = $frontendData['footerCategories'] ?? [];

    $navLinks = [
        ['n' => 'Inicio', 'l' => $homeUrl],
        ['n' => '🔥 Ofertas del Día', 'l' => $catalogUrl . '?ofertas=1'],
        ['n' => 'Todos los Productos', 'l' => $catalogUrl],
        ['n' => 'Seguimiento de Pedidos', 'l' => !empty($customer['authenticated']) ? ($customer['accountUrl'] ?? '#') : ($customer['loginUrl'] ?? '#')],
        ['n' => 'Contacto y Ayuda', 'l' => $contactUrl],
    ];

    if ($aiSupportEnabled || $aiVisionEnabled) {
        $navLinks[] = [
            'n' => $aiSupportEnabled ? 'Asistente Virtual IA' : 'Buscador Visual IA',
            'l' => $aiSupportEnabled
                ? route('ecommerce.storefront.soporte-ia', request()->route()->parameters())
                : route('ecommerce.storefront.vision-ia', request()->route()->parameters()),
        ];
    }
@endphp

{{-- ═════════════════════════════════════════════════════════════════
     FOOTER — Estilo PowerTech Retail Standard
══════════════════════════════════════════════════════════════════ --}}
<footer style="background: #111827; color: #9ca3af; font-size: 0.875rem; border-top: 4px solid #0284c7;">

    {{-- 1. Newsletter Strip --}}
    <div style="background: #1f2937; border-bottom: 1px solid #374151; padding: 28px 0;">
        <div style="max-width: 1320px; margin: 0 auto; padding: 0 16px;">
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 20px;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <div style="width: 44px; height: 44px; border-radius: 50%; background: rgba(2,132,199,0.15); border: 1px solid rgba(2,132,199,0.3); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i data-lucide="mail" style="width: 22px; height: 22px; color: #0284c7;"></i>
                    </div>
                    <div>
                        <h4 style="font-size: 1rem; font-weight: 800; color: #ffffff; margin: 0; letter-spacing: -0.01em;">
                            ¡Suscríbete a nuestras ofertas exclusivas!
                        </h4>
                        <p style="font-size: 0.8rem; color: #9ca3af; margin: 2px 0 0;">
                            Recibe descuentos especiales, promociones de temporada y novedades directamente en tu email.
                        </p>
                    </div>
                </div>

                <form onsubmit="event.preventDefault(); alert('¡Gracias por suscribirte!');" style="display: flex; gap: 8px; width: 100%; max-width: 440px;">
                    <input type="email" placeholder="Ingresa tu correo electrónico..." required
                           style="flex: 1; padding: 10px 16px; border-radius: 99px; background: #111827; border: 1px solid #4b5563; color: #ffffff; font-size: 0.85rem; outline: none;"
                           onfocus="this.style.borderColor='#0284c7'" onblur="this.style.borderColor='#4b5563'">
                    <button type="submit"
                            style="padding: 10px 22px; border-radius: 99px; background: #0284c7; color: #ffffff; font-size: 0.85rem; font-weight: 700; border: none; cursor: pointer; white-space: nowrap; transition: background 0.2s;"
                            onmouseover="this.style.background='#0369a1'" onmouseout="this.style.background='#0284c7'">
                        Suscribirme
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- 2. Core Service Pillars (Assurance Bar) --}}
    <div style="border-bottom: 1px solid #1f2937; padding: 24px 0; background: #0f172a;">
        <div style="max-width: 1320px; margin: 0 auto; padding: 0 16px;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 42px; height: 42px; border-radius: 50%; background: rgba(2,132,199,0.12); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i data-lucide="shield-check" style="width: 22px; height: 22px; color: #0284c7;"></i>
                    </div>
                    <div>
                        <h4 style="font-size: 0.85rem; font-weight: 800; color: #ffffff; margin: 0;">Compra 100% Segura</h4>
                        <p style="font-size: 0.75rem; color: #9ca3af; margin: 2px 0 0;">Garantía oficial en tus compras</p>
                    </div>
                </div>

                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 42px; height: 42px; border-radius: 50%; background: rgba(2,132,199,0.12); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i data-lucide="truck" style="width: 22px; height: 22px; color: #0284c7;"></i>
                    </div>
                    <div>
                        <h4 style="font-size: 0.85rem; font-weight: 800; color: #ffffff; margin: 0;">Despacho a Domicilio</h4>
                        <p style="font-size: 0.75rem; color: #9ca3af; margin: 2px 0 0;">Envíos rápidos y seguros</p>
                    </div>
                </div>

                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 42px; height: 42px; border-radius: 50%; background: rgba(2,132,199,0.12); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i data-lucide="store" style="width: 22px; height: 22px; color: #0284c7;"></i>
                    </div>
                    <div>
                        <h4 style="font-size: 0.85rem; font-weight: 800; color: #ffffff; margin: 0;">Retiro en Tienda GRATIS</h4>
                        <p style="font-size: 0.75rem; color: #9ca3af; margin: 2px 0 0;">Recoge sin costo adicional</p>
                    </div>
                </div>

                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 42px; height: 42px; border-radius: 50%; background: rgba(2,132,199,0.12); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i data-lucide="message-circle" style="width: 22px; height: 22px; color: #0284c7;"></i>
                    </div>
                    <div>
                        <h4 style="font-size: 0.85rem; font-weight: 800; color: #ffffff; margin: 0;">Atención Inmediata</h4>
                        <p style="font-size: 0.75rem; color: #9ca3af; margin: 2px 0 0;">Asesoría directa vía WhatsApp</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 3. Main Footer Columns --}}
    <div style="max-width: 1320px; margin: 0 auto; padding: 48px 16px 36px;">
        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 40px;">

            {{-- Column 1: Brand & Contact Info --}}
            <div style="max-width: 480px;">
                <a href="{{ $homeUrl }}" style="text-decoration: none; display: inline-flex; align-items: center; gap: 10px; margin-bottom: 14px;">
                    @if(!empty($biz['logo']))
                        <img src="{{ $biz['logo'] }}" alt="{{ $brandName }}" style="max-height: 42px; width: auto; object-fit: contain;">
                    @else
                        <div style="width: 36px; height: 36px; border-radius: 8px; background: #0284c7; color: #ffffff; display: flex; align-items: center; justify-content: center; font-weight: 900;">
                            <i data-lucide="shopping-bag" style="width: 20px; height: 20px;"></i>
                        </div>
                        <span style="font-size: 1.25rem; font-weight: 900; color: #ffffff; letter-spacing: -0.02em;">
                            {{ $brandName }}
                        </span>
                    @endif
                </a>
                <p style="font-size: 0.85rem; line-height: 1.6; color: #9ca3af; margin: 0 0 18px; max-width: 420px;">
                    {{ $biz['subtitle'] ?? 'Tu tienda en línea oficial de confianza con los mejores precios online, despacho a domicilio y atención personalizada.' }}
                </p>

                {{-- Social & Communication Icons --}}
                <div style="display: flex; gap: 10px; align-items: center;">
                    @if(!empty($facebookUrl))
                        <a href="{{ $facebookUrl }}" target="_blank" rel="noopener noreferrer" title="Facebook"
                           style="width: 38px; height: 38px; border-radius: 50%; background: #1f2937; border: 1px solid #374151; display: flex; align-items: center; justify-content: center; color: #d1d5db; text-decoration: none; transition: all 0.2s;"
                           onmouseover="this.style.background='#0284c7'; this.style.borderColor='#0284c7'; this.style.color='#ffffff';"
                           onmouseout="this.style.background='#1f2937'; this.style.borderColor='#374151'; this.style.color='#d1d5db';">
                            <i data-lucide="facebook" style="width: 18px; height: 18px;"></i>
                        </a>
                    @endif
                    @if(!empty($contactPhoneUrl))
                        <a href="{{ $contactPhoneUrl }}" target="_blank" title="WhatsApp"
                           style="width: 38px; height: 38px; border-radius: 50%; background: #1f2937; border: 1px solid #374151; display: flex; align-items: center; justify-content: center; color: #25d366; text-decoration: none; transition: all 0.2s;"
                           onmouseover="this.style.background='#25d366'; this.style.borderColor='#25d366'; this.style.color='#ffffff';"
                           onmouseout="this.style.background='#1f2937'; this.style.borderColor='#374151'; this.style.color='#25d366';">
                            <i data-lucide="message-circle" style="width: 18px; height: 18px;"></i>
                        </a>
                    @endif
                    @if(!empty($contactEmail))
                        <a href="mailto:{{ $contactEmail }}" title="Email"
                           style="width: 38px; height: 38px; border-radius: 50%; background: #1f2937; border: 1px solid #374151; display: flex; align-items: center; justify-content: center; color: #d1d5db; text-decoration: none; transition: all 0.2s;"
                           onmouseover="this.style.background='#0284c7'; this.style.borderColor='#0284c7'; this.style.color='#ffffff';"
                           onmouseout="this.style.background='#1f2937'; this.style.borderColor='#374151'; this.style.color='#d1d5db';">
                            <i data-lucide="mail" style="width: 18px; height: 18px;"></i>
                        </a>
                    @endif
                </div>
            </div>

            {{-- Column 2: Contact and Customer Support --}}
            <div>
                <h4 style="font-size: 0.8rem; font-weight: 800; color: #ffffff; text-transform: uppercase; letter-spacing: 0.08em; margin: 0 0 16px;">
                    Servicio al Cliente
                </h4>
                <ul style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 12px; font-size: 0.85rem;">
                    @if(!empty($biz['address']))
                        <li style="display: flex; gap: 10px; align-items: flex-start;">
                            <i data-lucide="map-pin" style="width: 16px; height: 16px; color: #0284c7; flex-shrink: 0; margin-top: 2px;"></i>
                            <span style="color: #9ca3af; line-height: 1.4;">{{ $biz['address'] }}</span>
                        </li>
                    @endif
                    @if(!empty($contactPhone))
                        <li style="display: flex; gap: 10px; align-items: center;">
                            <i data-lucide="phone" style="width: 16px; height: 16px; color: #0284c7; flex-shrink: 0;"></i>
                            @if(!empty($contactPhoneUrl))
                                <a href="{{ $contactPhoneUrl }}" target="_blank" style="color: #ffffff; text-decoration: none; font-weight: 700;" onmouseover="this.style.color='#0284c7'" onmouseout="this.style.color='#ffffff'">
                                    {{ $contactPhone }}
                                </a>
                            @else
                                <span style="color: #ffffff; font-weight: 700;">{{ $contactPhone }}</span>
                            @endif
                        </li>
                    @endif
                    @if(!empty($contactEmail))
                        <li style="display: flex; gap: 10px; align-items: center;">
                            <i data-lucide="mail" style="width: 16px; height: 16px; color: #0284c7; flex-shrink: 0;"></i>
                            <a href="mailto:{{ $contactEmail }}" style="color: #9ca3af; text-decoration: none;" onmouseover="this.style.color='#ffffff'" onmouseout="this.style.color='#9ca3af'">
                                {{ $contactEmail }}
                            </a>
                        </li>
                    @endif
                    <li style="display: flex; gap: 10px; align-items: center;">
                        <i data-lucide="clock" style="width: 16px; height: 16px; color: #0284c7; flex-shrink: 0;"></i>
                        <span style="color: #9ca3af;">Lunes a Sábado: 8:00 AM - 7:00 PM</span>
                    </li>
                </ul>
            </div>

        </div>

        {{-- 4. Bottom Copyright, Payment Badges & Legal --}}
        <div style="border-top: 1px solid #1f2937; margin-top: 40px; padding-top: 24px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 16px; font-size: 0.75rem; color: #6b7280;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span>
                    © {{ date('Y') }} <strong style="color: #d1d5db; font-weight: 700;">{{ $brandName }}</strong>. Todos los derechos reservados. Tienda Oficial Online.
                </span>
            </div>

            {{-- Payment Badges --}}
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <span style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 700; color: #9ca3af; margin-right: 2px;">Medios de Pago:</span>
                <span style="padding: 3px 10px; border-radius: 4px; background: #1f2937; border: 1px solid #374151; color: #ffffff; font-weight: 700; font-size: 0.7rem;">Visa / MC</span>
                <span style="padding: 3px 10px; border-radius: 4px; background: #1f2937; border: 1px solid #374151; color: #ffffff; font-weight: 700; font-size: 0.7rem;">Yape</span>
                <span style="padding: 3px 10px; border-radius: 4px; background: #1f2937; border: 1px solid #374151; color: #ffffff; font-weight: 700; font-size: 0.7rem;">Plin</span>
                <span style="padding: 3px 10px; border-radius: 4px; background: #1f2937; border: 1px solid #374151; color: #ffffff; font-weight: 700; font-size: 0.7rem;">Transferencia</span>
                <span style="padding: 3px 10px; border-radius: 4px; background: #1f2937; border: 1px solid #374151; color: #ffffff; font-weight: 700; font-size: 0.7rem;">Contraentrega</span>
            </div>

            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 12px; flex-wrap: wrap;">
                <a href="{{ url('/libro-de-reclamaciones') }}" style="display: inline-flex; align-items: center; gap: 6px; color: #9ca3af; text-decoration: none; font-weight: 600;" onmouseover="this.style.color='#ffffff'" onmouseout="this.style.color='#9ca3af'">
                    <i data-lucide="book-open" style="width: 14px; height: 14px; color: #0284c7;"></i>
                    <span>Libro de Reclamaciones</span>
                </a>
                <a href="{{ route('legal.terms') }}" style="color: #9ca3af; text-decoration: none;" onmouseover="this.style.color='#ffffff'" onmouseout="this.style.color='#9ca3af'">Términos del sistema</a>
                <a href="{{ route('legal.privacy') }}" style="color: #9ca3af; text-decoration: none;" onmouseover="this.style.color='#ffffff'" onmouseout="this.style.color='#9ca3af'">Privacidad y datos</a>
                <a href="{{ route('legal.cookies') }}" style="color: #9ca3af; text-decoration: none;" onmouseover="this.style.color='#ffffff'" onmouseout="this.style.color='#9ca3af'">Cookies</a>
                <a href="{{ route('legal.ai') }}" style="color: #9ca3af; text-decoration: none;" onmouseover="this.style.color='#ffffff'" onmouseout="this.style.color='#9ca3af'">Uso de IA</a>
                <button type="button" data-cookie-open hidden
                    style="padding:0;border:0;background:transparent;color:#9ca3af;text-decoration:underline;cursor:pointer;font:inherit;"
                    onmouseover="this.style.color='#ffffff'" onmouseout="this.style.color='#9ca3af'">
                    Preferencias de cookies
                </button>
                <noscript><span>Las preferencias opcionales están desactivadas.</span></noscript>
            </div>
        </div>
    </div>
</footer>
