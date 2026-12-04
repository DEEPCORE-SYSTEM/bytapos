@extends('layouts.app')
@section('title', $order->order_number)

@section('content')
        <section class="app-content-header">
            <div class="container-fluid d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <span class="text-uppercase text-body-secondary small fw-semibold">
                        <i class="fas fa-receipt"></i>
                        {{ __('ecommerce::lang.order_number') }}
                    </span>
                    <h1 class="mb-1 fs-3">{{ $order->order_number }}</h1>
                    <p class="text-body-secondary mb-2">{{ __('ecommerce::lang.order_management') }}</p>

                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge text-bg-info">
                            <i class="fas fa-user"></i>
                            {{ $order->customer_name }}
                        </span>
                        <span class="badge text-bg-secondary">
                            <i class="fas fa-calendar-alt"></i>
                            {{ optional($order->placed_at)->format('Y-m-d H:i') }}
                        </span>
                        <span class="badge text-bg-success">
                            <i class="fas fa-wallet"></i>
                            {{ number_format((float) $order->total, 2) }} {{ $order->currency_code }}
                        </span>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-2">
                        <span class="{{ $order->status_badge_class }}">{{ $order->status_label }}</span>
                        <span class="{{ $order->payment_status_badge_class }}">{{ $order->payment_status_label }}</span>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('ecommerce.orders.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i>
                        {{ __('ecommerce::lang.back_to_orders') }}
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
            </div>
        </section>

        <section class="app-content">
            <div class="container-fluid">
            <div class="row">
                <div class="col-md-4">
                    <div class="card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ecommerce::lang.customer_details') }}</h3>
                                <p class="text-body-secondary small mb-0">{{ __('ecommerce::lang.customer') }}</p>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="list-group list-group-flush">
                                <div class="list-group-item d-flex justify-content-between gap-3 px-0">
                                    <span class="text-body-secondary">{{ __('ecommerce::lang.customer_name') }}</span>
                                    <span class="fw-semibold text-end">{{ $order->customer_name }}</span>
                                </div>
                                @if (!empty($order->customer_email))
                                    <div class="list-group-item d-flex justify-content-between gap-3 px-0">
                                        <span class="text-body-secondary">{{ __('ecommerce::lang.customer_email') }}</span>
                                        <span class="fw-semibold text-end">{{ $order->customer_email }}</span>
                                    </div>
                                @endif
                                <div class="list-group-item d-flex justify-content-between gap-3 px-0">
                                    <span class="text-body-secondary">{{ __('ecommerce::lang.customer_phone') }}</span>
                                    <span class="fw-semibold text-end">{{ $order->customer_phone }}</span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between gap-3 px-0">
                                    <span class="text-body-secondary">{{ __('ecommerce::lang.customer_address') }}</span>
                                    <span class="fw-semibold text-end">{{ $order->customer_address ?: '--' }}</span>
                                </div>
                            </div>

                            @if (!empty($order->notes))
                                <div class="callout callout-info mt-3 mb-0">
                                    <strong>{{ __('ecommerce::lang.notes') }}</strong>
                                    <p>{{ $order->notes }}</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ecommerce::lang.fulfillment') }}</h3>
                                <p class="text-body-secondary small mb-0">{{ __('ecommerce::lang.status') }}</p>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="list-group list-group-flush">
                                <div class="list-group-item d-flex justify-content-between gap-3 px-0">
                                    <span class="text-body-secondary">{{ __('ecommerce::lang.location') }}</span>
                                    <span class="fw-semibold text-end">{{ $order->location->name ?? '--' }}</span>
                                </div>
                                @php
                                    $itemNames = collect($order->items ?? [])->mapWithKeys(fn ($item) => [
                                        (int) ($item['variation_id'] ?? 0) => trim(($item['product_name'] ?? '') . (!empty($item['variation_name']) ? ' - ' . $item['variation_name'] : '')),
                                    ]);
                                    $dispatchByLocation = $order->reservations
                                        ->whereIn('status', ['active', 'converted'])
                                        ->groupBy('location_id');
                                @endphp
                                @if ($dispatchByLocation->isNotEmpty())
                                    <div class="list-group-item px-0">
                                        <span class="text-body-secondary d-block mb-1">Despacho por sucursal</span>
                                        @foreach ($dispatchByLocation as $dispatchLocationId => $dispatchRows)
                                            <div class="mb-2">
                                                <span class="fw-semibold"><i class="fas fa-store"></i> {{ $fulfillmentLocations[$dispatchLocationId] ?? ('#' . $dispatchLocationId) }}</span>
                                                <ul class="small mb-0 ps-3">
                                                    @foreach ($dispatchRows->groupBy('variation_id') as $dispatchVariationId => $variationRows)
                                                        <li>{{ $itemNames[(int) $dispatchVariationId] ?? ('Variación #' . $dispatchVariationId) }} × {{ rtrim(rtrim(number_format((float) $variationRows->sum('quantity'), 4, '.', ''), '0'), '.') }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                                <div class="list-group-item d-flex justify-content-between gap-3 px-0">
                                    <span class="text-body-secondary">{{ __('ecommerce::lang.placed_at') }}</span>
                                    <span class="fw-semibold text-end">{{ optional($order->placed_at)->format('Y-m-d H:i') }}</span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between gap-3 px-0">
                                    <span class="text-body-secondary">{{ __('ecommerce::lang.confirmed_at') }}</span>
                                    <span class="fw-semibold text-end">{{ optional($order->confirmed_at)->format('Y-m-d H:i') ?? '--' }}</span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between gap-3 px-0">
                                    <span class="text-body-secondary">{{ __('ecommerce::lang.fulfilled_at') }}</span>
                                    <span class="fw-semibold text-end">{{ optional($order->fulfilled_at)->format('Y-m-d H:i') ?? '--' }}</span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between gap-3 px-0">
                                    <span class="text-body-secondary">{{ __('ecommerce::lang.cancelled_at') }}</span>
                                    <span class="fw-semibold text-end">{{ optional($order->cancelled_at)->format('Y-m-d H:i') ?? '--' }}</span>
                                </div>
                            </div>

                            @if (!empty($order->cancel_reason))
                                <div class="callout callout-warning mt-3 mb-0">
                                    <strong>{{ __('ecommerce::lang.cancel_reason') }}</strong>
                                    <p>{{ $order->cancel_reason }}</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    @if (!empty($order->transaction))
                        <div class="card mb-3">
                            <div class="card-header d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ecommerce::lang.linked_sale') }}</h3>
                                    <p class="text-body-secondary small mb-0">{{ __('ecommerce::lang.payment_status_synced_from_sale') }}</p>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="list-group list-group-flush">
                                    <div class="list-group-item d-flex justify-content-between gap-3 px-0">
                                        <span class="text-body-secondary">{{ __('sale.invoice_no') }}</span>
                                        <span class="fw-semibold text-end">{{ $order->transaction->invoice_no }}</span>
                                    </div>
                                    <div class="list-group-item d-flex justify-content-between gap-3 px-0">
                                        <span class="text-body-secondary">{{ __('sale.payment_status') }}</span>
                                        <span class="fw-semibold text-end">{{ __('lang_v1.' . \App\Models\Transaction::getPaymentStatus($order->transaction)) }}</span>
                                    </div>
                                    @if ($order->sales->count() > 1)
                                        <div class="list-group-item px-0">
                                            <span class="text-body-secondary d-block mb-1">Ventas por sucursal</span>
                                            @foreach ($order->sales as $sale)
                                                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                                    <span>{{ $sale->location->name ?? '--' }} · <strong>{{ optional($sale->transaction)->invoice_no ?? '--' }}</strong></span>
                                                    @if ($sale->transaction)
                                                        <a href="#" class="btn btn-outline-primary btn-xs btn-modal" data-container=".view_modal"
                                                            data-href="{{ action('SellController@show', [$sale->transaction_id]) }}">
                                                            <i class="fas fa-file-invoice"></i>
                                                        </a>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                    @if (!empty($order->transaction->shipping_status))
                                        <div class="list-group-item d-flex justify-content-between gap-3 px-0">
                                            <span class="text-body-secondary">{{ __('lang_v1.shipping_status') }}</span>
                                            <span class="fw-semibold text-end">
                                                {{ $order->transaction->shipping_status === 'cancelled' ? __('restaurant.cancelled') : __('lang_v1.' . $order->transaction->shipping_status) }}
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            <div class="card-footer">
                                <a href="#" class="btn btn-primary btn-sm btn-modal"
                                    data-container=".view_modal"
                                    data-href="{{ action('SellController@show', [$order->transaction_id]) }}">
                                    <i class="fas fa-file-invoice"></i>
                                    {{ __('ecommerce::lang.view_linked_sale') }}
                                </a>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="col-md-8">
                    @if (!empty($order->payment_proof_path))
                        <div class="card mb-3">
                            <div class="card-header d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <h3 class="card-title fs-6 fw-semibold mb-0">Comprobante de pago</h3>
                                    <p class="text-body-secondary small mb-0">Enviado {{ optional($order->payment_submitted_at)->format('Y-m-d H:i') }}</p>
                                </div>
                                @if ($canViewPaymentProof)
                                <a href="{{ route('ecommerce.orders.payment-proof', $order) }}" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-download"></i> Descargar comprobante
                                </a>
                                @endif
                            </div>
                            @if ($canApprovePayments && $order->status === 'payment_review')
                                <div class="card-body">
                                    <div class="alert alert-info mb-3">
                                        <strong>Verifica importe, operación y titular antes de aprobar.</strong>
                                        <p>Al aprobar se creará la venta final y recién se descontará el inventario.</p>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-5">
                                            <form action="{{ route('ecommerce.orders.payment.approve', $order) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('¿Confirmas que el pago es válido? Se creará la venta y se descontará el stock.')">
                                                    <i class="fas fa-check-circle"></i> Aprobar pago y crear venta
                                                </button>
                                            </form>
                                        </div>
                                        <div class="col-md-7">
                                            <form action="{{ route('ecommerce.orders.payment.reject', $order) }}" method="POST">
                                                @csrf
                                                <div class="input-group input-group-sm">
                                                    <input type="text" name="reason" required maxlength="1000" class="form-control form-control-sm" placeholder="Motivo del rechazo">
                                                    <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-times"></i> Rechazar</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @elseif (!empty($order->payment_rejection_reason))
                                <div class="card-body">
                                    <div class="alert alert-danger"><strong>Rechazado:</strong> {{ $order->payment_rejection_reason }}</div>
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ecommerce::lang.order_management') }}</h3>
                                <p class="text-body-secondary small mb-0">{{ __('ecommerce::lang.quick_summary') }}</p>
                            </div>
                        </div>
                        @if ($canUpdateOrders)
                            <form action="{{ route('ecommerce.orders.update', $order) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <div class="card-body">
                                    @if (!empty($order->payment_method))
                                        <div class="alert alert-info mb-3">
                                            <strong>{{ __('ecommerce::lang.payment_method') }}: {{ $order->payment_method_label }}</strong>
                                            @if (!empty($order->payment_reference))
                                                <p>{{ __('ecommerce::lang.payment_reference') }}: <code>{{ $order->payment_reference }}</code></p>
                                            @else
                                                <p>{{ __('ecommerce::lang.payment_reference_missing') }}</p>
                                            @endif
                                        </div>
                                    @endif

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label" for="status">{{ __('ecommerce::lang.status') }}</label>
                                                <select name="status" id="status" class="form-select form-select-sm">
                                                    @foreach ($statusOptions as $value => $label)
                                                        <option value="{{ $value }}" {{ old('status', $order->status) === $value ? 'selected' : '' }}>
                                                            {{ $label }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label" for="payment_status">{{ __('ecommerce::lang.payment_status') }}</label>
                                                @if (!empty($order->transaction_id))
                                                    <input type="hidden" name="payment_status" value="{{ $order->payment_status }}">
                                                    <div class="alert alert-secondary mb-0">
                                                        <strong>{{ $order->payment_status_label }}</strong>
                                                        <p>{{ __('ecommerce::lang.payment_status_synced_from_sale') }}</p>
                                                    </div>
                                                @else
                                                    <select name="payment_status" id="payment_status" class="form-select form-select-sm">
                                                        @foreach ($paymentStatusOptions as $value => $label)
                                                            <option value="{{ $value }}" {{ old('payment_status', $order->payment_status) === $value ? 'selected' : '' }}>
                                                                {{ $label }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label" for="admin_notes">{{ __('ecommerce::lang.admin_notes') }}</label>
                                        <textarea name="admin_notes" id="admin_notes" rows="4" class="form-control form-control-sm">{{ old('admin_notes', $order->admin_notes) }}</textarea>
                                    </div>

                                    <div class="mb-0">
                                        <label class="form-label" for="cancel_reason">{{ __('ecommerce::lang.cancel_reason') }}</label>
                                        <textarea name="cancel_reason" id="cancel_reason" rows="3" class="form-control form-control-sm">{{ old('cancel_reason', $order->cancel_reason) }}</textarea>
                                    </div>
                                </div>
                                <div class="card-footer">
                                    <div class="d-flex justify-content-end">
                                        <button type="submit" class="btn btn-sm btn-primary">
                                            <i class="fas fa-save"></i>
                                            {{ __('ecommerce::lang.update_order') }}
                                        </button>
                                    </div>
                                </div>
                            </form>
                        @else
                            <div class="card-body">
                                <div class="list-group list-group-flush">
                                    <div class="list-group-item d-flex justify-content-between gap-3 px-0">
                                        <span class="text-body-secondary">{{ __('ecommerce::lang.status') }}</span>
                                        <span class="fw-semibold text-end">{{ $order->status_label }}</span>
                                    </div>
                                    <div class="list-group-item d-flex justify-content-between gap-3 px-0">
                                        <span class="text-body-secondary">{{ __('ecommerce::lang.payment_status') }}</span>
                                        <span class="fw-semibold text-end">{{ $order->payment_status_label }}</span>
                                    </div>
                                    @if (!empty($order->payment_method))
                                        <div class="list-group-item d-flex justify-content-between gap-3 px-0">
                                            <span class="text-body-secondary">{{ __('ecommerce::lang.payment_method') }}</span>
                                            <span class="fw-semibold text-end">{{ $order->payment_method_label }}{{ $order->payment_reference ? ' · '.$order->payment_reference : '' }}</span>
                                        </div>
                                    @endif
                                    @if (!empty($order->admin_notes))
                                        <div class="list-group-item d-flex justify-content-between gap-3 px-0">
                                            <span class="text-body-secondary">{{ __('ecommerce::lang.admin_notes') }}</span>
                                            <span class="fw-semibold text-end">{{ $order->admin_notes }}</span>
                                        </div>
                                    @endif
                                    @if (!empty($order->cancel_reason))
                                        <div class="list-group-item d-flex justify-content-between gap-3 px-0">
                                            <span class="text-body-secondary">{{ __('ecommerce::lang.cancel_reason') }}</span>
                                            <span class="fw-semibold text-end">{{ $order->cancel_reason }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ecommerce::lang.items') }}</h3>
                                <p class="text-body-secondary small mb-0">{{ __('ecommerce::lang.order_summary') }}</p>
                            </div>
                        </div>
                        <div class="card-body p-0 table-responsive">
                            <table class="table table-striped table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('ecommerce::lang.product') }}</th>
                                        <th>{{ __('ecommerce::lang.price') }}</th>
                                        <th>{{ __('ecommerce::lang.quantity') }}</th>
                                        <th>{{ __('ecommerce::lang.line_total') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($order->items as $item)
                                        <tr>
                                            <td>
                                                <span class="fw-semibold">{{ $item['product_name'] }}</span>
                                                @if (!empty($item['variation_name']))
                                                    <span class="text-body-secondary small d-block">{{ $item['variation_name'] }}</span>
                                                @endif
                                                <span class="text-body-secondary small d-block">{{ $item['sku'] }}</span>
                                            </td>
                                            <td>{{ number_format((float) $item['price'], 2) }}</td>
                                            <td>{{ $item['quantity'] }}</td>
                                            <td>{{ number_format((float) $item['line_total'], 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="3" class="text-end">{{ __('ecommerce::lang.total') }}</th>
                                        <th>{{ number_format((float) $order->total, 2) }} {{ $order->currency_code }}</th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            </div>
        </section>
@endsection
