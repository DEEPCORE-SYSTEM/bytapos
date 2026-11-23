@extends('layouts.app')
@section('title', __('restaurant.tables'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">@lang('restaurant.tables')
<small class="d-block fs-6 fw-normal text-body-secondary">@lang('restaurant.manage_your_tables')</small>
</h1>
</section>
<section class="app-content">
<div class="card">
<div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3">
<h3 class="card-title fs-6 fw-semibold mb-0">@lang('restaurant.all_your_tables')</h3>
@can('restaurant.create')
<div class="card-tools">
<button type="button" class="btn btn-sm btn-primary btn-modal"
data-href="{{ action('Restaurant\TableController@create') }}" data-container=".tables_modal">
<i class="fa fa-plus"></i> @lang('messages.add')</button>
</div>
@endcan
</div>
<div class="card-body">
@can('restaurant.view')
<div class="table-responsive">
<table class="table table-sm align-middle table-striped table-hover" id="tables_table">
<thead>
<tr>
<th>@lang('restaurant.table')</th>
<th>@lang('purchase.business_location')</th>
<th>@lang('restaurant.description')</th>
<th>@lang('messages.action')</th>
</tr>
</thead>
</table>
</div>
@endcan
</div>
</div>
<div class="modal fade tables_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
</section>
@endsection
@section('javascript')
<script type="text/javascript">
$(document).ready(function() {
$(document).on('submit', 'form#table_add_form', function(e) {
e.preventDefault();
var data = $(this).serialize();
$.ajax({
method: "POST",
url: $(this).attr("action"),
dataType: "json",
data: data,
success: function(result) {
if (result.success == true) {
window.hideBootstrapModal($('div.tables_modal'));
toastr.success(result.msg);
tables_table.ajax.reload();
} else {
toastr.error(result.msg);
}
}
});
});
var tables_table = $('#tables_table').DataTable({
processing: true,
serverSide: true,
ajax: '/modules/tables',
columnDefs: [{
"targets": 3,
"orderable": false,
"searchable": false
}],
columns: [{
data: 'name',
name: 'res_tables.name'
},
{
data: 'location',
name: 'BL.name'
},
{
data: 'description',
name: 'description'
},
{
data: 'action',
name: 'action'
}
],
});
$(document).on('click', 'button.edit_table_button', function() {
$("div.tables_modal").load($(this).data('href'), function() {
window.showBootstrapModal($(this));
$('form#table_edit_form').submit(function(e) {
e.preventDefault();
var data = $(this).serialize();
$.ajax({
method: "POST",
url: $(this).attr("action"),
dataType: "json",
data: data,
success: function(result) {
if (result.success == true) {
window.hideBootstrapModal($('div.tables_modal'));
toastr.success(result.msg);
tables_table.ajax.reload();
} else {
toastr.error(result.msg);
}
}
});
});
});
});
$(document).on('click', 'button.delete_table_button', function() {
swal({
title: LANG.sure,
text: LANG.confirm_delete_table,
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
tables_table.ajax.reload();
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
