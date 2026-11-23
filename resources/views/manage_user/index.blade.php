@extends('layouts.app')
@section('title', __( 'user.users' ))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">@lang( 'user.users' )
<small class="d-block fs-6 fw-normal text-body-secondary">@lang( 'user.manage_users' )</small>
</h1>
</section>
<section class="app-content">
@component('components.widget', ['class' => 'card-primary card-outline', 'title' => __( 'user.all_users' )])
@can('user.create')
@slot('tool')
<div class="card-tools">
<a class="btn btn-sm btn-primary"
href="{{action('ManageUserController@create')}}" >
<i class="fa fa-plus"></i> @lang( 'messages.add' )</a>
</div>
<div class="card-tools">
<a href="{{ route('manage_user.trashed') }}" class="btn btn-sm btn-warning">
<i class="fas fa-trash"></i> Usuarios Eliminados
</a>
</div>
@endslot
@endcan
@can('user.view')
<div class="table-responsive">
<table class="table table-sm table-striped table-hover align-middle" id="users_table">
<thead>
<tr>
<th>@lang( 'business.username' )</th>
<th>@lang( 'user.name' )</th>
<th>@lang( 'user.role' )</th>
<th>@lang( 'business.email' )</th>
<th>@lang( 'messages.action' )</th>
</tr>
</thead>
</table>
</div>
@endcan
@endcomponent
<div class="modal fade user_modal" tabindex="-1" role="dialog"
aria-labelledby="gridSystemModalLabel">
</div>
</section>
@stop
@section('javascript')
<script type="text/javascript">
$(document).ready( function(){
var users_table = $('#users_table').DataTable({
processing: true,
serverSide: true,
ajax: '/users',
columnDefs: [ {
"targets": [4],
"orderable": false,
"searchable": false
} ],
"columns":[
{"data":"username"},
{"data":"full_name"},
{"data":"role"},
{"data":"email"},
{"data":"action"}
]
});
$(document).on('click', 'button.delete_user_button', function(){
swal({
title: LANG.sure,
text: LANG.confirm_delete_user,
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
success: function(result){
if(result.success == true){
toastr.success(result.msg);
users_table.ajax.reload();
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
