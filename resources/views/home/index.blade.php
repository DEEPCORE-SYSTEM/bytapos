@extends('layouts.app')
@section('title', __('home.home'))
@section('content')
    <section class="app-content-header bg-primary-subtle">
        <div class="container-fluid">
            <h1 class="mb-0 fs-3 text-primary">
                {{ __('home.welcome_message', [
                    'name' => Session::get('user.first_name')
                ]) }}
            </h1>
        </div>
    </section>
    <section class="app-content d-print-none">
        <div class="container-fluid">
        @if (auth()->user()->can('dashboard.data'))
            @if ($is_admin)
                <div class="row g-2 align-items-center mb-3">
                    <div class="col-12 col-md-4">
                        @if (count($all_locations) > 1)
                            <select
                                name="dashboard_location"
                                id="dashboard_location"
                                class="form-select form-select-sm select2 w-100"
                            >
                                <option value="">
                                    {{ __('lang_v1.select_location') }}
                                </option>
                                @foreach ($all_locations as $key => $location)
                                    <option value="{{ $key }}">
                                        {{ $location }}
                                    </option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                    <div class="col-12 col-md-8">
                        <div class="d-flex justify-content-md-end">
                            <div class="input-group input-group-sm w-auto">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-primary"
                                    id="dashboard_date_filter"
                                >
                                    <span>
                                        <i class="fa fa-calendar"></i>
                                        {{ __('messages.filter_by_date') }}
                                    </span>
                                    <i class="fa fa-caret-down"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="info-box h-100 mb-0 py-2">
                            <span class="info-box-icon bg-info text-white fs-2">
                                <i class="ion ion-cash"></i>
                            </span>
                            <div class="info-box-content">
                                <span class="info-box-text fs-6 fw-semibold">
                                    {{ __('home.total_purchase') }}
                                </span>
                                <span class="info-box-number total_purchase fs-5 mt-1">
                                    <i class="fas fa-sync fa-spin fa-fw mb-3"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="info-box h-100 mb-0 py-2">
                            <span class="info-box-icon bg-primary text-white fs-2">
                                <i class="ion ion-ios-cart-outline"></i>
                            </span>
                            <div class="info-box-content">
                                <span class="info-box-text fs-6 fw-semibold">
                                    {{ __('home.total_sell') }}
                                </span>
                                <span class="info-box-number total_sell fs-5 mt-1">
                                    <i class="fas fa-sync fa-spin fa-fw mb-3"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="info-box h-100 mb-0 py-2">
                            <span class="info-box-icon bg-warning text-white fs-2">
                                <i class="fa fa-dollar"></i>
                                <i class="fa fa-exclamation"></i>
                            </span>
                            <div class="info-box-content">
                                <span class="info-box-text fs-6 fw-semibold">
                                    {{ __('home.purchase_due') }}
                                </span>
                                <span class="info-box-number purchase_due fs-5 mt-1">
                                    <i class="fas fa-sync fa-spin fa-fw mb-3"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="info-box h-100 mb-0 py-2">
                            <span class="info-box-icon bg-danger text-white fs-2">
                                <i class="ion ion-ios-paper-outline"></i>
                                <i class="fa fa-exclamation"></i>
                            </span>
                            <div class="info-box-content">
                                <span class="info-box-text fs-6 fw-semibold">
                                    {{ __('home.invoice_due') }}
                                </span>
                                <span class="info-box-number invoice_due fs-5 mt-1">
                                    <i class="fas fa-sync fa-spin fa-fw mb-3"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="info-box h-100 mb-0 py-2">
                            <span class="info-box-icon bg-primary text-white fs-2">
                                <i class="fas fa-users"></i>
                            </span>
                            <div class="info-box-content">
                                <span class="info-box-text fs-6 fw-semibold">
                                    {{ __('home.active_customers') }}
                                </span>
                                <span
                                    class="info-box-number fs-5 mt-1"
                                    id="customersMetric"
                                >
                                    <i class="fas fa-sync fa-spin fa-fw mb-3"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="info-box h-100 mb-0 py-2">
                            <span class="info-box-icon bg-success text-white fs-2">
                                <i class="fas fa-boxes"></i>
                            </span>
                            <div class="info-box-content">
                                <span class="info-box-text fs-6 fw-semibold">
                                    {{ __('home.products_sold') }}
                                </span>
                                <span
                                    class="info-box-number fs-5 mt-1"
                                    id="productsMetric"
                                >
                                    <i class="fas fa-sync fa-spin fa-fw mb-3"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="info-box h-100 mb-0 py-2">
                            <span class="info-box-icon bg-danger text-white fs-2">
                                <i class="fas fa-minus-circle"></i>
                            </span>
                            <div class="info-box-content">
                                <span class="info-box-text fs-6 fw-semibold">
                                    {{ __('lang_v1.expense') }}
                                </span>
                                <span class="info-box-number total_expense fs-5 mt-1">
                                    <i class="fas fa-sync fa-spin fa-fw mb-3"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                @if (!empty($widgets['after_sale_purchase_totals']))
                    @foreach ($widgets['after_sale_purchase_totals'] as $widget)
                        {!! $widget !!}
                    @endforeach
                @endif
            @endif
            @if (
                auth()->user()->can('sell.view') ||
                auth()->user()->can('direct_sell.view')
            )
                @if (!empty($all_locations))
                    <div class="row">
                        <div class="col-sm-12">
                            @component('components.widget', [
                                'class' => 'card-primary card-outline',
                                'title' => __('home.sells_last_30_days')
                            ])
                                {!! $sells_chart_1->container() !!}
                            @endcomponent
                        </div>
                    </div>
                @endif
                @if (!empty($widgets['after_sales_last_30_days']))
                    @foreach ($widgets['after_sales_last_30_days'] as $widget)
                        {!! $widget !!}
                    @endforeach
                @endif
                @if (!empty($all_locations))
                    <div class="row">
                        <div class="col-sm-12">
                            @component('components.widget', [
                                'class' => 'card-primary card-outline',
                                'title' => __('home.sells_current_fy')
                            ])
                                {!! $sells_chart_2->container() !!}
                            @endcomponent
                        </div>
                    </div>
                @endif
            @endif
            @if (!empty($widgets['after_sales_current_fy']))
                @foreach ($widgets['after_sales_current_fy'] as $widget)
                    {!! $widget !!}
                @endforeach
            @endif
            <div class="row">
                @if (
                    auth()->user()->can('sell.view') ||
                    auth()->user()->can('direct_sell.view')
                )
                    <div class="col-sm-6">
                        @component('components.widget', [
                            'class' => 'card-warning card-outline'
                        ])
                            @slot('icon')
                                <i
                                    class="fa fa-exclamation-triangle text-warning"
                                    aria-hidden="true"
                                ></i>
                            @endslot
                            @slot('title')
                                {{ __('lang_v1.sales_payment_dues') }}
                                @show_tooltip(
                                    __('lang_v1.tooltip_sales_payment_dues')
                                )
                            @endslot
                            <table
                                class="table table-sm table-striped table-hover align-middle mb-0"
                                id="sales_payment_dues_table"
                            >
                                <thead>
                                    <tr>
                                        <th>
                                            @lang('contact.customer')
                                        </th>
                                        <th>
                                            @lang('sale.invoice_no')
                                        </th>
                                        <th>
                                            @lang('home.due_amount')
                                        </th>
                                        <th>
                                            @lang('messages.action')
                                        </th>
                                    </tr>
                                </thead>
                            </table>
                        @endcomponent
                    </div>
                @endif
                @can('purchase.view')
                    <div class="col-sm-6">
                        @component('components.widget', [
                            'class' => 'card-warning card-outline'
                        ])
                            @slot('icon')
                                <i
                                    class="fa fa-exclamation-triangle text-warning"
                                    aria-hidden="true"
                                ></i>
                            @endslot
                            @slot('title')
                                {{ __('lang_v1.purchase_payment_dues') }}
                                @show_tooltip(
                                    __('tooltip.payment_dues')
                                )
                            @endslot
                            <table
                                class="table table-sm table-striped table-hover align-middle mb-0"
                                id="purchase_payment_dues_table"
                            >
                                <thead>
                                    <tr>
                                        <th>
                                            @lang('purchase.supplier')
                                        </th>
                                        <th>
                                            @lang('purchase.ref_no')
                                        </th>
                                        <th>
                                            @lang('home.due_amount')
                                        </th>
                                        <th>
                                            @lang('messages.action')
                                        </th>
                                    </tr>
                                </thead>
                            </table>
                        @endcomponent
                    </div>
                @endcan
            </div>
            @can('stock_report.view')
                <div class="row">
                    <div class="@if (
                        session('business.enable_product_expiry') != 1 &&
                        auth()->user()->can('stock_report.view')
                    ) col-sm-12 @else col-sm-6 @endif">
                        @component('components.widget', [
                            'class' => 'card-warning card-outline'
                        ])
                            @slot('icon')
                                <i
                                    class="fa fa-exclamation-triangle text-warning"
                                    aria-hidden="true"
                                ></i>
                            @endslot
                            @slot('title')
                                {{ __('home.product_stock_alert') }}
                                @show_tooltip(
                                    __('tooltip.product_stock_alert')
                                )
                            @endslot
                            <table
                                class="table table-sm table-striped table-hover align-middle mb-0"
                                id="stock_alert_table"
                                style="width: 100%;"
                            >
                                <thead>
                                    <tr>
                                        <th>
                                            @lang('sale.product')
                                        </th>
                                        <th>
                                            @lang('business.location')
                                        </th>
                                        <th>
                                            @lang('report.current_stock')
                                        </th>
                                    </tr>
                                </thead>
                            </table>
                        @endcomponent
                    </div>
                    @if (session('business.enable_product_expiry') == 1)
                        <div class="col-sm-6">
                            @component('components.widget', [
                                'class' => 'card-warning card-outline'
                            ])
                                @slot('icon')
                                    <i
                                        class="fa fa-exclamation-triangle text-warning"
                                        aria-hidden="true"
                                    ></i>
                                @endslot
                                @slot('title')
                                    {{ __('home.stock_expiry_alert') }}
                                    @show_tooltip(
                                        __('tooltip.stock_expiry_alert', [
                                            'days' => session(
                                                'business.stock_expiry_alert_days',
                                                30
                                            )
                                        ])
                                    )
                                @endslot
                                <input
                                    type="hidden"
                                    id="stock_expiry_alert_days"
                                    value="{{ \Carbon::now()
                                        ->addDays(
                                            (int) session(
                                                'business.stock_expiry_alert_days',
                                                30
                                            )
                                        )
                                        ->format('Y-m-d') }}"
                                >
                                <table
                                    class="table table-sm table-striped table-hover align-middle mb-0"
                                    id="stock_expiry_alert_table"
                                >
                                    <thead>
                                        <tr>
                                            <th>
                                                @lang('business.product')
                                            </th>
                                            <th>
                                                @lang('business.location')
                                            </th>
                                            <th>
                                                @lang('report.stock_left')
                                            </th>
                                            <th>
                                                @lang('product.expires_in')
                                            </th>
                                        </tr>
                                    </thead>
                                </table>
                            @endcomponent
                        </div>
                    @endif
                </div>
            @endcan
            @if (
                auth()->user()->can('so.view_all') ||
                auth()->user()->can('so.view_own')
            )
                <div class="row @if (!auth()->user()->can('dashboard.data')) mt-3 @endif">
                    <div class="col-sm-12">
                        @component('components.widget', [
                            'class' => 'card-warning card-outline'
                        ])
                            @slot('icon')
                                <i
                                    class="fas fa-list-alt text-warning fa-lg"
                                    aria-hidden="true"
                                ></i>
                            @endslot
                            @slot('title')
                                {{ __('lang_v1.sales_order') }}
                            @endslot
                            <div class="table-responsive">
                                <table
                                    class="table table-sm table-striped table-hover align-middle mb-0 ajax_view"
                                    id="sales_order_table"
                                >
                                    <thead>
                                        <tr>
                                            <th>
                                                @lang('messages.action')
                                            </th>
                                            <th>
                                                @lang('messages.date')
                                            </th>
                                            <th>
                                                @lang('restaurant.order_no')
                                            </th>
                                            <th>
                                                @lang('sale.customer_name')
                                            </th>
                                            <th>
                                                @lang('lang_v1.contact_no')
                                            </th>
                                            <th>
                                                @lang('sale.location')
                                            </th>
                                            <th>
                                                @lang('sale.status')
                                            </th>
                                            <th>
                                                @lang('lang_v1.shipping_status')
                                            </th>
                                            <th>
                                                @lang('lang_v1.quantity_remaining')
                                            </th>
                                            <th>
                                                @lang('lang_v1.added_by')
                                            </th>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                        @endcomponent
                    </div>
                </div>
            @endif
            @if (
                !empty($common_settings['enable_purchase_order']) &&
                (
                    auth()->user()->can('purchase_order.view_all') ||
                    auth()->user()->can('purchase_order.view_own')
                )
            )
                <div class="row @if (!auth()->user()->can('dashboard.data')) mt-3 @endif">
                    <div class="col-sm-12">
                        @component('components.widget', [
                            'class' => 'card-warning card-outline'
                        ])
                            @slot('icon')
                                <i
                                    class="fas fa-list-alt text-warning fa-lg"
                                    aria-hidden="true"
                                ></i>
                            @endslot
                            @slot('title')
                                @lang('lang_v1.purchase_order')
                            @endslot
                            <div class="table-responsive">
                                <table
                                    class="table table-sm table-striped table-hover align-middle mb-0 ajax_view"
                                    id="purchase_order_table"
                                    style="width: 100%;"
                                >
                                    <thead>
                                        <tr>
                                            <th>
                                                @lang('messages.action')
                                            </th>
                                            <th>
                                                @lang('messages.date')
                                            </th>
                                            <th>
                                                @lang('purchase.ref_no')
                                            </th>
                                            <th>
                                                @lang('purchase.location')
                                            </th>
                                            <th>
                                                @lang('purchase.supplier')
                                            </th>
                                            <th>
                                                @lang('sale.status')
                                            </th>
                                            <th>
                                                @lang('lang_v1.quantity_remaining')
                                            </th>
                                            <th>
                                                @lang('lang_v1.added_by')
                                            </th>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                        @endcomponent
                    </div>
                </div>
            @endif
            @if (
                auth()->user()->can('access_pending_shipments_only') ||
                auth()->user()->can('access_shipping') ||
                auth()->user()->can('access_own_shipping')
            )
                @component('components.widget', [
                    'class' => 'card-warning card-outline'
                ])
                    @slot('icon')
                        <i
                            class="fas fa-list-alt text-warning fa-lg"
                            aria-hidden="true"
                        ></i>
                    @endslot
                    @slot('title')
                        @lang('lang_v1.pending_shipments')
                    @endslot
                    <div class="table-responsive">
                        <table
                            class="table table-sm table-striped table-hover align-middle mb-0 ajax_view"
                            id="shipments_table"
                        >
                            <thead>
                                <tr>
                                    <th>
                                        @lang('messages.action')
                                    </th>
                                    <th>
                                        @lang('messages.date')
                                    </th>
                                    <th>
                                        @lang('sale.invoice_no')
                                    </th>
                                    <th>
                                        @lang('sale.customer_name')
                                    </th>
                                    <th>
                                        @lang('lang_v1.contact_no')
                                    </th>
                                    <th>
                                        @lang('sale.location')
                                    </th>
                                    <th>
                                        @lang('lang_v1.shipping_status')
                                    </th>
                                    @if (!empty($custom_labels['shipping']['custom_field_1']))
                                        <th>
                                            {{ $custom_labels['shipping']['custom_field_1'] }}
                                        </th>
                                    @endif
                                    @if (!empty($custom_labels['shipping']['custom_field_2']))
                                        <th>
                                            {{ $custom_labels['shipping']['custom_field_2'] }}
                                        </th>
                                    @endif
                                    @if (!empty($custom_labels['shipping']['custom_field_3']))
                                        <th>
                                            {{ $custom_labels['shipping']['custom_field_3'] }}
                                        </th>
                                    @endif
                                    @if (!empty($custom_labels['shipping']['custom_field_4']))
                                        <th>
                                            {{ $custom_labels['shipping']['custom_field_4'] }}
                                        </th>
                                    @endif
                                    @if (!empty($custom_labels['shipping']['custom_field_5']))
                                        <th>
                                            {{ $custom_labels['shipping']['custom_field_5'] }}
                                        </th>
                                    @endif
                                    <th>
                                        @lang('sale.payment_status')
                                    </th>
                                    <th>
                                        @lang('restaurant.service_staff')
                                    </th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                @endcomponent
            @endif
            @if (!empty($widgets['after_dashboard_reports']))
                @foreach ($widgets['after_dashboard_reports'] as $widget)
                    {!! $widget !!}
                @endforeach
            @endif
        @endif
        </div>
    </section>
    <div
        class="modal fade payment_modal"
        tabindex="-1"
        role="dialog"
        aria-labelledby="gridSystemModalLabel"
    ></div>
    <div
        class="modal fade edit_pso_status_modal"
        tabindex="-1"
        role="dialog"
    ></div>
    <div
        class="modal fade edit_payment_modal"
        tabindex="-1"
        role="dialog"
        aria-labelledby="gridSystemModalLabel"
    ></div>
