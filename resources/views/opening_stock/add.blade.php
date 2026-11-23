@extends('layouts.app')
@section('title', __('lang_v1.add_opening_stock'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">@lang('lang_v1.add_opening_stock')</h1>
</section>
<section class="app-content">
<form action="{{ action('OpeningStockController@save') }}" method="POST" id="add_opening_stock_form">
@csrf
<input type="hidden" name="product_id" value="{{ $product->id }}">
@include('opening_stock.form-part')
<div class="row">
<div class="col-sm-12">
<button type="submit" class="btn btn-sm btn-primary float-end">@lang('messages.save')</button>
</div>
</div>
</form>
</section>
@stop
@section('javascript')
<script src="{{ frontend_asset('js/opening_stock.js') }}"></script>
@endsection
