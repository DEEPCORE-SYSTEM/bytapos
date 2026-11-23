@extends('layouts.app')
@section('title', __('unit.units'))
@section('content')
<section class="app-content-header">
<div class="container-fluid">
<h1 class="mb-0 fs-3">@lang('unit.units')</h1>
<p class="text-body-secondary mb-0">@lang('unit.manage_your_units')</p>
</div>
</section>
<section class="app-content">
<div class="container-fluid">
@component('components.widget', ['class' => 'card-primary card-outline', 'title' => __('unit.all_your_units')])
@can('unit.create')
@slot('tool')
<div class="card-tools">
<button type="button" class="btn btn-sm btn-primary btn-modal"
data-href="{{ action('UnitController@create') }}" data-container=".unit_modal">
<i class="fa fa-plus"></i> @lang('messages.add')</button>
</div>
@endslot
@endcan
@can('unit.view')
<div class="table-responsive">
<table class="table table-sm table-striped table-hover align-middle" id="unit_table">
<thead>
<tr>
<th>@lang('unit.name')</th>
<th>@lang('unit.short_name')</th>
<th>@lang('unit.allow_decimal') @show_tooltip(__('tooltip.unit_allow_decimal'))</th>
<th>@lang('messages.action')</th>
</tr>
</thead>
</table>
</div>
@endcan
@endcomponent
<div class="modal fade unit_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
</div>
</section>
@endsection
