@php
    $latestOrder = $frontendData['account']['latestOrder'] ?? null;
    $biz = $frontendData['business'] ?? [];
    $nav = $frontendData['navigation'] ?? [];
    $catalogUrl = $nav['catalogUrl'] ?? '#';
    $recommendedProducts = $recommendations ?? collect();
@endphp

<div style="display: flex; flex-direction: column; gap: 20px;">

    {{-- 1. Highlighted Latest Order (Tracking Card) --}}
    @if(!empty($latestOrder))
        @php
            $orderItems = (array) ($latestOrder->items ?? []);
            $itemCount = count($orderItems);
            $status = $latestOrder->status;

            // Step calculation
            // Step 1: Received (pending, pending_payment)
            // Step 2: Payment Verified (payment_review, confirmed)
            // Step 3: Preparing / Dispatched (preparing, ready)
            // Step 4: Completed (completed)
            $step = 1;
            if (in_array($status, ['payment_review', 'confirmed'], true)) {
                $step = 2;
            } elseif (in_array($status, ['preparing', 'ready'], true)) {
                $step = 3;
            } elseif ($status === 'completed') {
                $step = 4;
            }

            // Colors
            $badgeBg = '#fef3c7';
            $badgeColor = '#92400e';
            $badgeIcon = 'clock';
            if (in_array($status, ['confirmed', 'preparing'], true)) {
                $badgeBg = '#e0f2fe';
                $badgeColor = '#0369a1';
                $badgeIcon = 'package';
            } elseif ($status === 'ready') {
                $badgeBg = '#ede9fe';
                $badgeColor = '#5b21b6';
                $badgeIcon = 'truck';
            } elseif ($status === 'completed') {
                $badgeBg = '#dcfce7';
                $badgeColor = '#166534';
                $badgeIcon = 'check-circle-2';
            } elseif (in_array($status, ['cancelled', 'payment_rejected'], true)) {
                $badgeBg = '#fee2e2';
                $badgeColor = '#991b1b';
                $badgeIcon = 'x-circle';
            }
        @endphp

        <div style="background: #ffffff; border: 1.5px solid #bbf7d0; border-radius: 18px; padding: 24px; box-shadow: 0 4px 16px rgba(0,132,61,0.06); position: relative; overflow: hidden;">
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 18px;">
                <div>
                    <span style="font-size: 0.72rem; font-weight: 800; color: #00843d; text-transform: uppercase; letter-spacing: 0.06em; display: inline-flex; align-items: center; gap: 5px;">
                        <span style="width: 7px; height: 7px; border-radius: 50%; background: #00843d;"></span>
                        Seguimiento de tu Último Pedido
                    </span>
                    <h3 style="font-size: 1.25rem; font-weight: 900; color: #1a1a1a; margin: 4px 0 0; letter-spacing: -0.01em;">
                        Orden {{ $latestOrder->order_number }}
                    </h3>
                    <p style="font-size: 0.8rem; color: #6c757d; margin: 2px 0 0;">
                        Registrado el {{ optional($latestOrder->placed_at)->format('d/m/Y H:i') }} · {{ $itemCount }} {{ $itemCount === 1 ? 'producto' : 'productos' }}
                    </p>
                </div>

                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <span style="background: {{ $badgeBg }}; color: {{ $badgeColor }}; font-size: 0.78rem; font-weight: 900; padding: 6px 14px; border-radius: 99px; display: inline-flex; align-items: center; gap: 6px;">
                        <i data-lucide="{{ $badgeIcon }}" style="width: 14px; height: 14px;"></i>
                        {{ $latestOrder->status_label }}
                    </span>
                    <a href="{{ route('ecommerce.order.success', [request()->route('business_id'), request()->route('location_id'), $latestOrder->order_number]) }}"
                       style="background: #00843d; color: #ffffff; font-size: 0.78rem; font-weight: 800; padding: 8px 18px; border-radius: 99px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(0,132,61,0.2);">
                        <span>Ver Detalle y Comprobante</span>
                        <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                    </a>
                </div>
            </div>

            {{-- 4-Step Visual Progress Bar --}}
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px 20px; margin-bottom: 16px;">
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; position: relative;">

                    {{-- Step 1 --}}
                    <div style="text-align: center;">
                        <div style="width: 32px; height: 32px; border-radius: 50%; margin: 0 auto 6px; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; font-weight: 900; background: {{ $step >= 1 ? '#00843d' : '#e2e8f0' }}; color: {{ $step >= 1 ? '#ffffff' : '#64748b' }};">
                            <i data-lucide="clipboard-check" style="width: 16px; height: 16px;"></i>
                        </div>
                        <span style="font-size: 0.72rem; font-weight: 800; color: {{ $step >= 1 ? '#00843d' : '#64748b' }}; display: block;">1. Recibido</span>
                    </div>

                    {{-- Step 2 --}}
                    <div style="text-align: center;">
                        <div style="width: 32px; height: 32px; border-radius: 50%; margin: 0 auto 6px; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; font-weight: 900; background: {{ $step >= 2 ? '#00843d' : '#e2e8f0' }}; color: {{ $step >= 2 ? '#ffffff' : '#64748b' }};">
                            <i data-lucide="credit-card" style="width: 16px; height: 16px;"></i>
                        </div>
                        <span style="font-size: 0.72rem; font-weight: 800; color: {{ $step >= 2 ? '#00843d' : '#64748b' }}; display: block;">2. Pago Validado</span>
                    </div>

                    {{-- Step 3 --}}
                    <div style="text-align: center;">
                        <div style="width: 32px; height: 32px; border-radius: 50%; margin: 0 auto 6px; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; font-weight: 900; background: {{ $step >= 3 ? '#00843d' : '#e2e8f0' }}; color: {{ $step >= 3 ? '#ffffff' : '#64748b' }};">
                            <i data-lucide="package" style="width: 16px; height: 16px;"></i>
                        </div>
                        <span style="font-size: 0.72rem; font-weight: 800; color: {{ $step >= 3 ? '#00843d' : '#64748b' }}; display: block;">3. En Preparación</span>
                    </div>

                    {{-- Step 4 --}}
                    <div style="text-align: center;">
                        <div style="width: 32px; height: 32px; border-radius: 50%; margin: 0 auto 6px; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; font-weight: 900; background: {{ $step >= 4 ? '#00843d' : '#e2e8f0' }}; color: {{ $step >= 4 ? '#ffffff' : '#64748b' }};">
                            <i data-lucide="truck" style="width: 16px; height: 16px;"></i>
                        </div>
                        <span style="font-size: 0.72rem; font-weight: 800; color: {{ $step >= 4 ? '#00843d' : '#64748b' }}; display: block;">4. Entregado</span>
                    </div>

                </div>
            </div>

            {{-- Footer Summary --}}
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; font-size: 0.85rem;">
                <span style="color: #495057;">
                    Total de la compra: <strong style="color: #1a1a1a; font-size: 1.05rem;">{{ $symbol }} {{ number_format((float) $latestOrder->total, $precision) }}</strong>
                </span>
                <span style="color: #6c757d; font-size: 0.8rem;">
                    Medio de pago: <strong>{{ $latestOrder->payment_method_label ?? 'Transferencia / Yape / Plin' }}</strong>
                </span>
            </div>
        </div>
    @endif

    <div>
        <h3 style="font-size: 1rem; font-weight: 900; color: #1a1a1a; margin: 0 0 12px; letter-spacing: -0.01em;">
            Accesos Rápidos
        </h3>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px;">

            {{-- Tile 1: Comprar --}}
            <a href="{{ $catalogUrl }}" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; padding: 20px; text-decoration: none; display: flex; flex-direction: column; justify-content: space-between; transition: all 0.2s;"
               onmouseover="this.style.borderColor='#00843d'; this.style.boxShadow='0 8px 20px rgba(0,0,0,0.06)'; this.style.transform='translateY(-2px)';"
               onmouseout="this.style.borderColor='#e5e7eb'; this.style.boxShadow='none'; this.style.transform='none';">
                <div>
                    <div style="width: 40px; height: 40px; border-radius: 12px; background: #e8f5e9; color: #00843d; display: flex; align-items: center; justify-content: center; margin-bottom: 12px;">
                        <i data-lucide="shopping-bag" style="width: 20px; height: 20px;"></i>
                    </div>
                    <strong style="font-size: 0.95rem; color: #1a1a1a; display: block; margin-bottom: 4px;">Explorar Tienda Online</strong>
                    <span style="font-size: 0.78rem; color: #6c757d; line-height: 1.4; display: block;">Encuentra productos con stock en tiempo real y precios exclusivos.</span>
                </div>
                <div style="margin-top: 14px; font-size: 0.8rem; font-weight: 800; color: #00843d; display: flex; align-items: center; gap: 4px;">
                    Ir a comprar <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
                </div>
            </a>

            {{-- Tile 2: Pedidos --}}
            <div onclick="switchAccountTab('tab-orders')" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; padding: 20px; cursor: pointer; display: flex; flex-direction: column; justify-content: space-between; transition: all 0.2s;"
                 onmouseover="this.style.borderColor='#00843d'; this.style.boxShadow='0 8px 20px rgba(0,0,0,0.06)'; this.style.transform='translateY(-2px)';"
                 onmouseout="this.style.borderColor='#e5e7eb'; this.style.boxShadow='none'; this.style.transform='none';">
                <div>
                    <div style="width: 40px; height: 40px; border-radius: 12px; background: #f0fdf4; color: #00843d; display: flex; align-items: center; justify-content: center; margin-bottom: 12px;">
                        <i data-lucide="package" style="width: 20px; height: 20px;"></i>
                    </div>
                    <strong style="font-size: 0.95rem; color: #1a1a1a; display: block; margin-bottom: 4px;">Mis Pedidos Registrados</strong>
                    <span style="font-size: 0.78rem; color: #6c757d; line-height: 1.4; display: block;">Revisa el estado de entrega, tus recibos y comprobantes de pago.</span>
                </div>
                <div style="margin-top: 14px; font-size: 0.8rem; font-weight: 800; color: #00843d; display: flex; align-items: center; gap: 4px;">
                    Ver todos los pedidos <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
                </div>
            </div>

            {{-- Tile 3: Cotizaciones --}}
            <div onclick="switchAccountTab('tab-quotations')" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; padding: 20px; cursor: pointer; display: flex; flex-direction: column; justify-content: space-between; transition: all 0.2s;"
                 onmouseover="this.style.borderColor='#0284c7'; this.style.boxShadow='0 8px 20px rgba(0,0,0,0.06)'; this.style.transform='translateY(-2px)';"
                 onmouseout="this.style.borderColor='#e5e7eb'; this.style.boxShadow='none'; this.style.transform='none';">
                <div>
                    <div style="width: 40px; height: 40px; border-radius: 12px; background: #f0f9ff; color: #0284c7; display: flex; align-items: center; justify-content: center; margin-bottom: 12px;">
                        <i data-lucide="file-text" style="width: 20px; height: 20px;"></i>
                    </div>
                    <strong style="font-size: 0.95rem; color: #1a1a1a; display: block; margin-bottom: 4px;">Cotizaciones Especiales</strong>
                    <span style="font-size: 0.78rem; color: #6c757d; line-height: 1.4; display: block;">Gestiona presupuestos y conviértelos a compras en 1 solo clic.</span>
                </div>
                <div style="margin-top: 14px; font-size: 0.8rem; font-weight: 800; color: #0284c7; display: flex; align-items: center; gap: 4px;">
                    Ver cotizaciones <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
                </div>
            </div>

            {{-- Tile 4: Perfil --}}
            <div onclick="switchAccountTab('tab-profile')" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; padding: 20px; cursor: pointer; display: flex; flex-direction: column; justify-content: space-between; transition: all 0.2s;"
                 onmouseover="this.style.borderColor='#00843d'; this.style.boxShadow='0 8px 20px rgba(0,0,0,0.06)'; this.style.transform='translateY(-2px)';"
                 onmouseout="this.style.borderColor='#e5e7eb'; this.style.boxShadow='none'; this.style.transform='none';">
                <div>
                    <div style="width: 40px; height: 40px; border-radius: 12px; background: #f8f9fa; color: #495057; display: flex; align-items: center; justify-content: center; margin-bottom: 12px;">
                        <i data-lucide="user-check" style="width: 20px; height: 20px;"></i>
                    </div>
                    <strong style="font-size: 0.95rem; color: #1a1a1a; display: block; margin-bottom: 4px;">Datos de Contacto & Envío</strong>
                    <span style="font-size: 0.78rem; color: #6c757d; line-height: 1.4; display: block;">Mantén actualizado tu teléfono, dirección habitual y clave.</span>
                </div>
                <div style="margin-top: 14px; font-size: 0.8rem; font-weight: 800; color: #495057; display: flex; align-items: center; gap: 4px;">
                    Actualizar perfil <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
                </div>
            </div>

        </div>
    </div>

    {{-- 3. AI Personalized Product Suggestions (if available) --}}
    @if($recommendedProducts->isNotEmpty())
        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 18px; padding: 24px; box-shadow: 0 4px 16px rgba(0,0,0,0.02);">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; flex-wrap: wrap; gap: 8px;">
                <div>
                    <span style="font-size: 0.72rem; font-weight: 800; color: #00843d; text-transform: uppercase; letter-spacing: 0.06em; display: inline-flex; align-items: center; gap: 4px;">
                        <i data-lucide="sparkles" style="width: 12px; height: 12px; color: #ff5f00;"></i>
                        Personalizado Para Ti
                    </span>
                    <h3 style="font-size: 1.15rem; font-weight: 900; color: #1a1a1a; margin: 2px 0 0;">
                        Productos Recomendados
                    </h3>
                </div>
                <a href="{{ $catalogUrl }}" style="font-size: 0.78rem; font-weight: 800; color: #00843d; text-decoration: none;">
                    Ver catálogo completo &rarr;
                </a>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 14px;">
                @foreach($recommendedProducts->take(4) as $product)
                    @php
                        $var = $product->variations->first();
                        $pPrice = $var ? (float) $var->sell_price_inc_tax : 0;
                    @endphp
                    <a href="{{ route('ecommerce.product.show', [request()->route('business_id'), request()->route('location_id'), $product->id]) }}"
                       style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; padding: 14px; text-decoration: none; display: flex; flex-direction: column; justify-content: space-between; transition: all 0.2s;"
                       onmouseover="this.style.borderColor='#00843d'; this.style.background='#ffffff'; this.style.boxShadow='0 4px 12px rgba(0,0,0,0.06)';"
                       onmouseout="this.style.borderColor='#e2e8f0'; this.style.background='#f8fafc'; this.style.boxShadow='none';">
                        <div>
                            @if(!empty($product->image_url))
                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" style="max-height: 100px; width: 100%; object-fit: contain; margin-bottom: 10px;">
                            @else
                                <div style="height: 100px; display: flex; align-items: center; justify-content: center; color: #adb5bd;">
                                    <i data-lucide="package" style="width: 40px; height: 40px;"></i>
                                </div>
                            @endif
                            <strong style="font-size: 0.85rem; color: #1a1a1a; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; line-height: 1.3;">
                                {{ $product->name }}
                            </strong>
                        </div>
                        <div style="margin-top: 10px; font-size: 0.95rem; font-weight: 900; color: #00843d;">
                            {{ $symbol }} {{ number_format($pPrice, $precision) }}
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

</div>
