@extends('layouts.app')
@section('title', 'Brands')
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">@lang( 'brand.brands' )
<small class="d-block fs-6 fw-normal text-body-secondary">@lang( 'brand.manage_your_brands' )</small>
</h1>
<li><a href="#"><i class="fa fa-dashboard"></i> Level</a></li>
<li class="active">Here</li>
</ol> -->
</section>
<section class="app-content">
<div class="card">
<div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3">
<h3 class="card-title fs-6 fw-semibold mb-0">@lang( 'brand.all_your_brands' )</h3>
@can('brand.create')
<div class="card-tools">
<button type="button" class="btn btn-sm btn-primary btn-modal"
data-href="{{action('BrandController@create')}}" data-container=".brands_modal">
<i class="fa fa-plus"></i> @lang( 'messages.add' )</button>
</div>
@endcan
</div>
<div class="card-body">
@can('brand.view')
<table class="table table-sm align-middle table-striped table-hover" id="brands_table">
<thead>
<tr>
<th>@lang( 'brand.brands' )</th>
<th>@lang( 'brand.note' )</th>
<th>@lang( 'messages.action' )</th>
</tr>
</thead>
</table>
@endcan
</div>
</div>
<div class="modal fade brands_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
</section>
@endsection
