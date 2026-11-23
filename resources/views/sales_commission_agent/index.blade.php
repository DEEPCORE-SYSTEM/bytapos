@extends('layouts.app')
@section('title', __('lang_v1.sales_commission_agents'))
@section('content')
<section class="app-content-header">
<div class="container-fluid">
<h1 class="mb-0 fs-3">@lang( 'lang_v1.sales_commission_agents' )</h1>
</div>
</section>
<section class="app-content">
<div class="container-fluid">
@component('components.widget', ['class' => 'card-primary card-outline'])
@can('user.create')
@slot('tool')
<div class="card-tools">
<button type="button" class="btn btn-sm btn-primary btn-modal float-end"
data-href="{{action('SalesCommissionAgentController@create')}}" data-container=".commission_agent_modal"><i class="fa fa-plus"></i> @lang( 'messages.add' )</button>
</div>
@endslot
@endcan
@can('user.view')
<div class="table-responsive">
<table class="table table-sm table-striped table-hover align-middle" id="sales_commission_agent_table">
<thead>
<tr>
<th>@lang( 'user.name' )</th>
<th>@lang( 'business.email' )</th>
<th>@lang( 'lang_v1.contact_no' )</th>
<th>@lang( 'business.address' )</th>
<th>@lang( 'lang_v1.cmmsn_percent' )</th>
<th>@lang( 'messages.action' )</th>
</tr>
</thead>
</table>
</div>
@endcan
@endcomponent
<div class="modal fade commission_agent_modal" tabindex="-1" role="dialog"
aria-labelledby="gridSystemModalLabel">
</div>
</div>
</section>
@endsection
