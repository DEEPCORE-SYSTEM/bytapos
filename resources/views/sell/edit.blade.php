@extends('layouts.app')
@php
    $title = $transaction->type == 'sales_order' ? __('lang_v1.edit_sales_order') : __('sale.edit_sale');
@endphp
@section('title', $title)
@section('content')
    <section class="app-content-header">
        <h1 class="mb-0 fs-3">{{ $title }} <small class="d-block fs-6 fw-normal text-body-secondary">(@if ($transaction->type == 'sales_order')
                    @lang('restaurant.order_no')
                @else
                    @lang('sale.invoice_no')
                @endif: <span class="text-success">#{{ $transaction->invoice_no }})</span></small></h1>
    </section>
    <section class="app-content">
        <input type="hidden" id="amount_rounding_method" value="{{ $pos_settings['amount_rounding_method'] ?? 'none' }}">
        @if (!empty($pos_settings['allow_overselling']))
            <input type="hidden" id="is_overselling_allowed">
        @endif
        @if (session('business.enable_rp') == 1)
            <input type="hidden" id="reward_point_enabled">
        @endif
        @php
            $custom_labels = json_decode(session('business.custom_labels'), true);
            $common_settings = session()->get('business.common_settings');
        @endphp
        <input type="hidden" id="item_addition_method" value="{{ $business_details->item_addition_method }}">
        <form action="{{ action('SellPosController@update', [$transaction->id]) }}" method="POST"
            id="edit_sell_form" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <input type="hidden" name="location_id" value="{{ $transaction->location_id }}" id="location_id"
                data-receipt_printer_type="{{ !empty($location_printer_type) ? $location_printer_type : 'browser' }}"
                data-default_payment_accounts="{{ $transaction->location->default_payment_accounts }}">
            @if ($transaction->type == 'sales_order')
                <input type="hidden" id="sale_type" value="{{ $transaction->type }}">
            @endif
            <div class="row">
                <div class="col-md-12 col-sm-12">
                    @component('components.widget', ['class' => ''])
                        <div class="row">
                        @if (!empty($transaction->selling_price_group_id))
                            <div class="col-md-4 col-sm-6">
                                <div class="mb-3">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">
                                            <i class="fas fa-money-bill-alt"></i>
                                        </span><input type="hidden" name="price_group"
                                            value="{{ $transaction->selling_price_group_id }}" id="price_group">
                                        <input type="text" name="price_group_text"
                                            value="{{ $transaction->price_group->name }}" class="form-control form-control-sm" readonly>
                                        <span class="input-group-text">
                                            @show_tooltip(__('lang_v1.price_group_help_text'))
                                        </span>
                                    </div>
                                </div>
                            </div>
                        @endif
                        @if (in_array('types_of_service', $enabled_modules) && !empty($transaction->types_of_service))
                            <div class="col-md-4 col-sm-6">
                                <div class="mb-3">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">
                                            <i class="fas fa-external-link-square-alt text-primary service_modal_btn"></i>
                                        </span>
                                        <input type="text" name="types_of_service_text"
                                            value="{{ $transaction->types_of_service->name }}" class="form-control form-control-sm" readonly>
                                        <input type="hidden" name="types_of_service_id"
                                            value="{{ $transaction->types_of_service_id }}" id="types_of_service_id">
                                        <span class="input-group-text">
                                            @show_tooltip(__('lang_v1.types_of_service_help'))
                                        </span>
                                    </div>
                                    <small class="d-block fs-6 fw-normal text-body-secondary">
                                        <p class="form-text @if (empty($transaction->selling_price_group_id)) d-none @endif"
                                            id="price_group_text">@lang('lang_v1.price_group'): <span>
                                                @if (!empty($transaction->selling_price_group_id))
                                                    {{ $transaction->price_group->name }}
                                                @endif
                                            </span></p>
                                    </small>
                                </div>
                            </div>
                            <div class="modal fade types_of_service_modal" tabindex="-1" role="dialog"
                                aria-labelledby="gridSystemModalLabel">
                                @if (!empty($transaction->types_of_service))
                                    @include('types_of_service.pos_form_modal', [
                                        'types_of_service' => $transaction->types_of_service,
                                    ])
                                @endif
                            </div>
                        @endif
                        @if (in_array('subscription', $enabled_modules))
                            <div class="col-md-4 float-end col-sm-6">
                                <div class="form-check">
                                    <input type="checkbox" name="is_recurring" value="1" class="form-check-input input-icheck"
                                        id="is_recurring" @if ($transaction->is_recurring) checked @endif>
                                    <label class="form-check-label" for="is_recurring">@lang('lang_v1.subscribe')?</label>
                                    <button type="button" data-bs-toggle="modal" data-bs-target="#recurringInvoiceModal"
                                        class="btn btn-link btn-sm p-0 ms-1"><i class="fa fa-external-link"></i></button>
                                    @show_tooltip(__('lang_v1.recurring_invoice_help'))
                                </div>
                            </div>
                        @endif
                        <div class="w-100"></div>
                        <div class="@if (!empty($commission_agent)) col-sm-3 @else col-sm-4 @endif">
                            <div class="mb-3">
                                <label for="customer_id" class="form-label">@lang('contact.customer') :*</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-user"></i>
                                    </span>
                                    <input type="hidden" id="default_customer_id" value="{{ $transaction->contact->id }}">
                                    <input type="hidden" id="default_customer_name" value="{{ $transaction->contact->name }}">
                                    <select name="contact_id" class="form-select form-select-sm mousetrap" id="customer_id"
                                        placeholder="Enter Customer name / phone" required>
                                    </select>
                                    <button type="button" class="btn btn-sm btn-outline-secondary bg-white add_new_customer"
                                            data-name=""><i class="fa fa-plus-circle text-primary fa-lg"></i></button>
                                </div>
                            </div>
                            <small class="d-block fs-6 fw-normal text-body-secondary">
                                <strong>@lang('lang_v1.billing_address'):</strong>
                                <div id="billing_address_div">
                                    {!! $transaction->contact->contact_address ?? '' !!}
                                </div>
                                <br>
                                <strong>@lang('lang_v1.shipping_address'):</strong>
                                <div id="shipping_address_div">
                                    {!! $transaction->contact->supplier_business_name ?? '' !!}, <br>
                                    {!! $transaction->contact->name ?? '' !!}, <br>
                                    {!! nl2br(e($transaction->contact->shipping_address ?? '')) !!}
                                </div>
                            </small>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <div>
                                    <label for="pay_term_number" class="form-label">@lang('contact.pay_term'):</label>
                                    @show_tooltip(__('tooltip.pay_term'))
                                    <div class="input-group input-group-sm">
                                    <input type="number" name="pay_term_number" id="pay_term_number"
                                        value="{{ $transaction->pay_term_number }}" class="form-control form-control-sm"
                                        placeholder="@lang('contact.pay_term')">
                                    <select name="pay_term_type" class="form-select form-select-sm"
                                        placeholder="@lang('messages.please_select')">
                                        <option value="months" @if ($transaction->pay_term_type == 'months') selected @endif>
                                            @lang('lang_v1.months')</option>
                                        <option value="days" @if ($transaction->pay_term_type == 'days') selected @endif>
                                            @lang('lang_v1.days')</option>
                                    </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @if (!empty($commission_agent))
                            <div class="col-sm-3">
                                <div class="mb-3">
                                    <label for="commission_agent" class="form-label">@lang('lang_v1.commission_agent'):</label>
                                    <select name="commission_agent" id="commission_agent" class="form-select form-select-sm select2 w-100">
                                        @foreach ($commission_agent as $key => $value)
                                            <option value="{{ $key }}"
                                                @if ($key == $transaction->commission_agent) selected @endif>{{ $value }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endif
                        <div class="@if (!empty($commission_agent)) col-sm-3 @else col-sm-4 @endif">
                            <div class="mb-3">
                                <label for="transaction_date" class="form-label">@lang('sale.sale_date') :*</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-calendar"></i>
                                    </span>
                                    <input type="text" name="transaction_date" id="transaction_date"
                                        value="{{ $transaction->transaction_date }}" class="form-control form-control-sm" readonly required>
                                </div>
                            </div>
                        </div>
                        @php
                            if ($transaction->status == 'draft' && $transaction->is_quotation == 1) {
                                $status = 'quotation';
                            } elseif ($transaction->status == 'draft' && $transaction->sub_status == 'proforma') {
                                $status = 'proforma';
                            } else {
                                $status = $transaction->status;
                            }
                        @endphp
                        @if ($transaction->type == 'sales_order')
                            <input type="hidden" name="status" id="status" value="{{ $transaction->status }}">
                        @else
                            <div class="@if (!empty($commission_agent)) col-sm-3 @else col-sm-4 @endif">
                                <div class="mb-3">
                                    <label for="status" class="form-label">@lang('sale.status') :*</label>
                                    <select name="status" id="status" class="form-select form-select-sm select2 w-100" required>
                                        <option value="">{{ __('messages.please_select') }}</option>
                                        @foreach ($statuses as $key => $value)
                                            <option value="{{ $key }}"
                                                @if ($key == $status) selected @endif>{{ $value }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endif
                        @if ($transaction->status == 'draft')
                            <div class="col-sm-3">
                                <div class="mb-3">
                                    <label for="invoice_scheme_id" class="form-label">@lang('invoice.invoice_scheme') :</label>
                                    <select name="invoice_scheme_id" id="invoice_scheme_id" class="form-select form-select-sm select2 w-100">
                                        <option value="">{{ __('messages.please_select') }}</option>
                                        @foreach ($invoice_schemes as $key => $value)
                                            <option value="{{ $key }}"
                                                @if ($key == $default_invoice_schemes->id) selected @endif>{{ $value }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endif
                        @can('edit_invoice_number')
                            <div class="col-sm-3">
                                <div class="mb-3">
                                    <label
                                        for="invoice_no">{{ $transaction->type == 'sales_order' ? __('restaurant.order_no') : __('sale.invoice_no') }}:</label>
                                    <input type="text" name="invoice_no" id="invoice_no"
                                        value="{{ $transaction->invoice_no }}" class="form-control form-control-sm"
                                        placeholder="{{ $transaction->type == 'sales_order' ? __('restaurant.order_no') : __('sale.invoice_no') }}">
                                </div>
                            </div>
                        @endcan
                        @php
                            $custom_field_1_label = !empty($custom_labels['sell']['custom_field_1'])
                                ? $custom_labels['sell']['custom_field_1']
                                : '';
                            $is_custom_field_1_required =
                                !empty($custom_labels['sell']['is_custom_field_1_required']) &&
                                $custom_labels['sell']['is_custom_field_1_required'] == 1
                                    ? true
                                    : false;
                            $custom_field_2_label = !empty($custom_labels['sell']['custom_field_2'])
                                ? $custom_labels['sell']['custom_field_2']
                                : '';
                            $is_custom_field_2_required =
                                !empty($custom_labels['sell']['is_custom_field_2_required']) &&
                                $custom_labels['sell']['is_custom_field_2_required'] == 1
                                    ? true
                                    : false;
                            $custom_field_3_label = !empty($custom_labels['sell']['custom_field_3'])
                                ? $custom_labels['sell']['custom_field_3']
                                : '';
                            $is_custom_field_3_required =
                                !empty($custom_labels['sell']['is_custom_field_3_required']) &&
                                $custom_labels['sell']['is_custom_field_3_required'] == 1
                                    ? true
                                    : false;
                            $custom_field_4_label = !empty($custom_labels['sell']['custom_field_4'])
                                ? $custom_labels['sell']['custom_field_4']
                                : '';
                            $is_custom_field_4_required =
                                !empty($custom_labels['sell']['is_custom_field_4_required']) &&
                                $custom_labels['sell']['is_custom_field_4_required'] == 1
                                    ? true
                                    : false;
                        @endphp
                        @if (!empty($custom_field_1_label))
                            @php
                                $label_1 = $custom_field_1_label . ':';
                                if ($is_custom_field_1_required) {
                                    $label_1 .= '*';
                                }
                            @endphp
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="custom_field_1" class="form-label">{{ $label_1 }}</label>
                                    <input type="text" name="custom_field_1" id="custom_field_1"
                                        value="{{ $transaction->custom_field_1 }}" class="form-control form-control-sm"
                                        placeholder="{{ $custom_field_1_label }}"
                                        @if ($is_custom_field_1_required) required @endif>
                                </div>
                            </div>
                        @endif
                        @if (!empty($custom_field_2_label))
                            @php
                                $label_2 = $custom_field_2_label . ':';
                                if ($is_custom_field_2_required) {
                                    $label_2 .= '*';
                                }
                            @endphp
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="custom_field_2" class="form-label">{{ $label_2 }}</label>
                                    <input type="text" name="custom_field_2" id="custom_field_2"
                                        value="{{ $transaction->custom_field_2 }}" class="form-control form-control-sm"
                                        placeholder="{{ $custom_field_2_label }}"
                                        @if ($is_custom_field_2_required) required @endif>
                                </div>
                            </div>
                        @endif
                        @if (!empty($custom_field_3_label))
                            @php
                                $label_3 = $custom_field_3_label . ':';
                                if ($is_custom_field_3_required) {
                                    $label_3 .= '*';
                                }
                            @endphp
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="custom_field_3" class="form-label">{{ $label_3 }}</label>
                                    <input type="text" name="custom_field_3" id="custom_field_3"
                                        value="{{ $transaction->custom_field_3 }}" class="form-control form-control-sm"
                                        placeholder="{{ $custom_field_3_label }}"
                                        @if ($is_custom_field_3_required) required @endif>
                                </div>
                            </div>
                        @endif
                        @if (!empty($custom_field_4_label))
                            @php
                                $label_4 = $custom_field_4_label . ':';
                                if ($is_custom_field_4_required) {
                                    $label_4 .= '*';
                                }
                            @endphp
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="custom_field_4" class="form-label">{{ $label_4 }}</label>
                                    <input type="text" name="custom_field_4" id="custom_field_4"
                                        value="{{ $transaction->custom_field_4 }}" class="form-control form-control-sm"
                                        placeholder="{{ $custom_field_4_label }}"
                                        @if ($is_custom_field_4_required) required @endif>
                                </div>
                            </div>
                        @endif
                        <div class="col-sm-3">
                            <div class="mb-3">
                                <label for="upload_document" class="form-label">{{ __('purchase.attach_document') }}:</label>
                                <input type="file" class="form-control form-control-sm" name="sell_document" id="upload_document"
                                    accept="{{ implode(',', array_keys(config('constants.document_upload_mimes_types'))) }}">
                                <p class="form-text">@lang('purchase.max_file_size', ['size' => config('constants.document_size_limit') / 1000000])
                                    @includeIf('components.document_help_text')</p>
                            </div>
                        </div>
                        <div class="w-100"></div>
                        @if ((!empty($pos_settings['enable_sales_order']) && $transaction->type != 'sales_order') || $is_order_request_enabled)
                            <div class="col-sm-3">
                                <div class="mb-3">
                                    <label for="sales_order_ids" class="form-label">{{ __('lang_v1.sales_order') }}:</label>
                                    <select name="sales_order_ids[]" id="sales_order_ids"
                                        class="form-select form-select-sm select2 w-100 not_loaded" multiple>
                                        @foreach ($sales_orders as $id => $order)
                                            <option value="{{ $id }}"
                                                @if (in_array($id, $transaction->sales_order_ids ?? [])) selected @endif>
                                                {{ $order }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="w-100"></div>
                        @endif
                        @if (in_array('tables', $enabled_modules) || in_array('service_staff', $enabled_modules))
                            <span id="restaurant_module_span" data-transaction_id="{{ $transaction->id }}">
                            </span>
                        @endif
                        </div>
                    @endcomponent
                    @component('components.widget', ['class' => ''])
                        <div class="row">
                        <div class="col-sm-10 offset-sm-1">
                            <div class="mb-3">
                                <div class="input-group input-group-sm">
                                    <button type="button" class="btn btn-sm btn-outline-secondary bg-white" data-bs-toggle="modal"
                                            data-bs-target="#configure_search_modal"
                                            title="{{ __('lang_v1.configure_product_search') }}"><i
                                                class="fas fa-search-plus"></i></button>
                                    <input type="text" name="search_product" id="search_product"
                                        class="form-control form-control-sm mousetrap"
                                        data-camera-scan-handler="pos"
                                        placeholder="{{ __('lang_v1.search_product_placeholder') }}" autofocus>
                                    <button type="button" class="btn btn-sm btn-outline-secondary bg-white pos_add_quick_product"
                                            data-href="{{ action('ProductController@quickAdd') }}"
                                            data-container=".quick_add_product_modal"><i
                                                class="fa fa-plus-circle text-primary fa-lg"></i></button>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 pos_product_div" style="min-height: 0">
                            <input type="hidden" name="sell_price_tax" id="sell_price_tax"
                                value="{{ $business_details->sell_price_tax }}">
                            <input type="hidden" id="product_row_count" value="{{ count($sell_details) }}">
                            @php
                                $hide_tax = '';
                                if (session()->get('business.enable_inline_tax') == 0) {
                                    $hide_tax = 'hide';
                                }
                            @endphp
                            <div class="table-responsive">
                                <table class="table table-sm align-middle table-striped table-hover"
                                    id="pos_table">
                                    <thead>
                                        <tr>
                                            <th class="text-center">
                                                @lang('sale.product')
                                            </th>
                                            <th class="text-center">
                                                @lang('sale.qty')
                                            </th>
                                            @if (!empty($pos_settings['inline_service_staff']))
                                                <th class="text-center">
                                                    @lang('restaurant.service_staff')
                                                </th>
                                            @endif
                                            <th @can('edit_product_price_from_sale_screen')) hide @endcan>
                                                @lang('sale.unit_price')
                                            </th>
                                            <th @can('edit_product_discount_from_sale_screen') hide @endcan>
                                                @lang('receipt.discount')
                                            </th>
                                            <th class="text-center {{ $hide_tax }}">
                                                @lang('sale.tax')
                                            </th>
                                            <th class="text-center {{ $hide_tax }}">
                                                @lang('sale.price_inc_tax')
                                            </th>
                                            @if (!empty($common_settings['enable_product_warranty']))
                                                <th>@lang('lang_v1.warranty')</th>
                                            @endif
                                            <th class="text-center">
                                                @lang('sale.subtotal')
                                            </th>
                                            <th class="text-center"><i class="fa fa-close" aria-hidden="true"></i></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($sell_details as $sell_line)
                                            @include('sale_pos.product_row', [
                                                'product' => $sell_line,
                                                'row_count' => $loop->index,
                                                'tax_dropdown' => $taxes,
                                                'sub_units' => !empty($sell_line->unit_details)
                                                    ? $sell_line->unit_details
                                                    : [],
                                                'action' => 'edit',
                                                'is_direct_sell' => true,
                                                'so_line' => $sell_line->so_line,
                                                'is_sales_order' => $transaction->type == 'sales_order',
                                            ])
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle table-striped table-hover">
                                    <tr>
                                        <td>
                                            <div class="float-end">
                                                <b>@lang('sale.item'):</b>
                                                <span class="total_quantity">0</span>
                                                &nbsp;&nbsp;&nbsp;&nbsp;
                                                <b>@lang('sale.total'): </b>
                                                <span class="price_total">0</span>
                                            </div>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        </div>
                    @endcomponent
                    @component('components.widget', ['class' => ''])
                        <div class="row">
                        <div class="col-md-4 @if ($transaction->type == 'sales_order') d-none @endif">
                            <div class="mb-3">
                                <label for="discount_type" class="form-label">{{ __('sale.discount_type') }}:*</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-info"></i>
                                    </span>
                                    <select name="discount_type" id="discount_type" class="form-select form-select-sm" required
                                        data-default="percentage">
                                        <option value="">{{ __('messages.please_select') }}</option>
                                        <option value="fixed" {{ $transaction->discount_type == 'fixed' ? 'selected' : '' }}>
                                            {{ __('lang_v1.fixed') }}
                                        </option>
                                        <option value="percentage"
                                            {{ $transaction->discount_type == 'percentage' ? 'selected' : '' }}>
                                            {{ __('lang_v1.percentage') }}
                                        </option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        @php
                            $max_discount = !is_null(auth()->user()->max_sales_discount_percent)
                                ? auth()->user()->max_sales_discount_percent
                                : '';
                        @endphp
                        <div class="col-md-4 @if ($transaction->type == 'sales_order') d-none @endif">
                            <div class="mb-3">
                                <label for="discount_amount" class="form-label">{{ __('sale.discount_amount') }}:*</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-info"></i>
                                    </span>
                                    <input type="text" name="discount_amount" id="discount_amount"
                                        class="form-control form-control-sm input_number"
                                        value="{{ num_format($transaction->discount_amount) }}"
                                        data-default="{{ $business_details->default_sales_discount }}"
                                        data-max-discount="{{ $max_discount }}"
                                        data-max-discount-error_msg="{{ __('lang_v1.max_discount_error_msg', ['discount' => $max_discount != '' ? num_format($max_discount) : '']) }}">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 @if ($transaction->type == 'sales_order') d-none @endif"><br>
                            <b>@lang('sale.discount_amount'):</b>(-)
                            <span class="display_currency" id="total_discount">0</span>
                        </div>
                        <div class="w-100"></div>
                        <div class="col-md-12 border rounded bg-body-tertiary p-2 @if (session('business.enable_rp') != 1 || $transaction->type == 'sales_order') d-none @endif">
                            <input type="hidden" name="rp_redeemed" id="rp_redeemed"
                                value="{{ $transaction->rp_redeemed }}">
                            <input type="hidden" name="rp_redeemed_amount" id="rp_redeemed_amount"
                                value="{{ $transaction->rp_redeemed_amount }}">
                            <div class="col-md-12">
                                <h4 class="fs-6 fw-semibold">{{ session('business.rp_name') }}</h4>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="rp_redeemed_modal" class="form-label">{{ __('lang_v1.redeemed') }}:</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">
                                            <i class="fa fa-gift"></i>
                                        </span>
                                        <input type="number" name="rp_redeemed_modal" id="rp_redeemed_modal"
                                            class="form-control form-control-sm direct_sell_rp_input" value="{{ $transaction->rp_redeemed }}"
                                            data-amount_per_unit_point="{{ session('business.redeem_amount_per_unit_rp') }}"
                                            min="0"
                                            data-max_points="{{ !empty($redeem_details['points']) ? $redeem_details['points'] : 0 }}"
                                            data-min_order_total="{{ session('business.min_order_total_for_redeem') }}">
                                        <input type="hidden" id="rp_name" value="{{ session('business.rp_name') }}">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <p><strong>@lang('lang_v1.available'):</strong> <span
                                        id="available_rp">{{ $redeem_details['points'] ?? 0 }}</span></p>
                            </div>
                            <div class="col-md-4">
                                <p><strong>@lang('lang_v1.redeemed_amount'):</strong> (-)<span
                                        id="rp_redeemed_amount_text">{{ @num_format($transaction->rp_redeemed_amount) }}</span>
                                </p>
                            </div>
                        </div>
                        <div class="w-100"></div>
                        <div class="col-md-4 @if ($transaction->type == 'sales_order') d-none @endif">
                            <div>
<div class="mb-3">
                                    <label for="tax_rate_id" class="form-label">{{ __('sale.order_tax') }}:*</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">
                                            <i class="fa fa-info"></i>
                                        </span>
                                        <select name="tax_rate_id" id="tax_rate_id" class="form-select form-select-sm"
                                            data-default="{{ $business_details->default_sales_tax }}">
                                            <option value="">{{ __('messages.please_select') }}</option>
                                            @foreach ($taxes['tax_rates'] as $key => $value)
                                                <option value="{{ $key }}"
                                                    {{ $transaction->tax_id == $key ? 'selected' : '' }}
                                                    @foreach ($taxes['attributes'][$key] ?? [] as $attr_key => $attr_value)
{{ $attr_key }}="{{ $attr_value }}" @endforeach>
                                                    {{ $value }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <input type="hidden" name="tax_calculation_amount" id="tax_calculation_amount"
                                            value="{{ @num_format(optional($transaction->tax)->amount) }}"
                                            data-default="{{ $business_details->tax_calculation_amount }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 offset-md-4 @if ($transaction->type == 'sales_order') d-none @endif">
                            <b>@lang('sale.order_tax'):</b>(+)
                            <span class="display_currency" id="order_tax">{{ $transaction->tax_amount }}</span>
                        </div>
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label for="sell_note" class="form-label">{{ __('sale.sell_note') }}:</label>
                                <textarea name="sale_note" id="sell_note" class="form-control form-control-sm" rows="3">{{ old('sale_note', $transaction->additional_notes) }}</textarea>
                            </div>
                        </div>
                        <input type="hidden" name="is_direct_sale" value="1">
                        </div>
                    @endcomponent
                    @component('components.widget', ['class' => ''])
                        <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="shipping_details" class="form-label">{{ __('sale.shipping_details') }}</label>
                                <textarea name="shipping_details" id="shipping_details" class="form-control form-control-sm"
                                    placeholder="{{ __('sale.shipping_details') }}" rows="3" cols="30">{{ old('shipping_details', $transaction->shipping_details) }}</textarea>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="shipping_address" class="form-label">{{ __('lang_v1.shipping_address') }}</label>
                                <textarea name="shipping_address" id="shipping_address" class="form-control form-control-sm"
                                    placeholder="{{ __('lang_v1.shipping_address') }}" rows="3" cols="30">{{ old('shipping_address', $transaction->shipping_address) }}</textarea>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="shipping_charges" class="form-label">{{ __('sale.shipping_charges') }}</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-info"></i>
                                    </span>
                                    <input type="text" name="shipping_charges" id="shipping_charges"
                                        class="form-control form-control-sm input_number" placeholder="{{ __('sale.shipping_charges') }}"
                                        value="{{ old('shipping_charges', @num_format($transaction->shipping_charges)) }}">
                                </div>
                            </div>
                        </div>
                        <div class="w-100"></div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="shipping_status" class="form-label">{{ __('lang_v1.shipping_status') }}</label>
                                <select name="shipping_status" id="shipping_status" class="form-select form-select-sm">
                                    <option value="">{{ __('messages.please_select') }}</option>
                                    @foreach ($shipping_statuses as $key => $value)
                                        <option value="{{ $key }}"
                                            {{ $key == old('shipping_status', $transaction->shipping_status) ? 'selected' : '' }}>
                                            {{ $value }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="delivered_to" class="form-label">{{ __('lang_v1.delivered_to') }}:</label>
                                <input type="text" name="delivered_to" id="delivered_to" class="form-control form-control-sm"
                                    placeholder="{{ __('lang_v1.delivered_to') }}"
                                    value="{{ old('delivered_to', $transaction->delivered_to) }}">
                            </div>
                        </div>
                        @php
                            $shipping_custom_label_1 = !empty($custom_labels['shipping']['custom_field_1'])
                                ? $custom_labels['shipping']['custom_field_1']
                                : '';
                            $is_shipping_custom_field_1_required =
                                !empty($custom_labels['shipping']['is_custom_field_1_required']) &&
                                $custom_labels['shipping']['is_custom_field_1_required'] == 1
                                    ? true
                                    : false;
                            $shipping_custom_label_2 = !empty($custom_labels['shipping']['custom_field_2'])
                                ? $custom_labels['shipping']['custom_field_2']
                                : '';
                            $is_shipping_custom_field_2_required =
                                !empty($custom_labels['shipping']['is_custom_field_2_required']) &&
                                $custom_labels['shipping']['is_custom_field_2_required'] == 1
                                    ? true
                                    : false;
                            $shipping_custom_label_3 = !empty($custom_labels['shipping']['custom_field_3'])
                                ? $custom_labels['shipping']['custom_field_3']
                                : '';
                            $is_shipping_custom_field_3_required =
                                !empty($custom_labels['shipping']['is_custom_field_3_required']) &&
                                $custom_labels['shipping']['is_custom_field_3_required'] == 1
                                    ? true
                                    : false;
                            $shipping_custom_label_4 = !empty($custom_labels['shipping']['custom_field_4'])
                                ? $custom_labels['shipping']['custom_field_4']
                                : '';
                            $is_shipping_custom_field_4_required =
                                !empty($custom_labels['shipping']['is_custom_field_4_required']) &&
                                $custom_labels['shipping']['is_custom_field_4_required'] == 1
                                    ? true
                                    : false;
                            $shipping_custom_label_5 = !empty($custom_labels['shipping']['custom_field_5'])
                                ? $custom_labels['shipping']['custom_field_5']
                                : '';
                            $is_shipping_custom_field_5_required =
                                !empty($custom_labels['shipping']['is_custom_field_5_required']) &&
                                $custom_labels['shipping']['is_custom_field_5_required'] == 1
                                    ? true
                                    : false;
                        @endphp
                        @if (!empty($shipping_custom_label_1))
                            @php
                                $label_1 = $shipping_custom_label_1 . ':';
                                if ($is_shipping_custom_field_1_required) {
                                    $label_1 .= '*';
                                }
                            @endphp
                            <div class="col-md-4">
                                <div>
<div class="mb-3">
                                        <label for="shipping_custom_field_1" class="form-label">{{ $label_1 }}</label>
                                        <input type="text" name="shipping_custom_field_1" id="shipping_custom_field_1"
                                            class="form-control form-control-sm" placeholder="{{ $shipping_custom_label_1 }}"
                                            value="{{ old('shipping_custom_field_1', $transaction->shipping_custom_field_1) }}"
                                            @if ($is_shipping_custom_field_1_required) required @endif>
                                    </div>
                                </div>
                            </div>
                        @endif
                        @if (!empty($shipping_custom_label_2))
                            @php
                                $label_2 = $shipping_custom_label_2 . ':';
                                if ($is_shipping_custom_field_2_required) {
                                    $label_2 .= '*';
                                }
                            @endphp
                            <div class="col-md-4">
                                <div>
<div class="mb-3">
                                        <label for="shipping_custom_field_2" class="form-label">{{ $label_2 }}</label>
                                        <input type="text" name="shipping_custom_field_2" id="shipping_custom_field_2"
                                            class="form-control form-control-sm" placeholder="{{ $shipping_custom_label_2 }}"
                                            value="{{ old('shipping_custom_field_2', $transaction->shipping_custom_field_2) }}"
                                            @if ($is_shipping_custom_field_2_required) required @endif>
                                    </div>
                                </div>
                            </div>
                        @endif
                        @if (!empty($shipping_custom_label_3))
                            @php
                                $label_3 = $shipping_custom_label_3 . ':';
                                if ($is_shipping_custom_field_3_required) {
                                    $label_3 .= '*';
                                }
                            @endphp
                            <div class="col-md-4">
                                <div>
<div class="mb-3">
                                        <label for="shipping_custom_field_3" class="form-label">{{ $label_3 }}</label>
                                        <input type="text" name="shipping_custom_field_3" id="shipping_custom_field_3"
                                            class="form-control form-control-sm" placeholder="{{ $shipping_custom_label_3 }}"
                                            value="{{ old('shipping_custom_field_3', $transaction->shipping_custom_field_3) }}"
                                            @if ($is_shipping_custom_field_3_required) required @endif>
                                    </div>
                                </div>
                            </div>
                        @endif
                        @if (!empty($shipping_custom_label_4))
                            @php
                                $label_4 = $shipping_custom_label_4 . ':';
                                if ($is_shipping_custom_field_4_required) {
                                    $label_4 .= '*';
                                }
                            @endphp
                            <div class="col-md-4">
                                <div>
<div class="mb-3">
                                        <label for="shipping_custom_field_4" class="form-label">{{ $label_4 }}</label>
                                        <input type="text" name="shipping_custom_field_4" id="shipping_custom_field_4"
                                            class="form-control form-control-sm" placeholder="{{ $shipping_custom_label_4 }}"
                                            value="{{ old('shipping_custom_field_4', $transaction->shipping_custom_field_4) }}"
                                            @if ($is_shipping_custom_field_4_required) required @endif>
                                    </div>
                                </div>
                            </div>
                        @endif
                        @if (!empty($shipping_custom_label_5))
                            @php
                                $label_5 = $shipping_custom_label_5 . ':';
                                if ($is_shipping_custom_field_5_required) {
                                    $label_5 .= '*';
                                }
                            @endphp
                            <div class="col-md-4">
                                <div>
<div class="mb-3">
                                        <label for="shipping_custom_field_5" class="form-label">{{ $label_5 }}</label>
                                        <input type="text" name="shipping_custom_field_5" id="shipping_custom_field_5"
                                            class="form-control form-control-sm" placeholder="{{ $shipping_custom_label_5 }}"
                                            value="{{ old('shipping_custom_field_5', $transaction->shipping_custom_field_5) }}"
                                            @if ($is_shipping_custom_field_5_required) required @endif>
                                    </div>
                                </div>
                            </div>
                        @endif
                        <div class="col-md-4">
                            <div>
<div class="mb-3">
                                    <label for="shipping_documents" class="form-label">{{ __('lang_v1.shipping_documents') }}:</label>
                                    <input type="file" name="shipping_documents[]" id="shipping_documents"
                                        class="form-control form-control-sm" multiple
                                        accept="{{ implode(',', array_keys(config('constants.document_upload_mimes_types'))) }}">
                                </div>
                                <p class="form-text">
                                    @lang('purchase.max_file_size', ['size' => config('constants.document_size_limit') / 1000000])
                                    @includeIf('components.document_help_text')
                                </p>
                                @php
                                    $medias = $transaction->media
                                        ->where('model_media_type', 'shipping_document')
                                        ->all();
                                @endphp
                                @include('sell.partials.media_table', [
                                    'medias' => $medias,
                                    'delete' => true,
                                ])
                            </div>
                        </div>
                        <div class="w-100"></div>
                        <div class="col-md-4 offset-md-8">
                            @if (!empty($pos_settings['amount_rounding_method']) && $pos_settings['amount_rounding_method'] > 0)
                                <small id="round_off"><br>(@lang('lang_v1.round_off'): <span id="round_off_text">0</span>)</small>
                                <br />
                                <input type="hidden" name="round_off_amount" id="round_off_amount" value=0>
                            @endif
                            <div><b>@lang('sale.total_payable'): </b>
                                <input type="hidden" name="final_total" id="final_total_input">
                                <span id="total_payable">0</span>
                            </div>
                        </div>
                        </div>
                    @endcomponent
                    @if (!empty($common_settings['is_enabled_export']) && $transaction->type != 'sales_order')
                        @component('components.widget', ['class' => '', 'title' => __('lang_v1.export')])
                            <div class="row">
                            <div class="col-md-12 mb-3">
                                <div class="form-check">
                                    <input type="checkbox" name="is_export" class="form-check-input" id="is_export"
                                        @if (!empty($transaction->is_export)) checked @endif>
                                    <label class="form-check-label" for="is_export">@lang('lang_v1.is_export')</label>
                                </div>
                            </div>
                            @php
                                $i = 1;
                            @endphp
                            @for ($i; $i <= 6; $i++)
                                <div class="col-md-4 export_div"
                                    @if (empty($transaction->is_export)) style="display: none;" @endif>
                                    <div>
<div class="mb-3">
                                            <label
                                                for="export_custom_field_{{ $i }}">{{ __('lang_v1.export_custom_field' . $i) }}:</label>
                                            <input type="text"
                                                name="export_custom_fields_info[export_custom_field_{{ $i }}]"
                                                id="export_custom_field_{{ $i }}" class="form-control form-control-sm"
                                                placeholder="{{ __('lang_v1.export_custom_field' . $i) }}"
                                                value="{{ !empty($transaction->export_custom_fields_info['export_custom_field_' . $i]) ? $transaction->export_custom_fields_info['export_custom_field_' . $i] : '' }}">
                                        </div>
                                    </div>
                                </div>
                            @endfor
                            </div>
                        @endcomponent
                    @endif
                </div>
            </div>
            @php
                $is_enabled_download_pdf = config('constants.enable_download_pdf');
            @endphp
            @if ($is_enabled_download_pdf && $transaction->type != 'sales_order')
                @can('sell.payments')
                    @component('components.widget', ['class' => '', 'title' => __('purchase.add_payment')])
                        <div class="border rounded bg-body-tertiary row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="prefer_payment_method" class="form-label">{{ __('lang_v1.prefer_payment_method') }}:</label>
                                    @show_tooltip(__('lang_v1.this_will_be_shown_in_pdf'))
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">
                                            <i class="fas fa-money-bill-alt"></i>
                                        </span>
                                        <select name="prefer_payment_method" id="prefer_payment_method" class="form-select form-select-sm"
                                            style="width: 100%;">
                                            @foreach ($payment_types as $key => $value)
                                                <option value="{{ $key }}"
                                                    {{ $transaction->prefer_payment_method == $key ? 'selected' : '' }}>
                                                    {{ $value }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="prefer_payment_account" class="form-label">{{ __('lang_v1.prefer_payment_account') }}:</label>
                                    @show_tooltip(__('lang_v1.this_will_be_shown_in_pdf'))
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">
                                            <i class="fas fa-money-bill-alt"></i>
                                        </span>
                                        <select name="prefer_payment_account" id="prefer_payment_account" class="form-select form-select-sm"
                                            style="width: 100%;">
                                            @foreach ($accounts as $key => $value)
                                                <option value="{{ $key }}"
                                                    {{ $transaction->prefer_payment_account == $key ? 'selected' : '' }}>
                                                    {{ $value }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endcomponent
                @endcan
            @endif
            @if ($transaction->type = 'sell')
                @can('sell.payments')
                    @component('components.widget', ['class' => '', 'title' => __('purchase.add_payment')])
                        <div class="payment_row" id="payment_rows_div">
                            @foreach ($payment_lines as $payment_line)
                                @if ($payment_line['is_return'] == 1)
                                    @php
                                        $change_return = $payment_line;
                                    @endphp
                                    @continue
                                @endif
                                @if (!empty($payment_line['id']))
                                    <input type="hidden" name="payment[{{ $loop->index }}][payment_id]"
                                        value="{{ $payment_line['id'] }}">
                                @endif
                                @include('sale_pos.partials.payment_row_form', [
                                    'row_index' => $loop->index,
                                    'show_date' => true,
                                    'payment_line' => $payment_line,
                                ])
                            @endforeach
                        </div>
                        <div class="col-md-12">
                            <hr>
                            <strong>
                                @lang('lang_v1.change_return'):
                            </strong>
                            <br />
                            <span class="lead fw-bold change_return_span">0</span>
                            <input type="hidden" name="change_return" value="{{ $change_return['amount'] }}"
                                class="form-control form-control-sm change_return input_number" required id="change_return">
                            @if (!empty($change_return['id']))
                                <input type="hidden" name="change_return_id" value="{{ $change_return['id'] }}">
                            @endif
                        </div>
                    @endcomponent
                @endcan
            @endif
            <div class="row">
                <div class="col-md-12 text-center">
                    <input type="hidden" name="is_save_and_print" value="0" id="is_save_and_print">
                    <button type="button" class="btn btn-primary btn-sm" id="submit-sell">@lang('messages.update')</button>
                    <button type="button" id="save-and-print"
                        class="btn btn-success btn-sm">@lang('lang_v1.update_and_print')</button>
                </div>
            </div>
            @if (in_array('subscription', $enabled_modules))
                @include('sale_pos.partials.recurring_invoice_modal')
            @endif
        </form>
    </section>
    <div class="modal fade contact_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
        @include('contact.create', ['quick_add' => true])
    </div>
    <div class="modal fade register_details_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
    </div>
    <div class="modal fade close_register_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
    </div>
    <div class="modal fade quick_add_product_modal" tabindex="-1" role="dialog" aria-labelledby="modalTitle"></div>
    @include('sale_pos.partials.configure_search_modal')
@stop
@section('javascript')
    <script src="{{ frontend_asset('js/pos.js') }}"></script>
    <script src="{{ frontend_asset('js/product.js') }}"></script>
    <script src="{{ frontend_asset('js/opening_stock.js') }}"></script>
    @if (in_array('tables', $enabled_modules) ||
            in_array('modifiers', $enabled_modules) ||
            in_array('service_staff', $enabled_modules))
        <script src="{{ frontend_asset('js/restaurant.js') }}"></script>
    @endif
    <script type="text/javascript">
        $(document).ready(function() {
            $('#shipping_documents').fileinput({
                showUpload: false,
                showPreview: false,
                browseLabel: LANG.file_browse_label,
                removeLabel: LANG.remove,
            });
            $('#is_export').on('change', function() {
                if ($(this).is(':checked')) {
                    $('div.export_div').show();
                } else {
                    $('div.export_div').hide();
                }
            });
            $('#status').change(function() {
                if ($(this).val() == 'final') {
                    $('#payment_rows_div').removeClass('d-none');
                } else {
                    $('#payment_rows_div').addClass('d-none');
                }
            });
            $('.paid_on').datetimepicker({
                format: moment_date_format + ' ' + moment_time_format,
                ignoreReadonly: true,
            });
        });
    </script>
@endsection
