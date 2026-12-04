@extends('layouts.app')
@section('title', __('ecommerce::lang.online_orders'))

@section('content')
    @php
        $activeFilterCount = collect([
            request('q'),
            request('status'),
            request('payment_status'),
            request('location_id'),
            request('link_status'),
            request('date_from'),
            request('date_to'),
        ])->filter(function ($value) {
            return $value !== null && $value !== '';
        })->count();
    @endphp

        <section class="app-content-header">
            <div class="container-fluid d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <span class="text-uppercase text-body-secondary small fw-semibold">
                        <i class="fas fa-receipt"></i>
                        {{ __('ecommerce::lang.online_orders') }}
                    </span>
                    <h1 class="mb-1 fs-3">{{ __('ecommerce::lang.online_orders') }}</h1>
                    <p class="text-body-secondary mb-2">{{ __('ecommerce::lang.manage_storefront_description') }}</p>

                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge text-bg-info">
                            <i class="fas fa-filter"></i>
                            {{ __('report.filter') }}: {{ $activeFilterCount }}
                        </span>
                        <span class="badge {{ ($summary['pending_orders'] ?? 0) > 0 ? 'text-bg-warning' : 'text-bg-success' }}">
                            <i class="fas fa-hourglass-half"></i>
                            {{ __('ecommerce::lang.summary_pending_orders') }}: {{ $summary['pending_orders'] }}
                        </span>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('ecommerce.orders.kanban') }}" class="btn btn-sm btn-primary">
                        <i class="fas fa-columns"></i>
                        {{ __('ecommerce::lang.kanban_view') }}
                    </a>
                    <a href="{{ route('ecommerce.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-chart-line"></i>
                        {{ __('ecommerce::lang.dashboard') }}
                    </a>
                    <a href="{{ route('ecommerce.settings') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-cog"></i>
                        {{ __('ecommerce::lang.manage_settings') }}
                    </a>
                </div>
            </div>
        </section>

        <section class="app-content">
            <div class="container-fluid">
            <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3 mb-3">
                <article class="col"><div class="card card-body h-100"><i class="fas fa-shopping-bag text-primary fs-4 mb-2"></i><span class="text-body-secondary">{{ __('ecommerce::lang.summary_total_orders') }}</span><strong class="fs-3">{{ $summary['total_orders'] }}</strong><small class="d-block fs-6 fw-normal text-body-secondary">{{ __('ecommerce::lang.recent_online_orders') }}</small></div></article>
                <article class="col"><div class="card card-body h-100"><i class="fas fa-dollar-sign text-primary fs-4 mb-2"></i><span class="text-body-secondary">{{ __('ecommerce::lang.summary_total_revenue') }}</span><strong class="fs-3">{{ number_format((float) $summary['total_revenue'], 2) }}</strong><small class="d-block fs-6 fw-normal text-body-secondary">{{ __('ecommerce::lang.operational_overview') }}</small></div></article>
                <article class="col"><div class="card card-body h-100"><i class="fas fa-link text-primary fs-4 mb-2"></i><span class="text-body-secondary">{{ __('ecommerce::lang.summary_linked_orders') }}</span><strong class="fs-3">{{ $summary['linked_orders'] }}</strong><small class="d-block fs-6 fw-normal text-body-secondary">{{ __('ecommerce::lang.sale_link_status') }}</small></div></article>
                <article class="col"><div class="card card-body h-100"><i class="fas fa-unlink text-primary fs-4 mb-2"></i><span class="text-body-secondary">{{ __('ecommerce::lang.summary_unlinked_orders') }}</span><strong class="fs-3">{{ $summary['unlinked_orders'] }}</strong><small class="d-block fs-6 fw-normal text-body-secondary">{{ __('ecommerce::lang.linked_orders') }} / {{ __('ecommerce::lang.unlinked_orders') }}</small></div></article>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <div>
                        <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ecommerce::lang.catalog_filters') }}</h3>
                        <p class="text-body-secondary small mb-0">{{ __('ecommerce::lang.filtered_results') }}</p>
                    </div>
                </div>
                <div class="card-body">
                    <form method="GET">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label" for="q">{{ __('ecommerce::lang.search') }}</label>
                                    <input type="text" name="q" id="q" class="form-control form-control-sm" value="{{ request('q') }}"
                                        placeholder="{{ __('ecommerce::lang.search_orders_placeholder') }}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <label class="form-label" for="status">{{ __('ecommerce::lang.status') }}</label>
                                    <select name="status" id="status" class="form-select form-select-sm">
                                        <option value="">{{ __('lang_v1.all') }}</option>
                                        @foreach ($statusOptions as $value => $label)
                                            <option value="{{ $value }}" {{ request('status') === $value ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label" for="payment_status">{{ __('ecommerce::lang.payment_status') }}</label>
                                    <select name="payment_status" id="payment_status" class="form-select form-select-sm">
                                        <option value="">{{ __('lang_v1.all') }}</option>
                                        @foreach ($paymentStatusOptions as $value => $label)
                                            <option value="{{ $value }}" {{ request('payment_status') === $value ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label" for="location_id">{{ __('ecommerce::lang.filter_location') }}</label>
                                    <select name="location_id" id="location_id" class="form-select form-select-sm">
                                        <option value="">{{ __('lang_v1.all') }}</option>
                                        @foreach ($locations as $locationId => $locationName)
                                            <option value="{{ $locationId }}" {{ (string) request('location_id') === (string) $locationId ? 'selected' : '' }}>
                                                {{ $locationName }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label" for="link_status">{{ __('ecommerce::lang.filter_link_status') }}</label>
                                    <select name="link_status" id="link_status" class="form-select form-select-sm">
                                        <option value="">{{ __('lang_v1.all') }}</option>
                                        <option value="linked" {{ request('link_status') === 'linked' ? 'selected' : '' }}>
                                            {{ __('ecommerce::lang.linked_orders') }}
                                        </option>
                                        <option value="unlinked" {{ request('link_status') === 'unlinked' ? 'selected' : '' }}>
                                            {{ __('ecommerce::lang.unlinked_orders') }}
                                        </option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label" for="date_from">{{ __('report.date') }} {{ __('lang_v1.from') }}</label>
                                    <input type="date" name="date_from" id="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label" for="date_to">{{ __('report.date') }} {{ __('lang_v1.to') }}</label>
                                    <input type="date" name="date_to" id="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="d-flex gap-2 mt-4">
                                    <button type="submit" class="btn btn-sm btn-primary">
                                        <i class="fas fa-search"></i>
                                        {{ __('report.filter') }}
                                    </button>
                                    <a href="{{ route('ecommerce.orders.index') }}" class="btn btn-sm btn-outline-secondary">
                                        <i class="fas fa-undo"></i>
                                        {{ __('ecommerce::lang.clear_filters') }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
                    <div>
                        <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ecommerce::lang.online_orders') }}</h3>
                        <p class="text-body-secondary small mb-0">{{ __('ecommerce::lang.order_management') }}</p>
                    </div>

                    <!-- BATCH ACTIONS TOOLBAR -->
                    @if ($canBatchUpdate)
                    <div id="batch-actions-bar" class="d-flex gap-2 align-items-center">
                        <select id="batch_target_status" class="form-select form-select-sm w-auto">
                            <option value="">-- {{ __('ecommerce::lang.batch_change_status') }} --</option>
                            @foreach ($statusOptions as $stVal => $stLbl)
                                @continue($stVal === 'cancelled' && ! $canCancelOrders)
                                <option value="{{ $stVal }}">{{ $stLbl }}</option>
                            @endforeach
                        </select>
                        <button type="button" class="btn btn-primary btn-sm" id="btn-apply-batch">
                            <i class="fas fa-check-double"></i> {{ __('ecommerce::lang.apply_to_selected') }}
                        </button>
                    </div>
                    @endif
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="text-center">
                                    <input class="form-check-input" type="checkbox" id="select-all-orders">
                                </th>
                                <th>{{ __('ecommerce::lang.order_number') }}</th>
                                <th>{{ __('ecommerce::lang.customer') }}</th>
                                <th>{{ __('ecommerce::lang.location') }}</th>
                                <th>{{ __('ecommerce::lang.status') }}</th>
                                <th>{{ __('ecommerce::lang.payment_status') }}</th>
                                <th>{{ __('ecommerce::lang.total') }}</th>
                                <th>{{ __('ecommerce::lang.placed_at') }}</th>
                                <th>{{ __('messages.action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($orders as $order)
                                @php
                                    $cleanPhone = preg_replace('/[^0-9]/', '', $order->customer_phone ?? '');
                                    if (!str_starts_with($cleanPhone, '51') && strlen($cleanPhone) === 9) {
                                        $cleanPhone = '51' . $cleanPhone;
                                    }
                                    $waMsg = rawurlencode(__('ecommerce::lang.whatsapp_template_confirm', [
                                        'name' => $order->customer_name,
                                        'order' => $order->order_number,
                                        'total' => number_format((float)$order->total, 2) . ' ' . $order->currency_code,
                                        'status' => $order->status_label,
                                    ]));
                                    $waUrl = "https://wa.me/{$cleanPhone}?text={$waMsg}";
                                @endphp
                                <tr>
                                    <td class="text-center">
                                        <input type="checkbox" class="form-check-input order-select-checkbox" value="{{ $order->id }}">
                                    </td>
                                    <td>
                                        <a href="{{ route('ecommerce.orders.show', $order) }}" class="fw-semibold">
                                            {{ $order->order_number }}
                                        </a>
                                    </td>
                                    <td>
                                        <span class="fw-semibold d-block">{{ $order->customer_name }}</span>
                                        <span class="text-body-secondary small d-block">{{ $order->customer_phone }}</span>
                                        @if (!empty($order->customer_email))
                                            <span class="text-body-secondary small d-block">{{ $order->customer_email }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $order->location->name ?? '--' }}</td>
                                    <td><span class="{{ $order->status_badge_class }}">{{ $order->status_label }}</span></td>
                                    <td><span class="{{ $order->payment_status_badge_class }}">{{ $order->payment_status_label }}</span></td>
                                    <td>{{ number_format((float) $order->total, 2) }} {{ $order->currency_code }}</td>
                                    <td>{{ optional($order->placed_at)->format('Y-m-d H:i') }}</td>
                                    <td>
                                        <div class="mb-2">
                                            @if (!empty($order->transaction_id))
                                                <span class="badge text-bg-success">
                                                    <i class="fas fa-link"></i>
                                                    {{ __('ecommerce::lang.linked_orders') }}
                                                </span>
                                            @else
                                                <span class="badge text-bg-warning">
                                                    <i class="fas fa-unlink"></i>
                                                    {{ __('ecommerce::lang.unlinked_orders') }}
                                                </span>
                                            @endif
                                        </div>

                                        <div class="d-flex flex-wrap gap-1">
                                            @if(!empty($cleanPhone))
                                                <a href="{{ $waUrl }}" target="_blank" class="btn btn-sm btn-success" title="{{ __('ecommerce::lang.whatsapp_chat') }}">
                                                    <i class="fab fa-whatsapp"></i> Chat
                                                </a>
                                            @endif
                                            <a href="{{ route('ecommerce.orders.show', $order) }}" class="btn btn-outline-secondary btn-sm">
                                                <i class="fas fa-eye"></i>
                                                {{ __('messages.view') }}
                                            </a>
                                            @if (!empty($order->transaction_id))
                                                <a href="#" class="btn btn-primary btn-sm btn-modal"
                                                    data-container=".view_modal"
                                                    data-href="{{ action('SellController@show', [$order->transaction_id]) }}">
                                                    <i class="fas fa-file-invoice"></i>
                                                    {{ __('ecommerce::lang.view_linked_sale') }}
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-body-secondary py-4">{{ __('ecommerce::lang.no_orders_yet') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($orders->hasPages())
                    <div class="card-footer">
                        {{ $orders->links() }}
                    </div>
                @endif
            </div>
            </div>
        </section>

    @push('javascript')
        <script>
            $('#select-all-orders').on('change', function() {
                $('.order-select-checkbox').prop('checked', $(this).prop('checked'));
            });

            $('#btn-apply-batch').on('click', function() {
                var selectedIds = [];
                $('.order-select-checkbox:checked').each(function() {
                    selectedIds.push($(this).val());
                });

                var targetStatus = $('#batch_target_status').val();

                if (selectedIds.length === 0) {
                    toastr.warning('Por favor selecciona al menos un pedido.');
                    return;
                }

                if (!targetStatus) {
                    toastr.warning('Selecciona el nuevo estado a aplicar.');
                    return;
                }

                $.ajax({
                    url: '{{ route("ecommerce.orders.batch-update-status") }}',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        order_ids: selectedIds,
                        status: targetStatus
                    },
                    success: function(res) {
                        if (res.success) {
                            toastr.success(res.msg);
                            setTimeout(function() {
                                window.location.reload();
                            }, 800);
                        }
                    },
                    error: function() {
                        toastr.error('Ocurrió un error al procesar la actualización en lote.');
                    }
                });
            });
        </script>
    @endpush
@endsection
