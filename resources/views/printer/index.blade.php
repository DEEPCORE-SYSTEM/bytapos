@extends('layouts.app')
@section('title', __('printer.printers'))
@section('content')
<section class="app-content-header">
<div class="container-fluid">
<h1 class="mb-0 fs-3">@lang('printer.printers')</h1>
<p class="text-body-secondary mb-0">@lang('printer.manage_your_printers')</p>
</div>
</section>
<section class="app-content">
<div class="container-fluid">
@component('components.widget', ['class' => 'card-primary card-outline', 'title' => __('printer.all_your_printer')])
@slot('tool')
<div class="card-tools">
<a class="btn btn-sm btn-primary" href="{{ action('PrinterController@create') }}">
<i class="fa fa-plus"></i> @lang('printer.add_printer')</a>
</div>
@endslot
<div class="table-responsive">
<table class="table table-sm table-striped table-hover align-middle" id="printer_table">
<thead>
<tr>
<th>@lang('printer.name')</th>
<th>@lang('printer.connection_type')</th>
<th>@lang('printer.capability_profile')</th>
<th>@lang('printer.character_per_line')</th>
<th>@lang('printer.ip_address')</th>
<th>@lang('printer.port')</th>
<th>@lang('printer.path')</th>
<th>@lang('messages.action')</th>
</tr>
</thead>
</table>
</div>
@endcomponent
</div>
</section>
@stop
@section('javascript')
<script type="text/javascript">
$(document).ready(function() {
var printer_table = $('#printer_table').DataTable({
processing: true,
serverSide: true,
buttons: [],
ajax: '/printers',
bPaginate: false,
columnDefs: [{
"targets": 7,
"orderable": false,
"searchable": false
}]
});
$(document).on('click', 'button.delete_printer_button', function() {
swal({
title: LANG.sure,
text: LANG.confirm_delete_printer,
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
printer_table.ajax.reload();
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
method: "get",
url: href,
dataType: "json",
data: data,
success: function(result) {
if (result.success === true) {
toastr.success(result.msg);
printer_table.ajax.reload();
} else {
toastr.error(result.msg);
}
}
});
});
});
</script>
@endsection
