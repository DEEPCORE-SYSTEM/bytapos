@extends('layouts.app')
@section('title', __('restaurant.modifiers'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">@lang('restaurant.modifier_sets')
<small class="d-block fs-6 fw-normal text-body-secondary">@lang('restaurant.manage_your_modifiers')</small>
</h1>
</section>
<section class="app-content">
<div class="card">
<div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3">
<h3 class="card-title fs-6 fw-semibold mb-0">@lang('restaurant.all_your_modifiers')</h3>
@can('restaurant.create')
<div class="card-tools">
<button type="button" class="btn btn-sm btn-primary btn-modal"
data-href="{{ action('Restaurant\ModifierSetsController@create') }}" data-container=".modifier_modal">
<i class="fa fa-plus"></i> @lang('messages.add')</button>
</div>
@endcan
</div>
<div class="card-body">
@can('restaurant.view')
<div class="table-responsive">
<table class="table table-sm align-middle table-striped table-hover" id="modifier_table">
<thead>
<tr>
<th>@lang('restaurant.modifier_sets')</th>
<th>@lang('restaurant.modifiers')</th>
<th>@lang('restaurant.products')</th>
<th>@lang('messages.action')</th>
</tr>
</thead>
</table>
</div>
@endcan
</div>
</div>
<div class="modal fade modifier_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
</section>
@endsection
@section('javascript')
<script type="text/javascript">
$(document).ready(function() {
$(document).on('click', 'button.remove-modifier-row', function(e) {
$(this).closest('tr').remove();
});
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
window.hideBootstrapModal($('div.modifier_modal'));
toastr.success(result.msg);
modifier_table.ajax.reload();
} else {
toastr.error(result.msg);
}
}
});
});
var modifier_table = $('#modifier_table').DataTable({
processing: true,
serverSide: true,
ajax: '/modules/modifiers',
columnDefs: [{
"targets": [1, 2, 3],
"orderable": false,
"searchable": false
}],
columns: [{
data: 'name',
name: 'name'
},
{
data: 'variations',
name: 'variations'
},
{
data: 'modifier_products',
name: 'modifier_products'
},
{
data: 'action',
name: 'action'
}
],
});
$(document).on('click', 'button.edit_modifier_button', function() {
$("div.modifier_modal").load($(this).data('href'), function() {
window.showBootstrapModal($(this));
$('form#edit_form').submit(function(e) {
e.preventDefault();
var data = $(this).serialize();
$.ajax({
method: "POST",
url: $(this).attr("action"),
dataType: "json",
data: data,
success: function(result) {
if (result.success == true) {
window.hideBootstrapModal($('div.modifier_modal'));
toastr.success(result.msg);
modifier_table.ajax.reload();
} else {
toastr.error(result.msg);
}
}
});
});
});
});
$(document).on('click', 'button.delete_modifier_button', function() {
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
modifier_table.ajax.reload();
} else {
toastr.error(result.msg);
}
}
});
}
});
});
$(document).on('click', 'button.add-modifier-row', function() {
$('table#add-modifier-table').append($(this).data('html'));
});
$(document).on('click', 'button.remove_modifier_product', function() {
swal({
title: LANG.sure,
icon: "warning",
buttons: true,
dangerMode: true,
}).then((willDelete) => {
if (willDelete) {
$(this).closest('tr').remove();
}
});
});
});
</script>
@endsection
