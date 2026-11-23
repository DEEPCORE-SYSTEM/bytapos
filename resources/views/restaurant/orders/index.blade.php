@extends('layouts.restaurant')
@section('title', __( 'restaurant.orders' ))
@section('content')
<section class="app-content min-height-90hv d-print-none">
<div class="row">
<div class="col-md-12 text-center">
<h3 class="fs-5 fw-semibold">@lang( 'restaurant.all_orders' ) @show_tooltip(__('lang_v1.tooltip_serviceorder'))</h3>
</div>
<div class="col-sm-12">
<button type="button" class="btn btn-sm btn-primary float-end" id="refresh_orders"><i class="fas fa-sync"></i> @lang( 'restaurant.refresh' )</button>
</div>
</div>
<br>
<div class="row">
@if(!$is_service_staff)
@component('components.widget')
<div class="col-sm-6">
<form action="{{ action('Restaurant\OrderController@index') }}" method="GET" id="select_service_staff_form">
<div class="mb-3">
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-user-secret"></i>
</span>
<select name="service_staff" id="service_staff_id" class="form-select form-select-sm select2 w-100">
<option value="">{{ __('restaurant.select_service_staff') }}</option>
@foreach($service_staff as $key => $value)
<option value="{{ $key }}" {{ request()->service_staff == $key ? 'selected' : '' }}>
{{ $value }}
</option>
@endforeach
</select>
</div>
</div>
</form>
</div>
@endcomponent
@endif
@component('components.widget', ['title' => __( 'lang_v1.line_orders' )])
<input type="hidden" id="orders_for" value="waiter">
<div class="row" id="line_orders_div">
@include('restaurant.partials.line_orders', array('orders_for' => 'waiter'))
</div>
<div class="overlay d-none">
<i class="fas fa-sync fa-spin"></i>
</div>
@endcomponent
@component('components.widget', ['title' => __( 'restaurant.all_your_orders' )])
<div class="row" id="orders_div">
@include('restaurant.partials.show_orders', array('orders_for' => 'waiter'))
</div>
<div class="overlay d-none">
<i class="fas fa-sync fa-spin"></i>
</div>
@endcomponent
</div>
</section>
@endsection
@section('javascript')
<script type="text/javascript">
$('select#service_staff_id').change( function(){
$('form#select_service_staff_form').submit();
});
$(document).ready(function(){
$(document).on('click', 'a.mark_as_served_btn', function(e){
e.preventDefault();
swal({
title: LANG.sure,
icon: "info",
buttons: true,
}).then((willDelete) => {
if (willDelete) {
var _this = $(this);
var href = _this.data('href');
$.ajax({
method: "PATCH",
url: href,
dataType: "json",
success: function(result){
if(result.success == true){
refresh_orders();
toastr.success(result.msg);
} else {
toastr.error(result.msg);
}
}
});
}
});
});
$(document).on('click', 'a.mark_line_order_as_served', function(e){
e.preventDefault();
swal({
title: LANG.sure,
icon: "info",
buttons: true,
}).then((sure) => {
if (sure) {
var _this = $(this);
var href = _this.attr('href');
$.ajax({
method: "PATCH",
url: href,
dataType: "json",
success: function(result){
if(result.success == true){
refresh_orders();
toastr.success(result.msg);
} else {
toastr.error(result.msg);
}
}
});
}
});
});
$('.print_line_order').click( function(){
let data = {
'line_id' : $(this).data('id'),
'service_staff_id' : $("#service_staff_id").val()
};
$.ajax({
method: "GET",
url: '/modules/print-line-order',
dataType: "json",
data: data,
success: function(result){
if (result.success == 1 && result.html_content != '') {
$('#receipt_section').html(result.html_content);
__print_receipt('receipt_section');
} else {
toastr.error(result.msg);
}
}
});
});
});
</script>
@endsection
