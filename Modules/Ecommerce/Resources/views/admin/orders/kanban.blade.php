@extends('layouts.app')
@section('title', __('ecommerce::lang.online_orders') . ' - ' . __('ecommerce::lang.kanban_view'))

@section('content')
        <section class="app-content-header">
            <div class="container-fluid d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <span class="text-uppercase text-body-secondary small fw-semibold">
                        <i class="fas fa-columns"></i>
                        {{ __('ecommerce::lang.online_orders') }}
                    </span>
                    <h1 class="mb-1 fs-3">{{ __('ecommerce::lang.kanban_view') }}</h1>
                    <p class="text-body-secondary mb-2">{{ __('ecommerce::lang.drag_drop_notice') }}</p>

                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge text-bg-info">
                            <i class="fas fa-shopping-bag"></i>
                            {{ __('ecommerce::lang.summary_total_orders') }}: {{ $summary['total_orders'] }}
                        </span>
                        <span class="badge text-bg-warning">
                            <i class="fas fa-hourglass-half"></i>
                            {{ __('ecommerce::lang.summary_pending_orders') }}: {{ $summary['pending_orders'] }}
                        </span>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('ecommerce.orders.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-list"></i>
                        {{ __('ecommerce::lang.list_view') }}
                    </a>
                    <a href="{{ route('ecommerce.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-chart-line"></i>
                        {{ __('ecommerce::lang.dashboard') }}
                    </a>
                </div>
            </div>
        </section>

        <section class="app-content">
            <div class="container-fluid">
            <div class="card mb-3">
                <div class="card-body">
                    <form method="GET" action="{{ route('ecommerce.orders.kanban') }}" class="row g-2">
                        <div class="col-md-5">
                            <input type="text" name="q" class="form-control form-control-sm" value="{{ request('q') }}"
                                placeholder="{{ __('ecommerce::lang.search_orders_placeholder') }}">
                        </div>
                        <div class="col-md-4">
                            <select name="location_id" class="form-select form-select-sm">
                                <option value="">{{ __('lang_v1.all') }} {{ __('ecommerce::lang.location') }}</option>
                                @foreach ($locations as $locId => $locName)
                                    <option value="{{ $locId }}" {{ (string) request('location_id') === (string) $locId ? 'selected' : '' }}>
                                        {{ $locName }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-sm btn-primary">
                                <i class="fas fa-filter"></i> {{ __('report.filter') }}
                            </button>
                            <a href="{{ route('ecommerce.orders.kanban') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-undo"></i> {{ __('ecommerce::lang.clear_filters') }}
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- KANBAN BOARD CONTAINER -->
            <div class="kanban-board row row-cols-1 row-cols-md-2 row-cols-xl-3 row-cols-xxl-6 g-3 align-items-start">
                @foreach ($kanbanColumns as $statusKey => $columnData)
                    <div class="kanban-column col card h-100 p-0" data-status="{{ $statusKey }}">
                        <div class="kanban-column-header card-header d-flex align-items-center justify-content-between gap-2">
                            <span>{{ $columnData['label'] }}</span>
                            <span class="badge-count badge text-bg-secondary" id="count-{{ $statusKey }}">{{ count($columnData['orders']) }}</span>
                        </div>
                        <div class="kanban-cards-container card-body vstack gap-2" id="container-{{ $statusKey }}" ondragover="allowDrop(event)" ondrop="dropOrder(event, '{{ $statusKey }}')">
                            @foreach ($columnData['orders'] as $order)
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
                                <div class="kanban-card border rounded p-2 bg-body" id="card-{{ $order->id }}" @if ($canUpdateStatus) draggable="true" ondragstart="dragOrder(event, {{ $order->id }})" @endif>
                                    <div class="kanban-card-header d-flex justify-content-between align-items-center gap-2 mb-2">
                                        <a href="{{ route('ecommerce.orders.show', $order) }}" class="kanban-card-title fw-semibold text-decoration-none">
                                            {{ $order->order_number }}
                                        </a>
                                        <span class="{{ $order->payment_status_badge_class }} small">
                                            {{ $order->payment_status_label }}
                                        </span>
                                    </div>

                                    <div class="kanban-card-customer fw-semibold small mb-1">
                                        <i class="fas fa-user-circle text-body-secondary"></i> {{ $order->customer_name }}
                                    </div>

                                    <div class="kanban-card-meta text-body-secondary small d-flex flex-wrap gap-2 align-items-center mb-2">
                                        <span><i class="far fa-clock"></i> {{ optional($order->placed_at)->format('d/m H:i') }}</span>
                                        @if (!empty($order->payment_method))
                                            <span class="badge text-bg-light border">
                                                {{ $order->payment_method_label }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="mb-2">
                                        @if (!empty($order->transaction_id))
                                            <span class="badge text-bg-success">
                                                <i class="fas fa-link"></i> {{ __('ecommerce::lang.linked_orders') }}
                                            </span>
                                        @else
                                            <span class="badge text-bg-warning">
                                                <i class="fas fa-unlink"></i> {{ __('ecommerce::lang.unlinked_orders') }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="kanban-card-actions d-flex align-items-center justify-content-between gap-2 border-top pt-2 mt-2">
                                        <span class="kanban-card-price fw-bold text-success">
                                            {{ number_format((float) $order->total, 2) }} {{ $order->currency_code }}
                                        </span>
                                        <div class="d-flex gap-1">
                                            @if(!empty($cleanPhone))
                                                <a href="{{ $waUrl }}" target="_blank" class="btn btn-success btn-sm" title="{{ __('ecommerce::lang.whatsapp_chat') }}">
                                                    <i class="fab fa-whatsapp"></i> Chat
                                                </a>
                                            @endif
                                            <div class="dropdown">
                                                <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                    <i class="fas fa-cog"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    <li>
                                                        <a class="dropdown-item" href="{{ route('ecommerce.orders.show', $order) }}">
                                                            <i class="fas fa-eye"></i> {{ __('messages.view') }}
                                                        </a>
                                                    </li>
                                                    @if ($canUpdateStatus)
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li class="dropdown-header">{{ __('ecommerce::lang.status') }}</li>
                                                    @foreach ($statusOptions as $stKey => $stLabel)
                                                        @if ($stKey !== $order->status && ($stKey !== 'cancelled' || $canCancelOrders))
                                                            <li>
                                                                <a class="dropdown-item" href="javascript:void(0)" onclick="quickChangeStatus({{ $order->id }}, '{{ $stKey }}')">
                                                                    <i class="fas fa-angle-right"></i> Mover a {{ $stLabel }}
                                                                </a>
                                                            </li>
                                                        @endif
                                                    @endforeach
                                                    @endif
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            </div>
        </section>

    @push('javascript')
        <script>
            function dragOrder(ev, orderId) {
                ev.dataTransfer.setData("text/plain", orderId);
                ev.target.classList.add('dragging');
            }

            function allowDrop(ev) {
                ev.preventDefault();
            }

            function dropOrder(ev, targetStatus) {
                ev.preventDefault();
                var orderId = ev.dataTransfer.getData("text/plain");
                var card = document.getElementById("card-" + orderId);
                if (card) {
                    card.classList.remove('dragging');
                    quickChangeStatus(orderId, targetStatus);
                }
            }

            function quickChangeStatus(orderId, newStatus) {
                $.ajax({
                    url: '/ecommerce/orders/' + orderId + '/quick-update-status',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        status: newStatus
                    },
                    success: function(response) {
                        if (response.success) {
                            toastr.success(response.msg);
                            // Move card element to target column container in DOM
                            var card = document.getElementById("card-" + orderId);
                            var targetContainer = document.getElementById("container-" + newStatus);
                            if (card && targetContainer) {
                                targetContainer.prepend(card);
                                updateCounts();
                            }
                        } else {
                            toastr.error('Error al actualizar estado');
                        }
                    },
                    error: function(err) {
                        toastr.error('Ocurrió un error al actualizar el estado.');
                    }
                });
            }

            function updateCounts() {
                $('.kanban-column').each(function() {
                    var status = $(this).data('status');
                    var count = $('#container-' + status + ' .kanban-card').length;
                    $('#count-' + status).text(count);
                });
            }
        </script>
    @endpush
@endsection
