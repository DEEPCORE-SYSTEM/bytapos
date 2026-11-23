@php
    $totalSpent = (float) ($stats['totalSpent'] ?? 0);
    $totalOrders = (int) ($stats['totalOrders'] ?? 0);
    $inProgress = (int) ($stats['inProgressOrders'] ?? 0);
    $totalQuotes = $quotationList->count();
@endphp

<section style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px;">
    
    {{-- Card 1: Total Compras --}}
    <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; padding: 18px 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.02); display: flex; align-items: center; justify-content: space-between;">
        <div>
            <span style="font-size: 0.75rem; font-weight: 800; color: #6c757d; text-transform: uppercase; letter-spacing: 0.05em; display: block; margin-bottom: 4px;">
                Total Comprado
            </span>
            <div style="font-size: 1.45rem; font-weight: 900; color: #1a1a1a; letter-spacing: -0.02em;">
                {{ $symbol }} {{ number_format($totalSpent, $precision) }}
            </div>
            <span style="font-size: 0.72rem; color: #00843d; font-weight: 700; display: inline-flex; align-items: center; gap: 4px; margin-top: 2px;">
                <i data-lucide="check" style="width: 12px; height: 12px;"></i> Facturación acumulada
            </span>
        </div>
        <div style="width: 44px; height: 44px; border-radius: 12px; background: #e8f5e9; color: #00843d; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <i data-lucide="wallet" style="width: 22px; height: 22px;"></i>
        </div>
    </div>

    {{-- Card 2: Total Pedidos --}}
    <div onclick="switchAccountTab('tab-orders')" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; padding: 18px 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.02); display: flex; align-items: center; justify-content: space-between; cursor: pointer; transition: all 0.2s;"
         onmouseover="this.style.borderColor='#00843d'; this.style.transform='translateY(-2px)';"
         onmouseout="this.style.borderColor='#e5e7eb'; this.style.transform='none';">
        <div>
            <span style="font-size: 0.75rem; font-weight: 800; color: #6c757d; text-transform: uppercase; letter-spacing: 0.05em; display: block; margin-bottom: 4px;">
                Mis Pedidos
            </span>
            <div style="font-size: 1.45rem; font-weight: 900; color: #1a1a1a; letter-spacing: -0.02em;">
                {{ $totalOrders }}
            </div>
            <span style="font-size: 0.72rem; color: #00843d; font-weight: 700; display: inline-flex; align-items: center; gap: 4px; margin-top: 2px;">
                Ver historial <i data-lucide="chevron-right" style="width: 12px; height: 12px;"></i>
            </span>
        </div>
        <div style="width: 44px; height: 44px; border-radius: 12px; background: #f0fdf4; color: #00843d; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <i data-lucide="package" style="width: 22px; height: 22px;"></i>
        </div>
    </div>

    {{-- Card 3: Pedidos En Proceso --}}
    <div onclick="switchAccountTab('tab-orders')" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; padding: 18px 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.02); display: flex; align-items: center; justify-content: space-between; cursor: pointer; transition: all 0.2s;"
         onmouseover="this.style.borderColor='#ff5f00'; this.style.transform='translateY(-2px)';"
         onmouseout="this.style.borderColor='#e5e7eb'; this.style.transform='none';">
        <div>
            <span style="font-size: 0.75rem; font-weight: 800; color: #6c757d; text-transform: uppercase; letter-spacing: 0.05em; display: block; margin-bottom: 4px;">
                En Preparación / Envío
            </span>
            <div style="font-size: 1.45rem; font-weight: 900; color: {{ $inProgress > 0 ? '#ff5f00' : '#1a1a1a' }}; letter-spacing: -0.02em;">
                {{ $inProgress }}
            </div>
            <span style="font-size: 0.72rem; color: {{ $inProgress > 0 ? '#ff5f00' : '#6c757d' }}; font-weight: 700; display: inline-flex; align-items: center; gap: 4px; margin-top: 2px;">
                @if($inProgress > 0)
                    <span style="width: 6px; height: 6px; border-radius: 50%; background: #ff5f00; display: inline-block;"></span>
                    Seguimiento en curso
                @else
                    Sin pedidos pendientes
                @endif
            </span>
        </div>
        <div style="width: 44px; height: 44px; border-radius: 12px; background: #fff7ed; color: #ff5f00; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <i data-lucide="truck" style="width: 22px; height: 22px;"></i>
        </div>
    </div>

    {{-- Card 4: Cotizaciones --}}
    <div onclick="switchAccountTab('tab-quotations')" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; padding: 18px 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.02); display: flex; align-items: center; justify-content: space-between; cursor: pointer; transition: all 0.2s;"
         onmouseover="this.style.borderColor='#0284c7'; this.style.transform='translateY(-2px)';"
         onmouseout="this.style.borderColor='#e5e7eb'; this.style.transform='none';">
        <div>
            <span style="font-size: 0.75rem; font-weight: 800; color: #6c757d; text-transform: uppercase; letter-spacing: 0.05em; display: block; margin-bottom: 4px;">
                Cotizaciones
            </span>
            <div style="font-size: 1.45rem; font-weight: 900; color: #1a1a1a; letter-spacing: -0.02em;">
                {{ $totalQuotes }}
            </div>
            <span style="font-size: 0.72rem; color: #0284c7; font-weight: 700; display: inline-flex; align-items: center; gap: 4px; margin-top: 2px;">
                Revisar presupuestos <i data-lucide="chevron-right" style="width: 12px; height: 12px;"></i>
            </span>
        </div>
        <div style="width: 44px; height: 44px; border-radius: 12px; background: #f0f9ff; color: #0284c7; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <i data-lucide="file-text" style="width: 22px; height: 22px;"></i>
        </div>
    </div>

</section>