@stop
@section('javascript')
    <script src="{{ frontend_asset('js/home.js') }}"></script>
    <script src="{{ frontend_asset('js/payment.js') }}"></script>
    @includeIf('sales_order.common_js')
    @includeIf('purchase_order.common_js')
    @if (!empty($all_locations))
        {!! $sells_chart_1->script() !!}
        {!! $sells_chart_2->script() !!}
    @endif
    <script type="text/javascript">
        (function($) {
            'use strict';
            function canInitializeDataTable(selector) {
                return $(selector).length &&
                    $.fn.DataTable &&
                    !$.fn.DataTable.isDataTable(selector);
            }
            $(function() {
                if (canInitializeDataTable('#sales_order_table')) {
                    window.sales_order_table =
                        $('#sales_order_table').DataTable({
                            processing: true,
                            serverSide: true,
                            scrollY: '75vh',
                            scrollX: true,
                            scrollCollapse: true,
                            order: [
                                [1, 'desc']
                            ],
                            ajax: {
                                url:
                                    '{{ action('SellController@index') }}?sale_type=sales_order',
                                data: function(d) {
                                    d.for_dashboard_sales_order = true;
                                }
                            },
                            columnDefs: [
                                {
                                    targets: 7,
                                    orderable: false,
                                    searchable: false
                                }
                            ],
                            columns: [
                                {
                                    data: 'action',
                                    name: 'action'
                                },
                                {
                                    data: 'transaction_date',
                                    name: 'transaction_date'
                                },
                                {
                                    data: 'invoice_no',
                                    name: 'invoice_no'
                                },
                                {
                                    data: 'contact_name',
                                    name: 'contact_name'
                                },
                                {
                                    data: 'mobile',
                                    name: 'contacts.mobile'
                                },
                                {
                                    data: 'business_location',
                                    name: 'bl.name'
                                },
                                {
                                    data: 'status',
                                    name: 'status'
                                },
                                {
                                    data: 'shipping_status',
                                    name: 'shipping_status'
                                },
                                {
                                    data: 'so_qty_remaining',
                                    name: 'so_qty_remaining',
                                    searchable: false
                                },
                                {
                                    data: 'added_by',
                                    name: 'u.first_name'
                                }
                            ]
                        });
                }
                @if (!empty($common_settings['enable_purchase_order']))
                    if (canInitializeDataTable('#purchase_order_table')) {
                        window.purchase_order_table =
                            $('#purchase_order_table').DataTable({
                                processing: true,
                                serverSide: true,
                                order: [
                                    [1, 'desc']
                                ],
                                scrollY: '75vh',
                                scrollX: true,
                                scrollCollapse: true,
                                ajax: {
                                    url:
                                        '{{ action('PurchaseOrderController@index') }}',
                                    data: function(d) {
                                        d.from_dashboard = true;
                                    }
                                },
                                columns: [
                                    {
                                        data: 'action',
                                        name: 'action',
                                        orderable: false,
                                        searchable: false
                                    },
                                    {
                                        data: 'transaction_date',
                                        name: 'transaction_date'
                                    },
                                    {
                                        data: 'ref_no',
                                        name: 'ref_no'
                                    },
                                    {
                                        data: 'location_name',
                                        name: 'BS.name'
                                    },
                                    {
                                        data: 'name',
                                        name: 'contacts.name'
                                    },
                                    {
                                        data: 'status',
                                        name: 'transactions.status'
                                    },
                                    {
                                        data: 'po_qty_remaining',
                                        name: 'po_qty_remaining',
                                        searchable: false
                                    },
                                    {
                                        data: 'added_by',
                                        name: 'u.first_name'
                                    }
                                ]
                            });
                    }
                @endif
                if (canInitializeDataTable('#shipments_table')) {
                    window.sell_table =
                        $('#shipments_table').DataTable({
                            processing: true,
                            serverSide: true,
                            order: [
                                [1, 'desc']
                            ],
                            scrollY: '75vh',
                            scrollX: true,
                            scrollCollapse: true,
                            ajax: {
                                url:
                                    '{{ action('SellController@index') }}',
                                data: function(d) {
                                    d.only_pending_shipments = true;
                                }
                            },
                            columns: [
                                {
                                    data: 'action',
                                    name: 'action',
                                    searchable: false,
                                    orderable: false
                                },
                                {
                                    data: 'transaction_date',
                                    name: 'transaction_date'
                                },
                                {
                                    data: 'invoice_no',
                                    name: 'invoice_no'
                                },
                                {
                                    data: 'contact_name',
                                    name: 'contact_name'
                                },
                                {
                                    data: 'mobile',
                                    name: 'contacts.mobile'
                                },
                                {
                                    data: 'business_location',
                                    name: 'bl.name'
                                },
                                {
                                    data: 'shipping_status',
                                    name: 'shipping_status'
                                },
                                @if (!empty($custom_labels['shipping']['custom_field_1']))
                                    {
                                        data: 'shipping_custom_field_1',
                                        name: 'shipping_custom_field_1'
                                    },
                                @endif
                                @if (!empty($custom_labels['shipping']['custom_field_2']))
                                    {
                                        data: 'shipping_custom_field_2',
                                        name: 'shipping_custom_field_2'
                                    },
                                @endif
                                @if (!empty($custom_labels['shipping']['custom_field_3']))
                                    {
                                        data: 'shipping_custom_field_3',
                                        name: 'shipping_custom_field_3'
                                    },
                                @endif
                                @if (!empty($custom_labels['shipping']['custom_field_4']))
                                    {
                                        data: 'shipping_custom_field_4',
                                        name: 'shipping_custom_field_4'
                                    },
                                @endif
                                @if (!empty($custom_labels['shipping']['custom_field_5']))
                                    {
                                        data: 'shipping_custom_field_5',
                                        name: 'shipping_custom_field_5'
                                    },
                                @endif
                                {
                                    data: 'payment_status',
                                    name: 'payment_status'
                                },
                                {
                                    data: 'waiter',
                                    name: 'ss.first_name',
                                    @if (empty($is_service_staff_enabled))
                                        visible: false
                                    @endif
                                }
                            ],
                            drawCallback: function() {
                                if (
                                    typeof window.__currency_convert_recursively ===
                                    'function'
                                ) {
                                    window.__currency_convert_recursively(
                                        $('#shipments_table')
                                    );
                                }
                            },
                            createdRow: function(row) {
                                $(row)
                                    .find('td:eq(4)')
                                    .addClass('clickable_td');
                            }
                        });
                }
                loadDashboardMetrics();
            });
            let metricsRequestController = null;
            function setMetricValue(elementId, value) {
                const element =
                    document.getElementById(elementId);
                if (!element) {
                    return;
                }
                const numericValue =
                    Number(value);
                if (
                    value !== null &&
                    value !== '' &&
                    Number.isFinite(numericValue)
                ) {
                    element.textContent =
                        numericValue.toLocaleString();
                    return;
                }
                element.textContent =
                    value ?? '0';
            }
            function normalizeMetricsResponse(payload) {
                const source =
                    payload &&
                    typeof payload.data === 'object' &&
                    payload.data !== null
                        ? payload.data
                        : (payload || {});
                return {
                    customers:
                        source.customers ??
                        source.active_customers ??
                        source.new_customers ??
                        null,
                    products:
                        source.products ??
                        source.products_sold ??
                        source.total_products_sold ??
                        null
                };
            }
            function applyEmbeddedMetricFallback() {
                const customersSource =
                    document.querySelector(
                        '[data-customers]'
                    );
                const productsSource =
                    document.querySelector(
                        '[data-products]'
                    );
                if (customersSource) {
                    setMetricValue(
                        'customersMetric',
                        customersSource.getAttribute(
                            'data-customers'
                        )
                    );
                }
                if (productsSource) {
                    setMetricValue(
                        'productsMetric',
                        productsSource.getAttribute(
                            'data-products'
                        )
                    );
                }
                if (
                    !customersSource &&
                    document.getElementById(
                        'customersMetric'
                    )
                ) {
                    setMetricValue(
                        'customersMetric',
                        0
                    );
                }
                if (
                    !productsSource &&
                    document.getElementById(
                        'productsMetric'
                    )
                ) {
                    setMetricValue(
                        'productsMetric',
                        0
                    );
                }
            }
            async function loadDashboardMetrics(filters = {}) {
                const customersElement =
                    document.getElementById(
                        'customersMetric'
                    );
                const productsElement =
                    document.getElementById(
                        'productsMetric'
                    );
                if (
                    !customersElement &&
                    !productsElement
                ) {
                    return;
                }
                if (metricsRequestController) {
                    metricsRequestController.abort();
                }
                metricsRequestController =
                    new AbortController();
                const params =
                    new URLSearchParams();
                if (filters.startDate) {
                    params.set(
                        'start_date',
                        filters.startDate
                    );
                }
                if (filters.endDate) {
                    params.set(
                        'end_date',
                        filters.endDate
                    );
                }
                const location =
                    document.getElementById(
                        'dashboard_location'
                    );
                if (
                    location &&
                    location.value
                ) {
                    params.set(
                        'location_id',
                        location.value
                    );
                }
                const queryString =
                    params.toString();
                const url =
                    '/home/load-dashboard-data' +
                    (
                        queryString
                            ? '?' + queryString
                            : ''
                    );
                try {
                    const response =
                        await fetch(
                            url,
                            {
                                method: 'GET',
                                headers: {
                                    'Accept':
                                        'application/json',
                                    'X-Requested-With':
                                        'XMLHttpRequest'
                                },
                                credentials:
                                    'same-origin',
                                signal:
                                    metricsRequestController.signal
                            }
                        );
                    if (!response.ok) {
                        throw new Error(
                            'HTTP ' +
                            response.status
                        );
                    }
                    const payload =
                        await response.json();
                    const metrics =
                        normalizeMetricsResponse(
                            payload
                        );
                    if (
                        metrics.customers !== null
                    ) {
                        setMetricValue(
                            'customersMetric',
                            metrics.customers
                        );
                    }
                    if (
                        metrics.products !== null
                    ) {
                        setMetricValue(
                            'productsMetric',
                            metrics.products
                        );
                    }
                    if (
                        metrics.customers === null ||
                        metrics.products === null
                    ) {
                        applyEmbeddedMetricFallback();
                    }
                } catch (error) {
                    if (
                        error.name ===
                        'AbortError'
                    ) {
                        return;
                    }
                    console.warn(
                        'No se pudieron cargar las métricas del dashboard:',
                        error
                    );
                    applyEmbeddedMetricFallback();
                }
            }
            window.updateAnalyticsMetrics =
                function(data) {
                    const metrics =
                        normalizeMetricsResponse(
                            data
                        );
                    if (
                        metrics.customers !== null
                    ) {
                        setMetricValue(
                            'customersMetric',
                            metrics.customers
                        );
                    }
                    if (
                        metrics.products !== null
                    ) {
                        setMetricValue(
                            'productsMetric',
                            metrics.products
                        );
                    }
                };
            window.updateAnalyticsMetricsFromGeneral =
                function(data) {
                    window.updateAnalyticsMetrics(
                        data
                    );
                };
            window.loadAdditionalData =
                function() {
                    return loadDashboardMetrics();
                };
            $(document)
                .off(
                    'apply.daterangepicker.dashboardMetrics',
                    '#dashboard_date_filter'
                )
                .on(
                    'apply.daterangepicker.dashboardMetrics',
                    '#dashboard_date_filter',
                    function(ev, picker) {
                        loadDashboardMetrics({
                            startDate:
                                picker
                                    .startDate
                                    .format(
                                        'YYYY-MM-DD'
                                    ),
                            endDate:
                                picker
                                    .endDate
                                    .format(
                                        'YYYY-MM-DD'
                                    )
                        });
                    }
                );
            $(document)
                .off(
                    'change.dashboardMetrics',
                    '#dashboard_location'
                )
                .on(
                    'change.dashboardMetrics',
                    '#dashboard_location',
                    function() {
                        loadDashboardMetrics();
                    }
                );
        })(jQuery);
    </script>
@endsection
