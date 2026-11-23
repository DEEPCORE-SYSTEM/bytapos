@extends('layouts.app')
@section('title', __('lang_v1.selling_price_group'))
@section('content')
<section class="app-content-header">
<div class="container-fluid">
<h1 class="mb-0 fs-3">@lang('lang_v1.selling_price_group')</h1>
</div>
</section>
<section class="app-content">
<div class="container-fluid">
@if (session('notification') || !empty($notification))
<div class="row">
<div class="col-12">
<div class="alert alert-danger alert-dismissible">
<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
@if (!empty($notification['msg']))
{{ $notification['msg'] }}
@elseif(session('notification.msg'))
{{ session('notification.msg') }}
@endif
</div>
</div>
</div>
@endif
@component('components.widget', ['class' => 'card-primary card-outline','title' => __('lang_v1.import_export_selling_price_group_prices'),])
<div class="row g-3">
<div class="col-md-6">
<a href="{{ action('SellingPriceGroupController@export') }}" class="btn btn-sm btn-primary">@lang('lang_v1.export_selling_price_group_prices')</a>
</div>
<div class="col-md-6">
<form action="{{ action('SellingPriceGroupController@import') }}" method="POST" enctype="multipart/form-data">
@csrf
<div class="mb-3">
<label for="product_group_prices" class="form-label">{{ __('product.file_to_import') }}:</label>
<input type="file" name="product_group_prices" id="product_group_prices" class="form-control form-control-sm" required>
</div>
<button type="submit" class="btn btn-sm btn-primary">@lang('messages.submit')</button>
</form>
</div>
<div class="col-12">
<h3 class="h5">@lang('lang_v1.instructions'):</h3>
<ul class="mb-0">
<li>@lang('lang_v1.price_group_import_istruction')</li>
<li>@lang('lang_v1.price_group_import_istruction1')</li>
<li>@lang('lang_v1.price_group_import_istruction2')</li>
</ul>
</div>
</div>
@endcomponent
@component('components.widget', ['class' => 'card-primary card-outline', 'title' => __('lang_v1.all_selling_price_group')])
@slot('tool')
<div class="card-tools">
<button type="button" class="btn btn-sm btn-primary btn-modal"
data-href="{{ action('SellingPriceGroupController@create') }}" data-container=".view_modal">
<i class="fa fa-plus"></i> @lang('messages.add')</button>
</div>
@endslot
<div class="table-responsive">
<table class="table table-sm table-striped table-hover align-middle" id="selling_price_group_table">
<thead>
<tr>
<th>@lang('lang_v1.name')</th>
<th>@lang('lang_v1.description')</th>
<th>@lang('messages.action')</th>
</tr>
</thead>
</table>
</div>
@endcomponent
<div class="modal fade brands_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
</div>
</section>
@stop
@section('javascript')
<script type="text/javascript">
$(document).ready(function() {
var selling_price_group_table = $('#selling_price_group_table').DataTable({
processing: true,
serverSide: true,
ajax: '/selling-price-group',
columnDefs: [{
"targets": 2,
"orderable": false,
"searchable": false
}]
});
$(document).on('submit', 'form#selling_price_group_form', function(e) {
e.preventDefault();
var data = $(this).serialize();
$.ajax({
method: "POST",
url: $(this).attr("action"),
dataType: "json",
data: data,
success: function(result) {
if (result.success == true) {
window.hideBootstrapModal($('div.view_modal'));
toastr.success(result.msg);
selling_price_group_table.ajax.reload();
} else {
toastr.error(result.msg);
}
}
});
});
$(document).on('click', 'button.delete_spg_button', function() {
swal({
title: LANG.sure,
icon: "warning",
buttons: true,
dangerMode: true,
}).then((willDelete) => {
if (willDelete) {
var href = $(this).data('href');
var data = $(this).serialize();
$.ajax({
method: "DELETE",
url: href,
dataType: "json",
data: data,
success: function(result) {
if (result.success == true) {
toastr.success(result.msg);
selling_price_group_table.ajax.reload();
} else {
toastr.error(result.msg);
}
}
});
}
});
});
$(document).on('click', 'button.activate_deactivate_spg', function() {
var href = $(this).data('href');
$.ajax({
url: href,
method: "PATCH",
dataType: "json",
success: function(result) {
if (result.success == true) {
toastr.success(result.msg);
selling_price_group_table.ajax.reload();
} else {
toastr.error(result.msg);
}
}
});
});
});
</script>
@endsection
