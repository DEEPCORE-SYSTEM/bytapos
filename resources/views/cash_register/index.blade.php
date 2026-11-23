@extends('layouts.app')
@section('title', __('cash_register.cash_register'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">@lang('cash_register.cash_register')
<small class="d-block fs-6 fw-normal text-body-secondary">@lang('cash_register.manage_your_cash_register')</small>
</h1>
</section>
<section class="app-content">
<div class="card">
<div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3">
<h3 class="card-title fs-6 fw-semibold mb-0">@lang('cash_register.all_your_cash_register')</h3>
<div class="card-tools">
<button type="button" class="btn btn-sm btn-primary btn-modal"
data-href="{{ action('CashRegisterController@create') }}" data-container=".location_add_modal">
<i class="fa fa-plus"></i> @lang('messages.add')</button>
</div>
</div>
<div class="card-body">
<div class="table-responsive">
<table class="table table-sm table-striped table-hover align-middle" id="cash_registers_table">
<thead>
<tr>
<th>@lang('invoice.name')</th>
<th>@lang('messages.action')</th>
</tr>
</thead>
</table>
</div>
</div>
</div>
<div class="modal fade location_add_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
<div class="modal fade location_edit_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
</section>
@endsection
