@extends('layouts.app')
@section('title', __('user.roles'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">@lang('user.roles')
<small class="d-block fs-6 fw-normal text-body-secondary">@lang('user.manage_roles')</small>
</h1>
</section>
<section class="app-content">
@component('components.widget', ['class' => 'card-primary card-outline', 'title' => __('user.all_roles')])
@can('roles.create')
@slot('tool')
<div class="card-tools">
<a class="btn btn-sm btn-primary" href="{{ action('RoleController@create') }}">
<i class="fa fa-plus"></i> @lang('messages.add')</a>
</div>
@endslot
@endcan
@can('roles.view')
<div class="table-responsive">
<table class="table table-sm table-striped table-hover align-middle" id="roles_table">
<thead>
<tr>
<th>@lang('user.roles')</th>
<th>@lang('messages.action')</th>
</tr>
</thead>
</table>
</div>
@endcan
@endcomponent
</section>
@stop
@section('javascript')
<script type="text/javascript">
$(document).ready(function() {
var roles_table = $('#roles_table').DataTable({
processing: true,
serverSide: true,
ajax: '/roles',
buttons: [],
columnDefs: [{
"targets": 1,
"orderable": false,
"searchable": false
}]
});
$(document).on('click', 'button.delete_role_button', function() {
swal({
title: LANG.sure,
text: LANG.confirm_delete_role,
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
roles_table.ajax.reload();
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
