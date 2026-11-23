@extends('ecommerce::layouts.store')

@section('store-content')
    @php
        $customer = $frontendData['customer'] ?? [];
        $account = $frontendData['account'] ?? [];
        $stats = $account['stats'] ?? [];
        $latestOrder = $account['latestOrder'] ?? null;
        $updateUrl = $account['updateUrl'] ?? '#';
        $currency = $frontendData['currency'] ?? [];
        $navigation = $frontendData['navigation'] ?? [];
        $business = $frontendData['business'] ?? [];
        $ai = $frontendData['ai'] ?? [];
        $symbol = $currency['symbol'] ?? '$';
        $precision = $currency['precision'] ?? 2;
        $customerInitials = strtoupper(substr($customer['name'] ?? 'C', 0, 2));
    @endphp

    <div class="min-h-screen bg-slate-100/80 pb-20 pt-6">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            
            {{-- Flash Messages / Alerts --}}
            @if (session('status') || session('success') || session('error'))
                @php
                    $status = session('status');
                    $msg = is_array($status) ? ($status['msg'] ?? '') : (session('success') ?: session('error'));
                    $isSuccess = is_array($status) ? !empty($status['success']) : !session('error');
                @endphp
                @if ($msg)
                    <div class="mb-6 flex items-center justify-between rounded-2xl p-4 shadow-lg transition-all duration-300 {{ $isSuccess ? 'bg-gradient-to-r from-emerald-600 to-teal-600 text-white' : 'bg-gradient-to-r from-rose-600 to-red-600 text-white' }}">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/20 backdrop-blur-md text-white">
                                <i data-lucide="{{ $isSuccess ? 'check-circle-2' : 'alert-circle' }}" class="h-6 w-6"></i>
                            </div>
                            <div>
                                <p class="text-sm font-bold">{{ $msg }}</p>
                            </div>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" aria-label="Cerrar mensaje"
                            class="rounded-lg p-1.5 text-white/80 hover:bg-white/20 hover:text-white">
                            <i data-lucide="x" class="h-5 w-5"></i>
                        </button>
                    </div>
                @endif
            @endif

            @if ($errors->any())
                <div class="mb-6 rounded-2xl border border-rose-300 bg-gradient-to-r from-rose-500 to-red-600 p-5 text-white shadow-lg">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/20 text-white">
                            <i data-lucide="alert-triangle" class="h-6 w-6"></i>
                        </div>
                        <div>
                            <h4 class="text-sm font-black">Por favor corrige los siguientes errores:</h4>
                            <ul class="mt-1 list-disc pl-4 text-xs space-y-0.5 font-medium">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endif

            {{-- VIBRANT HERO HEADER CONSOLE --}}
            <section class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-slate-950 via-indigo-950 to-slate-900 p-6 sm:p-8 lg:p-10 text-white shadow-2xl shadow-indigo-950/30 mb-8 border border-indigo-500/20">
                <div class="absolute -right-20 -top-20 h-96 w-96 rounded-full bg-gradient-to-br from-indigo-500/30 via-purple-500/20 to-pink-500/30 blur-3xl pointer-events-none"></div>
                <div class="absolute -left-20 -bottom-20 h-96 w-96 rounded-full bg-gradient-to-tr from-emerald-500/30 to-teal-500/20 blur-3xl pointer-events-none"></div>
                
                <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex items-center gap-5">
                        <div class="relative flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-tr from-amber-400 via-rose-500 to-indigo-600 text-white font-black text-2xl shadow-xl shadow-indigo-500/40 ring-4 ring-white/20">
                            {{ $customerInitials }}
                            <span class="absolute -bottom-1 -right-1 flex h-6 w-6 items-center justify-center rounded-full bg-emerald-500 ring-4 ring-slate-950" title="Cuenta Activa">
                                <span class="h-2.5 w-2.5 rounded-full bg-white animate-pulse"></span>
                            </span>
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-gradient-to-r from-indigo-500/30 to-purple-500/30 border border-indigo-400/40 px-3 py-1 text-xs font-black uppercase tracking-wider text-indigo-200">
                                    <i data-lucide="shield-check" class="h-3.5 w-3.5 text-indigo-300"></i>
                                    Cliente Verificado
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/20 border border-emerald-400/30 px-3 py-1 text-xs font-bold text-emerald-300">
                                    <i data-lucide="store" class="h-3.5 w-3.5 text-emerald-400"></i>
                                    {{ $business['name'] ?? 'Tienda Online' }}
                                </span>
                            </div>
                            <h1 class="mt-2 text-2xl font-black text-white sm:text-3xl lg:text-4xl tracking-tight">
                                ¡Hola de nuevo, <span class="bg-gradient-to-r from-amber-300 via-rose-300 to-indigo-200 bg-clip-text text-transparent">{{ $customer['name'] ?? 'Cliente' }}</span>!
                            </h1>
                            <p class="mt-1 text-xs sm:text-sm text-slate-300 flex items-center gap-2 font-medium">
                                <i data-lucide="mail" class="h-3.5 w-3.5 text-indigo-400"></i>
                                {{ $customer['email'] ?? 'Sin correo registrado' }}
                                @if (!empty($customer['phone']))
                                    <span class="text-slate-500">•</span>
                                    <i data-lucide="phone" class="h-3.5 w-3.5 text-emerald-400"></i>
                                    {{ $customer['phone'] }}
                                @endif
                            </p>
                        </div>
                    </div>

                    {{-- Quick Action Buttons --}}
                    <div class="flex flex-wrap items-center gap-3 pt-4 border-t border-slate-800 lg:border-t-0 lg:pt-0">
                        <a href="{{ $navigation['catalogUrl'] ?? '#' }}" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-blue-600 px-4 py-2.5 text-xs font-black uppercase tracking-wider text-white transition hover:scale-105 shadow-lg shadow-indigo-600/30">
                            <i data-lucide="shopping-bag" class="h-4 w-4"></i>
                            Ir al Catálogo
                        </a>
                        <a href="{{ $navigation['cartUrl'] ?? '#' }}" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 px-4 py-2.5 text-xs font-black uppercase tracking-wider text-white transition hover:scale-105 shadow-lg shadow-emerald-600/30">
                            <i data-lucide="shopping-cart" class="h-4 w-4"></i>
                            Mi Carrito
                            @if (!empty($navigation['cartCount']) && $navigation['cartCount'] > 0)
                                <span class="ml-1 rounded-full bg-white px-2 py-0.5 text-[10px] font-black text-emerald-700">
                                    {{ $navigation['cartCount'] }}
                                </span>
                            @endif
                        </a>
                        <form action="{{ $customer['logoutUrl'] ?? '#' }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-rose-600/20 border border-rose-500/40 px-4 py-2.5 text-xs font-black uppercase tracking-wider text-rose-300 transition hover:bg-rose-600 hover:text-white">
                                <i data-lucide="log-out" class="h-4 w-4"></i>
                                Salir
                            </button>
                        </form>
                    </div>
                </div>
            </section>

            {{-- 4 HIGH-COLOR METRIC KPI CARDS --}}
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-8">
                
                {{-- KPI 1: Inversión Total (Emerald Gradient Theme) --}}
                <div class="group relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-900 via-slate-900 to-slate-950 p-6 text-white shadow-xl shadow-emerald-950/20 border border-emerald-500/30 transition hover:scale-[1.02]">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-black uppercase tracking-wider text-emerald-300">Inversión Total</span>
                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 transition group-hover:scale-110">
                            <i data-lucide="wallet" class="h-6 w-6"></i>
                        </div>
                    </div>
                    <div class="mt-4">
                        <div class="text-2xl font-black tracking-tight text-white sm:text-3xl">
                            {{ $symbol . number_format($stats['totalSpent'] ?? 0, $precision) }}
                        </div>
                        <p class="mt-1 text-xs text-emerald-200/80 flex items-center gap-1.5 font-medium">
                            <span class="inline-block h-2 w-2 rounded-full bg-emerald-400 animate-pulse"></span>
                            Acumulado total en compras
                        </p>
                    </div>
                </div>

                {{-- KPI 2: Total Pedidos (Indigo Gradient Theme) --}}
                <div class="group relative overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-900 via-slate-900 to-slate-950 p-6 text-white shadow-xl shadow-indigo-950/20 border border-indigo-500/30 transition hover:scale-[1.02]">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-black uppercase tracking-wider text-indigo-300">Total Pedidos</span>
                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-500/20 text-indigo-400 border border-indigo-500/30 transition group-hover:scale-110">
                            <i data-lucide="package" class="h-6 w-6"></i>
                        </div>
                    </div>
                    <div class="mt-4">
                        <div class="text-2xl font-black tracking-tight text-white sm:text-3xl">
                            {{ $stats['totalOrders'] ?? 0 }}
                        </div>
                        <p class="mt-1 text-xs text-indigo-200/80 flex items-center gap-1.5 font-medium">
                            <span class="inline-block h-2 w-2 rounded-full bg-indigo-400"></span>
                            Compras registradas
                        </p>
                    </div>
                </div>

                {{-- KPI 3: Pedidos en Proceso (Amber/Gold Theme) --}}
                <div class="group relative overflow-hidden rounded-3xl bg-gradient-to-br from-amber-950 via-slate-900 to-slate-950 p-6 text-white shadow-xl shadow-amber-950/20 border border-amber-500/30 transition hover:scale-[1.02]">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-black uppercase tracking-wider text-amber-300">En Proceso</span>
                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-500/20 text-amber-400 border border-amber-500/30 transition group-hover:scale-110">
                            <i data-lucide="truck" class="h-6 w-6"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-baseline justify-between">
                        <div class="text-2xl font-black tracking-tight text-white sm:text-3xl">
                            {{ $stats['inProgressOrders'] ?? 0 }}
                        </div>
                        @if (!empty($stats['inProgressOrders']) && $stats['inProgressOrders'] > 0)
                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-500/20 border border-amber-400/40 px-2.5 py-0.5 text-[10px] font-black text-amber-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-400 animate-ping"></span>
                                Activo
                            </span>
                        @endif
                    </div>
                    <p class="mt-1 text-xs text-amber-200/80 flex items-center gap-1.5 font-medium">
                        <span class="inline-block h-2 w-2 rounded-full bg-amber-400"></span>
                        Pendientes o en camino
                    </p>
                </div>

                {{-- KPI 4: Último Pedido (Purple Theme) --}}
                <div class="group relative overflow-hidden rounded-3xl bg-gradient-to-br from-purple-900 via-slate-900 to-slate-950 p-6 text-white shadow-xl shadow-purple-950/20 border border-purple-500/30 transition hover:scale-[1.02]">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-black uppercase tracking-wider text-purple-300">Último Pedido</span>
                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-purple-500/20 text-purple-400 border border-purple-500/30 transition group-hover:scale-110">
                            <i data-lucide="calendar-check" class="h-6 w-6"></i>
                        </div>
                    </div>
                    <div class="mt-4">
                        <div class="text-lg font-black tracking-tight text-white truncate">
                            {{ $stats['latestOrderAt'] ?? 'Sin actividad' }}
                        </div>
                        <p class="mt-1 text-xs text-purple-200/80 flex items-center gap-1.5 font-medium">
                            <span class="inline-block h-2 w-2 rounded-full bg-purple-400"></span>
                            Última fecha registrada
                        </p>
                    </div>
                </div>
            </div>

            {{-- MAIN HIGH-CONTRAST NAVIGATION TABS --}}
            <div class="mb-8 overflow-x-auto pb-2">
                <nav class="flex space-x-2 rounded-2xl bg-slate-900 p-2 shadow-xl border border-slate-800 min-w-max" id="dashboard-tabs">
                    <button type="button" data-tab-target="overview" class="dashboard-tab-btn flex items-center gap-2 rounded-xl px-5 py-3 text-xs font-black uppercase tracking-wider transition text-white bg-gradient-to-r from-indigo-600 to-purple-600 shadow-lg shadow-indigo-600/30">
                        <i data-lucide="layout-dashboard" class="h-4 w-4"></i>
                        Resumen
                    </button>

                    <button type="button" data-tab-target="orders" class="dashboard-tab-btn flex items-center gap-2 rounded-xl px-5 py-3 text-xs font-black uppercase tracking-wider transition text-slate-300 hover:bg-slate-800 hover:text-white">
                        <i data-lucide="shopping-bag" class="h-4 w-4"></i>
                        Mis Pedidos
                        <span class="ml-1.5 rounded-full bg-indigo-500/30 border border-indigo-400/40 px-2 py-0.5 text-[10px] font-black text-indigo-300">
                            {{ $stats['totalOrders'] ?? 0 }}
                        </span>
                    </button>

                    <button type="button" data-tab-target="profile" class="dashboard-tab-btn flex items-center gap-2 rounded-xl px-5 py-3 text-xs font-black uppercase tracking-wider transition text-slate-300 hover:bg-slate-800 hover:text-white">
                        <i data-lucide="user-cog" class="h-4 w-4"></i>
                        Editar Perfil
                    </button>

                    <button type="button" data-tab-target="security" class="dashboard-tab-btn flex items-center gap-2 rounded-xl px-5 py-3 text-xs font-black uppercase tracking-wider transition text-slate-300 hover:bg-slate-800 hover:text-white">
                        <i data-lucide="key-round" class="h-4 w-4"></i>
                        Seguridad
                    </button>
                </nav>
            </div>

            {{-- TAB PANELS --}}
            <div id="tab-contents">
                
                {{-- TAB 1: OVERVIEW RESUMEN --}}
                <div id="panel-overview" class="dashboard-panel space-y-6">
                    
                    {{-- Latest Active Order Card --}}
                    @if ($latestOrder)
                        <div class="overflow-hidden rounded-3xl border-2 border-indigo-500/20 bg-white p-6 sm:p-8 shadow-xl">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between pb-6 border-b-2 border-slate-100">
                                <div>
                                    <div class="inline-flex items-center gap-2 rounded-full bg-indigo-100 px-3 py-1 text-xs font-black uppercase tracking-wider text-indigo-700">
                                        <i data-lucide="clock" class="h-4 w-4 text-indigo-600"></i>
                                        Última compra realizada
                                    </div>
                                    <h3 class="mt-2 text-2xl font-black text-slate-900">
                                        Pedido #{{ $latestOrder->order_number }}
                                    </h3>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full px-4 py-1.5 text-xs font-black uppercase tracking-wider {{ $latestOrder->status === 'completed' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/30' : ($latestOrder->status === 'cancelled' ? 'bg-rose-600 text-white' : 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30') }}">
                                        {{ $latestOrder->status_label }}
                                    </span>
                                    <span class="rounded-full bg-slate-900 text-white px-3.5 py-1.5 text-xs font-bold">
                                        {{ $latestOrder->payment_status_label }}
                                    </span>
                                </div>
                            </div>

                            {{-- Dynamic Progress Timeline Bar --}}
                            @php
                                $statusSteps = [
                                    'pending' => 1,
                                    'confirmed' => 2,
                                    'preparing' => 3,
                                    'ready' => 3,
                                    'completed' => 4,
                                ];
                                $currentStep = $statusSteps[$latestOrder->status] ?? ($latestOrder->status === 'cancelled' ? 0 : 1);
                            @endphp

                            @if ($latestOrder->status !== 'cancelled')
                                <div class="py-8">
                                    <div class="relative">
                                        <div class="absolute top-1/2 left-0 w-full -translate-y-1/2 h-2 bg-slate-100 rounded-full"></div>
                                        <div class="absolute top-1/2 left-0 -translate-y-1/2 h-2 bg-gradient-to-r from-indigo-600 via-purple-600 to-emerald-500 rounded-full transition-all duration-500"
                                            style="width: {{ (($currentStep - 1) / 3) * 100 }}%"></div>
                                        
                                        <div class="relative flex justify-between">
                                            <div class="flex flex-col items-center">
                                                <div class="flex h-10 w-10 items-center justify-center rounded-full ring-4 ring-white shadow-md {{ $currentStep >= 1 ? 'bg-indigo-600 text-white' : 'bg-slate-200 text-slate-400' }}">
                                                    <i data-lucide="check" class="h-5 w-5"></i>
                                                </div>
                                                <span class="mt-2 text-xs font-black text-slate-800">Recibido</span>
                                            </div>
                                            <div class="flex flex-col items-center">
                                                <div class="flex h-10 w-10 items-center justify-center rounded-full ring-4 ring-white shadow-md {{ $currentStep >= 2 ? 'bg-indigo-600 text-white' : 'bg-slate-200 text-slate-400' }}">
                                                    <i data-lucide="thumbs-up" class="h-5 w-5"></i>
                                                </div>
                                                <span class="mt-2 text-xs font-black text-slate-800">Confirmado</span>
                                            </div>
                                            <div class="flex flex-col items-center">
                                                <div class="flex h-10 w-10 items-center justify-center rounded-full ring-4 ring-white shadow-md {{ $currentStep >= 3 ? 'bg-indigo-600 text-white' : 'bg-slate-200 text-slate-400' }}">
                                                    <i data-lucide="package-search" class="h-5 w-5"></i>
                                                </div>
                                                <span class="mt-2 text-xs font-black text-slate-800">En Preparación</span>
                                            </div>
                                            <div class="flex flex-col items-center">
                                                <div class="flex h-10 w-10 items-center justify-center rounded-full ring-4 ring-white shadow-md {{ $currentStep >= 4 ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-400' }}">
                                                    <i data-lucide="check-check" class="h-5 w-5"></i>
                                                </div>
                                                <span class="mt-2 text-xs font-black text-slate-800">Entregado</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <div class="grid gap-4 sm:grid-cols-3 pt-6 border-t-2 border-slate-100 bg-slate-50/80 -mx-6 -mb-6 p-6 sm:-mx-8 sm:-mb-8 sm:p-8">
                                <div>
                                    <span class="text-xs font-black uppercase tracking-wider text-slate-500">Fecha del Pedido</span>
                                    <p class="text-base font-bold text-slate-900 mt-0.5">{{ optional($latestOrder->placed_at)->format('d/m/Y H:i') ?: '--' }}</p>
                                </div>
                                <div>
                                    <span class="text-xs font-black uppercase tracking-wider text-slate-500">Sucursal Atendida</span>
                                    <p class="text-base font-bold text-slate-900 mt-0.5">{{ optional($latestOrder->location)->name ?: 'Principal' }}</p>
                                </div>
                                <div>
                                    <span class="text-xs font-black uppercase tracking-wider text-slate-500">Monto Total</span>
                                    <p class="text-xl font-black text-indigo-600 mt-0.5">{{ $symbol . number_format((float)$latestOrder->total, $precision) }}</p>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Colorful Action Feature Cards --}}
                    <div class="grid gap-6 md:grid-cols-3">
                        
                        {{-- Card 1: Mis Datos --}}
                        <div class="rounded-3xl border-t-4 border-indigo-600 bg-white p-6 shadow-lg flex flex-col justify-between">
                            <div>
                                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-600 text-white mb-4 shadow-md shadow-indigo-600/30">
                                    <i data-lucide="user-check" class="h-7 w-7"></i>
                                </div>
                                <h3 class="text-xl font-black text-slate-900">Mis Datos Guardados</h3>
                                <div class="mt-4 space-y-2.5 text-xs text-slate-700 bg-slate-50 p-4 rounded-2xl border border-slate-200">
                                    <div class="flex items-center gap-2">
                                        <i data-lucide="user" class="h-4 w-4 text-indigo-600"></i>
                                        <span class="font-bold text-slate-900">{{ $customer['name'] ?? '--' }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <i data-lucide="phone" class="h-4 w-4 text-indigo-600"></i>
                                        <span class="font-bold text-slate-800">{{ $customer['phone'] ?? 'No especificado' }}</span>
                                    </div>
                                    <div class="flex items-start gap-2">
                                        <i data-lucide="map-pin" class="h-4 w-4 text-indigo-600 mt-0.5"></i>
                                        <span class="font-medium text-slate-700 line-clamp-2">{{ $customer['address'] ?? 'Sin dirección guardada' }}</span>
                                    </div>
                                </div>
                            </div>
                            <button type="button" onclick="switchDashboardTab('profile')" class="mt-6 w-full rounded-xl bg-slate-900 py-3 text-center text-xs font-black uppercase tracking-wider text-white transition hover:bg-indigo-600 shadow-md">
                                Modificar Datos
                            </button>
                        </div>

                        {{-- Card 2: Tienda Online --}}
                        <div class="rounded-3xl border-t-4 border-emerald-500 bg-white p-6 shadow-lg flex flex-col justify-between">
                            <div>
                                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-600 text-white mb-4 shadow-md shadow-emerald-600/30">
                                    <i data-lucide="store" class="h-7 w-7"></i>
                                </div>
                                <h3 class="text-xl font-black text-slate-900">Explora la Tienda</h3>
                                <p class="mt-3 text-xs text-slate-600 leading-relaxed">
                                    Accede al catálogo completo con precios actualizados, stock en tiempo real y soporte directo del fabricante.
                                </p>
                            </div>
                            <a href="{{ $navigation['catalogUrl'] ?? '#' }}" class="mt-6 inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 py-3 text-center text-xs font-black uppercase tracking-wider text-white transition hover:scale-105 shadow-md shadow-emerald-600/30">
                                <i data-lucide="shopping-bag" class="h-4 w-4"></i>
                                Ver Catálogo
                            </a>
                        </div>

                        {{-- Card 3: Mis Pedidos Recientes --}}
                        <div class="rounded-3xl border-t-4 border-purple-600 bg-white p-6 shadow-lg flex flex-col justify-between">
                            <div>
                                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-purple-600 text-white mb-4 shadow-md shadow-purple-600/30">
                                    <i data-lucide="package" class="h-7 w-7"></i>
                                </div>
                                <h3 class="text-xl font-black text-slate-900">Mis Compras Recientes</h3>
                                <p class="mt-3 text-xs text-slate-600 leading-relaxed">
                                    Consulta el historial detallado de tus compras, estado de despacho y comprobantes generados.
                                </p>
                            </div>
                            <button type="button" onclick="switchDashboardTab('orders')" class="mt-6 w-full rounded-xl bg-gradient-to-r from-purple-600 to-indigo-600 py-3 text-center text-xs font-black uppercase tracking-wider text-white transition hover:scale-105 shadow-md shadow-purple-600/30">
                                Ver Historial de Pedidos
                            </button>
                        </div>
                    </div>
                </div>

                {{-- TAB 2: ORDERS HISTORIAL --}}
                <div id="panel-orders" class="dashboard-panel hidden space-y-6">
                    <div class="rounded-3xl border-2 border-indigo-500/20 bg-white p-6 sm:p-8 shadow-xl">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between mb-6 pb-4 border-b-2 border-slate-100">
                            <div>
                                <h3 class="text-2xl font-black text-slate-900">Historial Completo de Compras</h3>
                                <p class="text-xs font-bold text-slate-500 mt-0.5">Revisa el estado, productos y comprobantes de tus órdenes.</p>
                            </div>
                            
                            {{-- Filter buttons --}}
                            <div class="flex flex-wrap gap-2 rounded-2xl bg-slate-900 p-1.5">
                                <button type="button" onclick="filterOrders('all')" class="order-filter-btn rounded-xl px-4 py-2 text-xs font-black text-white bg-indigo-600 shadow-md">
                                    Todos ({{ $orders->total() }})
                                </button>
                                <button type="button" onclick="filterOrders('in_progress')" class="order-filter-btn rounded-xl px-4 py-2 text-xs font-bold text-slate-300 hover:text-white">
                                    En Proceso ({{ $stats['inProgressOrders'] ?? 0 }})
                                </button>
                                <button type="button" onclick="filterOrders('completed')" class="order-filter-btn rounded-xl px-4 py-2 text-xs font-bold text-slate-300 hover:text-white">
                                    Completados ({{ $stats['completedOrders'] ?? 0 }})
                                </button>
                            </div>
                        </div>

                        @if ($orders->count() === 0)
                            <div class="rounded-3xl border-2 border-dashed border-slate-300 bg-slate-50 p-12 text-center">
                                <div class="mx-auto mb-4 flex h-20 w-20 items-center justify-center rounded-3xl bg-indigo-100 text-indigo-600 shadow-md">
                                    <i data-lucide="shopping-bag" class="h-10 w-10"></i>
                                </div>
                                <h4 class="text-xl font-black text-slate-900">Aún no registras pedidos</h4>
                                <p class="mx-auto mt-2 max-w-md text-xs text-slate-600 font-medium leading-relaxed">
                                    Explora nuestro catálogo e inicia tu primera compra. Tus órdenes aparecerán organizadas aquí.
                                </p>
                                <a href="{{ $navigation['catalogUrl'] ?? '#' }}" class="mt-6 inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 px-6 py-3 text-xs font-black uppercase tracking-wider text-white transition hover:scale-105 shadow-lg shadow-indigo-600/30">
                                    <i data-lucide="store" class="h-4 w-4"></i>
                                    Explorar Catálogo
                                </a>
                            </div>
                        @else
                            <div class="space-y-4">
                                @foreach ($orders as $order)
                                    @php
                                        $isInProgress = in_array($order->status, ['pending', 'confirmed', 'preparing', 'ready']);
                                        $isCompleted = $order->status === 'completed';
                                        $filterCategory = $isCompleted ? 'completed' : ($isInProgress ? 'in_progress' : 'other');
                                    @endphp
                                    <div class="order-card-item rounded-3xl border-2 border-slate-100 bg-white p-6 transition hover:border-indigo-500/40 hover:shadow-xl" data-category="{{ $filterCategory }}">
                                        
                                        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                                            <div class="flex flex-wrap items-center gap-4">
                                                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-900 text-white font-mono font-black text-base shadow-md">
                                                    <i data-lucide="package" class="h-6 w-6 text-indigo-400"></i>
                                                </div>
                                                <div>
                                                    <div class="flex items-center gap-2">
                                                        <span class="text-lg font-black text-slate-900">#{{ $order->order_number }}</span>
                                                        <span class="rounded-full px-3 py-1 text-xs font-black uppercase tracking-wider {{ $isCompleted ? 'bg-emerald-600 text-white shadow-sm' : ($order->status === 'cancelled' ? 'bg-rose-600 text-white' : 'bg-indigo-600 text-white shadow-sm') }}">
                                                            {{ $order->status_label }}
                                                        </span>
                                                        <span class="rounded-full bg-slate-100 border border-slate-300 px-3 py-1 text-xs font-bold text-slate-700">
                                                            {{ $order->payment_status_label }}
                                                        </span>
                                                    </div>
                                                    <p class="mt-1.5 text-xs text-slate-600 font-medium flex items-center gap-3">
                                                        <span class="flex items-center gap-1"><i data-lucide="calendar" class="h-4 w-4 text-indigo-600"></i> {{ optional($order->placed_at)->format('d/m/Y H:i') ?: '--' }}</span>
                                                        <span>•</span>
                                                        <span class="flex items-center gap-1"><i data-lucide="map-pin" class="h-4 w-4 text-emerald-600"></i> {{ optional($order->location)->name ?: 'Sucursal Principal' }}</span>
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="flex items-center justify-between lg:justify-end gap-6 pt-4 lg:pt-0 border-t border-slate-100 lg:border-t-0">
                                                <div class="text-end">
                                                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Monto Total</span>
                                                    <div class="text-2xl font-black text-slate-900">
                                                        {{ $symbol . number_format((float)$order->total, $precision) }}
                                                    </div>
                                                </div>

                                                <button type="button" onclick="toggleOrderDetails('order-details-{{ $order->id }}')" class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-black uppercase tracking-wider text-white transition hover:bg-indigo-600 shadow-md">
                                                    <span>Detalles</span>
                                                    <i data-lucide="chevron-down" class="h-4 w-4 transition-transform duration-200" id="icon-order-details-{{ $order->id }}"></i>
                                                </button>
                                            </div>
                                        </div>

                                        {{-- Expandable Order Items Details --}}
                                        <div id="order-details-{{ $order->id }}" class="hidden mt-6 pt-6 border-t-2 border-slate-100">
                                            @php
                                                $orderItems = $order->items ?? [];
                                            @endphp
                                            <h5 class="text-xs font-black uppercase tracking-wider text-indigo-700 mb-4 flex items-center gap-2">
                                                <i data-lucide="layers" class="h-4 w-4 text-indigo-600"></i>
                                                Productos Adquiridos ({{ count($orderItems) }})
                                            </h5>

                                            <div class="space-y-3 mb-6">
                                                @foreach ($orderItems as $item)
                                                    <div class="flex items-center justify-between rounded-2xl bg-slate-50 border border-slate-200 p-4 text-xs">
                                                        <div class="flex items-center gap-3">
                                                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-white font-bold shadow-sm">
                                                                <i data-lucide="shopping-bag" class="h-5 w-5"></i>
                                                            </div>
                                                            <div>
                                                                <p class="font-black text-slate-900 text-sm">{{ $item['product_name'] ?? 'Producto' }}</p>
                                                                @if (!empty($item['variation_name']))
                                                                    <p class="text-xs text-slate-500 font-medium">{{ $item['variation_name'] }}</p>
                                                                @endif
                                                            </div>
                                                        </div>
                                                        <div class="text-end">
                                                            <span class="text-slate-600 font-bold">Cant: {{ (int)($item['quantity'] ?? 1) }}</span>
                                                            <p class="font-black text-slate-900 text-sm mt-0.5">
                                                                {{ $symbol . number_format((float)($item['line_total'] ?? (($item['price'] ?? 0) * ($item['quantity'] ?? 1))), $precision) }}
                                                            </p>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>

                                            <div class="grid gap-4 sm:grid-cols-2 bg-indigo-50/70 border border-indigo-100 p-5 rounded-2xl text-xs text-slate-800">
                                                <div>
                                                    <span class="font-black text-indigo-900 block text-xs uppercase tracking-wider mb-1">Método de Pago:</span>
                                                    <p class="font-bold text-slate-900">{{ $order->payment_method_label ?? ($order->payment_method ?: 'No especificado') }}</p>
                                                </div>
                                                @if (!empty($order->notes))
                                                    <div>
                                                        <span class="font-black text-indigo-900 block text-xs uppercase tracking-wider mb-1">Notas del Pedido:</span>
                                                        <p class="italic font-medium text-slate-700">{{ $order->notes }}</p>
                                                    </div>
                                                @endif
                                            </div>

                                            @if (!empty($ai['installed']) && !empty($ai['supportEnabled']) && !empty($ai['supportUrl']))
                                                <div class="mt-4 flex justify-end">
                                                    <a href="{{ $ai['supportUrl'] }}" class="inline-flex items-center gap-2 text-xs font-black text-purple-700 hover:text-purple-900 bg-purple-50 px-4 py-2 rounded-xl border border-purple-200">
                                                        <i data-lucide="help-circle" class="h-4 w-4 text-purple-600"></i>
                                                        ¿Dudas sobre esta compra? Consultar al Asistente IA
                                                    </a>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            @if ($orders->hasPages())
                                <div class="mt-8 flex items-center justify-between border-t-2 border-slate-100 pt-6">
                                    @if ($orders->onFirstPage())
                                        <span class="inline-flex items-center gap-2 rounded-xl bg-slate-100 px-4 py-2 text-xs font-bold text-slate-400 cursor-not-allowed">
                                            <i data-lucide="arrow-left" class="h-4 w-4"></i> Anterior
                                        </span>
                                    @else
                                        <a href="{{ $orders->previousPageUrl() }}" class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2 text-xs font-black text-white hover:bg-indigo-600 transition shadow-md">
                                            <i data-lucide="arrow-left" class="h-4 w-4"></i> Anterior
                                        </a>
                                    @endif

                                    <span class="text-xs font-black text-slate-600">
                                        Página {{ $orders->currentPage() }} de {{ $orders->lastPage() }}
                                    </span>

                                    @if ($orders->hasMorePages())
                                        <a href="{{ $orders->nextPageUrl() }}" class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2 text-xs font-black text-white hover:bg-indigo-600 transition shadow-md">
                                            Siguiente <i data-lucide="arrow-right" class="h-4 w-4"></i>
                                        </a>
                                    @else
                                        <span class="inline-flex items-center gap-2 rounded-xl bg-slate-100 px-4 py-2 text-xs font-bold text-slate-400 cursor-not-allowed">
                                            Siguiente <i data-lucide="arrow-right" class="h-4 w-4"></i>
                                        </span>
                                    @endif
                                </div>
                            @endif
                        @endif
                    </div>
                </div>

                {{-- TAB 3: PROFILE SETTINGS --}}
                <div id="panel-profile" class="dashboard-panel hidden">
                    <div class="mx-auto max-w-3xl rounded-3xl border-t-4 border-indigo-600 bg-white p-6 sm:p-8 shadow-xl">
                        <div class="mb-6 pb-4 border-b-2 border-slate-100 flex items-center gap-4">
                            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-600 text-white shadow-md shadow-indigo-600/30">
                                <i data-lucide="user-edit" class="h-6 w-6"></i>
                            </div>
                            <div>
                                <h3 class="text-2xl font-black text-slate-900">Editar Datos Personales</h3>
                                <p class="text-xs font-bold text-slate-500">Actualiza tu información de contacto y dirección principal de entrega.</p>
                            </div>
                        </div>

                        <form action="{{ $updateUrl }}" method="POST" class="space-y-6">
                            @csrf
                            <div>
                                <label for="name" class="block text-xs font-black uppercase tracking-wider text-slate-800 mb-2">
                                    Nombre Completo *
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-indigo-600">
                                        <i data-lucide="user" class="h-5 w-5"></i>
                                    </div>
                                    <input type="text" name="name" id="name" required value="{{ old('name', $customer['name'] ?? '') }}"
                                        class="w-full rounded-2xl border-2 border-slate-200 bg-slate-50/50 pl-12 pr-4 py-3 text-sm font-bold text-slate-900 focus:bg-white focus:border-indigo-600 focus:ring-4 focus:ring-indigo-600/20 transition outline-none" />
                                </div>
                            </div>

                            <div class="grid gap-6 sm:grid-cols-2">
                                <div>
                                    <label for="phone" class="block text-xs font-black uppercase tracking-wider text-slate-800 mb-2">
                                        Teléfono de Contacto *
                                    </label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-indigo-600">
                                            <i data-lucide="phone" class="h-5 w-5"></i>
                                        </div>
                                        <input type="text" name="phone" id="phone" required value="{{ old('phone', $customer['phone'] ?? '') }}"
                                            class="w-full rounded-2xl border-2 border-slate-200 bg-slate-50/50 pl-12 pr-4 py-3 text-sm font-bold text-slate-900 focus:bg-white focus:border-indigo-600 focus:ring-4 focus:ring-indigo-600/20 transition outline-none" />
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-black uppercase tracking-wider text-slate-800 mb-2">
                                        Correo Electrónico
                                    </label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400">
                                            <i data-lucide="mail" class="h-5 w-5"></i>
                                        </div>
                                        <input type="email" disabled value="{{ $customer['email'] ?? '' }}"
                                            class="w-full rounded-2xl border-2 border-slate-200 bg-slate-100 pl-12 pr-4 py-3 text-sm font-bold text-slate-500 cursor-not-allowed" />
                                    </div>
                                    <span class="text-[11px] font-bold text-slate-400 mt-1 block">Vincualdo de forma segura a tu cuenta</span>
                                </div>
                            </div>

                            <div>
                                <label for="address" class="block text-xs font-black uppercase tracking-wider text-slate-800 mb-2">
                                    Dirección Principal de Entrega
                                </label>
                                <div class="relative">
                                    <div class="absolute top-3.5 left-4 pointer-events-none text-indigo-600">
                                        <i data-lucide="map-pin" class="h-5 w-5"></i>
                                    </div>
                                    <textarea name="address" id="address" rows="3"
                                        class="w-full rounded-2xl border-2 border-slate-200 bg-slate-50/50 pl-12 pr-4 py-3 text-sm font-bold text-slate-900 focus:bg-white focus:border-indigo-600 focus:ring-4 focus:ring-indigo-600/20 transition outline-none"
                                        placeholder="Ej: Av. Principal 123, Depto 4B, Referencia de entrega...">{{ old('address', $customer['address'] ?? '') }}</textarea>
                                </div>
                            </div>

                            <div class="pt-4 flex justify-end">
                                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 px-8 py-3.5 text-xs font-black uppercase tracking-wider text-white transition hover:scale-105 shadow-lg shadow-indigo-600/30">
                                    <i data-lucide="save" class="h-5 w-5"></i>
                                    Guardar Cambios
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- TAB 4: SECURITY & PASSWORD --}}
                <div id="panel-security" class="dashboard-panel hidden">
                    <div class="mx-auto max-w-3xl rounded-3xl border-t-4 border-purple-600 bg-white p-6 sm:p-8 shadow-xl">
                        <div class="mb-6 pb-4 border-b-2 border-slate-100 flex items-center gap-4">
                            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-purple-600 text-white shadow-md shadow-purple-600/30">
                                <i data-lucide="shield-lock" class="h-6 w-6"></i>
                            </div>
                            <div>
                                <h3 class="text-2xl font-black text-slate-900">Seguridad y Contraseña</h3>
                                <p class="text-xs font-bold text-slate-500">Protege tu cuenta actualizando tu clave periódicamente.</p>
                            </div>
                        </div>

                        <form action="{{ $updateUrl }}" method="POST" class="space-y-6">
                            @csrf
                            <input type="hidden" name="name" value="{{ $customer['name'] ?? '' }}">
                            <input type="hidden" name="phone" value="{{ $customer['phone'] ?? '' }}">
                            <input type="hidden" name="address" value="{{ $customer['address'] ?? '' }}">

                            <div>
                                <label for="current_password" class="block text-xs font-black uppercase tracking-wider text-slate-800 mb-2">
                                    Contraseña Actual *
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-purple-600">
                                        <i data-lucide="lock" class="h-5 w-5"></i>
                                    </div>
                                    <input type="password" name="current_password" id="current_password" required
                                        class="w-full rounded-2xl border-2 border-slate-200 bg-slate-50/50 pl-12 pr-4 py-3 text-sm font-bold text-slate-900 focus:bg-white focus:border-purple-600 focus:ring-4 focus:ring-purple-600/20 transition outline-none"
                                        placeholder="Tu contraseña actual" />
                                </div>
                            </div>

                            <div class="grid gap-6 sm:grid-cols-2">
                                <div>
                                    <label for="new_password" class="block text-xs font-black uppercase tracking-wider text-slate-800 mb-2">
                                        Nueva Contraseña *
                                    </label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-purple-600">
                                            <i data-lucide="key" class="h-5 w-5"></i>
                                        </div>
                                        <input type="password" name="new_password" id="new_password" required minlength="6"
                                            class="w-full rounded-2xl border-2 border-slate-200 bg-slate-50/50 pl-12 pr-4 py-3 text-sm font-bold text-slate-900 focus:bg-white focus:border-purple-600 focus:ring-4 focus:ring-purple-600/20 transition outline-none"
                                            placeholder="Mínimo 6 caracteres" />
                                    </div>
                                </div>

                                <div>
                                    <label for="new_password_confirmation" class="block text-xs font-black uppercase tracking-wider text-slate-800 mb-2">
                                        Confirmar Nueva Contraseña *
                                    </label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-purple-600">
                                            <i data-lucide="check-circle" class="h-5 w-5"></i>
                                        </div>
                                        <input type="password" name="new_password_confirmation" id="new_password_confirmation" required minlength="6"
                                            class="w-full rounded-2xl border-2 border-slate-200 bg-slate-50/50 pl-12 pr-4 py-3 text-sm font-bold text-slate-900 focus:bg-white focus:border-purple-600 focus:ring-4 focus:ring-purple-600/20 transition outline-none"
                                            placeholder="Repite la contraseña" />
                                    </div>
                                </div>
                            </div>

                            <div class="pt-4 flex justify-end">
                                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-purple-600 to-indigo-600 px-8 py-3.5 text-xs font-black uppercase tracking-wider text-white transition hover:scale-105 shadow-lg shadow-purple-600/30">
                                    <i data-lucide="lock" class="h-5 w-5"></i>
                                    Actualizar Contraseña
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- Interactive Client-side Script --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }

            const tabButtons = document.querySelectorAll('.dashboard-tab-btn');
            const tabPanels = document.querySelectorAll('.dashboard-panel');

            function switchDashboardTab(targetTab) {
                tabButtons.forEach(btn => {
                    const isTarget = btn.getAttribute('data-tab-target') === targetTab;
                    if (isTarget) {
                        btn.classList.remove('text-slate-300', 'hover:bg-slate-800', 'hover:text-white');
                        btn.classList.add('text-white', 'bg-gradient-to-r', 'from-indigo-600', 'to-purple-600', 'shadow-lg', 'shadow-indigo-600/30');
                    } else {
                        btn.classList.remove('text-white', 'bg-gradient-to-r', 'from-indigo-600', 'to-purple-600', 'shadow-lg', 'shadow-indigo-600/30');
                        btn.classList.add('text-slate-300', 'hover:bg-slate-800', 'hover:text-white');
                    }
                });

                tabPanels.forEach(panel => {
                    if (panel.id === 'panel-' + targetTab) {
                        panel.classList.remove('hidden');
                    } else {
                        panel.classList.add('hidden');
                    }
                });

                if (history.pushState) {
                    history.pushState(null, null, '#' + targetTab);
                } else {
                    location.hash = '#' + targetTab;
                }

                if (window.lucide && typeof window.lucide.createIcons === 'function') {
                    window.lucide.createIcons();
                }
            }

            window.switchDashboardTab = switchDashboardTab;

            tabButtons.forEach(btn => {
                btn.addEventListener('click', function() {
                    const target = this.getAttribute('data-tab-target');
                    switchDashboardTab(target);
                });
            });

            const hash = window.location.hash.replace('#', '');
            if (hash && document.getElementById('panel-' + hash)) {
                switchDashboardTab(hash);
            }
        });

        function toggleOrderDetails(detailId) {
            const el = document.getElementById(detailId);
            const icon = document.getElementById('icon-' + detailId);
            if (el) {
                el.classList.toggle('hidden');
                if (icon) {
                    icon.classList.toggle('rotate-180');
                }
            }
        }

        function filterOrders(category) {
            const filterBtns = document.querySelectorAll('.order-filter-btn');
            filterBtns.forEach(btn => {
                btn.classList.remove('text-white', 'bg-indigo-600', 'shadow-md');
                btn.classList.add('text-slate-300', 'hover:text-white');
            });
            if (event && event.currentTarget) {
                event.currentTarget.classList.remove('text-slate-300', 'hover:text-white');
                event.currentTarget.classList.add('text-white', 'bg-indigo-600', 'shadow-md');
            }

            const items = document.querySelectorAll('.order-card-item');
            items.forEach(item => {
                if (category === 'all' || item.getAttribute('data-category') === category) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        }
    </script>
@endsection
