@extends('layouts.app')
@section('title', __( 'report.profit_loss' ))
@section('content')
<section class="app-content-header">
    <h1 class="mb-0 fs-3">@lang( 'report.profit_loss' )</h1>
</section>
<section class="app-content">
    <div class="print_section">
        <h2>{{session()->get('business.name')}} - @lang( 'report.profit_loss' )</h2>
    </div>

    <div class="row d-print-none mb-3 g-2 justify-content-end align-items-center">
        <div class="col-md-3 col-sm-6 col-12">
            <select class="form-select form-select-sm select2 w-100" id="profit_loss_location_filter" style="width: 100%;">
                @foreach($business_locations as $key => $value)
                    <option value="{{ $key }}">{{ $value }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 col-sm-6 col-12">
            <button type="button" class="btn btn-sm btn-primary w-100 d-flex align-items-center justify-content-between" id="profit_loss_date_filter">
                <span>
                    <i class="fa fa-calendar"></i> {{ __('messages.filter_by_date') }}
                </span>
                <i class="fa fa-caret-down ms-1"></i>
            </button>
        </div>
    </div>

    <div class="row g-3 mb-3" id="pl_data_div">
    </div>

    <div class="row d-print-none mb-3">
        <div class="col-sm-12">
            <button type="button" class="btn btn-sm btn-primary float-end"
                aria-label="Print" onclick="window.print();">
                <i class="fa fa-print"></i> @lang( 'messages.print' )
            </button>
        </div>
    </div>

    <div class="row d-print-none">
        <div class="col-md-12">
            <div class="border rounded bg-body mb-3 overflow-hidden">
                <ul class="nav nav-tabs px-3 pt-2 bg-body-tertiary flex-nowrap overflow-x-auto text-nowrap">
                    <li class="nav-item">
                        <a href="#profit_by_products" data-bs-toggle="tab" aria-expanded="true" class="nav-link active"><i class="fa fa-cubes" aria-hidden="true"></i> @lang('lang_v1.profit_by_products')</a>
                    </li>
                    <li class="nav-item">
                        <a href="#profit_by_categories" data-bs-toggle="tab" aria-expanded="true" class="nav-link"><i class="fa fa-tags" aria-hidden="true"></i> @lang('lang_v1.profit_by_categories')</a>
                    </li>
                    <li class="nav-item">
                        <a href="#profit_by_brands" data-bs-toggle="tab" aria-expanded="true" class="nav-link"><i class="fa fa-diamond" aria-hidden="true"></i> @lang('lang_v1.profit_by_brands')</a>
                    </li>
                    <li class="nav-item">
                        <a href="#profit_by_locations" data-bs-toggle="tab" aria-expanded="true" class="nav-link"><i class="fa fa-map-marker" aria-hidden="true"></i> @lang('lang_v1.profit_by_locations')</a>
                    </li>
                    <li class="nav-item">
                        <a href="#profit_by_invoice" data-bs-toggle="tab" aria-expanded="true" class="nav-link"><i class="fa fa-file-alt" aria-hidden="true"></i> @lang('lang_v1.profit_by_invoice')</a>
                    </li>
                    <li class="nav-item">
                        <a href="#profit_by_date" data-bs-toggle="tab" aria-expanded="true" class="nav-link"><i class="fa fa-calendar" aria-hidden="true"></i> @lang('lang_v1.profit_by_date')</a>
                    </li>
                    <li class="nav-item">
                        <a href="#profit_by_customer" data-bs-toggle="tab" aria-expanded="true" class="nav-link"><i class="fa fa-user" aria-hidden="true"></i> @lang('lang_v1.profit_by_customer')</a>
                    </li>
                    <li class="nav-item">
                        <a href="#profit_by_day" data-bs-toggle="tab" aria-expanded="true" class="nav-link"><i class="fa fa-calendar" aria-hidden="true"></i> @lang('lang_v1.profit_by_day')</a>
                    </li>
                </ul>
                <div class="tab-content p-3">
                    <div class="tab-pane active" id="profit_by_products">
                        @include('report.partials.profit_by_products')
                    </div>
                    <div class="tab-pane" id="profit_by_categories">
                        @include('report.partials.profit_by_categories')
                    </div>
                    <div class="tab-pane" id="profit_by_brands">
                        @include('report.partials.profit_by_brands')
                    </div>
                    <div class="tab-pane" id="profit_by_locations">
                        @include('report.partials.profit_by_locations')
                    </div>
                    <div class="tab-pane" id="profit_by_invoice">
                        @include('report.partials.profit_by_invoice')
                    </div>
                    <div class="tab-pane" id="profit_by_date">
                        @include('report.partials.profit_by_date')
                    </div>
                    <div class="tab-pane" id="profit_by_customer">
                        @include('report.partials.profit_by_customer')
                    </div>
                    <div class="tab-pane" id="profit_by_day">
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@stop

@section('javascript')
<script src="{{ frontend_asset('js/report.js') }}"></script>
<script type="text/javascript">
$(document).ready( function() {
    profit_by_products_table = $('#profit_by_products_table').DataTable({
        processing: true,
        serverSide: true,
        "ajax": {
            "url": "/reports/get-profit/product",
            "data": function ( d ) {
                d.start_date = $('#profit_loss_date_filter')
                    .data('daterangepicker')
                    .startDate.format('YYYY-MM-DD');
                d.end_date = $('#profit_loss_date_filter')
                    .data('daterangepicker')
                    .endDate.format('YYYY-MM-DD');
                d.location_id = $('#profit_loss_location_filter').val();
            }
        },
        columns: [
            { data: 'product', name: 'product'  },
            { data: 'gross_profit', "searchable": false},
        ],
        fnDrawCallback: function(oSettings) {
            var total_profit = sum_table_col($('#profit_by_products_table'), 'gross-profit');
            $('#profit_by_products_table .footer_total').text(total_profit);
            __currency_convert_recursively($('#profit_by_products_table'));
        },
    });

    $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
        var target = $(e.target).attr('href');
        if ( target == '#profit_by_categories') {
            if(typeof profit_by_categories_datatable == 'undefined') {
                profit_by_categories_datatable = $('#profit_by_categories_table').DataTable({
                    processing: true,
                    serverSide: true,
                    "ajax": {
                        "url": "/reports/get-profit/category",
                        "data": function ( d ) {
                            d.start_date = $('#profit_loss_date_filter')
                                .data('daterangepicker')
                                .startDate.format('YYYY-MM-DD');
                            d.end_date = $('#profit_loss_date_filter')
                                .data('daterangepicker')
                                .endDate.format('YYYY-MM-DD');
                            d.location_id = $('#profit_loss_location_filter').val();
                        }
                    },
                    columns: [
                        { data: 'category', name: 'C.name'  },
                        { data: 'gross_profit', "searchable": false},
                    ],
                    fnDrawCallback: function(oSettings) {
                        var total_profit = sum_table_col($('#profit_by_categories_table'), 'gross-profit');
                        $('#profit_by_categories_table .footer_total').text(total_profit);
                        __currency_convert_recursively($('#profit_by_categories_table'));
                    },
                });
            } else {
                profit_by_categories_datatable.ajax.reload();
            }
        } else if (target == '#profit_by_brands') {
            if(typeof profit_by_brands_datatable == 'undefined') {
                profit_by_brands_datatable = $('#profit_by_brands_table').DataTable({
                    processing: true,
                    serverSide: true,
                    "ajax": {
                        "url": "/reports/get-profit/brand",
                        "data": function ( d ) {
                            d.start_date = $('#profit_loss_date_filter')
                                .data('daterangepicker')
                                .startDate.format('YYYY-MM-DD');
                            d.end_date = $('#profit_loss_date_filter')
                                .data('daterangepicker')
                                .endDate.format('YYYY-MM-DD');
                            d.location_id = $('#profit_loss_location_filter').val();
                        }
                    },
                    columns: [
                        { data: 'brand', name: 'B.name'  },
                        { data: 'gross_profit', "searchable": false},
                    ],
                    fnDrawCallback: function(oSettings) {
                        var total_profit = sum_table_col($('#profit_by_brands_table'), 'gross-profit');
                        $('#profit_by_brands_table .footer_total').text(total_profit);
                        __currency_convert_recursively($('#profit_by_brands_table'));
                    },
                });
            } else {
                profit_by_brands_datatable.ajax.reload();
            }
        } else if (target == '#profit_by_locations') {
            if(typeof profit_by_locations_datatable == 'undefined') {
                profit_by_locations_datatable = $('#profit_by_locations_table').DataTable({
                    processing: true,
                    serverSide: true,
                    "ajax": {
                        "url": "/reports/get-profit/location",
                        "data": function ( d ) {
                            d.start_date = $('#profit_loss_date_filter')
                                .data('daterangepicker')
                                .startDate.format('YYYY-MM-DD');
                            d.end_date = $('#profit_loss_date_filter')
                                .data('daterangepicker')
                                .endDate.format('YYYY-MM-DD');
                            d.location_id = $('#profit_loss_location_filter').val();
                        }
                    },
                    columns: [
                        { data: 'location', name: 'L.name'  },
                        { data: 'gross_profit', "searchable": false},
                    ],
                    fnDrawCallback: function(oSettings) {
                        var total_profit = sum_table_col($('#profit_by_locations_table'), 'gross-profit');
                        $('#profit_by_locations_table .footer_total').text(total_profit);
                        __currency_convert_recursively($('#profit_by_locations_table'));
                    },
                });
            } else {
                profit_by_locations_datatable.ajax.reload();
            }
        } else if (target == '#profit_by_invoice') {
            if(typeof profit_by_invoice_datatable == 'undefined') {
                profit_by_invoice_datatable = $('#profit_by_invoice_table').DataTable({
                    processing: true,
                    serverSide: true,
                    "ajax": {
                        "url": "/reports/get-profit/invoice",
                        "data": function ( d ) {
                            d.start_date = $('#profit_loss_date_filter')
                                .data('daterangepicker')
                                .startDate.format('YYYY-MM-DD');
                            d.end_date = $('#profit_loss_date_filter')
                                .data('daterangepicker')
                                .endDate.format('YYYY-MM-DD');
                            d.location_id = $('#profit_loss_location_filter').val();
                        }
                    },
                    columns: [
                        { data: 'invoice_no', name: 'sale.invoice_no'  },
                        { data: 'gross_profit', "searchable": false},
                    ],
                    fnDrawCallback: function(oSettings) {
                        var total_profit = sum_table_col($('#profit_by_invoice_table'), 'gross-profit');
                        $('#profit_by_invoice_table .footer_total').text(total_profit);
                        __currency_convert_recursively($('#profit_by_invoice_table'));
                    },
                });
            } else {
                profit_by_invoice_datatable.ajax.reload();
            }
        } else if (target == '#profit_by_date') {
            if(typeof profit_by_date_datatable == 'undefined') {
                profit_by_date_datatable = $('#profit_by_date_table').DataTable({
                    processing: true,
                    serverSide: true,
                    "ajax": {
                        "url": "/reports/get-profit/date",
                        "data": function ( d ) {
                            d.start_date = $('#profit_loss_date_filter')
                                .data('daterangepicker')
                                .startDate.format('YYYY-MM-DD');
                            d.end_date = $('#profit_loss_date_filter')
                                .data('daterangepicker')
                                .endDate.format('YYYY-MM-DD');
                            d.location_id = $('#profit_loss_location_filter').val();
                        }
                    },
                    columns: [
                        { data: 'transaction_date', name: 'sale.transaction_date'  },
                        { data: 'gross_profit', "searchable": false},
                    ],
                    fnDrawCallback: function(oSettings) {
                        var total_profit = sum_table_col($('#profit_by_date_table'), 'gross-profit');
                        $('#profit_by_date_table .footer_total').text(total_profit);
                        __currency_convert_recursively($('#profit_by_date_table'));
                    },
                });
            } else {
                profit_by_date_datatable.ajax.reload();
            }
        } else if (target == '#profit_by_customer') {
            if(typeof profit_by_customers_table == 'undefined') {
                profit_by_customers_table = $('#profit_by_customer_table').DataTable({
                    processing: true,
                    serverSide: true,
                    "ajax": {
                        "url": "/reports/get-profit/customer",
                        "data": function ( d ) {
                            d.start_date = $('#profit_loss_date_filter')
                                .data('daterangepicker')
                                .startDate.format('YYYY-MM-DD');
                            d.end_date = $('#profit_loss_date_filter')
                                .data('daterangepicker')
                                .endDate.format('YYYY-MM-DD');
                            d.location_id = $('#profit_loss_location_filter').val();
                        }
                    },
                    columns: [
                        { data: 'customer', name: 'CU.name'  },
                        { data: 'gross_profit', "searchable": false},
                    ],
                    fnDrawCallback: function(oSettings) {
                        var total_profit = sum_table_col($('#profit_by_customer_table'), 'gross-profit');
                        $('#profit_by_customer_table .footer_total').text(total_profit);
                        __currency_convert_recursively($('#profit_by_customer_table'));
                    },
                });
            } else {
                profit_by_customers_table.ajax.reload();
            }
        } else if (target == '#profit_by_day') {
            var start_date = $('#profit_loss_date_filter')
                .data('daterangepicker')
                .startDate.format('YYYY-MM-DD');
            var end_date = $('#profit_loss_date_filter')
                .data('daterangepicker')
                .endDate.format('YYYY-MM-DD');
            var location_id = $('#profit_loss_location_filter').val();
            var url = '/reports/get-profit/day?start_date=' + start_date + '&end_date=' + end_date + '&location_id=' + location_id;
            $.ajax({
                url: url,
                dataType: 'html',
                success: function(result) {
                    $('#profit_by_day').html(result);
                    profit_by_days_table = $('#profit_by_day_table').DataTable({
                        "searching": false,
                        'paging': false,
                        'ordering': false,
                    });
                    var total_profit = sum_table_col($('#profit_by_day_table'), 'gross-profit');
                    $('#profit_by_day_table .footer_total').text(total_profit);
                    __currency_convert_recursively($('#profit_by_day_table'));
                },
            });
        } else if (target == '#profit_by_products') {
            profit_by_products_table.ajax.reload();
        }
    });
});
</script>
@endsection
