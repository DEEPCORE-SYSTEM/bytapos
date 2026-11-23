@extends('layouts.app')
@section('title', __('report.customer') . ' - ' . __('report.supplier') . ' ' . __('report.reports'))
@section('content')
    <section class="app-content-header">
        <h1 class="mb-0 fs-3">{{ __('report.customer') }} & {{ __('report.supplier') }} {{ __('report.reports') }}</h1>   
    </section>
    <section class="app-content">
        <div class="row">
            <div class="col-md-12">
                @component('components.filters', ['title' => __('report.filters')])
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="cnt_customer_group_id" class="form-label">{{ __('lang_v1.customer_group_name') }}:</label>
                            <select name="cnt_customer_group_id" id="cnt_customer_group_id" class="form-select form-select-sm select2 w-100"
                                style="width:100%">
                                @foreach ($customer_group as $key => $group)
                                    <option value="{{ $key }}">{{ $group }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="contact_type" class="form-label">{{ __('lang_v1.type') }}:</label>
                            <select name="contact_type" id="contact_type" class="form-select form-select-sm select2 w-100" style="width:100%">
                                @foreach ($types as $key => $type)
                                    <option value="{{ $key }}">{{ $type }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                @endcomponent
            </div>
        </div>
        <div class="row">
            <div class="col-md-12">
                @component('components.widget', ['class' => 'card-primary card-outline'])
                    <div class="table-responsive">
                        <table class="table table-sm align-middle table-striped table-hover w-100" id="supplier_report_tbl">
                            <thead>
                                <tr>
                                    <th>@lang('report.contact')</th>
                                    <th>@lang('report.total_purchase')</th>
                                    <th>@lang('lang_v1.total_purchase_return')</th>
                                    <th>@lang('report.total_sell')</th>
                                    <th>@lang('lang_v1.total_sell_return')</th>
                                    <th>@lang('lang_v1.opening_balance_due')</th>
                                    <th>@lang('report.total_due') &nbsp;&nbsp;<i class="fa fa-info-circle text-info d-print-none"
                                            data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-html="true"
                                            data-bs-title="{{ __('messages.due_tooltip') }}" aria-hidden="true"></i></th>
                                </tr>
                            </thead>
                            <tfoot>
                                <tr class="bg-body-secondary fs-6 footer-total text-center">
                                    <td><strong>@lang('sale.total'):</strong></td>
                                    <td><span class="display_currency" id="footer_total_purchase"
                                            data-currency_symbol="true"></span></td>
                                    <td><span class="display_currency" id="footer_total_purchase_return"
                                            data-currency_symbol="true"></span></td>
                                    <td><span class="display_currency" id="footer_total_sell"
                                            data-currency_symbol="true"></span></td>
                                    <td><span class="display_currency" id="footer_total_sell_return"
                                            data-currency_symbol="true"></span></td>
                                    <td><span class="display_currency" id="footer_total_opening_bal_due"
                                            data-currency_symbol="true"></span></td>
                                    <td><span class="display_currency" id="footer_total_due" data-currency_symbol="true"></span>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endcomponent
            </div>
        </div>
    </section>
@endsection
@section('javascript')
    <script src="{{ frontend_asset('js/report.js') }}"></script>
@endsection
