@extends('layouts.app')
@section('title', __('sale.products'))
@section('content')
    <section class="app-content-header">
        <h1 class="mb-0 fs-3">@lang('sale.products')
            <small class="d-block fs-6 fw-normal text-body-secondary">@lang('lang_v1.manage_products')</small>
        </h1>
    </section>
    <section class="app-content">
        <div class="row">
            <div class="col-md-12">
                @component('components.filters', ['title' => __('report.filters')])
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="product_list_filter_type" class="form-label">{{ __('product.product_type') }}:</label>
                            <select name="type" id="product_list_filter_type" class="form-select form-select-sm border-0 shadow-sm rounded-2" data-native-select>
                                <option value="">{{ __('lang_v1.all') }}</option>
                                <option value="single">{{ __('lang_v1.single') }}</option>
                                <option value="variable">{{ __('lang_v1.variable') }}</option>
                                <option value="combo">{{ __('lang_v1.combo') }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="product_list_filter_category_id" class="form-label">{{ __('product.category') }}:</label>
                            <select name="category_id" id="product_list_filter_category_id" class="form-select form-select-sm border-0 shadow-sm rounded-2" data-native-select data-product-search-select>
                                <option value="">{{ __('lang_v1.all') }}</option>
                                @foreach ($categories ?? [] as $key => $category)
                                    <option value="{{ $key }}">{{ $category }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="product_list_filter_unit_id" class="form-label">{{ __('product.unit') }}:</label>
                            <select name="unit_id" id="product_list_filter_unit_id" class="form-select form-select-sm border-0 shadow-sm rounded-2" data-native-select>
                                <option value="">{{ __('lang_v1.all') }}</option>
                                @foreach ($units as $key => $unit)
                                    <option value="{{ $key }}">{{ $unit }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="product_list_filter_tax_id" class="form-label">{{ __('product.tax') }}:</label>
                            <select name="tax_id" id="product_list_filter_tax_id" class="form-select form-select-sm border-0 shadow-sm rounded-2" data-native-select>
                                <option value="">{{ __('lang_v1.all') }}</option>
                                @foreach ($taxes as $key => $tax)
                                    <option value="{{ $key }}">{{ $tax }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="product_list_filter_brand_id" class="form-label">{{ __('product.brand') }}:</label>
                            <select name="brand_id" id="product_list_filter_brand_id" class="form-select form-select-sm border-0 shadow-sm rounded-2" data-native-select data-product-search-select>
                                <option value="">{{ __('lang_v1.all') }}</option>
                                @foreach ($brands as $key => $brand)
                                    <option value="{{ $key }}">{{ $brand }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3" id="location_filter">
                        <div class="mb-3">
                            <label for="location_id" class="form-label">{{ __('purchase.business_location') }}:</label>
                            <select name="location_id" id="location_id" class="form-select form-select-sm border-0 shadow-sm rounded-2" data-native-select data-product-search-select>
                                <option value="">{{ __('lang_v1.all') }}</option>
                                @foreach ($business_locations as $key => $location)
                                    <option value="{{ $key }}">{{ $location }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="active_state" class="form-label">@lang('sale.status'):</label>
                            <select name="active_state" id="active_state" class="form-select form-select-sm border-0 shadow-sm rounded-2" data-native-select>
                                <option value="">{{ __('lang_v1.all') }}</option>
                                <option value="active">{{ __('business.is_active') }}</option>
                                <option value="inactive">{{ __('lang_v1.inactive') }}</option>
                            </select>
                        </div>
                    </div>
                    @if (!empty($pos_module_data))
                        @foreach ($pos_module_data as $key => $value)
                            @if (!empty($value['view_path']))
                                @includeIf($value['view_path'], ['view_data' => $value['view_data']])
                            @endif
                        @endforeach
                    @endif
                    <div class="col-md-3">
                        <div class="form-check mt-md-4 mb-3">
                            <input type="checkbox" name="not_for_selling" id="not_for_selling" value="1"
                                class="form-check-input input-icheck">
                            <label for="not_for_selling" class="form-check-label fw-semibold">{{ __('lang_v1.not_for_selling') }}</label>
                        </div>
                    </div>
                @endcomponent
            </div>
        </div>
        @can('product.view')
            <div class="row">
                <div class="col-md-12">
                    <div class="border rounded bg-body mb-3 overflow-hidden">
                        <ul class="nav nav-tabs px-3 pt-2 bg-body-tertiary">
                            <li class="nav-item">
                                <a href="#product_list_tab" data-bs-toggle="tab" aria-expanded="true" class="nav-link active"><i class="fa fa-cubes"
                                        aria-hidden="true"></i> @lang('lang_v1.all_products')</a>
                            </li>
                            @can('stock_report.view')
                                <li class="nav-item">
                                    <a href="#product_stock_report" data-bs-toggle="tab" aria-expanded="true" class="nav-link"><i
                                            class="fa fa-hourglass-half" aria-hidden="true"></i> @lang('report.stock_report')</a>
                                </li>
                            @endcan
                        </ul>
                        <div class="tab-content p-3">
                            <div class="tab-pane active" id="product_list_tab">
                                @can('product.create')
                                    <a class="btn btn-sm btn-primary float-end" href="{{ action('ProductController@create') }}">
                                        <i class="fa fa-plus"></i> @lang('messages.add')</a>
                                    <br><br>
                                @endcan
                                @include('product.partials.product_list')
                            </div>
                            @can('stock_report.view')
                                <div class="tab-pane" id="product_stock_report">
                                    @include('report.partials.stock_report_table')
                                </div>
                            @endcan
                        </div>
                    </div>
                </div>
            </div>
        @endcan
        <input type="hidden" id="is_rack_enabled" value="{{ $rack_enabled }}">
        <div class="modal fade product_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
        </div>
        <div class="modal fade" id="view_product_modal" tabindex="-1" role="dialog"
            aria-labelledby="gridSystemModalLabel">
        </div>
        <div class="modal fade" id="opening_stock_modal" tabindex="-1" role="dialog"
            aria-labelledby="gridSystemModalLabel">
        </div>
        @include('product.partials.edit_product_location_modal')
    </section>
@endsection
@section('javascript')
    <script src="{{ frontend_asset('js/product.js') }}"></script>
    <script src="{{ frontend_asset('js/opening_stock.js') }}"></script>
    <script type="text/javascript">
        $(document).ready(function() {
            $(document).on('pointerdown keydown', 'select[data-product-search-select]', function(event) {
                if (event.type === 'pointerdown' && event.button !== 0) {
                    return;
                }
                if (event.type === 'keydown' && !['Enter', ' ', 'ArrowDown'].includes(event.key)) {
                    return;
                }
                if (typeof $.fn.select2 !== 'function') {
                    return;
                }

                event.preventDefault();
                const filter = $(this);
                this.style.width = '100%';
                this.removeAttribute('data-product-search-select');
                __select2(filter).select2('open');
            });

            product_table = $('#product_table').DataTable({
                processing: true,
                serverSide: true,
                aaSorting: [
                    [3, 'asc']
                ],
                scrollY: "75vh",
                scrollX: true,
                scrollCollapse: true,
                "ajax": {
                    "url": "/products",
                    "data": function(d) {
                        d.type = $('#product_list_filter_type').val();
                        d.category_id = $('#product_list_filter_category_id').val();
                        d.brand_id = $('#product_list_filter_brand_id').val();
                        d.unit_id = $('#product_list_filter_unit_id').val();
                        d.tax_id = $('#product_list_filter_tax_id').val();
                        d.active_state = $('#active_state').val();
                        d.not_for_selling = $('#not_for_selling').is(':checked');
                        d.location_id = $('#location_id').val();
                        if ($('#repair_model_id').length == 1) {
                            d.repair_model_id = $('#repair_model_id').val();
                        }
                        d = __datatable_ajax_callback(d);
                    }
                },
                columnDefs: [{
                    "targets": [0, 1, 2],
                    "orderable": false,
                    "searchable": false
                }],
                columns: [{
                        data: 'mass_delete'
                    },
                    {
                        data: 'image',
                        name: 'products.image'
                    },
                    {
                        data: 'action',
                        name: 'action'
                    },
                    {
                        data: 'product',
                        name: 'products.name'
                    },
                    {
                        data: 'product_locations',
                        name: 'product_locations'
                    },
                    @can('access_default_selling_price')
                        {
                            data: 'selling_price',
                            name: 'max_price',
                            searchable: false
                        },
                    @endcan {
                        data: 'current_stock',
                        searchable: false
                    },
                    {
                        data: 'type',
                        name: 'products.type'
                    },
                    {
                        data: 'category',
                        name: 'c1.name'
                    },
                    {
                        data: 'brand',
                        name: 'brands.name'
                    },
                    {
                        data: 'tax',
                        name: 'tax_rates.name',
                        searchable: false
                    },
                    {
                        data: 'sku',
                        name: 'products.sku'
                    },
                    {
                        data: 'product_custom_field1',
                        name: 'products.product_custom_field1'
                    },
                    {
                        data: 'product_custom_field2',
                        name: 'products.product_custom_field2'
                    },
                    {
                        data: 'product_custom_field3',
                        name: 'products.product_custom_field3'
                    },
                    {
                        data: 'product_custom_field4',
                        name: 'products.product_custom_field4'
                    }
                ],
                createdRow: function(row, data, dataIndex) {
                    if ($('input#is_rack_enabled').val() == 1) {
                        var target_col = 1;
                        $(row).find('td:eq(' + target_col + ') div').prepend(
                            '<i style="margin:auto;" class="fa fa-plus-circle text-success cursor-pointer d-print-none rack-details" title="' +
                            LANG.details + '"></i>&nbsp;&nbsp;');
                    }
                    $(row).find('td:eq(0)').attr('class', 'selectable_td');
                },
                fnDrawCallback: function(oSettings) {
                    __currency_convert_recursively($('#product_table'));
                },
            });
            var detailRows = [];
            $('#product_table tbody').on('click', 'tr i.rack-details', function() {
                var i = $(this);
                var tr = $(this).closest('tr');
                var row = product_table.row(tr);
                var idx = $.inArray(tr.attr('id'), detailRows);
                if (row.child.isShown()) {
                    i.addClass('fa-plus-circle text-success');
                    i.removeClass('fa-minus-circle text-danger');
                    row.child.hide();
                    detailRows.splice(idx, 1);
                } else {
                    i.removeClass('fa-plus-circle text-success');
                    i.addClass('fa-minus-circle text-danger');
                    row.child(get_product_details(row.data())).show();
                    if (idx === -1) {
                        detailRows.push(tr.attr('id'));
                    }
                }
            });
            $('table#product_table tbody').on('click', 'a.delete-product', function(e) {
                e.preventDefault();
                swal({
                    title: LANG.sure,
                    icon: "warning",
                    buttons: true,
                    dangerMode: true,
                }).then((willDelete) => {
                    if (willDelete) {
                        var href = $(this).attr('href');
                        $.ajax({
                            method: "DELETE",
                            url: href,
                            dataType: "json",
                            success: function(result) {
                                if (result.success == true) {
                                    toastr.success(result.msg);
                                    product_table.ajax.reload();
                                } else {
                                    toastr.error(result.msg);
                                }
                            }
                        });
                    }
                });
            });
            $(document).on('click', '#delete-selected', function(e) {
                e.preventDefault();
                var selected_rows = getSelectedRows();
                if (selected_rows.length > 0) {
                    $('input#selected_rows').val(selected_rows);
                    swal({
                        title: LANG.sure,
                        icon: "warning",
                        buttons: true,
                        dangerMode: true,
                    }).then((willDelete) => {
                        if (willDelete) {
                            $('form#mass_delete_form').submit();
                        }
                    });
                } else {
                    $('input#selected_rows').val('');
                    swal('@lang('lang_v1.no_row_selected')');
                }
            });
            $(document).on('click', '#deactivate-selected', function(e) {
                e.preventDefault();
                var selected_rows = getSelectedRows();
                if (selected_rows.length > 0) {
                    $('input#selected_products').val(selected_rows);
                    swal({
                        title: LANG.sure,
                        icon: "warning",
                        buttons: true,
                        dangerMode: true,
                    }).then((willDelete) => {
                        if (willDelete) {
                            var form = $('form#mass_deactivate_form')
                            var data = form.serialize();
                            $.ajax({
                                method: form.attr('method'),
                                url: form.attr('action'),
                                dataType: 'json',
                                data: data,
                                success: function(result) {
                                    if (result.success == true) {
                                        toastr.success(result.msg);
                                        product_table.ajax.reload();
                                        form
                                            .find('#selected_products')
                                            .val('');
                                    } else {
                                        toastr.error(result.msg);
                                    }
                                },
                            });
                        }
                    });
                } else {
                    $('input#selected_products').val('');
                    swal('@lang('lang_v1.no_row_selected')');
                }
            })
            $(document).on('click', '#edit-selected', function(e) {
                e.preventDefault();
                var selected_rows = getSelectedRows();
                if (selected_rows.length > 0) {
                    $('input#selected_products_for_edit').val(selected_rows);
                    $('form#bulk_edit_form').submit();
                } else {
                    $('input#selected_products_for_edit').val('');
                    swal('@lang('lang_v1.no_row_selected')');
                }
            })
            $('table#product_table tbody').on('click', 'a.activate-product', function(e) {
                e.preventDefault();
                var href = $(this).attr('href');
                $.ajax({
                    method: "PATCH",
                    url: href,
                    dataType: "json",
                    success: function(result) {
                        if (result.success == true) {
                            toastr.success(result.msg);
                            product_table.ajax.reload();
                        } else {
                            toastr.error(result.msg);
                        }
                    }
                });
            });
            $(document).on('change',
                '#product_list_filter_type, #product_list_filter_category_id, #product_list_filter_brand_id, #product_list_filter_unit_id, #product_list_filter_tax_id, #location_id, #active_state, #repair_model_id',
                function() {
                    if ($("#product_list_tab").hasClass('active')) {
                        product_table.ajax.reload();
                    }
                    if ($("#product_stock_report").hasClass('active')) {
                        stock_report_table.ajax.reload();
                    }
                });
            $(document).on('change', '#not_for_selling', function() {
                if ($("#product_list_tab").hasClass('active')) {
                    product_table.ajax.reload();
                }
                if ($("#product_stock_report").hasClass('active')) {
                    stock_report_table.ajax.reload();
                }
            });
            $('#product_location').select2({
                dropdownParent: $('#product_location').closest('.modal')
            });
        });
        $(document).on('shown.bs.modal', 'div.view_product_modal, div.view_modal',
            function() {
                var div = $(this).find('#view_product_stock_details');
                if (div.length) {
                    $.ajax({
                        url: "{{ action('ReportController@getStockReport') }}" +
                            '?for=view_product&product_id=' + div.data('product_id'),
                        dataType: 'html',
                        success: function(result) {
                            div.html(result);
                            __currency_convert_recursively(div);
                        },
                    });
                }
                __currency_convert_recursively($(this));
            });
        var data_table_initailized = false;
        $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function(e) {
            if ($(e.target).attr('href') == '#product_stock_report') {
                if (!data_table_initailized) {
                    var stock_report_cols = [{
                            data: 'sku',
                            name: 'variations.sub_sku'
                        },
                        {
                            data: 'product',
                            name: 'p.name'
                        },
                        {
                            data: 'location_name',
                            name: 'l.name'
                        },
                        {
                            data: 'unit_price',
                            name: 'variations.sell_price_inc_tax'
                        },
                        {
                            data: 'stock',
                            name: 'stock',
                            searchable: false
                        },
                        @can('view_product_stock_value')
                            {
                                data: 'stock_price',
                                name: 'stock_price',
                                searchable: false
                            }, {
                                data: 'stock_value_by_sale_price',
                                name: 'stock_value_by_sale_price',
                                searchable: false,
                                orderable: false
                            }, {
                                data: 'potential_profit',
                                name: 'potential_profit',
                                searchable: false,
                                orderable: false
                            },
                        @endcan {
                            data: 'total_sold',
                            name: 'total_sold',
                            searchable: false
                        },
                        {
                            data: 'total_transfered',
                            name: 'total_transfered',
                            searchable: false
                        },
                        {
                            data: 'total_adjusted',
                            name: 'total_adjusted',
                            searchable: false
                        }
                    ];
                    if ($('th.current_stock_mfg').length) {
                        stock_report_cols.push({
                            data: 'total_mfg_stock',
                            name: 'total_mfg_stock',
                            searchable: false
                        });
                    }
                    stock_report_table = $('#stock_report_table').DataTable({
                        processing: true,
                        serverSide: true,
                        scrollY: "75vh",
                        scrollX: true,
                        scrollCollapse: true,
                        ajax: {
                            url: '/reports/stock-report',
                            data: function(d) {
                                d.location_id = $('#location_id').val();
                                d.category_id = $('#product_list_filter_category_id').val();
                                d.brand_id = $('#product_list_filter_brand_id').val();
                                d.unit_id = $('#product_list_filter_unit_id').val();
                                d.type = $('#product_list_filter_type').val();
                                d.active_state = $('#active_state').val();
                                d.not_for_selling = $('#not_for_selling').is(':checked');
                                if ($('#repair_model_id').length == 1) {
                                    d.repair_model_id = $('#repair_model_id').val();
                                }
                            }
                        },
                        columns: stock_report_cols,
                        fnDrawCallback: function(oSettings) {
                            __currency_convert_recursively($('#stock_report_table'));
                        },
                        "footerCallback": function(row, data, start, end, display) {
                            var footer_total_stock = 0;
                            var footer_total_sold = 0;
                            var footer_total_transfered = 0;
                            var total_adjusted = 0;
                            var total_stock_price = 0;
                            var footer_stock_value_by_sale_price = 0;
                            var total_potential_profit = 0;
                            var footer_total_mfg_stock = 0;
                            for (var r in data) {
                                footer_total_stock += $(data[r].stock).data('orig-value') ?
                                    parseFloat($(data[r].stock).data('orig-value')) : 0;
                                footer_total_sold += $(data[r].total_sold).data('orig-value') ?
                                    parseFloat($(data[r].total_sold).data('orig-value')) : 0;
                                footer_total_transfered += $(data[r].total_transfered).data(
                                        'orig-value') ?
                                    parseFloat($(data[r].total_transfered).data('orig-value')) : 0;
                                total_adjusted += $(data[r].total_adjusted).data('orig-value') ?
                                    parseFloat($(data[r].total_adjusted).data('orig-value')) : 0;
                                total_stock_price += $(data[r].stock_price).data('orig-value') ?
                                    parseFloat($(data[r].stock_price).data('orig-value')) : 0;
                                footer_stock_value_by_sale_price += $(data[r].stock_value_by_sale_price)
                                    .data('orig-value') ?
                                    parseFloat($(data[r].stock_value_by_sale_price).data(
                                        'orig-value')) : 0;
                                total_potential_profit += $(data[r].potential_profit).data(
                                        'orig-value') ?
                                    parseFloat($(data[r].potential_profit).data('orig-value')) : 0;
                                footer_total_mfg_stock += $(data[r].total_mfg_stock).data(
                                        'orig-value') ?
                                    parseFloat($(data[r].total_mfg_stock).data('orig-value')) : 0;
                            }
                            $('.footer_total_stock').html(__currency_trans_from_en(footer_total_stock,
                                false));
                            $('.footer_total_stock_price').html(__currency_trans_from_en(
                                total_stock_price));
                            $('.footer_total_sold').html(__currency_trans_from_en(footer_total_sold,
                                false));
                            $('.footer_total_transfered').html(__currency_trans_from_en(
                                footer_total_transfered, false));
                            $('.footer_total_adjusted').html(__currency_trans_from_en(total_adjusted,
                                false));
                            $('.footer_stock_value_by_sale_price').html(__currency_trans_from_en(
                                footer_stock_value_by_sale_price));
                            $('.footer_potential_profit').html(__currency_trans_from_en(
                                total_potential_profit));
                            if ($('th.current_stock_mfg').length) {
                                $('.footer_total_mfg_stock').html(__currency_trans_from_en(
                                    footer_total_mfg_stock, false));
                            }
                        },
                    });
                    data_table_initailized = true;
                } else {
                    stock_report_table.ajax.reload();
                }
            } else {
                product_table.ajax.reload();
            }
        });
        $(document).on('click', '.update_product_location', function(e) {
            e.preventDefault();
            var selected_rows = getSelectedRows();
            if (selected_rows.length > 0) {
                $('input#selected_products').val(selected_rows);
                var type = $(this).data('type');
                var modal = $('#edit_product_location_modal');
                if (type == 'add') {
                    modal.find('.remove_from_location_title').addClass('d-none');
                    modal.find('.add_to_location_title').removeClass('d-none');
                } else if (type == 'remove') {
                    modal.find('.add_to_location_title').addClass('d-none');
                    modal.find('.remove_from_location_title').removeClass('d-none');
                }
                window.showBootstrapModal(modal);
                modal.find('#product_location').select2({
                    dropdownParent: modal
                });
                modal.find('#product_location').val('').change();
                modal.find('#update_type').val(type);
                modal.find('#products_to_update_location').val(selected_rows);
            } else {
                $('input#selected_products').val('');
                swal('@lang('lang_v1.no_row_selected')');
            }
        });
        $(document).on('submit', 'form#edit_product_location_form', function(e) {
            e.preventDefault();
            var form = $(this);
            var data = form.serialize();
            $.ajax({
                method: $(this).attr('method'),
                url: $(this).attr('action'),
                dataType: 'json',
                data: data,
                beforeSend: function(xhr) {
                    __disable_submit_button(form.find('button[type="submit"]'));
                },
                success: function(result) {
                    if (result.success == true) {
                        window.hideBootstrapModal($('div#edit_product_location_modal'));
                        toastr.success(result.msg);
                        product_table.ajax.reload();
                        $('form#edit_product_location_form')
                            .find('button[type="submit"]')
                            .prop('disabled', false);
                    } else {
                        toastr.error(result.msg);
                    }
                },
                error: function(xhr) {
                    toastr.error(xhr.responseJSON && xhr.responseJSON.message
                        ? xhr.responseJSON.message
                        : 'No se pudo actualizar la ubicación de los productos.');
                },
                complete: function() {
                    form.find('button[type="submit"]').prop('disabled', false);
                },
            });
        });
    </script>
@endsection
