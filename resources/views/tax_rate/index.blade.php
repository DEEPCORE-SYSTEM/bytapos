@extends('layouts.app')
@section('title', __( 'tax_rate.tax_rates' ))
@section('content')
<section class="app-content-header">
<div class="container-fluid">
<h1 class="mb-0 fs-3">@lang( 'tax_rate.tax_rates' )</h1>
<p class="text-body-secondary mb-0">@lang( 'tax_rate.manage_your_tax_rates' )</p>
</div>
</section>
<section class="app-content">
<div class="container-fluid">
@component('components.widget', ['class' => 'card-primary card-outline', 'title' => __( 'tax_rate.all_your_tax_rates' )])
@can('tax_rate.create')
@slot('tool')
<div class="card-tools">
<button type="button" class="btn btn-sm btn-primary btn-modal"
data-href="{{action('TaxRateController@create')}}"
data-container=".tax_rate_modal">
<i class="fa fa-plus"></i> @lang( 'messages.add' )</button>
</div>
@endslot
@endcan
@can('tax_rate.view')
<div class="table-responsive">
<table class="table table-sm table-striped table-hover align-middle" id="tax_rates_table">
<thead>
<tr>
<th>@lang( 'tax_rate.name' )</th>
<th>@lang( 'tax_rate.rate' )</th>
<th>@lang( 'messages.action' )</th>
</tr>
</thead>
</table>
</div>
@endcan
@endcomponent
@component('components.widget', ['class' => 'card-primary card-outline'])
@slot('title')
@lang( 'tax_rate.tax_groups' ) ( @lang('lang_v1.combination_of_taxes') ) @show_tooltip(__('tooltip.tax_groups'))
@endslot
@can('tax_rate.create')
@slot('tool')
<div class="card-tools">
<button type="button" class="btn btn-sm btn-primary btn-modal"
data-href="{{action('GroupTaxController@create')}}"
data-container=".tax_group_modal">
<i class="fa fa-plus"></i> @lang( 'messages.add' )</button>
</div>
@endslot
@endcan
@can('tax_rate.view')
<div class="table-responsive">
<table class="table table-sm table-striped table-hover align-middle" id="tax_groups_table">
<thead>
<tr>
<th>@lang( 'tax_rate.name' )</th>
<th>@lang( 'tax_rate.rate' )</th>
<th>@lang( 'tax_rate.sub_taxes' )</th>
<th>@lang( 'messages.action' )</th>
</tr>
</thead>
</table>
</div>
@endcan
@endcomponent
<div class="modal fade tax_rate_modal" tabindex="-1" role="dialog"
aria-labelledby="gridSystemModalLabel">
</div>
<div class="modal fade tax_group_modal" tabindex="-1" role="dialog"
aria-labelledby="gridSystemModalLabel">
</div>
</div>
</section>
@endsection
