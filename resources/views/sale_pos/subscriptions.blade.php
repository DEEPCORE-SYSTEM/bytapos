@extends('layouts.app')
@section('title', __( 'lang_v1.subscriptions'))
@section('content')
<section class="app-content-header d-print-none">
<h1 class="mb-0 fs-3">@lang( 'lang_v1.subscriptions') @show_tooltip(__('lang_v1.recurring_invoice_help'))</h1>
</section>
<section class="app-content d-print-none">
<div class="card">
<div class="card-header">
</div>
<div class="card-body">
@can('sell.view')
<div class="row">
<div class="col-md-3">
<div class="mb-3">
<label for="subscriptions_filter_date_range" class="form-label">{{ __('report.date_range') }}:</label>
<input type="text" name="subscriptions_filter_date_range" id="subscriptions_filter_date_range" class="form-control form-control-sm" placeholder="{{ __('lang_v1.select_a_date_range') }}" readonly>
</div>
</div>
</div>
@include('sale_pos.partials.subscriptions_table')
@endcan
</div>
</div>
</section>
@stop
@section('javascript')
@include('sale_pos.partials.subscriptions_table_javascript')
<script src="{{ frontend_asset('js/payment.js') }}"></script>
@endsection
