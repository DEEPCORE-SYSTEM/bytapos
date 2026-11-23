@extends('layouts.app')
@section('title', __('lang_v1.stock_transfers'))
@section('content')
<section class="app-content-header d-print-none">
<h1 class="mb-0 fs-3">@lang('lang_v1.stock_transfers')
</h1>
</section>
<section class="app-content d-print-none">
@component('components.widget', ['class' => 'card-primary card-outline', 'title' => __('lang_v1.all_stock_transfers')])
@slot('tool')
<div class="card-tools">
<a class="btn btn-sm btn-primary" href="{{action('StockTransferController@create')}}">
<i class="fa fa-plus"></i> @lang('messages.add')</a>
</div>
@endslot
<div class="table-responsive">
<table class="table table-sm table-striped table-hover align-middle ajax_view" id="stock_transfer_table">
<thead>
<tr>
<th>@lang('messages.date')</th>
<th>@lang('purchase.ref_no')</th>
<th>@lang('lang_v1.location_from')</th>
<th>@lang('lang_v1.location_to')</th>
<th>@lang('sale.status')</th>
<th>@lang('lang_v1.shipping_charges')</th>
<th>@lang('stock_adjustment.total_amount')</th>
<th>@lang('purchase.additional_notes')</th>
<th>@lang('messages.action')</th>
</tr>
</thead>
</table>
</div>
@endcomponent
</section>
@include('stock_transfer.partials.update_status_modal')
<section id="receipt_section" class="print_section"></section>
@stop
@section('javascript')
<script src="{{ frontend_asset('js/stock_transfer.js') }}"></script>
@endsection
