@php
    $biz = $frontendData['business'] ?? [];
    $nav = $frontendData['navigation'] ?? [];
    $catalogUrl = $nav['catalogUrl'] ?? '#';
    $whatsAppUrl = $biz['whatsAppUrl'] ?? null;
@endphp

<section style="display: flex; flex-direction: column; gap: 16px;">
    
    {{-- Section Header --}}
    <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 18px; padding: 22px 24px; box-shadow: 0 4px 16px rgba(0,0,0,0.02); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;">
        <div>
            <div style="display: flex; align-items: center; gap: 8px;">
                <h2 style="font-size: 1.35rem; font-weight: 900; color: #1a1a1a; margin: 0; letter-spacing: -0.01em;">
                    Mis Pedidos
                </h2>
                <span style="background: #e8f5e9; color: #00843d; font-size: 0.75rem; font-weight: 900; padding: 3px 10px; border-radius: 99px;">
                    {{ $orders->total() }} {{ $orders->total() === 1 ? 'pedido' : 'pedidos' }}
                </span>
            </div>
            <p style="font-size: 0.82rem; color: #6c757d; margin: 4px 0 0;">
                Consulta el estado de entrega, tus recibos y el seguimiento de cada una de tus compras.
            </p>
        </div>

        <a href="{{ $catalogUrl }}" style="background: #f8f9fa; border: 1px solid #dee2e6; color: #212529; font-weight: 800; font-size: 0.8rem; padding: 9px 18px; border-radius: 99px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s;"
           onmouseover="this.style.background='#e8f5e9'; this.style.borderColor='#00843d'; this.style.color='#00843d';"
           onmouseout="this.style.background='#f8f9fa'; this.style.borderColor='#dee2e6'; this.style.color='#212529';">
            <i data-lucide="plus-circle" style="width: 15px; height: 15px;"></i>
            <span>Nuevo Pedido</span>
        </a>
    </div>

    {{-- Orders List --}}
    @forelse($orders as $order)
        @php
            $items = (array) ($order->items ?? []);
            $itemCount = count($items);
            $status = $order->status;
            $paymentStatus = $order->payment_status;

            // Status Styling
            $badgeBg = '#fef3c7';
            $badgeColor = '#92400e';
            $badgeBorder = '#fde68a';
            $badgeIcon = 'clock';

            if (in_array($status, ['confirmed', 'preparing'], true)) {
                $badgeBg = '#e0f2fe';
                $badgeColor = '#0369a1';
                $badgeBorder = '#bae6fd';
                $badgeIcon = 'package';
            } elseif ($status === 'ready') {
                $badgeBg = '#ede9fe';
                $badgeColor = '#5b21b6';
                $badgeBorder = '#ddd6fe';
                $badgeIcon = 'truck';
            } elseif ($status === 'completed') {
                $badgeBg = '#dcfce7';
                $badgeColor = '#166534';
                $badgeBorder = '#86efac';
                $badgeIcon = 'check-circle-2';
            } elseif (in_array($status, ['cancelled', 'payment_rejected'], true)) {
                $badgeBg = '#fee2e2';
                $badgeColor = '#991b1b';
                $badgeBorder = '#fecaca';
                $badgeIcon = 'x-circle';
            }

            // Payment status styling
            $payBadgeBg = match($paymentStatus) {
                'paid' => '#dcfce7',
                'review' => '#eff6ff',
                'rejected' => '#fee2e2',
                default => '#fef3c7',
            };
            $payBadgeColor = match($paymentStatus) {
                'paid' => '#166534',
                'review' => '#1e40af',
                'rejected' => '#991b1b',
                default => '#92400e',
            };

            $orderUrl = route('ecommerce.order.success', [request()->route('business_id'), request()->route('location_id'), $order->order_number]);
            $needsPaymentProof = in_array($status, ['pending_payment', 'payment_rejected'], true);
        @endphp

        <article style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 18px; padding: 22px 24px; box-shadow: 0 4px 16px rgba(0,0,0,0.02); transition: all 0.2s;"
                 onmouseover="this.style.borderColor='#cbd5e1'; this.style.boxShadow='0 8px 24px rgba(0,0,0,0.05)';"
                 onmouseout="this.style.borderColor='#e5e7eb'; this.style.boxShadow='0 4px 16px rgba(0,0,0,0.02)';">
            
            {{-- Order Card Top Header --}}
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding-bottom: 14px; border-bottom: 1px solid #f1f5f9;">
                <div>
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <strong style="font-size: 1.05rem; font-weight: 900; color: #1a1a1a;">
                            {{ $order->order_number }}
                        </strong>
                        <span style="font-size: 0.72rem; color: #64748b; font-weight: 600;">
                            • {{ optional($order->placed_at)->format('d/m/Y H:i') }}
                        </span>
                    </div>
                    <span style="font-size: 0.75rem; color: #64748b; margin-top: 2px; display: block;">
                        Sucursal: <strong>{{ optional($order->location)->name ?? 'Tienda Principal' }}</strong>
                    </span>
                </div>

                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                    {{-- Order Status Badge --}}
                    <span style="background: {{ $badgeBg }}; color: {{ $badgeColor }}; border: 1px solid {{ $badgeBorder }}; font-size: 0.75rem; font-weight: 900; padding: 5px 12px; border-radius: 99px; display: inline-flex; align-items: center; gap: 5px;">
                        <i data-lucide="{{ $badgeIcon }}" style="width: 13px; height: 13px;"></i>
                        {{ $order->status_label }}
                    </span>

                    {{-- Payment Status Badge --}}
                    <span style="background: {{ $payBadgeBg }}; color: {{ $payBadgeColor }}; font-size: 0.72rem; font-weight: 800; padding: 4px 10px; border-radius: 99px;">
                        {{ $order->payment_status_label }}
                    </span>
                </div>
            </div>

            {{-- Products Preview Row --}}
            <div style="padding: 16px 0; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;">
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    @php $previewItems = array_slice($items, 0, 4); @endphp
                    @foreach($previewItems as $it)
                        <div style="width: 50px; height: 50px; border-radius: 12px; border: 1px solid #e2e8f0; background: #ffffff; padding: 4px; display: flex; align-items: center; justify-content: center; position: relative;" title="{{ $it['product_name'] ?? 'Producto' }} (x{{ $it['quantity'] ?? 1 }})">
                            @if(!empty($it['image_url']))
                                <img src="{{ $it['image_url'] }}" alt="{{ $it['product_name'] ?? '' }}" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                            @else
                                <i data-lucide="package" style="width: 22px; height: 22px; color: #94a3b8;"></i>
                            @endif
                            @if(($it['quantity'] ?? 1) > 1)
                                <span style="position: absolute; top: -5px; right: -5px; background: #00843d; color: #ffffff; font-size: 0.65rem; font-weight: 900; width: 18px; height: 18px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 2px solid #ffffff;">
                                    {{ $it['quantity'] }}
                                </span>
                            @endif
                        </div>
                    @endforeach

                    @if(count($items) > 4)
                        <div style="width: 48px; height: 48px; border-radius: 12px; background: #f8fafc; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 900; color: #64748b;">
                            +{{ count($items) - 4 }}
                        </div>
                    @endif

                    <div style="margin-left: 6px;">
                        <span style="font-size: 0.85rem; font-weight: 700; color: #1e293b; display: block;">
                            {{ $itemCount }} {{ $itemCount === 1 ? 'artículo en la orden' : 'artículos en la orden' }}
                        </span>
                        <span style="font-size: 0.75rem; color: #64748b;">
                            Medio de pago: <strong>{{ $order->payment_method_label ?? 'Transferencia bancaria / billetera' }}</strong>
                        </span>
                    </div>
                </div>

                {{-- Price Display --}}
                <div style="text-align: right;">
                    <span style="font-size: 0.72rem; color: #64748b; font-weight: 700; text-transform: uppercase; display: block;">Total del Pedido</span>
                    <strong style="font-size: 1.35rem; font-weight: 900; color: #00843d;">
                        {{ $symbol }} {{ number_format((float) $order->total, $precision) }}
                    </strong>
                </div>
            </div>

            {{-- Action Buttons Footer --}}
            <div style="padding-top: 14px; border-top: 1px solid #f1f5f9; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;">
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                    @if($needsPaymentProof)
                        <a href="{{ $orderUrl }}" 
                           style="background: #ff5f00; color: #ffffff; font-size: 0.78rem; font-weight: 800; padding: 8px 16px; border-radius: 99px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(255,95,0,0.25);">
                            <i data-lucide="upload" style="width: 14px; height: 14px;"></i>
                            <span>Subir Comprobante de Pago</span>
                        </a>
                    @endif

                    @if(!empty($whatsAppUrl))
                        @php
                            $waMsg = urlencode("Hola, tengo una consulta sobre mi pedido #{$order->order_number} por un monto de {$symbol} " . number_format((float)$order->total, $precision) . ".");
                            $waLink = $whatsAppUrl . (str_contains($whatsAppUrl, '?') ? '&' : '?') . 'text=' . $waMsg;
                        @endphp
                        <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer"
                           style="background: #ffffff; border: 1px solid #dee2e6; color: #198754; font-size: 0.75rem; font-weight: 800; padding: 7px 14px; border-radius: 99px; text-decoration: none; display: inline-flex; align-items: center; gap: 5px;">
                            <i data-lucide="message-circle" style="width: 14px; height: 14px;"></i>
                            <span>Consultar por WhatsApp</span>
                        </a>
                    @endif
                </div>

                <a href="{{ $orderUrl }}" 
                   style="background: #00843d; color: #ffffff; font-size: 0.8rem; font-weight: 800; padding: 9px 20px; border-radius: 99px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(0,132,61,0.2); transition: background 0.2s;"
                   onmouseover="this.style.background='#006d32'" onmouseout="this.style.background='#00843d'">
                    <span>Ver Detalles y Seguimiento</span>
                    <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
                </a>
            </div>

        </article>
    @empty
        {{-- Empty State --}}
        <div style="background: #ffffff; border: 2px dashed #cbd5e1; border-radius: 18px; padding: 48px 24px; text-align: center;">
            <div style="width: 64px; height: 64px; border-radius: 50%; background: #f8fafc; border: 1px solid #e2e8f0; color: #94a3b8; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                <i data-lucide="package-open" style="width: 32px; height: 32px;"></i>
            </div>
            <h3 style="font-size: 1.15rem; font-weight: 900; color: #1e293b; margin: 0 0 6px;">
                Aún no tienes pedidos registrados
            </h3>
            <p style="font-size: 0.85rem; color: #64748b; max-width: 440px; margin: 0 auto 20px; line-height: 1.5;">
                Descubre los mejores productos y ofertas disponibles en nuestra tienda online para realizar tu primera compra.
            </p>
            <a href="{{ $catalogUrl }}" style="background: #00843d; color: #ffffff; font-size: 0.82rem; font-weight: 900; text-transform: uppercase; letter-spacing: 0.05em; padding: 12px 28px; border-radius: 99px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 12px rgba(0,132,61,0.22);">
                <i data-lucide="shopping-bag" style="width: 16px; height: 16px;"></i>
                <span>Comenzar a Comprar</span>
            </a>
        </div>
    @endforelse

    {{-- Pagination --}}
    @if($orders->hasPages())
        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 12px 20px; display: flex; align-items: center; justify-content: space-between; font-size: 0.82rem;">
            @if($orders->onFirstPage())
                <span style="color: #94a3b8; font-weight: 700;">&larr; Anterior</span>
            @else
                <a href="{{ $orders->previousPageUrl() }}" style="color: #00843d; font-weight: 800; text-decoration: none;">&larr; Anterior</a>
            @endif

            <span style="color: #64748b; font-weight: 700;">
                Página {{ $orders->currentPage() }} de {{ $orders->lastPage() }}
            </span>

            @if($orders->hasMorePages())
                <a href="{{ $orders->nextPageUrl() }}" style="color: #00843d; font-weight: 800; text-decoration: none;">Siguiente &rarr;</a>
            @else
                <span style="color: #94a3b8; font-weight: 700;">Siguiente &rarr;</span>
            @endif
        </div>
    @endif

</section>
