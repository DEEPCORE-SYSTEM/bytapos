@php
    $biz = $frontendData['business'] ?? [];
    $nav = $frontendData['navigation'] ?? [];
    $catalogUrl = $nav['catalogUrl'] ?? '#';
    $logoutUrl = $customer['logoutUrl'] ?? '#';
    $customerInitial = strtoupper(substr($customer['name'] ?? 'C', 0, 1));
@endphp

<section style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 18px; padding: 24px 28px; box-shadow: 0 4px 16px rgba(0,0,0,0.03); position: relative; overflow: hidden; border-left: 5px solid #00843d !important;">
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 20px;">
        
        {{-- Left: Customer Avatar & Details --}}
        <div style="display: flex; align-items: center; gap: 18px; min-width: 260px;">
            <div style="width: 64px; height: 64px; border-radius: 50%; background: #00843d; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 1.6rem; font-weight: 900; box-shadow: 0 4px 14px rgba(0,132,61,0.28); flex-shrink: 0;">
                {{ $customerInitial }}
            </div>
            <div>
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 4px;">
                    <span style="font-size: 0.72rem; font-weight: 800; color: #00843d; text-transform: uppercase; letter-spacing: 0.08em; background: #e8f5e9; padding: 2px 10px; border-radius: 99px; border: 1px solid #c8e6c9;">
                        Portal Clientes
                    </span>
                    <span style="font-size: 0.72rem; font-weight: 700; color: #6c757d; display: inline-flex; align-items: center; gap: 4px;">
                        <i data-lucide="shield-check" style="width: 14px; height: 14px; color: #00843d;"></i>
                        Cuenta Verificada
                    </span>
                </div>
                <h1 style="font-size: 1.65rem; font-weight: 900; color: #1a1a1a; margin: 0; line-height: 1.2; letter-spacing: -0.02em;">
                    ¡Hola, {{ $customer['name'] ?? 'Cliente' }}!
                </h1>
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 14px; margin-top: 6px; font-size: 0.82rem; color: #6c757d;">
                    @if(!empty($customer['email']))
                        <span style="display: inline-flex; align-items: center; gap: 5px;">
                            <i data-lucide="mail" style="width: 14px; height: 14px; color: #00843d;"></i>
                            {{ $customer['email'] }}
                        </span>
                    @endif
                    @if(!empty($customer['phone']))
                        <span style="display: inline-flex; align-items: center; gap: 5px;">
                            <i data-lucide="phone" style="width: 14px; height: 14px; color: #00843d;"></i>
                            {{ $customer['phone'] }}
                        </span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Right: Quick Action Buttons --}}
        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <a href="{{ $catalogUrl }}" 
               style="background: #00843d; color: #ffffff; padding: 11px 22px; border-radius: 99px; font-weight: 800; font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.04em; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 12px rgba(0,132,61,0.22); transition: background 0.2s;"
               onmouseover="this.style.background='#006d32'" onmouseout="this.style.background='#00843d'">
                <i data-lucide="shopping-bag" style="width: 16px; height: 16px;"></i>
                <span>Ir a la Tienda</span>
            </a>

            <form action="{{ $logoutUrl }}" method="POST" style="margin: 0;">
                @csrf
                <button type="submit" 
                        style="background: #ffffff; border: 1.5px solid #dee2e6; color: #dc2626; padding: 10px 18px; border-radius: 99px; font-weight: 800; font-size: 0.82rem; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s;"
                        onmouseover="this.style.background='#fef2f2'; this.style.borderColor='#f87171';"
                        onmouseout="this.style.background='#ffffff'; this.style.borderColor='#dee2e6';">
                    <i data-lucide="log-out" style="width: 16px; height: 16px;"></i>
                    <span>Cerrar Sesión</span>
                </button>
            </form>
        </div>

    </div>
</section>
