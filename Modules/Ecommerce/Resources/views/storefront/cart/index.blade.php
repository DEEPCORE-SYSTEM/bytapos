@extends('ecommerce::layouts.store')

@section('store-content')
@php
    $cartItems = $frontendData['cartItems'] ?? [];
    $summary = $frontendData['summary'] ?? [];
    $checkout = $frontendData['checkout'] ?? [];
    $customer = $frontendData['customer'] ?? [];
    $currency = $frontendData['currency'] ?? [];
    $sym = $currency['symbol'] ?? '$';
    $prec = $currency['precision'] ?? 2;
    $homeUrl = $frontendData['navigation']['homeUrl'] ?? '#';
    $catalogUrl = $frontendData['navigation']['catalogUrl'] ?? '#';
    $total = $summary['total'] ?? 0;
    $cartCount = $summary['cartCount'] ?? 0;
@endphp

@if (count($cartItems) > 0)
    {{-- Con items, la barra sticky de checkout reemplaza a la bottom nav --}}
    @section('hide-mobile-nav', '1')
@endif

<div class="min-h-screen">
    @if (count($cartItems) === 0)
        <div class="min-h-[60vh] flex items-center justify-center px-6 py-16">
            <div class="text-center max-w-md animate-fade-in-up">
                {{-- Clean PowerTech Cart Icon --}}
                <div class="w-24 h-24 mx-auto mb-6 rounded-full bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-700 shadow-sm">
                    <i data-lucide="shopping-bag" class="w-12 h-12"></i>
                </div>

                <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-emerald-100/60 text-emerald-800 text-xs font-black uppercase tracking-wider mb-3">
                    Bolsa de Compras
                </div>
                <h2 class="font-black text-slate-900 text-2xl sm:text-3xl tracking-tight mb-2">Tu carrito está vacío</h2>
                <p class="text-slate-500 text-sm mb-8 leading-relaxed max-w-sm mx-auto font-medium">
                    Explora las mejores ofertas y productos de nuestra tienda online para comenzar tu compra.
                </p>
                <a href="{{ $catalogUrl }}" style="background: #0284c7; color: #ffffff;" class="inline-flex items-center justify-center gap-2 px-8 py-3.5 hover:bg-emerald-800 font-extrabold text-sm rounded-full transition-all shadow-md shadow-emerald-700/20">
                    <i data-lucide="shopping-bag" class="w-4 h-4"></i>
                    <span>Ir a la Tienda</span>
                </a>
            </div>
        </div>
    @else
        {{-- Page Header --}}
        <div style="background: #ffffff; border-bottom: 1px solid #e5e7eb; padding: 2rem 1rem 1.8rem; position: relative; overflow: hidden;">
            <div class="max-w-6xl mx-auto px-4 relative z-10">
                {{-- Breadcrumb --}}
                <div class="flex items-center gap-2 text-xs text-slate-400 font-semibold mb-3">
                    <a href="{{ $homeUrl }}" class="hover:text-emerald-700 transition-colors">Inicio</a>
                    <span>/</span>
                    <a href="{{ $catalogUrl }}" class="hover:text-emerald-700 transition-colors">Tienda</a>
                    <span>/</span>
                    <span class="text-slate-800 font-bold">Carrito de Compras</span>
                </div>

                <div class="flex items-center gap-3 mb-1">
                    <span style="background: #e0f2fe; color: #0369a1;" class="px-3 py-1 rounded-full text-xs uppercase font-black tracking-wider flex items-center gap-1.5">
                        <i data-lucide="shopping-bag" class="w-3.5 h-3.5"></i> Bolsa de Compras
                    </span>
                </div>
                <h1 class="font-black text-slate-900 text-3xl lg:text-4xl tracking-tight mt-1">
                    Mi Carrito <span class="text-slate-400 font-normal text-xl">({{ $cartCount }} {{ $cartCount === 1 ? 'artículo' : 'artículos' }})</span>
                </h1>
            </div>
        </div>

        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-8">
            @if (session('status') && is_array(session('status')) && !empty(session('status')['msg']))
                <div class="mb-6 flex items-start gap-3 rounded-[var(--radius-lg)] border border-amber-300 bg-amber-50 px-4 py-4 text-amber-950" role="alert">
                    <i data-lucide="alert-triangle" class="mt-0.5 h-5 w-5 flex-shrink-0 text-amber-600"></i>
                    <div>
                        <p class="text-sm font-black">No se pudo completar la compra</p>
                        <p class="mt-1 text-sm leading-relaxed">{{ session('status')['msg'] }}</p>
                    </div>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 flex items-start gap-3 rounded-[var(--radius-lg)] border border-red-300 bg-red-50 px-4 py-4 text-red-950" role="alert">
                    <i data-lucide="circle-alert" class="mt-0.5 h-5 w-5 flex-shrink-0 text-red-600"></i>
                    <div>
                        <p class="text-sm font-black">Revisa la información del pedido</p>
                        <p class="mt-1 text-sm leading-relaxed">{{ $errors->first() }}</p>
                    </div>
                </div>
            @endif

            {{-- Back link --}}
            <a href="{{ $catalogUrl }}" style="color: #0284c7;" class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider hover:underline transition-colors mb-4">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Seguir comprando
            </a>

            @php
                $storeSettings = $frontendData['storeSettings'] ?? [];
                $enableFreeShippingBar = !empty($storeSettings['enableFreeShippingBar']);
                $freeShippingThreshold = (float) ($storeSettings['freeShippingThreshold'] ?? 5000);
                $cartTotal = (float) ($summary['total'] ?? 0);
                $shippingDiff = max(0, $freeShippingThreshold - $cartTotal);
                $shippingPercent = $freeShippingThreshold > 0 ? min(100, round(($cartTotal / $freeShippingThreshold) * 100)) : 100;
            @endphp

            @if($enableFreeShippingBar && $freeShippingThreshold > 0)
                <div style="background: #ffffff; border: 1.5px solid #bbf7d0; border-radius: 16px; padding: 16px 20px; box-shadow: 0 4px 14px rgba(2,132,199,0.06); margin-bottom: 24px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 8px;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="width: 34px; height: 34px; border-radius: 50%; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i data-lucide="truck" style="width: 18px; height: 18px;"></i>
                            </div>
                            @if($shippingDiff <= 0)
                                <span style="font-size: 0.9rem; font-weight: 800; color: #0284c7;">
                                    🎉 ¡Felicidades! Tienes Despacho a Domicilio GRATIS
                                </span>
                            @else
                                <span style="font-size: 0.88rem; font-weight: 700; color: #1f2937;">
                                    ¡Agrega <strong style="color: #0284c7;">{{ $sym . ' ' . number_format($shippingDiff, $prec) }}</strong> más para obtener <span style="color: #f97316; font-weight: 800;">Despacho GRATIS</span>!
                                </span>
                            @endif
                        </div>
                        <span style="font-size: 0.82rem; font-weight: 900; color: #0284c7;">{{ $shippingPercent }}%</span>
                    </div>
                    <div style="width: 100%; height: 8px; background: #e5e7eb; border-radius: 99px; overflow: hidden;">
                        <div style="width: {{ $shippingPercent }}%; height: 100%; background: linear-gradient(90deg, #0284c7 0%, #10b981 100%); border-radius: 99px; transition: width 0.4s ease;"></div>
                    </div>
                </div>
            @endif

            <div class="grid lg:grid-cols-3 gap-8">
                {{-- Items list --}}
                <div class="lg:col-span-2 space-y-4" id="cart-items-container">
                    @foreach ($cartItems as $item)
                        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 14px; box-shadow: 0 2px 8px rgba(0,0,0,0.02);" class="p-4 sm:p-5 flex gap-3 sm:gap-4 transition-all duration-300 group animate-fade-in-up" id="cart-item-{{ $item['variationId'] }}">

                            {{-- Product image --}}
                            <div class="w-20 h-20 sm:w-28 sm:h-24 bg-white border border-slate-200 overflow-hidden flex-shrink-0 relative rounded-xl flex items-center justify-center p-2">
                                <img src="{{ $item['imageUrl'] ?? '' }}" alt="{{ $item['productName'] }}" class="w-full h-full object-contain">
                            </div>

                            {{-- Info --}}
                            <div class="flex-1 min-w-0">
                                <div class="flex items-start justify-between gap-2 mb-2">
                                    <div>
                                        <div style="color: #0284c7;" class="text-[10px] uppercase tracking-wider font-extrabold mb-0.5">{{ $item['category'] ?? 'General' }}</div>
                                        <a href="{{ $item['productUrl'] ?? '#' }}" class="font-extrabold text-slate-900 hover:text-emerald-700 transition-colors text-sm line-clamp-1">{{ $item['productName'] }}</a>
                                        @if (!empty($item['variationName']))
                                            <div class="text-xs text-slate-600 font-semibold mt-0.5">{{ $item['variationName'] }}</div>
                                        @endif
                                    </div>

                                    {{-- Delete button --}}
                                    <button type="button" onclick="removeCartItem({{ $item['variationId'] }}, '{{ $item['removeUrl'] }}')"
                                        aria-label="Eliminar {{ $item['productName'] }}"
                                        class="flex-shrink-0 p-2 text-slate-400 hover:text-red-600 hover:bg-red-50 border border-transparent hover:border-red-100 transition-all rounded-lg">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </div>

                                <div class="flex flex-wrap items-center justify-between mt-4">
                                    {{-- Quantity controls --}}
                                    <div class="flex items-center gap-1 bg-slate-50 border border-slate-200 p-1 rounded-full">
                                        <button type="button" onclick="updateCartQty({{ $item['variationId'] }}, {{ $item['quantity'] - 1 }}, '{{ $item['updateUrl'] }}', '{{ $item['removeUrl'] }}')"
                                                aria-label="Disminuir cantidad"
                                                class="min-w-[36px] min-h-[36px] flex items-center justify-center hover:bg-slate-200 text-slate-700 font-bold transition-all rounded-full">
                                            <i data-lucide="minus" class="w-3.5 h-3.5"></i>
                                        </button>
                                        <span class="w-8 text-center font-black text-sm text-slate-900">{{ $item['quantity'] }}</span>
                                        <button type="button" onclick="updateCartQty({{ $item['variationId'] }}, {{ $item['quantity'] + 1 }}, '{{ $item['updateUrl'] }}', '{{ $item['removeUrl'] }}')"
                                                aria-label="Aumentar cantidad"
                                                class="min-w-[36px] min-h-[36px] flex items-center justify-center hover:bg-slate-200 text-slate-700 font-bold transition-all rounded-full">
                                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>

                                    {{-- Line total --}}
                                    <div class="text-end mt-2 sm:mt-0">
                                        <div style="color: #0284c7;" class="font-black text-xl">{{ $sym . number_format($item['lineTotal'] ?? 0, $prec) }}</div>
                                        @if ($item['quantity'] > 1)
                                            <div class="text-[11px] text-slate-400 font-semibold">{{ $sym . number_format($item['price'] ?? 0, $prec) }} c/u</div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Order summary --}}
                <div class="space-y-4">

                    {{-- Summary panel --}}
                    <div id="order-summary" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 4px 14px rgba(0,0,0,0.03);" class="p-6 lg:sticky lg:top-24">
                        {{-- Header --}}
                        <div class="flex items-center gap-2 mb-5 pb-4 border-b border-slate-100">
                            <span style="color: #0284c7;" class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
                            <span class="text-xs font-black uppercase tracking-wider text-slate-900">Resumen de tu Orden</span>
                        </div>

                        {{-- Line items --}}
                        <div class="space-y-3 mb-5">
                            <div class="flex justify-between items-center text-sm">
                                <span class="text-slate-500 font-medium">Subtotal ({{ $cartCount }} productos)</span>
                                <span class="font-bold text-slate-900">{{ $sym . number_format($total, $prec) }}</span>
                            </div>

                            <div class="flex justify-between items-center text-sm">
                                <span class="text-slate-500 font-medium">Entrega</span>
                                <span class="font-bold text-emerald-700 text-xs uppercase bg-emerald-50 px-2 py-0.5 rounded">
                                    A coordinar
                                </span>
                            </div>

                            {{-- Total --}}
                            <div class="border-t border-slate-100 pt-4 mt-2 flex justify-between items-baseline">
                                <span class="text-sm font-bold text-slate-900 uppercase">Total a pagar</span>
                                <span style="color: #0284c7;" class="font-black text-3xl" id="cart-total">{{ $sym . number_format($total, $prec) }}</span>
                            </div>
                        </div>

                        {{-- Enviar el pedido completo por WhatsApp --}}
                        @php
                            $waCartUrl = $frontendData['business']['whatsAppUrl'] ?? null;
                            $waLines = ['Hola ' . ($frontendData['business']['name'] ?? '') . ', quiero hacer este pedido:', ''];
                            foreach ($cartItems as $waItem) {
                                $waName = $waItem['productName'] . (!empty($waItem['variationName']) ? ' - ' . $waItem['variationName'] : '');
                                $waLines[] = '• ' . (int) $waItem['quantity'] . ' x ' . $waName
                                    . (!empty($waItem['sku']) ? ' (SKU ' . $waItem['sku'] . ')' : '')
                                    . ' — ' . $sym . number_format((float) $waItem['lineTotal'], $prec);
                            }
                            $waLines[] = '';
                            $waLines[] = 'Total: ' . $sym . number_format($total, $prec);
                            $waLines[] = '';
                            $waLines[] = '¿Me confirman disponibilidad y forma de entrega?';
                            $waCartLink = $waCartUrl ? $waCartUrl . '?text=' . rawurlencode(implode("\n", $waLines)) : null;
                        @endphp
                        @if ($waCartLink)
                            <a href="{{ $waCartLink }}" target="_blank" rel="noopener noreferrer"
                               style="background: #25D366; color: #ffffff;"
                               class="mt-2 inline-flex w-full items-center justify-center gap-2 py-3.5 px-4 font-black text-xs uppercase tracking-wider rounded-full hover:opacity-90 transition-all shadow-md">
                                <svg viewBox="0 0 32 32" fill="currentColor" aria-hidden="true" style="width:18px;height:18px;"><path d="M16.004 3C9.374 3 3.99 8.383 3.99 15.012c0 2.117.553 4.186 1.604 6.006L3.9 27.1l6.24-1.637a12 12 0 0 0 5.86 1.52h.005c6.628 0 12.012-5.383 12.012-12.012C28.017 8.383 22.633 3 16.004 3Zm5.47 14.497c-.3-.15-1.774-.875-2.05-.975-.274-.1-.474-.15-.674.15-.2.3-.774.975-.949 1.175-.175.2-.35.225-.65.075-.3-.15-1.266-.467-2.41-1.488-.892-.795-1.494-1.776-1.669-2.076-.175-.3-.019-.462.131-.611.135-.134.3-.35.45-.525.15-.175.2-.3.3-.5.1-.2.05-.375-.025-.525-.075-.15-.674-1.625-.924-2.225-.243-.584-.49-.505-.674-.514l-.574-.01a1.1 1.1 0 0 0-.8.375c-.274.3-1.049 1.025-1.049 2.5s1.074 2.9 1.224 3.1c.15.2 2.114 3.228 5.122 4.527.716.309 1.274.493 1.71.632.718.228 1.372.196 1.889.119.576-.086 1.774-.725 2.024-1.425.25-.7.25-1.3.175-1.425-.075-.125-.274-.2-.574-.35Z"/></svg>
                                Enviar pedido por WhatsApp
                            </a>
                        @endif

                        {{-- Checkout Form embedded --}}
                        @if (!empty($checkout['action']))
                            <div class="mt-6 border-t border-slate-100 pt-6">
                                @if ($errors->any())
                                    <div class="mb-4 rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-700 font-medium">
                                        {{ $errors->first() }}
                                    </div>
                                @endif

                                @if (!empty($checkout['requiresAccount']))
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-5">
                                        <div class="mb-3 flex items-center gap-2">
                                            <i data-lucide="shield-check" class="w-4 h-4 text-emerald-600"></i>
                                            <span class="text-xs uppercase tracking-wider text-emerald-800 font-black">Cuenta requerida</span>
                                        </div>
                                        <p class="text-xs leading-relaxed text-slate-600 font-medium">
                                            Para confirmar el pedido y que quede guardado en tu historial, primero necesitas iniciar sesión o crear tu cuenta de cliente.
                                        </p>

                                        <div class="mt-4 flex flex-col gap-3">
                                            <a href="{{ $customer['cartRegisterUrl'] ?? '#' }}" style="background: #0284c7; color: #ffffff;" class="inline-flex items-center justify-center gap-2 py-3.5 px-4 font-black text-xs uppercase tracking-wider rounded-full hover:bg-emerald-800 transition-all shadow-md shadow-emerald-700/20">
                                                Crear cuenta y continuar
                                                <i data-lucide="user-plus" class="w-4 h-4"></i>
                                            </a>
                                            <a href="{{ $customer['cartLoginUrl'] ?? '#' }}" class="inline-flex items-center justify-center gap-2 py-3.5 px-4 font-black text-xs uppercase tracking-wider text-slate-700 bg-white border border-slate-300 rounded-full hover:bg-slate-100 transition-all">
                                                Ya tengo cuenta
                                                <i data-lucide="log-in" class="w-4 h-4"></i>
                                            </a>
                                        </div>

                                        <div class="my-5 flex items-center gap-3 text-[10px] font-black uppercase tracking-widest text-slate-400">
                                            <span class="h-px flex-1 bg-slate-200"></span>
                                            Cotizar sin cuenta
                                            <span class="h-px flex-1 bg-slate-200"></span>
                                        </div>

                                        <form action="{{ $checkout['quotationAction'] ?? '#' }}" method="POST" class="space-y-3">
                                            @csrf
                                            <input type="text" name="customer_name" required maxlength="255" autocomplete="name" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 outline-none focus:border-emerald-600" placeholder="Nombre completo">
                                            <input type="email" name="customer_email" required maxlength="255" autocomplete="email" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 outline-none focus:border-emerald-600" placeholder="Correo electrónico">
                                            <input type="tel" name="customer_phone" required maxlength="50" autocomplete="tel" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 outline-none focus:border-emerald-600" placeholder="Teléfono / WhatsApp">
                                            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 border-2 border-emerald-600 px-5 py-3 text-xs font-black uppercase tracking-wider text-emerald-700 hover:bg-emerald-600 hover:text-white rounded-full transition-colors">
                                                Generar y recibir cotización
                                                <i data-lucide="file-text" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                    </div>
                                @else

                                    <form action="{{ $checkout['quotationAction'] ?? '#' }}" method="POST" class="mb-4">
                                        @csrf
                                        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 border border-slate-300 px-5 py-3 text-xs font-bold uppercase tracking-wider text-slate-700 hover:bg-slate-100 rounded-full transition-colors">
                                            Generar cotización
                                            <i data-lucide="file-text" class="w-4 h-4"></i>
                                        </button>
                                    </form>

                                    <form id="store-checkout-form" action="{{ $checkout['action'] }}" method="POST" class="space-y-4">
                                        @csrf
                                        <p id="checkout-progress" aria-live="polite">Paso 1 de 2 · Datos y entrega</p>
                                        <div id="checkout-delivery" class="space-y-4">
                                        <div class="flex items-center gap-2 mb-3">
                                            <i data-lucide="user" class="w-4 h-4 text-emerald-600"></i>
                                            <span class="text-xs uppercase tracking-wider font-extrabold text-slate-900">Datos de Contacto</span>
                                        </div>
                                        @php $fields = $checkout['fields'] ?? []; @endphp
                                        <div>
                                            <label class="mb-1 block text-xs font-bold text-slate-700">Nombre Completo</label>
                                            <input type="text" name="customer_name" value="{{ $fields['customer_name'] ?? '' }}" required class="w-full border border-slate-300 bg-white px-3.5 py-2.5 text-xs text-slate-900 font-semibold outline-none focus:border-emerald-600 transition-colors rounded-xl" placeholder="Ej. Juan Pérez">
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-xs font-bold text-slate-700">Teléfono / WhatsApp</label>
                                            <input type="text" name="customer_phone" value="{{ $fields['customer_phone'] ?? '' }}" required class="w-full border border-slate-300 bg-white px-3.5 py-2.5 text-xs text-slate-900 font-semibold outline-none focus:border-emerald-600 transition-colors rounded-xl" placeholder="Ej. 999 888 777">
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-xs font-bold text-slate-700">Correo Electrónico</label>
                                            <input type="email" name="customer_email" value="{{ $fields['customer_email'] ?? '' }}" class="w-full border border-slate-300 bg-white px-3.5 py-2.5 text-xs text-slate-900 font-semibold outline-none focus:border-emerald-600 transition-colors rounded-xl" placeholder="correo@ejemplo.com">
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-xs font-bold text-slate-700">Dirección de Entrega</label>
                                            <textarea name="customer_address" rows="2" required class="w-full border border-slate-300 bg-white px-3.5 py-2 text-xs text-slate-900 font-semibold outline-none focus:border-emerald-600 transition-colors resize-none rounded-xl" placeholder="Calle, número, urbanización y distrito">{{ $fields['customer_address'] ?? '' }}</textarea>
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-xs font-bold text-slate-700">Notas Adicionales (opcional)</label>
                                            <textarea name="notes" rows="2" class="w-full border border-slate-300 bg-white px-3.5 py-2 text-xs text-slate-900 font-semibold outline-none focus:border-emerald-600 transition-colors resize-none rounded-xl" placeholder="Referencias de entrega o instrucciones especiales">{{ $fields['notes'] ?? '' }}</textarea>
                                        </div>

                                        {{-- ═══ MÉTODO DE PAGO (Yape/Plin/Transferencia) ═══ --}}
                                        </div>
                                        <button type="button" id="checkout-next" class="btn btn-primary w-full">Continuar al pago →</button>
                                        <div id="checkout-payment" hidden>
                                        <button type="button" id="checkout-back" class="btn btn-outline mb-4">← Editar datos de entrega</button>
                                        @php
                                            $paymentMethods = $checkout['paymentMethods'] ?? [];
                                            $selectedMethod = $fields['payment_method'] ?? array_key_first($paymentMethods);
                                        @endphp
                                        @if(!empty($paymentMethods))
                                            <div class="pt-4 border-t border-slate-100">
                                                <div class="flex items-center gap-2 mb-3">
                                                    <i data-lucide="wallet" class="w-4 h-4 text-emerald-600"></i>
                                                    <span class="text-xs uppercase tracking-wider font-extrabold text-slate-900">Método de pago</span>
                                                </div>

                                                <div class="space-y-2">
                                                    @foreach($paymentMethods as $key => $method)
                                                        <div>
                                                            <label class="pm-option">
                                                                <input class="form-check-input" type="radio" name="payment_method" value="{{ $key }}"
                                                                       {{ $selectedMethod === $key ? 'checked' : '' }} required
                                                                       onchange="onPaymentMethodChange()">
                                                                <i data-lucide="{{ $method['icon'] ?? 'wallet' }}" class="w-4 h-4 shrink-0 text-emerald-700"></i>
                                                                <span class="text-sm font-bold text-slate-800">{{ $method['label'] }}</span>
                                                            </label>

                                                            <div class="pm-detail" data-method="{{ $key }}" style="display:none;">
                                                                @if(in_array($key, ['yape', 'plin'], true))
                                                                    <div class="pm-number-row">
                                                                        <div>
                                                                            <div class="pm-number" style="color: #0284c7;">{{ $method['number'] }}</div>
                                                                            @if(!empty($method['holder']))
                                                                                <div class="pm-holder font-bold">A nombre de: {{ $method['holder'] }}</div>
                                                                            @endif
                                                                        </div>
                                                                        <button type="button" class="pm-copy pressable"
                                                                                onclick="copyPaymentText('{{ preg_replace('/[^0-9+]/', '', $method['number']) }}')">
                                                                            <i data-lucide="copy" class="w-3.5 h-3.5"></i> Copiar
                                                                        </button>
                                                                    </div>
                                                                    <p class="pm-note">{{ $key === 'yape' ? 'Yapea' : 'Envía por Plin' }} el total al número indicado y coloca abajo tu N° de operación.</p>
                                                                @elseif($key === 'transfer')
                                                                    <pre class="pm-bank">{{ $method['details'] }}</pre>
                                                                    <p class="pm-note">Transfiere el total y coloca abajo tu N° de operación o adjunta el comprobante por WhatsApp.</p>
                                                                @else
                                                                    <p class="pm-note">Registramos tu pedido y coordinamos contigo la forma de pago al confirmar.</p>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>

                                                @if(!empty($checkout['paymentInstructions']))
                                                    <p class="pm-note mt-2">{{ $checkout['paymentInstructions'] }}</p>
                                                @endif

                                                {{-- N° de operación --}}
                                                <div id="payment-reference-wrap" class="mt-3" style="display:none;">
                                                    <label class="mb-1 block text-xs font-bold text-slate-700">N° de operación (opcional)</label>
                                                    <input type="text" name="payment_reference" value="{{ $fields['payment_reference'] ?? '' }}"
                                                           maxlength="100" placeholder="Ej. 03859127"
                                                           class="w-full border border-slate-300 bg-white px-3.5 py-2.5 text-slate-900 font-semibold text-xs outline-none focus:border-emerald-600 transition-colors rounded-xl">
                                                    <small class="block mt-1 text-[11px] text-slate-500 font-medium">Con el número de operación confirmamos tu pago más rápido.</small>
                                                </div>
                                            </div>
                                        @endif

                                        <button type="submit" style="background: #0284c7; color: #ffffff;" class="w-full mt-4 py-4 font-black uppercase tracking-wider text-xs rounded-full flex items-center justify-center gap-2 hover:bg-emerald-800 transition-all shadow-md shadow-emerald-700/25 group">
                                            Confirmar pedido
                                            <i data-lucide="chevron-right" class="w-4 h-4 group-hover:translate-x-1 transition-transform"></i>
                                        </button>
                                        </div>
                                    </form>
                                @endif
                            </div>
                        @endif

                        {{-- Trust badges --}}
                        <div class="mt-5 pt-5 border-t border-slate-100 space-y-2.5">
                            @foreach ([
                                ['icon' => 'clipboard-check', 'text' => 'Pedido registrado en el sistema'],
                                ['icon' => 'shield-check', 'text' => 'Stock validado antes de confirmar'],
                                ['icon' => 'truck', 'text' => 'Entrega coordinada con el cliente'],
                            ] as $tb)
                                <div class="flex items-center gap-2">
                                    <i data-lucide="{{ $tb['icon'] }}" class="w-4 h-4 text-emerald-700 shrink-0"></i>
                                    <span class="text-xs font-bold text-slate-600">{{ $tb['text'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════
             STICKY CHECKOUT — solo móvil
        ════════════════════════════════════════════════════════ --}}
        <div id="cart-sticky-bar" class="md:hidden">
            <div class="csb-total">
                <span class="csb-label">Total ({{ $cartCount }} {{ $cartCount === 1 ? 'artículo' : 'artículos' }})</span>
                <span class="csb-value" style="color: #0284c7;">{{ $sym . number_format($total, $prec) }}</span>
            </div>
            <button type="button" onclick="scrollToSummary()" style="background: #0284c7; color: #ffffff;"
                    class="flex-1 min-h-[46px] rounded-full font-black text-xs uppercase tracking-wider flex items-center justify-center gap-2 shadow-md">
                {{ !empty($checkout['requiresAccount']) ? 'Continuar' : 'Confirmar pedido' }}
                <i data-lucide="chevron-right" style="width:16px;height:16px;"></i>
            </button>
        </div>
    @endif
</div>

<style>
@keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
.animate-fade-in-up { animation: fadeInUp 0.4s ease-out forwards; }

#cart-sticky-bar {
    position: fixed;
    left: 0; right: 0; bottom: 0;
    z-index: 9980;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 14px calc(10px + env(safe-area-inset-bottom, 0px));
    background: rgba(255, 255, 255, 0.98);
    border-top: 1px solid #e5e7eb;
    box-shadow: 0 -4px 16px rgba(0, 0, 0, 0.08);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    transition: transform 0.28s cubic-bezier(0.4, 0, 0.2, 1);
}
#cart-sticky-bar.csb-hidden { transform: translateY(110%); }
.csb-total { display: flex; flex-direction: column; min-width: 0; flex-shrink: 0; }
.csb-label {
    font-size: 10px;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    white-space: nowrap;
    font-weight: 700;
}
.csb-value {
    font-size: 19px;
    font-weight: 900;
    line-height: 1.2;
}
@media (prefers-reduced-motion: reduce) {
    #cart-sticky-bar { transition: none; }
}

