@php
    $benefits = [
        [
            'icon' => 'truck',
            'title' => 'Despacho a Domicilio',
            'desc' => 'Entregas rápidas y cobertura a nivel local y nacional.'
        ],
        [
            'icon' => 'store',
            'title' => 'Retiro en Tienda GRATIS',
            'desc' => 'Compra online y recoge en local sin costo adicional.'
        ],
        [
            'icon' => 'credit-card',
            'title' => 'Múltiples Medios de Pago',
            'desc' => 'Paga con Yape, Plin, Transferencia o Tarjeta.'
        ],
        [
            'icon' => 'shield-check',
            'title' => 'Compra 100% Segura',
            'desc' => 'Garantía oficial y cambio fácil asegurado.'
        ],
    ];
@endphp

{{-- ═════════════════════════════════════════════════════════════════
     BENEFITS BAR — PowerTech Service Pillars
══════════════════════════════════════════════════════════════════ --}}
<section style="background: #ffffff; border-bottom: 1px solid #e5e7eb; padding: 22px 0;">
    <div style="max-width: 1320px; margin: 0 auto; padding: 0 16px;">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px;">
            @foreach($benefits as $b)
                <div style="display: flex; align-items: center; gap: 14px;">
                    <div style="width: 44px; height: 44px; border-radius: 50%; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i data-lucide="{{ $b['icon'] }}" style="width: 22px; height: 22px;"></i>
                    </div>
                    <div>
                        <h4 style="font-size: 0.88rem; font-weight: 800; color: #1a1a1a; margin-bottom: 2px;">
                            {{ $b['title'] }}
                        </h4>
                        <p style="font-size: 0.76rem; color: #6c757d; line-height: 1.35; margin: 0;">
                            {{ $b['desc'] }}
                        </p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
