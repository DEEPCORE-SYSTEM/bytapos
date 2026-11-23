@extends('layouts.app')
@section('title', __('business.business_locations'))
@section('content')
<section class="app-content-header">
<div class="container-fluid">
<h1 class="mb-0 fs-3">@lang('business.business_locations')</h1>
<p class="text-body-secondary mb-0">@lang('business.manage_your_business_locations')</p>
</div>
</section>
<section class="app-content">
<div class="container-fluid">
@component('components.widget', ['class' => 'card-primary card-outline', 'title' => __('business.all_your_business_locations')])
@slot('tool')
<div class="card-tools">
<button type="button" class="btn btn-sm btn-primary btn-modal"
data-href="{{ action('BusinessLocationController@create') }}" data-container=".location_add_modal">
<i class="fa fa-plus"></i> @lang('messages.add')</button>
</div>
@endslot
<div class="table-responsive">
<table class="table table-sm table-striped table-hover align-middle" id="business_location_table">
<thead>
<tr>
<th>@lang('invoice.name')</th>
<th>@lang('lang_v1.location_id')</th>
<th>@lang('business.landmark')</th>
<th>@lang('business.city')</th>
<th>@lang('business.zip_code')</th>
<th>@lang('business.state')</th>
<th>@lang('business.country')</th>
<th>@lang('lang_v1.price_group')</th>
<th>@lang('invoice.invoice_scheme')</th>
<th>@lang('lang_v1.invoice_layout_for_pos')</th>
<th>@lang('lang_v1.invoice_layout_for_sale')</th>
<th>@lang('messages.action')</th>
</tr>
</thead>
</table>
</div>
@endcomponent
<div class="modal fade location_add_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
<div class="modal fade location_edit_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
</div>
</section>
@endsection
