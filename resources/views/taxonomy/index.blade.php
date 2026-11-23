@extends('layouts.app')
@php
$heading = !empty($module_category_data['heading']) ? $module_category_data['heading'] : __('category.categories');
$navbar = !empty($module_category_data['navbar']) ? $module_category_data['navbar'] : null;
@endphp
@section('title', $heading)
@section('content')
@if (!empty($navbar))
@include($navbar)
@endif
<section class="app-content-header">
<div class="container-fluid">
<h1 class="mb-0 fs-3">{{ $heading }}
@if (isset($module_category_data['heading_tooltip']))
@show_tooltip($module_category_data['heading_tooltip'])
@endif
</h1>
<p class="text-body-secondary mb-0">{{ $module_category_data['sub_heading'] ?? __('category.manage_your_categories') }}</p>
</div>
</section>
<section class="app-content">
<div class="container-fluid">
@php
$cat_code_enabled =
isset($module_category_data['enable_taxonomy_code']) && !$module_category_data['enable_taxonomy_code']
? false
: true;
@endphp
<input type="hidden" id="category_type" value="{{ request()->get('type') }}">
@component('components.widget', ['class' => ''])
@slot('tool')
<div class="card-tools">
<button type="button" class="btn btn-sm btn-primary btn-modal"
data-href="{{ action('TaxonomyController@create') }}?type={{ request()->get('type') }}"
data-container=".category_modal">
<i class="fa fa-plus"></i> @lang('messages.add')</button>
</div>
@endslot
<div class="table-responsive">
<table class="table table-sm align-middle table-striped table-hover" id="category_table">
<thead>
<tr>
<th>
@if (!empty($module_category_data['taxonomy_label']))
{{ $module_category_data['taxonomy_label'] }}
@else
@lang('category.category')
@endif
</th>
@if ($cat_code_enabled)
<th>{{ $module_category_data['taxonomy_code_label'] ?? __('category.code') }}</th>
@endif
<th>@lang('lang_v1.description')</th>
<th>@lang('messages.action')</th>
</tr>
</thead>
</table>
</div>
@endcomponent
<div class="modal fade category_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
</div>
</section>
@stop
@section('javascript')
@includeIf('taxonomy.taxonomies_js')
@endsection
