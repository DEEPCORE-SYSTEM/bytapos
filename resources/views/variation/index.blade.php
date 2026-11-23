@extends('layouts.app')
@section('title', __('product.variations'))
@section('content')
<section class="app-content-header">
<div class="container-fluid">
<h1 class="mb-0 fs-3">@lang('product.variations')</h1>
<p class="text-body-secondary mb-0">@lang('lang_v1.manage_product_variations')</p>
</div>
</section>
<section class="app-content">
<div class="container-fluid">
@component('components.widget', ['class' => 'card-primary card-outline', 'title' => __('lang_v1.all_variations')])
@slot('tool')
<div class="card-tools">
<button type="button" class="btn btn-sm btn-primary btn-modal"
data-href="{{ action('VariationTemplateController@create') }}" data-container=".variation_modal">
<i class="fa fa-plus"></i> @lang('messages.add')</button>
</div>
@endslot
<div class="table-responsive">
<table class="table table-sm table-striped table-hover align-middle" id="variation_table">
<thead>
<tr>
<th>@lang('product.variations')</th>
<th>@lang('lang_v1.values')</th>
<th>@lang('messages.action')</th>
</tr>
</thead>
</table>
</div>
@endcomponent
<div class="modal fade variation_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
</div>
</section>
@endsection
