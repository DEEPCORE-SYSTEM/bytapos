@extends('layouts.app')
@section('title', __('stock_adjustment.stock_adjustments'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">@lang('stock_adjustment.stock_adjustments')
<small class="d-block fs-6 fw-normal text-body-secondary"></small>
</h1>
</section>
<section class="app-content">
@component('components.widget', ['class' => 'card-primary card-outline', 'title' => __('stock_adjustment.all_stock_adjustments')])
@slot('tool')
<div class="card-tools">
<a class="btn btn-sm btn-primary" href="{{action('StockAdjustmentController@create')}}">
<i class="fa fa-plus"></i> @lang('messages.add')</a>
</div>
@endslot
<div class="table-responsive">
<table class="table table-sm table-striped table-hover align-middle ajax_view" id="stock_adjustment_table">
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
</section>
@stop
@section('javascript')
<script src="{{ frontend_asset('js/stock_adjustment.js') }}"></script>
@endsection
