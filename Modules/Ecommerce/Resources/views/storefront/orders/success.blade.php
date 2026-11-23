@extends('ecommerce::layouts.store')

@section('store-content')
@php
    $orderData = $frontendData['order'] ?? [];
    $paymentMethodInfo = $frontendData['paymentMethodInfo'] ?? null;
    $currency = $frontendData['currency'] ?? [];
    $sym = $currency['symbol'] ?? '$';
    $prec = $currency['precision'] ?? 2;
    $navigation = $frontendData['navigation'] ?? [];
    $business = $frontendData['business'] ?? [];
    $accountUrl = $navigation['accountUrl'] ?? '#';
    $catalogUrl = $navigation['catalogUrl'] ?? '#';
@endphp

<div class="min-h-screen py-10 px-4 sm:px-6 bg-slate-50">
    <div class="max-w-4xl mx-auto space-y-6 animate-fade-in-up">

        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 18px; box-shadow: 0 4px 16px rgba(0,0,0,0.03);" class="p-6 sm:p-10 border-t-4 border-t-emerald-600 text-center relative overflow-hidden">
            <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 mb-5 shadow-sm">
                <i data-lucide="check-circle-2" class="w-10 h-10"></i>
            </div>

            <div class="text-xs text-emerald-800 font-black uppercase tracking-wider mb-2">¡Pedido recibido con éxito!</div>
            <h1 class="font-black text-slate-900 text-3xl sm:text-4xl tracking-tight mb-2">
                Gracias por tu compra, {{ $orderData['customerName'] ?? 'Cliente' }}
            </h1>
            <p class="text-sm text-slate-500 max-w-xl mx-auto mb-6 font-medium">
                Tu orden ha sido registrada exitosamente en nuestro sistema y está lista para su validación y despacho.
            </p>

            <div class="inline-flex flex-wrap items-center justify-center gap-3 bg-slate-50 border border-slate-200 px-5 py-3 rounded-xl text-xs font-semibold">
                <span class="text-slate-500 font-bold uppercase">Nº DE ORDEN:</span>
                <span class="font-black text-slate-900 text-sm tracking-wider">{{ $orderData['orderNumber'] }}</span>
                <span class="text-slate-300">|</span>
                <span class="text-slate-500 font-bold uppercase">FECHA:</span>
                <span class="text-slate-900 font-bold">{{ $orderData['placedAt'] }}</span>
            </div>
        </div>

        @php
            $storeSettings = $frontendData['storeSettings'] ?? [];
            $enableOrderWhatsappNotify = !empty($storeSettings['enableOrderWhatsappNotify']);
            $whatsAppUrl = $business['whatsAppUrl'] ?? null;
            $orderMsg = urlencode("Hola, acabo de registrar el pedido #{$orderData['orderNumber']} en la tienda online por un total de {$sym} " . number_format($orderData['total'] ?? 0, $prec) . ". Mi nombre es {$orderData['customerName']}. Deseo coordinar la entrega o confirmar mi compra.");
            $orderWhatsappLink = $whatsAppUrl ? ($whatsAppUrl . (str_contains($whatsAppUrl, '?') ? '&' : '?') . 'text=' . $orderMsg) : null;
        @endphp

        @if($enableOrderWhatsappNotify && $orderWhatsappLink)
            <div style="background: #ecfdf5; border: 1.5px solid #a7f3d0; border-radius: 18px; padding: 18px 24px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; box-shadow: 0 4px 14px rgba(16, 185, 129, 0.08);">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <div style="width: 44px; height: 44px; border-radius: 50%; background: #25d366; color: #ffffff; display: flex; align-items: center; justify-content: center; flex-shrink: 0; box-shadow: 0 4px 12px rgba(37, 211, 102, 0.35);">
                        <i data-lucide="message-circle" style="width: 24px; height: 24px;"></i>
                    </div>
                    <div>
                        <h4 style="font-size: 0.95rem; font-weight: 800; color: #065f46; margin: 0;">¿Deseas confirmación o atención inmediata?</h4>
                        <p style="font-size: 0.82rem; color: #047857; margin: 3px 0 0;">Notifica tu pedido #{{ $orderData['orderNumber'] }} al vendedor por WhatsApp para agilizar el despacho.</p>
                    </div>
                </div>
                <a href="{{ $orderWhatsappLink }}" target="_blank" rel="noopener noreferrer"
                   style="background: #25d366; color: #ffffff; padding: 12px 24px; border-radius: 99px; font-weight: 900; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.04em; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 14px rgba(37, 211, 102, 0.3); transition: all 0.2s;"
                   onmouseover="this.style.background='#1eb956'" onmouseout="this.style.background='#25d366'">
                    <i data-lucide="message-circle" style="width: 18px; height: 18px;"></i>
                    <span>Notificar por WhatsApp</span>
                </a>
            </div>
        @endif

        @if (session('status') && !empty(session('status')['msg']))
            <div class="p-4 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-900 text-sm font-semibold">
                {{ session('status')['msg'] }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-xl border border-red-200 bg-red-50 text-red-900 text-sm font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Payment Validation Status Card --}}
        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 18px;" class="p-6 sm:p-8 shadow-sm">
            <div class="flex items-start gap-4">
                <div class="w-11 h-11 rounded-full bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center shrink-0">
                    <i data-lucide="file-check-2" class="w-5 h-5"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <h2 class="font-black text-lg text-slate-900">Validación del Pago</h2>
                    @if ($order->status === 'payment_review')
                        <p class="mt-1 text-sm text-slate-600 font-medium">Recibimos tu comprobante. El pedido sigue reservado y está en revisión administrativa.</p>
                    @elseif ($order->status === 'payment_rejected')
                        <p class="mt-1 text-sm text-red-700"><strong>Comprobante rechazado:</strong> {{ $orderData['paymentRejectionReason'] }}</p>
                        <p class="mt-1 text-sm text-slate-600">Puedes corregirlo y subir un nuevo comprobante abajo.</p>
                    @elseif ($order->status === 'pending_payment')
                        <p class="mt-1 text-sm text-slate-600 font-medium">Sube una captura o comprobante de transferencia o Yape/Plin antes del {{ $orderData['reservationExpiresAt'] }}.</p>
                    @elseif ($order->status === 'confirmed')
                        <p class="mt-1 text-sm text-emerald-700 font-bold">¡Pago aprobado! Tu pedido se encuentra en preparación para despacho o entrega.</p>
                    @elseif ($order->status === 'expired')
                        <p class="mt-1 text-sm text-red-700 font-bold">La reserva ha vencido. Te recomendamos generar un nuevo pedido desde la tienda.</p>
                    @endif

                    @if (!empty($frontendData['paymentProofDownloadUrl']))
                        <a href="{{ $frontendData['paymentProofDownloadUrl'] }}" class="inline-flex items-center gap-2 mt-3 text-sm font-bold text-emerald-700 hover:underline">
                            <i data-lucide="download" class="w-4 h-4"></i> Ver comprobante enviado
                        </a>
                    @endif

                    @if (in_array($order->status, ['pending_payment', 'payment_rejected'], true))
                        <form action="{{ $frontendData['paymentProofAction'] }}" method="POST" enctype="multipart/form-data" class="mt-5 grid sm:grid-cols-2 gap-4">
                            @csrf
                            <div>
                                <label class="block mb-1 text-xs font-bold uppercase tracking-wider text-slate-700">Número de operación (opcional)</label>
                                <input type="text" name="payment_reference" maxlength="100" value="{{ old('payment_reference', $order->payment_reference) }}" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm outline-none focus:border-emerald-600" placeholder="Ej. 03859127">
                            </div>
                            <div>
                                <label class="block mb-1 text-xs font-bold uppercase tracking-wider text-slate-700">Comprobante de Pago</label>
                                <input type="file" name="payment_proof" required accept="image/jpeg,image/png,application/pdf" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-emerald-600">
                                <small class="text-slate-400 text-xs mt-1 block">JPG, PNG o PDF; máximo 5 MB.</small>
                            </div>
                            <button type="submit" style="background: #00843d; color: #ffffff;" class="sm:col-span-2 py-3.5 px-6 text-xs font-black uppercase tracking-wider rounded-full hover:bg-emerald-800 transition-all shadow-md shadow-emerald-700/20">
                                Enviar Comprobante para Confirmación
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        {{-- Details Grid --}}
        <div class="grid md:grid-cols-3 gap-6">

            {{-- Order Items Summary --}}
            <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 18px;" class="md:col-span-2 p-6 space-y-5 shadow-sm">
                <div class="flex items-center gap-2 pb-4 border-b border-slate-100">
                    <i data-lucide="package-check" class="w-5 h-5 text-emerald-700"></i>
                    <h2 class="font-extrabold text-slate-900 text-lg">Resumen de Productos</h2>
                </div>

                <div class="space-y-3">
                    @foreach ($orderData['items'] as $item)
                        <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="min-w-0 flex-1">
                                <div class="font-extrabold text-slate-900 text-sm truncate">{{ $item['product_name'] ?? 'Producto' }}</div>
                                @if (!empty($item['variation_name']))
                                    <div class="text-xs text-slate-500 font-semibold mt-0.5">{{ $item['variation_name'] }}</div>
                                @endif
                            </div>

                            <div class="text-end shrink-0">
                                <div style="color: #00843d;" class="font-black text-sm">{{ $sym . number_format((float)($item['line_total'] ?? 0), $prec) }}</div>
                                <div class="text-[11px] text-slate-400 font-semibold">Cant: {{ $item['quantity'] ?? 1 }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="pt-4 border-t border-slate-100 space-y-2 text-xs">
                    <div class="flex justify-between text-slate-600 font-medium">
                        <span>Subtotal</span>
                        <span class="font-bold text-slate-900">{{ $sym . number_format($orderData['subtotal'], $prec) }}</span>
                    </div>
                    <div class="flex justify-between text-slate-600 font-medium">
                        <span>Despacho / Entrega</span>
                        <span class="font-bold text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded text-[11px] uppercase">A coordinar</span>
                    </div>
                    <div class="flex justify-between items-baseline pt-3 border-t border-slate-100 font-black">
                        <span class="text-sm text-slate-900 uppercase">Total Registrado</span>
                        <span style="color: #00843d;" class="text-2xl">{{ $sym . number_format($orderData['total'], $prec) }}</span>
                    </div>
                </div>
            </div>

            {{-- Shipping & Payment Info --}}
            <div class="space-y-6">
                {{-- Payment details --}}
                <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 18px;" class="p-6 space-y-4 shadow-sm">
                    <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
                        <i data-lucide="wallet" class="w-4 h-4 text-emerald-700"></i>
                        <h3 class="font-black text-slate-900 text-xs uppercase tracking-wider">Método de Pago</h3>
                    </div>

                    <div>
                        <div class="font-extrabold text-slate-900 text-sm mb-1">{{ $orderData['paymentMethodLabel'] }}</div>
                        @if(!empty($orderData['paymentReference']))
                            <div class="text-xs text-emerald-700 font-bold mt-1">Nº Operación: {{ $orderData['paymentReference'] }}</div>
                        @endif
                    </div>

                    @if(!empty($paymentMethodInfo))
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600 space-y-1">
                            @if(!empty($paymentMethodInfo['number']))
                                <div><strong class="text-slate-900">Número:</strong> {{ $paymentMethodInfo['number'] }}</div>
                            @endif
                            @if(!empty($paymentMethodInfo['holder']))
                                <div><strong class="text-slate-900">Titular:</strong> {{ $paymentMethodInfo['holder'] }}</div>
                            @endif
                            @if(!empty($paymentMethodInfo['details']))
                                <div class="whitespace-pre-line">{{ $paymentMethodInfo['details'] }}</div>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Delivery details --}}
                <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 18px;" class="p-6 space-y-4 shadow-sm">
                    <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
                        <i data-lucide="map-pin" class="w-4 h-4 text-emerald-700"></i>
                        <h3 class="font-black text-slate-900 text-xs uppercase tracking-wider">Datos de Entrega</h3>
                    </div>

                    <div class="text-xs space-y-3 text-slate-600 font-medium">
                        <div>
                            <span class="text-slate-400 uppercase text-[10px] font-bold block">Cliente:</span>
                            <span class="text-slate-900 font-bold">{{ $orderData['customerName'] }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 uppercase text-[10px] font-bold block">Teléfono:</span>
                            <span class="text-slate-900 font-bold">{{ $orderData['customerPhone'] }}</span>
                        </div>
                        @if(!empty($orderData['customerEmail']))
                            <div>
                                <span class="text-slate-400 uppercase text-[10px] font-bold block">Email:</span>
                                <span class="text-slate-900 font-bold">{{ $orderData['customerEmail'] }}</span>
                            </div>
                        @endif
                        <div>
                            <span class="text-slate-400 uppercase text-[10px] font-bold block">Dirección:</span>
                            <span class="text-slate-900 font-bold leading-relaxed">{{ $orderData['customerAddress'] }}</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        {{-- Next Steps Actions --}}
        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 18px;" class="p-6 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-sm">
            <div class="text-center sm:text-start">
                <div class="font-extrabold text-slate-900 text-sm">¿Deseas consultar sobre tu pedido?</div>
                <div class="text-xs text-slate-500 font-medium mt-0.5">Puedes ingresar a tu panel de cliente para ver el historial y estado detallado.</div>
            </div>

            <div class="flex flex-wrap items-center gap-3 w-full sm:w-auto">
                <a href="{{ $accountUrl }}" style="background: #00843d; color: #ffffff;" class="flex-1 sm:flex-none py-3 px-6 text-xs font-black uppercase tracking-wider flex items-center justify-center gap-2 rounded-full hover:bg-emerald-800 transition-all shadow-md shadow-emerald-700/20">
                    <i data-lucide="user" class="w-4 h-4"></i> Ir a Mi Cuenta
                </a>
                <a href="{{ $catalogUrl }}" class="flex-1 sm:flex-none py-3 px-6 text-xs font-bold uppercase tracking-wider flex items-center justify-center gap-2 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-800 transition-colors">
                    <i data-lucide="shopping-bag" class="w-4 h-4"></i> Seguir Comprando
                </a>
            </div>
        </div>

    </div>
</div>
@endsection