/* ── Métodos de pago ── */
.pm-option {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 14px;
    min-height: 48px;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    background: #f8f9fa;
    cursor: pointer;
    transition: border-color 0.2s, background 0.2s;
    -webkit-tap-highlight-color: transparent;
}
.pm-option:has(input:checked) {
    border-color: #0284c7;
    background: #e0f2fe;
}
.pm-option input[type="radio"] {
    width: 18px; height: 18px;
    flex-shrink: 0;
    accent-color: #0284c7;
}
.pm-detail {
    margin: 8px 2px 4px;
    padding: 12px 14px;
    border-radius: 12px;
    background: #f8f9fa;
    border: 1px dashed #ced4da;
}
.pm-number-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}
.pm-number {
    font-size: 20px;
    font-weight: 900;
    letter-spacing: 0.04em;
    font-variant-numeric: tabular-nums;
}
.pm-holder {
    font-size: 11px;
    color: #495057;
    margin-top: 2px;
}
.pm-copy {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    min-height: 38px;
    border-radius: 99px;
    border: 1px solid #a5d6a7;
    background: #e0f2fe;
    color: #0369a1;
    font-size: 11px;
    font-weight: 800;
    cursor: pointer;
    flex-shrink: 0;
    transition: background 0.2s;
}
.pm-copy:hover { background: #bae6fd; }
.pm-bank {
    font-family: inherit;
    font-size: 12px;
    line-height: 1.6;
    color: #1a1a1a;
    font-weight: 600;
    white-space: pre-wrap;
    word-break: break-word;
    background: transparent;
    border: none;
    margin: 0 0 6px;
    padding: 0;
}
.pm-note {
    font-size: 11px;
    line-height: 1.5;
    color: #6c757d;
    margin: 6px 0 0;
    font-weight: 500;
}
}
.pm-number-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}
.pm-number {
    font-size: 20px;
    font-weight: 900;
    color: var(--gold-600);
    letter-spacing: 0.04em;
    font-variant-numeric: tabular-nums;
}
.pm-holder {
    font-size: 11px;
    color: var(--text-secondary);
    margin-top: 2px;
}
.pm-copy {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    min-height: 40px;
    border-radius: 10px;
    border: 1px solid #bfdbfe;
    background: #eff6ff;
    color: #1d4ed8;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    flex-shrink: 0;
    transition: background 0.2s;
}
.pm-copy:hover { background: #dbeafe; }
.pm-bank {
    font-family: var(--font-mono);
    font-size: 12px;
    line-height: 1.7;
    color: var(--text-primary);
    white-space: pre-wrap;
    word-break: break-word;
    background: transparent;
    border: none;
    margin: 0 0 6px;
    padding: 0;
}
.pm-note {
    font-size: 11px;
    line-height: 1.5;
    color: var(--text-secondary);
    margin: 6px 0 0;
}
</style>
@endsection

@section('store-scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('store-checkout-form');
    if (!form) return;
    var delivery = document.getElementById('checkout-delivery');
    var payment = document.getElementById('checkout-payment');
    var next = document.getElementById('checkout-next');
    function showPayment(value) {
        delivery.hidden = value;
        next.hidden = value;
        payment.hidden = !value;
        document.getElementById('checkout-progress').textContent = value ? 'Paso 2 de 2 · Pago y confirmación' : 'Paso 1 de 2 · Datos y entrega';
        (value ? document.getElementById('checkout-back') : delivery.querySelector('input')).focus();
    }
    next.addEventListener('click', function () {
        var fields = delivery.querySelectorAll('input, textarea, select');
        for (var field of fields) { if (!field.reportValidity()) return; }
        showPayment(true);
    });
    document.getElementById('checkout-back').addEventListener('click', function () { showPayment(false); });
    form.addEventListener('submit', function (event) {
        if (payment.hidden) { event.preventDefault(); next.click(); }
    });
    form.addEventListener('invalid', function(event) {
        if (delivery.contains(event.target) && delivery.hidden) showPayment(false);
    }, true);
});
</script>
<script>
function updateCartQty(variationId, newQty, updateUrl, removeUrl) {
    if (newQty <= 0) {
        return removeCartItem(variationId, removeUrl);
    }
    storeRequest(updateUrl, {
        method: 'POST',
        payload: { quantity: newQty }
    }).then(function() {
        location.reload();
    }).catch(function(err) {
        if (typeof showToast === 'function') showToast(err.message || 'Error al actualizar', true);
    });
}

