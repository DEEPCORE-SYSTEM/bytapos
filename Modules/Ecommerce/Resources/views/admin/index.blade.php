@extends('layouts.app')
@section('title', __('ecommerce::lang.ecommerce'))

@section('content')
    @php
        $storeIsEnabled = !empty($settings['enabled']);
        $storefrontLocation = $locations->firstWhere('is_ecommerce_enabled', true);
        $totalOrders = max(1, array_sum($orderCounts));
    @endphp

        <section class="app-content-header">
            <div class="container-fluid d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <span class="text-uppercase text-body-secondary small fw-semibold">
                        <i class="fas fa-store"></i>
                        {{ __('ecommerce::lang.ecommerce') }}
                    </span>
                    <h1 class="mb-1 fs-3">{{ __('ecommerce::lang.manage_storefront') }}</h1>
                    <p class="text-body-secondary mb-0">{{ __('ecommerce::lang.manage_storefront_description') }}</p>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    @if ($canViewOrders)
                        <a href="{{ route('ecommerce.orders.kanban') }}" class="btn btn-sm btn-primary">
                            <i class="fas fa-columns"></i>
                            {{ __('ecommerce::lang.kanban_view') }}
                        </a>
                    @endif
                    @if ($canManageStore)
                        <a href="{{ route('ecommerce.settings') }}" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-sliders-h"></i>
                            {{ __('ecommerce::lang.manage_settings') }}
                        </a>
                    @endif
                    @if ($storefrontLocation && $storeIsEnabled)
                        <a href="{{ $storefrontLocation->storefront_url }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-external-link-alt"></i>
                            {{ __('ecommerce::lang.open_store') }}
                        </a>
                    @endif
                </div>
            </div>
        </section>

        @if ($canManageStore || $canViewOrders)
            <div class="app-content">
                <div class="container-fluid">
                <!-- DATE RANGE FILTER TOOLBAR -->
                <div class="card mb-3">
                    <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-2 py-2">
                        <div>
                            <span class="fw-semibold">
                                <i class="fas fa-calendar-alt text-primary"></i> {{ __('ecommerce::lang.date_range') }}:
                            </span>
                        </div>
                        <div class="btn-group">
                            <a href="{{ route('ecommerce.index', ['date_range' => 'all']) }}" class="btn btn-sm {{ ($dateRange ?? 'all') === 'all' ? 'btn-primary' : 'btn-outline-secondary' }}">
                                {{ __('ecommerce::lang.all_time') }}
                            </a>
                            <a href="{{ route('ecommerce.index', ['date_range' => 'today']) }}" class="btn btn-sm {{ ($dateRange ?? '') === 'today' ? 'btn-primary' : 'btn-outline-secondary' }}">
                                {{ __('ecommerce::lang.today') }}
                            </a>
                            <a href="{{ route('ecommerce.index', ['date_range' => 'this_week']) }}" class="btn btn-sm {{ ($dateRange ?? '') === 'this_week' ? 'btn-primary' : 'btn-outline-secondary' }}">
                                {{ __('ecommerce::lang.this_week') }}
                            </a>
                            <a href="{{ route('ecommerce.index', ['date_range' => 'this_month']) }}" class="btn btn-sm {{ ($dateRange ?? '') === 'this_month' ? 'btn-primary' : 'btn-outline-secondary' }}">
                                {{ __('ecommerce::lang.this_month') }}
                            </a>
                        </div>
                    </div>
                </div>

                <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3 mb-3">
                    @if ($canViewOrders)
                        <article class="col"><div class="card card-body h-100"><i class="fas fa-shopping-bag text-primary fs-4 mb-2"></i><span class="text-body-secondary">{{ __('ecommerce::lang.summary_total_orders') }}</span><strong class="fs-3">{{ $orderSummary['total_orders'] }}</strong><small class="d-block fs-6 fw-normal text-body-secondary">{{ __('ecommerce::lang.recent_online_orders') }}</small></div></article>

                        <article class="col"><div class="card card-body h-100"><i class="fas fa-coins text-primary fs-4 mb-2"></i><span class="text-body-secondary">{{ __('ecommerce::lang.summary_total_revenue') }}</span><strong class="fs-3">{{ number_format((float) $orderSummary['total_revenue'], 2) }}</strong><small class="d-block fs-6 fw-normal text-body-secondary">{{ __('ecommerce::lang.operational_overview') }}</small></div></article>

                        <article class="col"><div class="card card-body h-100"><i class="fas fa-receipt text-primary fs-4 mb-2"></i><span class="text-body-secondary">{{ __('ecommerce::lang.avg_ticket') }}</span><strong class="fs-3">{{ number_format((float) ($orderSummary['avg_ticket'] ?? 0), 2) }}</strong><small class="d-block fs-6 fw-normal text-body-secondary">Promedio por compra online</small></div></article>

                        <article class="col"><div class="card card-body h-100"><i class="fas fa-clock text-primary fs-4 mb-2"></i><span class="text-body-secondary">{{ __('ecommerce::lang.summary_pending_orders') }}</span><strong class="fs-3">{{ $orderSummary['pending_orders'] }}</strong><small class="d-block fs-6 fw-normal text-body-secondary">{{ __('ecommerce::lang.operational_overview') }}</small></div></article>
                    @endif
                </div>

                @if ($canViewOrders && !empty($chartData))
                    <!-- ANALYTICS CHARTS SECTION -->
                    <div class="row mb-3">
                        <div class="col-md-8">
                            <div class="card h-100">
                                <div class="card-header">
                                    <div>
                                        <h3 class="card-title fs-6 fw-semibold mb-0"><i class="fas fa-chart-line text-primary"></i> {{ __('ecommerce::lang.sales_trend') }}</h3>
                                        <p class="text-body-secondary small mb-0">Evolución de ingresos por ventas online en los últimos 7 días</p>
                                    </div>
                                </div>
                                <div class="card-body ratio ratio-16x9">
                                    <canvas id="salesTrendChart"></canvas>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card h-100">
                                <div class="card-header">
                                    <div>
                                        <h3 class="card-title fs-6 fw-semibold mb-0"><i class="fas fa-chart-pie text-primary"></i> {{ __('ecommerce::lang.order_distribution') }}</h3>
                                        <p class="text-body-secondary small mb-0">Porcentaje por estado de pedido</p>
                                    </div>
                                </div>
                                <div class="card-body ratio ratio-16x9">
                                    <canvas id="orderStatusChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="row">
                    @if ($canManageStore)
                        <div class="col-md-8">
                            <div class="card mb-3">
                                <div class="card-header">
                                    <div>
                                        <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ecommerce::lang.public_store_links') }}</h3>
                                        <p class="text-body-secondary small mb-0">{{ __('ecommerce::lang.configure_store_to_publish') }}</p>
                                    </div>
                                </div>
                                <div class="card-body p-0 table-responsive">
                                    <table class="table table-striped table-hover align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th>{{ __('ecommerce::lang.location') }}</th>
                                                <th>{{ __('ecommerce::lang.store_status') }}</th>
                                                <th>{{ __('ecommerce::lang.entry_link') }}</th>
                                                <th>{{ __('ecommerce::lang.direct_store_link') }}</th>
                                                <th>{{ __('messages.action') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($locations as $location)
                                                <tr>
                                                    <td>
                                                        <span class="fw-semibold d-block">{{ $location->name }}</span>
                                                        <span class="text-body-secondary small">
                                                            {{ $location->is_ecommerce_enabled ? __('ecommerce::lang.storefront_ready') : __('ecommerce::lang.configure_store_to_publish') }}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="badge {{ $location->is_ecommerce_enabled ? 'text-bg-success' : 'text-bg-secondary' }}">
                                                            <i class="fas {{ $location->is_ecommerce_enabled ? 'fa-check-circle' : 'fa-minus-circle' }}"></i>
                                                            {{ $location->is_ecommerce_enabled ? __('ecommerce::lang.enabled') : __('ecommerce::lang.disabled') }}
                                                        </span>
                                                    </td>
                                                    <td><code>{{ $location->business_storefront_url }}</code></td>
                                                    <td><code>{{ $location->storefront_url }}</code></td>
                                                    <td>
                                                        @if ($location->is_ecommerce_enabled && $storeIsEnabled)
                                                            <a href="{{ $location->storefront_url }}" target="_blank" class="btn btn-outline-secondary btn-sm">
                                                                <i class="fas fa-eye"></i>
                                                                {{ __('ecommerce::lang.open_store') }}
                                                            </a>
                                                        @else
                                                            <span class="text-body-secondary small">{{ __('ecommerce::lang.configure_store_to_publish') }}</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="5" class="text-center text-body-secondary py-4">{{ __('ecommerce::lang.no_locations_available') }}</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card mb-3">
                                <div class="card-header">
                                    <div>
                                        <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ecommerce::lang.store_snapshot') }}</h3>
                                        <p class="text-body-secondary small mb-0">{{ __('ecommerce::lang.shopping_experience') }}</p>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="vstack gap-2">
                                        <div class="border rounded p-3">
                                            <span>{{ __('ecommerce::lang.hero_title') }}</span>
                                            <strong>{{ $settings['hero_title'] ?? $business->name }}</strong>
                                        </div>
                                        <div class="border rounded p-3">
                                            <span>{{ __('ecommerce::lang.default_location') }}</span>
                                            <strong>{{ optional($locations->firstWhere('id', $settings['default_location_id']))->name ?? __('ecommerce::lang.automatic') }}</strong>
                                        </div>
                                        <div class="border rounded p-3">
                                            <span>{{ __('ecommerce::lang.order_prefix') }}</span>
                                            <strong>{{ $settings['order_prefix'] }}</strong>
                                        </div>
                                        <div class="border rounded p-3">
                                            <span>{{ __('ecommerce::lang.default_order_status') }}</span>
                                            <strong>{{ $statusOptions[$settings['default_order_status']] ?? __('ecommerce::lang.pending') }}</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    @endif
                </div>

                @if ($canViewOrders)
                    <div class="row">
                        <div class="col-md-4">
                            <div class="card mb-3">
                                <div class="card-header">
                                    <div>
                                        <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ecommerce::lang.order_pipeline') }}</h3>
                                        <p class="text-body-secondary small mb-0">{{ __('ecommerce::lang.operational_overview') }}</p>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="vstack gap-3">
                                        @foreach ($statusOptions as $statusKey => $statusLabel)
                                            @php
                                                $count = $orderCounts[$statusKey] ?? 0;
                                                $percent = round(($count / $totalOrders) * 100);
                                            @endphp
                                            <div>
                                                <div class="d-flex justify-content-between mb-1">
                                                    <span>{{ $statusLabel }}</span>
                                                    <span>{{ $count }}</span>
                                                </div>
                                                <div class="progress" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                                                    <div class="progress-bar" style="width: {{ $percent }}%;"></div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                        </div>

                        <div class="col-md-8">
                            <div class="card mb-3">
                                <div class="card-header d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ecommerce::lang.recent_online_orders') }}</h3>
                                        <p class="text-body-secondary small mb-0">{{ __('ecommerce::lang.checkout_description') }}</p>
                                    </div>
                                    <a href="{{ route('ecommerce.orders.index') }}" class="btn btn-outline-secondary btn-sm">
                                        <i class="fas fa-list"></i>
                                        {{ __('ecommerce::lang.view_orders') }}
                                    </a>
                                </div>
                                <div class="card-body p-0 table-responsive">
                                    <table class="table table-striped table-hover align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th>{{ __('ecommerce::lang.order_number') }}</th>
                                                <th>{{ __('ecommerce::lang.customer') }}</th>
                                                <th>{{ __('ecommerce::lang.location') }}</th>
                                                <th>{{ __('ecommerce::lang.status') }}</th>
                                                <th>{{ __('ecommerce::lang.sale_link_status') }}</th>
                                                <th>{{ __('ecommerce::lang.total') }}</th>
                                                <th>{{ __('ecommerce::lang.placed_at') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($recentOrders as $order)
                                                <tr>
                                                    <td>
                                                        <a href="{{ route('ecommerce.orders.show', $order) }}" class="fw-semibold">
                                                            {{ $order->order_number }}
                                                        </a>
                                                    </td>
                                                    <td>
                                                        <span class="fw-semibold d-block">{{ $order->customer_name }}</span>
                                                        <span class="text-body-secondary small">{{ $order->customer_phone }}</span>
                                                    </td>
                                                    <td>{{ $order->location->name ?? '--' }}</td>
                                                    <td>
                                                        <span class="{{ $order->status_badge_class }}">{{ $order->status_label }}</span>
                                                    </td>
                                                    <td>
                                                        @if (!empty($order->transaction_id))
                                                            <span class="badge text-bg-success">{{ __('ecommerce::lang.linked_orders') }}</span>
                                                        @else
                                                            <span class="badge text-bg-secondary">{{ __('ecommerce::lang.unlinked_orders') }}</span>
                                                        @endif
                                                    </td>
                                                    <td>{{ number_format((float) $order->total, 2) }} {{ $order->currency_code }}</td>
                                                    <td>{{ optional($order->placed_at)->format('Y-m-d H:i') }}</td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="7" class="text-center text-body-secondary py-4">{{ __('ecommerce::lang.no_orders_yet') }}</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
                </div>
            </div>
        @endif

    @push('javascript')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@2.9.4/dist/Chart.min.js"></script>
        <script>
            @if ($canViewOrders && !empty($chartData))
                $(document).ready(function() {
                    // Line Chart - Sales Trend
                    var ctxTrend = document.getElementById('salesTrendChart');
                    if (ctxTrend) {
                        new Chart(ctxTrend.getContext('2d'), {
                            type: 'line',
                            data: {
                                labels: {!! json_encode($chartData['labels']) !!},
                                datasets: [{
                                    label: 'Ventas (S/.)',
                                    data: {!! json_encode($chartData['revenues']) !!},
                                    borderColor: '#2563eb',
                                    backgroundColor: 'rgba(37, 99, 235, 0.08)',
                                    borderWidth: 3,
                                    pointBackgroundColor: '#2563eb',
                                    pointRadius: 4,
                                    fill: true
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                legend: { display: false },
                                scales: {
                                    yAxes: [{
                                        ticks: { beginAtZero: true }
                                    }]
                                }
                            }
                        });
                    }

                    // Donut Chart - Status Distribution
                    var ctxStatus = document.getElementById('orderStatusChart');
                    if (ctxStatus) {
                        new Chart(ctxStatus.getContext('2d'), {
                            type: 'doughnut',
                            data: {
                                labels: [
                                    '{{ $statusOptions["pending"] ?? "Pendiente" }}',
                                    '{{ $statusOptions["confirmed"] ?? "Confirmado" }}',
                                    '{{ $statusOptions["preparing"] ?? "En preparacion" }}',
                                    '{{ $statusOptions["ready"] ?? "Listo" }}',
                                    '{{ $statusOptions["completed"] ?? "Completado" }}',
                                    '{{ $statusOptions["cancelled"] ?? "Cancelado" }}'
                                ],
                                datasets: [{
                                    data: [
                                        {{ $orderCounts['pending'] ?? 0 }},
                                        {{ $orderCounts['confirmed'] ?? 0 }},
                                        {{ $orderCounts['preparing'] ?? 0 }},
                                        {{ $orderCounts['ready'] ?? 0 }},
                                        {{ $orderCounts['completed'] ?? 0 }},
                                        {{ $orderCounts['cancelled'] ?? 0 }}
                                    ],
                                    backgroundColor: [
                                        '#f59e0b',
                                        '#3b82f6',
                                        '#8b5cf6',
                                        '#ec4899',
                                        '#10b981',
                                        '#64748b'
                                    ]
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                legend: { position: 'bottom', labels: { boxWidth: 12 } }
                            }
                        });
                    }
                });
            @endif
        </script>
    @endpush
@endsection
