@extends('layouts.app')
@section('title', __('lang_v1.product_stock_details'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">{{ __('lang_v1.product_stock_details')}}</h1>
</section>
<section class="app-content">
<div class="row">
<div class="col-md-12">
<div class="card card-primary card-outline" id="accordion">
<div class="card-header">
<h3 class="card-title fs-6 fw-semibold mb-0">
<a data-bs-toggle="collapse" data-bs-parent="#accordion" href="#collapseFilter">
<i class="fa fa-filter" aria-hidden="true"></i> @lang('report.filters')
</a>
</h3>
</div>
<div id="collapseFilter" class="collapse show" aria-expanded="true">
<div class="card-body">
<div class="row">
<form action="{{ action('ReportController@productStockDetails') }}" method="get">
<div class="col-md-4">
<div class="mb-3">
<label for="search_product" class="form-label">{{ __('lang_v1.search_product') }}:</label>
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-search"></i>
</span>
<select name="variation_id" id="variation_id" class="form-select form-select-sm" placeholder="{{ __('lang_v1.search_product_placeholder') }}">
</select>
</div>
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<label for="location_id" class="form-label">{{ __('purchase.business_location') }}:</label>
<select name="location_id" id="location_id" class="form-select form-select-sm select2 w-100" style="width: 100%;" required>
<option value="">{{ __('messages.please_select') }}</option>
@foreach($business_locations as $key => $location)
<option value="{{ $key }}">{{ $location }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<br>
<button type="submit" class="btn btn-primary btn-sm">{{ __('lang_v1.search') }}</button>
</div>
</div>
</form>
</div>
</div>
@if(!empty($stock_details))
<div class="col-md-12">
<hr>
<div class="row">
<div class="table-responsive">
<table class="table table-sm align-middle">
<tr>
<th>
Product
</th>
<th>
{{ __('report.opening_stock') }}
</th>
<th>
{{ __('home.total_purchase') }}:
</th>
<th>
{{ __('lang_v1.total_purchase_return') }}
</th>
<th>
{{ __('report.total_stock_adjustment') }}
</th>
<th>
{{ __('lang_v1.total_stock_transfered_to_the_location') }}
</th>
<th>
{{ __('lang_v1.total_sold') }}
</th>
<th>
{{ __('lang_v1.total_sell_return') }}
</th>
<th>
{{ __('lang_v1.total_stock_transfered_from_the_location') }}
</th>
<th>
Total Manufactured
</th>
<th>
Total Used For Production
</th>
<th>
Correct Stock
<small class="d-block fs-6 fw-normal text-body-secondary">({{ __('lang_v1.total_stock_calculated') }})</small>
</th>
<th>
Incorrect Stock
<small class="d-block fs-6 fw-normal text-body-secondary">({{ __('lang_v1.total_stock_available') }})</small>
</th>
<th>
Fix
</th>
</tr>
@foreach($stock_details as $row)
@php
$stock_mismatch = $row->stock - $row->total_stock_calculated;
@endphp
@if($stock_mismatch == 0)
@continue
@endif
<tr>
<td>
{{$row->product}}
@if($row->type == "variable")
{{$row->product_variation}} - {{$row->variation_name}} ({{$row->sub_sku}})
@else
({{$row->sku}})
@endif
</td>
<td>
{{$row->total_opening_stock}}
</td>
<td>
{{$row->total_purchased}}
</td>
<td>
{{$row->total_purchase_return}}
</td>
<td>
{{$row->total_adjusted}}
</td>
<td>
{{$row->total_sell_transfered}}
</td>
<td>
{{$row->total_sold}}
</td>
<td>
{{$row->total_sell_return}}
</td>
<td>
{{$row->total_sell_transfered}}
</td>
<td>
{{$row->total_manufactured}}
</td>
<td>
{{$row->total_ingredients_used}}
</td>
<td>
{{$row->total_stock_calculated}}
</td>
<td>
{{$row->stock}}
</td>
<td>
<a href="{{action('ReportController@adjustProductStock')}}?location_id={{$location->id}}&variation_id={{$row->variation_id}}&stock={{$row->total_stock_calculated}}" class="btn btn-primary btn-sm">Fix</a>
</td>
</tr>
@endforeach
</table>
</div>
</div>
</div>
@endif
</div>
</div>
</div>
</div>
</section>
<div class="modal fade view_register" tabindex="-1" role="dialog"
aria-labelledby="gridSystemModalLabel">
</div>
@endsection
@section('javascript')
<script src="{{ frontend_asset('js/report.js') }}"></script>
<script type="text/javascript">
$(document).ready(function() {
$('#variation_id').select2({
ajax: {
url: '/purchases/get_products',
dataType: 'json',
delay: 250,
data: function(params) {
return {
term: params.term,
};
},
processResults: function(data) {
var data_formated = [];
data.forEach(function(item) {
var temp = {
'id': item.variation_id,
'text': item.text
}
data_formated.push(temp);
});
return {
results: data_formated
};
}
},
minimumInputLength: 1,
});
});
</script>
@endsection
