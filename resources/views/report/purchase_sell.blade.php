@extends('layouts.app')
@section('title', __( 'report.purchase_sell' ))
@section('content')
<section class="app-content-header">
    <h1 class="mb-0 fs-3">@lang( 'report.purchase_sell' )
        <small class="d-block fs-6 fw-normal text-body-secondary">@lang( 'report.purchase_sell_msg' )</small>
    </h1>
</section>
<section class="app-content">
    <div class="print_section">
        <h2>{{session()->get('business.name')}} - @lang( 'report.purchase_sell' )</h2>
    </div>

    <div class="row d-print-none mb-3 g-2 justify-content-end align-items-center">
        <div class="col-md-3 col-sm-6 col-12">
            <select class="form-select form-select-sm select2 w-100" id="purchase_sell_location_filter" style="width: 100%;">
                @foreach($business_locations as $key => $value)
                    <option value="{{ $key }}">{{ $value }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 col-sm-6 col-12">
            <button type="button" class="btn btn-sm btn-primary w-100 d-flex align-items-center justify-content-between" id="purchase_sell_date_filter">
                <span>
                    <i class="fa fa-calendar"></i> {{ __('messages.filter_by_date') }}
                </span>
                <i class="fa fa-caret-down ms-1"></i>
            </button>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-md-6">
            @component('components.widget', ['title' => __('purchase.purchases')])
            <table class="table table-sm align-middle table-striped table-hover mb-0">
                <tbody>
                    <tr>
                        <th class="py-2">{{ __('report.total_purchase') }}:</th>
                        <td class="text-end py-2">
                            <span class="total_purchase">
                                <i class="fas fa-sync fa-spin fa-fw"></i>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th class="py-2">{{ __('report.purchase_inc_tax') }}:</th>
                        <td class="text-end py-2">
                            <span class="purchase_inc_tax">
                                <i class="fas fa-sync fa-spin fa-fw"></i>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th class="py-2">{{ __('lang_v1.total_purchase_return_inc_tax') }}:</th>
                        <td class="text-end py-2">
                            <span class="purchase_return_inc_tax">
                                <i class="fas fa-sync fa-spin fa-fw"></i>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th class="py-2">{{ __('report.purchase_due') }}: @show_tooltip(__('tooltip.purchase_due'))</th>
                        <td class="text-end py-2">
                            <span class="purchase_due">
                                <i class="fas fa-sync fa-spin fa-fw"></i>
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
            @endcomponent
        </div>

        <div class="col-12 col-md-6">
            @component('components.widget', ['title' => __('sale.sells')])
            <table class="table table-sm align-middle table-striped table-hover mb-0">
                <tbody>
                    <tr>
                        <th class="py-2">{{ __('report.total_sell') }}:</th>
                        <td class="text-end py-2">
                            <span class="total_sell">
                                <i class="fas fa-sync fa-spin fa-fw"></i>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th class="py-2">{{ __('report.sell_inc_tax') }}:</th>
                        <td class="text-end py-2">
                            <span class="sell_inc_tax">
                                <i class="fas fa-sync fa-spin fa-fw"></i>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th class="py-2">{{ __('lang_v1.total_sell_return_inc_tax') }}:</th>
                        <td class="text-end py-2">
                            <span class="total_sell_return">
                                <i class="fas fa-sync fa-spin fa-fw"></i>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th class="py-2">{{ __('report.sell_due') }}: @show_tooltip(__('tooltip.sell_due'))</th>
                        <td class="text-end py-2">
                            <span class="sell_due">
                                <i class="fas fa-sync fa-spin fa-fw"></i>
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
            @endcomponent
        </div>

        <div class="col-12">
            @component('components.widget')
            @slot('title')
            {{ __('lang_v1.purchase_sell_report_formula') }}  @show_tooltip(__('tooltip.over_all_sell_purchase'))
            @endslot
            <h3 class="text-muted fs-5 fw-semibold mb-2">
                {{ __('report.sell_minus_purchase') }}:
                <span class="sell_minus_purchase">
                    <i class="fas fa-sync fa-spin fa-fw"></i>
                </span>
            </h3>
            <h3 class="text-muted fs-5 fw-semibold mb-0">
                {{ __('report.difference_due') }}:
                <span class="difference_due">
                    <i class="fas fa-sync fa-spin fa-fw"></i>
                </span>
            </h3>
            @endcomponent
        </div>
    </div>

    <div class="row d-print-none mb-3">
        <div class="col-12">
            <button type="button" class="btn btn-sm btn-primary float-end"
                aria-label="Print" onclick="window.print();">
                <i class="fa fa-print"></i> @lang( 'messages.print' )
            </button>
        </div>
    </div>
</section>
@stop
@section('javascript')
<script src="{{ frontend_asset('js/report.js') }}"></script>
@endsection
