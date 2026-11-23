@php
    $biz = $frontendData['business'] ?? [];
    $totalOrders = (int) ($stats['totalOrders'] ?? 0);
    $totalQuotes = $quotationList->count();
    $whatsAppUrl = $biz['whatsAppUrl'] ?? null;
    $whatsAppLabel = $biz['whatsAppLabel'] ?? ($biz['contactPhone'] ?? null);
@endphp

<aside style="display: flex; flex-direction: column; gap: 16px;">
    
    {{-- Navigation Menu (Desktop Sidebar) --}}
    <nav style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 18px; padding: 12px; box-shadow: 0 4px 16px rgba(0,0,0,0.02);" aria-label="Navegación de Mi Cuenta">
        <div style="font-size: 0.72rem; font-weight: 800; color: #6c757d; text-transform: uppercase; letter-spacing: 0.08em; padding: 8px 12px 6px;">
            Mi Cuenta
        </div>

        <div style="display: flex; flex-direction: column; gap: 4px;">
            
            {{-- 1. Resumen --}}
            <button type="button" 
                    data-account-tab="tab-overview" 
                    onclick="switchAccountTab('tab-overview')"
                    class="account-nav-btn active-tab"
                    style="display: flex; align-items: center; justify-content: space-between; width: 100%; border: none; background: transparent; padding: 11px 14px; border-radius: 12px; font-size: 0.85rem; font-weight: 800; text-align: left; cursor: pointer; transition: all 0.2s;">
                <span style="display: flex; align-items: center; gap: 10px;">
                    <i data-lucide="layout-dashboard" style="width: 17px; height: 17px;"></i>
                    <span>Resumen</span>
                </span>
                <i data-lucide="chevron-right" style="width: 15px; height: 15px; opacity: 0.6;"></i>
            </button>

            {{-- 2. Mis Pedidos --}}
            <button type="button" 
                    data-account-tab="tab-orders" 
                    onclick="switchAccountTab('tab-orders')"
                    class="account-nav-btn"
                    style="display: flex; align-items: center; justify-content: space-between; width: 100%; border: none; background: transparent; padding: 11px 14px; border-radius: 12px; font-size: 0.85rem; font-weight: 800; text-align: left; cursor: pointer; transition: all 0.2s;">
                <span style="display: flex; align-items: center; gap: 10px;">
                    <i data-lucide="package" style="width: 17px; height: 17px;"></i>
                    <span>Mis Pedidos</span>
                </span>
                @if($totalOrders > 0)
                    <span style="background: #e8f5e9; color: #00843d; font-size: 0.72rem; font-weight: 900; padding: 2px 8px; border-radius: 99px;">
                        {{ $totalOrders }}
                    </span>
                @endif
            </button>

            {{-- 3. Mis Cotizaciones --}}
            <button type="button" 
                    data-account-tab="tab-quotations" 
                    onclick="switchAccountTab('tab-quotations')"
                    class="account-nav-btn"
                    style="display: flex; align-items: center; justify-content: space-between; width: 100%; border: none; background: transparent; padding: 11px 14px; border-radius: 12px; font-size: 0.85rem; font-weight: 800; text-align: left; cursor: pointer; transition: all 0.2s;">
                <span style="display: flex; align-items: center; gap: 10px;">
                    <i data-lucide="file-text" style="width: 17px; height: 17px;"></i>
                    <span>Mis Cotizaciones</span>
                </span>
                @if($totalQuotes > 0)
                    <span style="background: #f0f9ff; color: #0284c7; font-size: 0.72rem; font-weight: 900; padding: 2px 8px; border-radius: 99px;">
                        {{ $totalQuotes }}
                    </span>
                @endif
            </button>

            {{-- 4. Datos y Perfil --}}
            <button type="button" 
                    data-account-tab="tab-profile" 
                    onclick="switchAccountTab('tab-profile')"
                    class="account-nav-btn"
                    style="display: flex; align-items: center; justify-content: space-between; width: 100%; border: none; background: transparent; padding: 11px 14px; border-radius: 12px; font-size: 0.85rem; font-weight: 800; text-align: left; cursor: pointer; transition: all 0.2s;">
                <span style="display: flex; align-items: center; gap: 10px;">
                    <i data-lucide="user-round" style="width: 17px; height: 17px;"></i>
                    <span>Datos & Dirección</span>
                </span>
                <i data-lucide="chevron-right" style="width: 15px; height: 15px; opacity: 0.6;"></i>
            </button>

            {{-- 5. Asistente y Privacidad (si está activo) --}}
            @if(!empty($aiInstalled))
                <button type="button" 
                        data-account-tab="tab-ai" 
                        onclick="switchAccountTab('tab-ai')"
                        class="account-nav-btn"
                        style="display: flex; align-items: center; justify-content: space-between; width: 100%; border: none; background: transparent; padding: 11px 14px; border-radius: 12px; font-size: 0.85rem; font-weight: 800; text-align: left; cursor: pointer; transition: all 0.2s;">
                    <span style="display: flex; align-items: center; gap: 10px;">
                        <i data-lucide="sparkles" style="width: 17px; height: 17px;"></i>
                        <span>Asistente & Privacidad</span>
                    </span>
                    <i data-lucide="chevron-right" style="width: 15px; height: 15px; opacity: 0.6;"></i>
                </button>
            @endif

        </div>
    </nav>

    {{-- Contact Info Summary Card --}}
    <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 18px; padding: 20px; box-shadow: 0 4px 16px rgba(0,0,0,0.02);">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
            <h3 style="font-size: 0.85rem; font-weight: 900; color: #1a1a1a; margin: 0; display: flex; align-items: center; gap: 6px;">
                <i data-lucide="map-pin" style="width: 16px; height: 16px; color: #00843d;"></i>
                Dirección Habitual
            </h3>
            <button type="button" onclick="switchAccountTab('tab-profile')" style="border: none; background: none; color: #00843d; font-size: 0.75rem; font-weight: 800; cursor: pointer; text-decoration: underline;">
                Editar
            </button>
        </div>

        <p style="font-size: 0.82rem; color: #495057; line-height: 1.45; margin: 0;">
            {{ !empty($customer['address']) ? $customer['address'] : 'No has guardado una dirección de entrega aún.' }}
        </p>

        @if(!empty($whatsAppUrl))
            <div style="margin-top: 16px; padding-top: 14px; border-top: 1px solid #f1f3f5;">
                <a href="{{ $whatsAppUrl }}" target="_blank" rel="noopener noreferrer" 
                   style="display: flex; align-items: center; gap: 8px; font-size: 0.8rem; font-weight: 800; color: #198754; text-decoration: none;">
                    <i data-lucide="message-circle" style="width: 16px; height: 16px;"></i>
                    <span>¿Dudas? Chatea con nosotros</span>
                </a>
            </div>
        @endif
    </div>

</aside>
