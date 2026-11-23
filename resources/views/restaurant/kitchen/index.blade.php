@extends('layouts.restaurant')
@section('title', __( 'restaurant.kitchen' ))
@section('content')
<section class="app-content min-height-90hv d-print-none">
<div class="row">
<div class="col-md-12 text-center">
<h3 class="fs-5 fw-semibold">@lang( 'restaurant.all_orders' ) - @lang( 'restaurant.kitchen' ) @show_tooltip(__('lang_v1.tooltip_kitchen'))</h3>
</div>
</div>
<div class="card">
<div class="card-header">
<button type="button" class="btn btn-sm btn-primary float-end" id="refresh_orders"><i class="fas fa-sync"></i> @lang( 'restaurant.refresh' )</button>
</div>
<div class="card-body">
<input type="hidden" id="orders_for" value="kitchen">
<div class="row" id="orders_div">
@include('restaurant.partials.show_orders', array('orders_for' => 'kitchen'))
</div>
</div>
<div class="overlay d-none">
<i class="fas fa-sync fa-spin"></i>
</div>
</div>
</section>
@endsection
@section('javascript')
<script type="text/javascript">
$(document).ready(function(){
$(document).on('click', 'a.mark_as_cooked_btn', function(e){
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
toastr.success(result.msg);
_this.closest('.order_div').remove();
} else {
toastr.error(result.msg);
}
}
});
}
});
});
});
</script>
@endsection
