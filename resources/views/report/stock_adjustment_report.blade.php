@extends('layouts.app')
@section('title', __( 'report.stock_adjustment_report' ))
@section('content')
<section class="app-content-header">
    <h1 class="mb-0 fs-3">@lang( 'report.stock_adjustment_report' )</h1>
</section>
<section class="app-content">
    <div class="row d-print-none mb-3 g-2 justify-content-end align-items-center">
        <div class="col-md-3 col-sm-6 col-12">
            <select class="form-select form-select-sm select2 w-100" id="stock_adjustment_location_filter" style="width: 100%;">
                @foreach($business_locations as $key => $value)
                    <option value="{{ $key }}">{{ $value }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 col-sm-6 col-12">
            <button type="button" class="btn btn-sm btn-primary w-100 d-flex align-items-center justify-content-between" id="stock_adjustment_date_filter">
                <span>
                    <i class="fa fa-calendar"></i> {{ __('messages.filter_by_date') }}
                </span>
                <i class="fa fa-caret-down ms-1"></i>
            </button>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-md-6">
            @component('components.widget')
            <table class="table table-sm align-middle border-0 mb-0">
                <tbody>
                    <tr>
                        <th class="py-2">{{ __('report.total_normal') }}:</th>
                        <td class="text-end py-2">
                            <span class="total_normal">
                                <i class="fas fa-sync fa-spin fa-fw"></i>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th class="py-2">{{ __('report.total_abnormal') }}:</th>
                        <td class="text-end py-2">
                            <span class="total_abnormal">
                                <i class="fas fa-sync fa-spin fa-fw"></i>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th class="py-2">{{ __('report.total_stock_adjustment') }}:</th>
                        <td class="text-end py-2">
                            <span class="total_amount">
                                <i class="fas fa-sync fa-spin fa-fw"></i>
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
            @endcomponent
        </div>
        <div class="col-12 col-md-6">
            @component('components.widget')
            <table class="table table-sm align-middle border-0 mb-0">
                <tbody>
                    <tr>
                        <th class="py-2">{{ __('report.total_recovered') }}:</th>
                        <td class="text-end py-2">
                            <span class="total_recovered">
                                <i class="fas fa-sync fa-spin fa-fw"></i>
                            </span>
                        </td>
                    </tr>
                    <tr><td colspan="2" class="py-2">&nbsp;</td></tr>
                    <tr><td colspan="2" class="py-2">&nbsp;</td></tr>
                </tbody>
            </table>
            @endcomponent
        </div>
    </div>

    <div class="row">
        <div class="col-sm-12">
            @component('components.widget', ['class' => 'card-primary card-outline', 'title' => __('stock_adjustment.stock_adjustments')])
            <div class="table-responsive">
                <table class="table table-sm align-middle table-striped table-hover w-100" id="stock_adjustment_table">
                    <thead>
                        <tr>
                            <th>@lang('messages.action')</th>
                            <th>@lang('messages.date')</th>
                            <th>@lang('purchase.ref_no')</th>
                            <th>@lang('business.location')</th>
                            <th>@lang('stock_adjustment.adjustment_type')</th>
                            <th>@lang('stock_adjustment.total_amount')</th>
                            <th>@lang('stock_adjustment.total_amount_recovered')</th>
                            <th>@lang('stock_adjustment.reason_for_stock_adjustment')</th>
                            <th>@lang('lang_v1.added_by')</th>
                        </tr>
                    </thead>
                </table>
            </div>
            @endcomponent
        </div>
    </div>
</section>
@stop
@section('javascript')
<script src="{{ frontend_asset('js/stock_adjustment.js') }}"></script>
<script src="{{ frontend_asset('js/report.js') }}"></script>
@endsection
