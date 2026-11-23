@php
    $biz = $frontendData['business'] ?? [];
    $nav = $frontendData['navigation'] ?? [];
    $catalogUrl = $nav['catalogUrl'] ?? '#';
@endphp

<section style="display: flex; flex-direction: column; gap: 16px;">
    
    {{-- Section Header --}}
    <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 18px; padding: 22px 24px; box-shadow: 0 4px 16px rgba(0,0,0,0.02); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;">
        <div>
            <div style="display: flex; align-items: center; gap: 8px;">
                <h2 style="font-size: 1.35rem; font-weight: 900; color: #1a1a1a; margin: 0; letter-spacing: -0.01em;">
                    Mis Cotizaciones
                </h2>
                <span style="background: #f0f9ff; color: #0284c7; font-size: 0.75rem; font-weight: 900; padding: 3px 10px; border-radius: 99px;">
                    {{ $quotationList->count() }} {{ $quotationList->count() === 1 ? 'cotización' : 'cotizaciones' }}
                </span>
            </div>
            <p style="font-size: 0.82rem; color: #6c757d; margin: 4px 0 0;">
                Presupuestos personalizados solicitados desde la tienda online{{ !empty($aiInstalled) ? ' o Visión IA' : '' }}.
            </p>
        </div>

        <a href="{{ $catalogUrl }}" style="background: #f8f9fa; border: 1px solid #dee2e6; color: #212529; font-weight: 800; font-size: 0.8rem; padding: 9px 18px; border-radius: 99px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s;"
           onmouseover="this.style.background='#f0f9ff'; this.style.borderColor='#0284c7'; this.style.color='#0284c7';"
           onmouseout="this.style.background='#f8f9fa'; this.style.borderColor='#dee2e6'; this.style.color='#212529';">
            <i data-lucide="plus-circle" style="width: 15px; height: 15px;"></i>
            <span>Solicitar Cotización</span>
        </a>
    </div>

    {{-- Quotations List --}}
    @forelse($quotationList as $quotation)
        <article style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 18px; padding: 22px 24px; box-shadow: 0 4px 16px rgba(0,0,0,0.02); transition: all 0.2s;"
                 onmouseover="this.style.borderColor='#cbd5e1'; this.style.boxShadow='0 8px 24px rgba(0,0,0,0.05)';"
                 onmouseout="this.style.borderColor='#e5e7eb'; this.style.boxShadow='0 4px 16px rgba(0,0,0,0.02)';">
            
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;">
                <div>
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <strong style="font-size: 1.05rem; font-weight: 900; color: #1a1a1a;">
                            Cotización {{ $quotation->invoice_no ?: '#'.$quotation->id }}
                        </strong>
                        <span style="background: #fffbeb; color: #92400e; border: 1px solid #fde68a; font-size: 0.72rem; font-weight: 900; padding: 3px 10px; border-radius: 99px; text-transform: uppercase;">
                            Vigente / Pendiente
                        </span>
                    </div>
                    <span style="font-size: 0.78rem; color: #64748b; margin-top: 3px; display: block;">
                        Generada el {{ \Carbon\Carbon::parse($quotation->transaction_date)->format('d/m/Y H:i') }}
                    </span>
                </div>

                {{-- Price & Actions --}}
                <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                    <div style="text-align: right; margin-right: 8px;">
                        <span style="font-size: 0.7rem; color: #64748b; font-weight: 700; text-transform: uppercase; display: block;">Monto Cotizado</span>
                        <strong style="font-size: 1.25rem; font-weight: 900; color: #1a1a1a;">
                            {{ $symbol }} {{ number_format((float) $quotation->final_total, $precision) }}
                        </strong>
                    </div>

                    @if(!empty($quotation->invoice_token))
                        <a href="{{ route('show_quote', ['token' => $quotation->invoice_token]) }}" target="_blank"
                           style="background: #ffffff; border: 1.5px solid #dee2e6; color: #1e293b; padding: 9px 16px; border-radius: 99px; font-weight: 800; font-size: 0.78rem; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s;"
                           onmouseover="this.style.background='#f8fafc'; this.style.borderColor='#94a3b8';"
                           onmouseout="this.style.background='#ffffff'; this.style.borderColor='#dee2e6';">
                            <i data-lucide="file-text" style="width: 14px; height: 14px;"></i>
                            <span>Ver PDF / Documento</span>
                        </a>
                    @endif

                    <form action="{{ route('ecommerce.quote.continue', [request()->route('business_id'), request()->route('location_id'), $quotation->id]) }}" method="POST" style="margin: 0;">
                        @csrf
                        <button type="submit" 
                                style="background: #00843d; color: #ffffff; border: none; padding: 10px 20px; border-radius: 99px; font-weight: 800; font-size: 0.8rem; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(0,132,61,0.22); transition: background 0.2s;"
                                onmouseover="this.style.background='#006d32'" onmouseout="this.style.background='#00843d'">
                            <i data-lucide="shopping-cart" style="width: 15px; height: 15px;"></i>
                            <span>Continuar Compra</span>
                        </button>
                    </form>
                </div>
            </div>

        </article>
    @empty
        {{-- Empty State --}}
        <div style="background: #ffffff; border: 2px dashed #cbd5e1; border-radius: 18px; padding: 48px 24px; text-align: center;">
            <div style="width: 64px; height: 64px; border-radius: 50%; background: #f8fafc; border: 1px solid #e2e8f0; color: #94a3b8; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                <i data-lucide="file-plus" style="width: 32px; height: 32px;"></i>
            </div>
            <h3 style="font-size: 1.15rem; font-weight: 900; color: #1e293b; margin: 0 0 6px;">
                Aún no tienes cotizaciones registradas
            </h3>
            <p style="font-size: 0.85rem; color: #64748b; max-width: 440px; margin: 0 auto 20px; line-height: 1.5;">
                Si necesitas precios por volumen, compras corporativas o proyectos a medida, puedes solicitar una cotización directa desde el carrito.
            </p>
            <a href="{{ $catalogUrl }}" style="background: #00843d; color: #ffffff; font-size: 0.82rem; font-weight: 900; text-transform: uppercase; letter-spacing: 0.05em; padding: 12px 28px; border-radius: 99px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 12px rgba(0,132,61,0.22);">
                <i data-lucide="shopping-bag" style="width: 16px; height: 16px;"></i>
                <span>Ver Productos Disponibles</span>
            </a>
        </div>
    @endforelse

</section>
