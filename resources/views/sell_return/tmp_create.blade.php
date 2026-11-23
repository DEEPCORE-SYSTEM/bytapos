@extends('layouts.app')
@section('title', __('lang_v1.sell_return'))
@section('content')
    <section class="app-content-header d-print-none">
        <h1 class="mb-0 fs-3">@lang('lang_v1.sell_return')</h1>
    </section>
    <section class="app-content d-print-none">
        @include('layouts.partials.error')
        @if (count($business_locations) == 1)
            @php
                $default_location = current(array_keys($business_locations->toArray()));
            @endphp
        @else
            @php $default_location = null; @endphp
        @endif
        <div class="row">
            <div class="col-sm-3">
                <div class="mb-3">
                    <label for="location_id" class="form-label">{{ __('purchase.business_location') }}:*</label>
                    <select name="location_id" id="select_location_id" class="form-select form-select-sm" required>
                        <option value="">{{ __('messages.please_select') }}</option>
                        @foreach ($business_locations as $key => $location)
                            <option value="{{ $key }}" @if ($key == $default_location) selected @endif>
                                {{ $location }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        <input type="hidden" id="product_row_count" value="0">
        <form action="{{ action('SellReturnController@store') }}" method="post" id="sell_return_form">
            @csrf
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <input type="hidden" name="location_id" id="location_id" value="{{ $default_location }}">
                        <div class="col-sm-3">
                            <div class="mb-3">
                                <label for="contact_id" class="form-label">{{ __('contact.customer') }}:*</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-user"></i>
                                    </span>
                                    <select name="contact_id" id="contact_id" class="form-select form-select-sm" required>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <div class="mb-3">
                                <label for="invoice_no" class="form-label">{{ __('purchase.ref_no') }}:</label>
                                <input type="text" name="invoice_no" id="invoice_no" class="form-control form-control-sm">
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <div class="mb-3">
                                <label for="transaction_date" class="form-label">{{ __('purchase.purchase_date') }}:*</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-calendar"></i>
                                    </span>
                                    <input type="text" name="transaction_date" id="transaction_date"
                                        value="{{ format_date('now') }}" class="form-control form-control-sm" readonly required>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-8 offset-sm-2">
                            <div class="mb-3">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-search"></i>
                                    </span>
                                    <input type="text" name="search_product" id="search_product" class="form-control form-control-sm"
                                        placeholder="{{ __('lang_v1.search_product_placeholder') }}"
                                        @if (is_null($default_location)) disabled @endif
                                        @if (!is_null($default_location)) autofocus @endif>
                                </div>
                            </div>
                        </div>
                    </div>
                    @php
                        $hide_tax = '';
                        if (session()->get('business.enable_inline_tax') == 0) {
                            $hide_tax = 'hide';
                        }
                    @endphp
                    <div class="row">
                        <div class="col-sm-12">
                            <div class="table-responsive">
                                <table class="table align-middle table-sm table-th-green text-center table-striped"
                                    id="purchase_entry_table">
                                    <thead>
                                        <tr>
                                            <th class="text-center">
                                                @lang('sale.product')
                                            </th>
                                            <th class="text-center">
                                                @lang('sale.qty')
                                            </th>
                                            <th class="text-center">
                                                @lang('sale.unit_price')
                                            </th>
                                            <th class="text-center {{ $hide_tax }}">
                                                @lang('sale.tax')
                                            </th>
                                            <th class="text-center {{ $hide_tax }}">
                                                @lang('sale.price_inc_tax')
                                            </th>
                                            <th class="text-center">
                                                @lang('sale.subtotal')
                                            </th>
                                            @if (session('business.enable_lot_number'))
                                                <th class="text-center">
                                                    @lang('lang_v1.lot_number')
                                                </th>
                                            @endif
                                            @if (session('business.enable_product_expiry'))
                                                <th class="text-center">
                                                    @lang('product.exp_date')
                                                </th>
                                            @endif
                                            <th class="text-center"><i class="fa fa-trash" aria-hidden="true"></i></th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                            <hr />
                            <div class="float-end col-md-5">
                                <table class="float-end col-md-12">
                                    <tr class="d-none">
                                        <th class="col-md-7 text-end">@lang('purchase.total_before_tax'):</th>
                                        <td class="col-md-5 text-start">
                                            <span id="total_st_before_tax" class="display_currency"></span>
                                            <input type="hidden" id="st_before_tax_input" value=0>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="col-md-7 text-end">@lang('purchase.net_total_amount'):</th>
                                        <td class="col-md-5 text-start">
                                            <span id="price_total" class="display_currency"></span>
                                            <input type="hidden" id="total_subtotal_input" value=0 name="total_before_tax">
                                        </td>
                                    </tr>
                                </table>
                            </div>
                            <input type="hidden" id="row_count" value="0">
                        </div>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-12">
                            <table class="table align-middle">
                                <tr>
                                    <td class="col-md-3">
                                        <div class="mb-3">
                                            <label for="discount_type" class="form-label">{{ __('purchase.discount_type') }}:</label>
                                            <select name="discount_type" id="discount_type" class="form-select form-select-sm">
                                                <option value="">{{ __('lang_v1.none') }}</option>
                                                <option value="fixed">{{ __('lang_v1.fixed') }}</option>
                                                <option value="percentage">{{ __('lang_v1.percentage') }}</option>
                                            </select>
                                        </div>
                                    </td>
                                    <td class="col-md-3">
                                        <div class="mb-3">
                                            <label for="discount_amount" class="form-label">{{ __('purchase.discount_amount') }}:</label>
                                            <input type="text" name="discount_amount" id="discount_amount"
                                                value="0" class="form-control form-control-sm input_number" required>
                                        </div>
                                    </td>
                                    <td class="col-md-3">
                                        &nbsp;
                                    </td>
                                    <td class="col-md-3">
                                        <b>@lang('purchase.discount'):</b>(-)
                                        <span id="total_discount" class="display_currency">0</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td>&nbsp;</td>
                                    <td>&nbsp;</td>
                                    <td>&nbsp;</td>
                                    <td>
                                        <input type="hidden" name="final_total" value="0" id="final_total_input">
                                        <b>@lang('lang_v1.total_credit_amt'): </b><span id="total_payable" class="display_currency"
                                            data-currency_symbol='true'>0</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="4">
                                        <div class="mb-3">
                                            <label for="additional_notes" class="form-label">{{ __('purchase.additional_notes') }}</label>
                                            <textarea name="additional_notes" id="additional_notes" class="form-control form-control-sm" rows="3"></textarea>
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-12">
                            <button type="button" id="submit_sell_return_form"
                                class="btn btn-sm btn-primary float-end">@lang('messages.save')</button>
                        </div>
                    </div>
                </div>
            </div>
                </form>
    </section>
@endsection
@section('javascript')
    <script src="{{ frontend_asset('js/sell_return.js') }}"></script>
@endsection
