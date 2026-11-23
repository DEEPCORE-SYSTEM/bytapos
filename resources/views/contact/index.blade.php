@extends('layouts.app')
@section('title', __('lang_v1.'.$type.'s'))
@php
$api_key = env('GOOGLE_MAP_API_KEY');
@endphp
@if(!empty($api_key))
@section('css')
@include('contact.partials.google_map_styles')
@endsection
@endif
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3"> @lang('lang_v1.'.$type.'s')
<small class="d-block fs-6 fw-normal text-body-secondary">@lang( 'contact.manage_your_contact', ['contacts' => __('lang_v1.'.$type.'s') ])</small>
</h1>
</section>
<section class="app-content">
@component('components.filters', ['title' => __('report.filters'), 'class' => 'd-none'])
@if($type == 'customer')
<div class="col-md-3">
<div class="form-check">
<input type="checkbox" name="has_sell_due" value="1" class="input-icheck form-check-input" id="has_sell_due">
<label class="form-check-label fw-semibold" for="has_sell_due">@lang('lang_v1.sell_due')</label>
</div>
</div>
<div class="col-md-3">
<div class="form-check">
<input type="checkbox" name="has_sell_return" value="1" class="input-icheck form-check-input" id="has_sell_return">
<label class="form-check-label fw-semibold" for="has_sell_return">@lang('lang_v1.sell_return')</label>
</div>
</div>
@elseif($type == 'supplier')
<div class="col-md-3">
<div class="form-check">
<input type="checkbox" name="has_purchase_due" value="1" class="input-icheck form-check-input" id="has_purchase_due">
<label class="form-check-label fw-semibold" for="has_purchase_due">@lang('report.purchase_due')</label>
</div>
</div>
<div class="col-md-3">
<div class="form-check">
<input type="checkbox" name="has_purchase_return" value="1" class="input-icheck form-check-input"
id="has_purchase_return">
<label class="form-check-label fw-semibold" for="has_purchase_return">@lang('lang_v1.purchase_return')</label>
</div>
</div>
@endif
<div class="col-md-3">
<div class="form-check">
<input type="checkbox" name="has_advance_balance" value="1" class="input-icheck form-check-input"
id="has_advance_balance">
<label class="form-check-label fw-semibold" for="has_advance_balance">@lang('lang_v1.advance_balance')</label>
</div>
</div>
<div class="col-md-3">
<div class="form-check">
<input type="checkbox" name="has_opening_balance" value="1" class="input-icheck form-check-input"
id="has_opening_balance">
<label class="form-check-label fw-semibold" for="has_opening_balance">@lang('lang_v1.opening_balance')</label>
</div>
</div>
@endcomponent
<input type="hidden" value="{{$type}}" id="contact_type">
@component('components.widget', ['class' => 'card-primary card-outline', 'title' => __( 'contact.all_your_contact', ['contacts' =>
__('lang_v1.'.$type.'s') ])])
@if(auth()->user()->can('supplier.create') || auth()->user()->can('customer.create') ||
auth()->user()->can('supplier.view_own') || auth()->user()->can('customer.view_own'))
@slot('tool')
<div class="card-tools">
<button type="button" class="btn btn-sm btn-primary btn-modal"
data-href="{{action('ContactController@create', ['type' => $type])}}" data-container=".contact_modal">
<i class="fa fa-plus"></i> @lang('messages.add')</button>
</div>
@endslot
@endif
@if(auth()->user()->can('supplier.view') || auth()->user()->can('customer.view') ||
auth()->user()->can('supplier.view_own') || auth()->user()->can('customer.view_own'))
<div class="table-responsive">
<table class="table table-sm table-striped table-hover align-middle" id="contact_table">
<thead>
<tr>
<th>@lang('messages.action')</th>
<th>@lang('lang_v1.contact_id')</th>
@if($type == 'supplier')
<th>@lang('business.business_name')</th>
<th>@lang('contact.name')</th>
<th>@lang('business.email')</th>
<th>@lang('contact.tax_no')</th>
<th>@lang('contact.pay_term')</th>
<th>@lang('account.opening_balance')</th>
<th>@lang('lang_v1.advance_balance')</th>
<th>@lang('lang_v1.added_on')</th>
<th>@lang('business.address')</th>
<th>@lang('contact.mobile')</th>
<th>@lang('contact.total_purchase_due')</th>
<th>@lang('lang_v1.total_purchase_return_due')</th>
@elseif( $type == 'customer')
<th>@lang('business.business_name')</th>
<th>@lang('user.name')</th>
<th>@lang('business.email')</th>
<th>@lang('contact.tax_no')</th>
<th>@lang('lang_v1.credit_limit')</th>
<th>@lang('contact.pay_term')</th>
<th>@lang('account.opening_balance')</th>
<th>@lang('lang_v1.advance_balance')</th>
<th>@lang('lang_v1.added_on')</th>
@if($reward_enabled)
<th id="rp_col">{{session('business.rp_name')}}</th>
@endif
<th>@lang('lang_v1.customer_group')</th>
<th>@lang('business.address')</th>
<th>@lang('contact.mobile')</th>
<th>@lang('contact.total_sale_due')</th>
<th>@lang('lang_v1.total_sell_return_due')</th>
@endif
@php
$custom_labels = json_decode(session('business.custom_labels'), true);
@endphp
<th>
{{ $custom_labels['contact']['custom_field_1'] ?? __('lang_v1.contact_custom_field1') }}
</th>
<th>
{{ $custom_labels['contact']['custom_field_2'] ?? __('lang_v1.contact_custom_field2') }}
</th>
<th>
{{ $custom_labels['contact']['custom_field_3'] ?? __('lang_v1.contact_custom_field3') }}
</th>
<th>
{{ $custom_labels['contact']['custom_field_4'] ?? __('lang_v1.contact_custom_field4') }}
</th>
<th>
{{ $custom_labels['contact']['custom_field_5'] ?? __('lang_v1.custom_field', ['number' => 5]) }}
</th>
<th>
{{ $custom_labels['contact']['custom_field_6'] ?? __('lang_v1.custom_field', ['number' => 6]) }}
</th>
<th>
{{ $custom_labels['contact']['custom_field_7'] ?? __('lang_v1.custom_field', ['number' => 7]) }}
</th>
<th>
{{ $custom_labels['contact']['custom_field_8'] ?? __('lang_v1.custom_field', ['number' => 8]) }}
</th>
<th>
{{ $custom_labels['contact']['custom_field_9'] ?? __('lang_v1.custom_field', ['number' => 9]) }}
</th>
<th>
{{ $custom_labels['contact']['custom_field_10'] ?? __('lang_v1.custom_field', ['number' => 10]) }}
</th>
</tr>
</thead>
<tfoot>
<tr class="bg-body-secondary fs-6 text-center footer-total">
<td></td>
<td></td>
<td></td>
<td></td>
<td></td>
<td></td>
<td @if($type=='supplier' ) colspan="6" @elseif( $type=='customer' ) @if($reward_enabled) colspan="9"
@else colspan="8" @endif @endif>
<strong>
@lang('sale.total'):
</strong>
</td>
<td class="footer_contact_due"></td>
<td class="footer_contact_return_due"></td>
<td></td>
<td></td>
<td></td>
<td></td>
<td></td>
<td></td>
<td></td>
<td></td>
<td></td>
<td></td>
</tr>
</tfoot>
</table>
</div>
@endif
@endcomponent
<div class="modal fade contact_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
<div class="modal fade pay_contact_due_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
</section>
@stop
@section('javascript')
@if(!empty($api_key))
<script>
// <script src="https://maps.googleapis.com/maps/api/js?key=YOUR_API_KEY&libraries=places">
function initAutocomplete() {
var map = new google.maps.Map(document.getElementById('map'), {
center: {
lat: -33.8688,
lng: 151.2195
},
zoom: 10,
mapTypeId: 'roadmap'
});
if (navigator.geolocation) {
navigator.geolocation.getCurrentPosition(function(position) {
initialLocation = new google.maps.LatLng(position.coords.latitude, position.coords.longitude);
map.setCenter(initialLocation);
});
}
var input = document.getElementById('shipping_address');
var searchBox = new google.maps.places.SearchBox(input);
map.controls[google.maps.ControlPosition.TOP_LEFT].push(input);
map.addListener('bounds_changed', function() {
searchBox.setBounds(map.getBounds());
});
var markers = [];
searchBox.addListener('places_changed', function() {
var places = searchBox.getPlaces();
if (places.length == 0) {
return;
}
markers.forEach(function(marker) {
marker.setMap(null);
});
markers = [];
var bounds = new google.maps.LatLngBounds();
places.forEach(function(place) {
if (!place.geometry) {
console.log("Returned place contains no geometry");
return;
}
var icon = {
url: place.icon,
size: new google.maps.Size(71, 71),
origin: new google.maps.Point(0, 0),
anchor: new google.maps.Point(17, 34),
scaledSize: new google.maps.Size(25, 25)
};
markers.push(new google.maps.Marker({
map: map,
icon: icon,
title: place.name,
position: place.geometry.location
}));
var lat_long = [place.geometry.location.lat(), place.geometry.location.lng()]
$('#position').val(lat_long);
if (place.geometry.viewport) {
bounds.union(place.geometry.viewport);
} else {
bounds.extend(place.geometry.location);
}
});
map.fitBounds(bounds);
});
}
</script>
<script src="https://maps.googleapis.com/maps/api/js?key={{$api_key}}&libraries=places" async defer></script>
<script type="text/javascript">
$(document).on('shown.bs.modal', '.contact_modal', function(e) {
initAutocomplete();
});
</script>
@endif
@endsection
