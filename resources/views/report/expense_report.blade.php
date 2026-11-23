@extends('layouts.app')
@section('title', __('report.expense_report'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">{{ __('report.expense_report')}}</h1>
</section>
<section class="app-content">
<div class="row d-print-none">
<div class="col-md-12">
@component('components.filters', ['title' => __('report.filters')])
<form action="{{ action('ReportController@getExpenseReport') }}" method="get" class="row g-3 w-100">
<div class="col-md-4">
<div class="mb-3">
<label for="location_id" class="form-label">{{ __('purchase.business_location') }}:</label>
<select name="location_id" id="location_id" class="form-select form-select-sm select2 w-100" style="width:100%">
@foreach($business_locations as $id => $name)
<option value="{{ $id }}">{{ $name }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<label for="category_id" class="form-label">{{ __('category.category') }}:</label>
<select name="category" id="category_id" class="form-select form-select-sm select2 w-100" style="width:100%">
<option value="">{{ __('report.all') }}</option>
@foreach($categories as $id => $name)
<option value="{{ $id }}">{{ $name }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<label for="trending_product_date_range" class="form-label">{{ __('report.date_range') }}:</label>
<input type="text" name="date_range" id="trending_product_date_range" class="form-control form-control-sm" placeholder="{{ __('lang_v1.select_a_date_range') }}" readonly>
</div>
</div>
<div class="col-sm-12">
<button type="submit" class="btn btn-sm btn-primary float-end">@lang('report.apply_filters')</button>
</div>
</form>
@endcomponent
</div>
</div>
<div class="row">
<div class="col-12">
@component('components.widget', ['class' => 'card-primary card-outline'])
{!! $chart->container() !!}
@endcomponent
</div>
</div>
<div class="row">
<div class="col-md-12">
@component('components.widget', ['class' => 'card-primary card-outline'])
<table class="table table-sm align-middle table-striped table-hover w-100" id="expense_report_table">
<thead>
<tr>
<th>@lang( 'expense.expense_categories' )</th>
<th class="text-end">@lang( 'report.total_expense' )</th>
</tr>
</thead>
<tbody>
@php
$total_expense = 0;
@endphp
@foreach($expenses as $expense)
<tr>
<td>{{$expense['category'] ?? __('report.others')}}</td>
<td class="text-end"><span class="display_currency" data-currency_symbol="true">{{$expense['total_expense']}}</span></td>
</tr>
@php
$total_expense += $expense['total_expense'];
@endphp
@endforeach
</tbody>
<tfoot>
<tr class="bg-body-secondary fs-6 footer-total">
<td><strong>@lang('sale.total')</strong></td>
<td class="text-end"><strong><span class="display_currency" data-currency_symbol="true">{{$total_expense}}</span></strong></td>
</tr>
</tfoot>
</table>
@endcomponent
</div>
</div>
</section>
@endsection
@section('javascript')
<script src="{{ frontend_asset('js/report.js') }}"></script>
{!! $chart->script() !!}
@endsection