function removeCartItem(variationId, removeUrl) {
    storeRequest(removeUrl, { method: 'DELETE' }).then(function() {
        location.reload();
    }).catch(function(err) {
        if (typeof showToast === 'function') showToast(err.message || 'Error al eliminar', true);
    });
}

function scrollToSummary() {
    var summary = document.getElementById('order-summary');
    if (summary) summary.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

/* ── Métodos de pago: mostrar detalle del método elegido ── */
function onPaymentMethodChange() {
    var selected = document.querySelector('input[name="payment_method"]:checked');
    var method = selected ? selected.value : null;
    document.querySelectorAll('.pm-detail').forEach(function (el) {
        el.style.display = (el.dataset.method === method) ? 'block' : 'none';
    });
    var refWrap = document.getElementById('payment-reference-wrap');
    if (refWrap) {
        refWrap.style.display = (method && method !== 'coordinate') ? 'block' : 'none';
    }
}

function copyPaymentText(text) {
    var done = function () {
        if (typeof showToast === 'function') showToast('Número copiado');
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done).catch(function () {});
    } else {
        var tmp = document.createElement('input');
        tmp.value = text;
        document.body.appendChild(tmp);
        tmp.select();
        document.execCommand('copy');
        tmp.remove();
        done();
    }
}

document.addEventListener('DOMContentLoaded', onPaymentMethodChange);

/* Ocultar la barra sticky cuando el resumen ya está en pantalla */
(function () {
    var bar = document.getElementById('cart-sticky-bar');
    var summary = document.getElementById('order-summary');
    if (!bar || !summary || !('IntersectionObserver' in window)) return;
    new IntersectionObserver(function (entries) {
        bar.classList.toggle('csb-hidden', entries[0].isIntersecting);
    }, { threshold: 0.15 }).observe(summary);
})();
</script>
@endsection
