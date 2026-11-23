@extends('layouts.app')
@section('title', __('barcode.barcodes'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">@lang('barcode.barcodes')
<small class="d-block fs-6 fw-normal text-body-secondary">@lang('barcode.manage_your_barcodes')</small>
</h1>
</section>
<section class="app-content">
@component('components.widget', ['class' => 'card-primary card-outline', 'title' => __('barcode.all_your_barcode')])
@slot('tool')
<div class="card-tools">
<a class="btn btn-sm btn-primary" href="{{ action('BarcodeController@create') }}">
<i class="fa fa-plus"></i> @lang('barcode.add_new_setting')</a>
</div>
@endslot
<div class="table-responsive">
<table class="table table-sm table-striped table-hover align-middle" id="barcode_table">
<thead>
<tr>
<th>@lang('barcode.setting_name')</th>
<th>@lang('barcode.setting_description')</th>
<th>@lang('messages.action')</th>
</tr>
</thead>
</table>
</div>
@endcomponent
</section>
@stop
@section('javascript')
<script type="text/javascript">
$(document).ready(function() {
var barcode_table = $('#barcode_table').DataTable({
processing: true,
serverSide: true,
buttons: [],
ajax: '/barcodes',
bPaginate: false,
columnDefs: [{
"targets": 2,
"orderable": false,
"searchable": false
}]
});
$(document).on('click', 'button.delete_barcode_button', function() {
swal({
title: LANG.sure,
text: LANG.confirm_delete_barcode,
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
if (result.success === true) {
toastr.success(result.msg);
barcode_table.ajax.reload();
} else {
toastr.error(result.msg);
}
}
});
}
});
});
$(document).on('click', 'button.set_default', function() {
var href = $(this).data('href');
var data = $(this).serialize();
$.ajax({
method: "PATCH",
url: href,
dataType: "json",
data: data,
success: function(result) {
if (result.success === true) {
toastr.success(result.msg);
barcode_table.ajax.reload();
} else {
toastr.error(result.msg);
}
}
});
});
});
</script>
@endsection
