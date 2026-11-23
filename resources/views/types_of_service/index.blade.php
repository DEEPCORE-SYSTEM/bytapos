@extends('layouts.app')
@section('title', __('lang_v1.types_of_service'))
@section('content')
<section class="app-content-header">
<div class="container-fluid">
<h1 class="mb-0 fs-3">@lang( 'lang_v1.types_of_service' ) @show_tooltip(__('lang_v1.types_of_service_help_long'))</h1>
</div>
</section>
<section class="app-content">
<div class="container-fluid">
@component('components.widget', ['class' => 'card-primary card-outline'])
@slot('tool')
<div class="card-tools">
<button type="button" class="btn btn-sm btn-primary btn-modal"
data-href="{{action('TypesOfServiceController@create')}}"
data-container=".type_of_service_modal">
<i class="fa fa-plus"></i> @lang( 'messages.add' )</button>
</div>
@endslot
@can('brand.view')
<div class="table-responsive">
<table class="table table-sm align-middle table-striped table-hover" id="types_of_service_table">
<thead>
<tr>
<th>@lang( 'tax_rate.name' )</th>
<th>@lang( 'lang_v1.description' )</th>
<th>@lang( 'lang_v1.packing_charge' )</th>
<th>@lang( 'messages.action' )</th>
</tr>
</thead>
</table>
</div>
@endcan
@endcomponent
<div class="modal fade type_of_service_modal contains_select2" tabindex="-1" role="dialog"
aria-labelledby="gridSystemModalLabel">
</div>
</div>
</section>
@endsection
