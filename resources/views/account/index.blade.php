@extends('layouts.app')
@section('title', __('lang_v1.payment_accounts'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">@lang('lang_v1.payment_accounts')
<small class="d-block fs-6 fw-normal text-body-secondary">@lang('account.manage_your_account')</small>
</h1>
</section>
<section class="app-content">
@if(!empty($not_linked_payments))
<div class="row">
<div class="col-sm-12">
<div class="alert alert-danger">
<ul>
<li>
{{ __('account.payments_not_linked_with_account', ['payments' => $not_linked_payments]) }}
<a href="{{ url('account-reports/payment-account-report') }}">
{{ __('account.view_details') }}
</a>
</li>
</ul>
</div>
</div>
</div>
@endif
@can('account.access')
<div class="row">
<div class="col-sm-12">
<div class="border rounded bg-body mb-3 overflow-hidden">
<ul class="nav nav-tabs px-3 pt-2 bg-body-tertiary">
<li class="nav-item">
<a href="#other_accounts" data-bs-toggle="tab" class="nav-link active">
<i class="fa fa-book"></i> <strong>{{ __('account.accounts') }}</strong>
</a>
</li>
<li class="nav-item">
<a href="#account_types" data-bs-toggle="tab" class="nav-link">
<i class="fa fa-list"></i> <strong>{{ __('lang_v1.account_types') }}</strong>
</a>
</li>
</ul>
<div class="tab-content p-3">
<div class="tab-pane active" id="other_accounts">
<div class="row">
<div class="col-md-12">
<div class="card">
<div class="card-body">
<div class="row g-2 align-items-end">
<div class="col-md-4">
<select class="form-select form-select-sm select2 w-100" id="account_status" style="width:100%">
<option value="active">{{ __('business.is_active') }}</option>
<option value="closed">{{ __('account.closed') }}</option>
</select>
</div>
<div class="col-md-8">
<button type="button" class="btn btn-primary btn-sm btn-modal float-end"
data-container=".account_model"
data-href="{{ action('AccountController@create') }}">
<i class="fa fa-plus"></i> {{ __('messages.add') }}
</button>
</div>
</div>
</div>
</div>
</div>
<div class="col-sm-12">
<br>
<div class="table-responsive">
<table class="table table-sm table-striped table-hover align-middle" id="other_account_table">
<thead>
<tr>
<th>{{ __('lang_v1.name') }}</th>
<th>{{ __('lang_v1.account_type') }}</th>
<th>{{ __('lang_v1.account_sub_type') }}</th>
<th>{{ __('account.account_number') }}</th>
<th>{{ __('brand.note') }}</th>
<th>{{ __('lang_v1.balance') }}</th>
<th>{{ __('lang_v1.account_details') }}</th>
<th>{{ __('lang_v1.added_by') }}</th>
<th>{{ __('messages.action') }}</th>
</tr>
</thead>
</table>
</div>
</div>
</div>
</div>
<div class="tab-pane" id="account_types">
<div class="row">
<div class="col-md-12">
<button type="button" class="btn btn-primary btn-sm btn-modal float-end"
data-href="{{ url('account-types/create') }}"
data-container="#account_type_modal">
<i class="fa fa-plus"></i> {{ __('messages.add') }}
</button>
</div>
</div>
<br>
<div class="row">
<div class="col-md-12">
<div class="table-responsive">
<table class="table table-sm table-striped table-hover align-middle" id="account_types_table" style="width: 100%;">
<thead>
<tr>
<th>{{ __('lang_v1.name') }}</th>
<th>{{ __('messages.action') }}</th>
</tr>
</thead>
<tbody>
@foreach($account_types as $account_type)
<tr class="account_type_{{ $account_type->id }}">
<td>{{ $account_type->name }}</td>
<td>
<button type="button" class="btn btn-primary btn-modal btn-sm"
data-href="{{ url('account-types/' . $account_type->id . '/edit') }}"
data-container="#account_type_modal">
<i class="fa fa-edit"></i> {{ __('messages.edit') }}
</button>
<form action="{{ url('account-types/' . $account_type->id) }}" method="POST" style="display:inline;">
@csrf
@method('DELETE')
<button type="submit" class="btn btn-danger btn-sm">
<i class="fa fa-trash"></i> {{ __('messages.delete') }}
</button>
</form>
</td>
</tr>
@foreach($account_type->sub_types as $sub_type)
<tr>
<td>&nbsp;&nbsp;-- {{ $sub_type->name }}</td>
<td>
<button type="button" class="btn btn-primary btn-modal btn-sm"
data-href="{{ url('account-types/' . $sub_type->id . '/edit') }}"
data-container="#account_type_modal">
<i class="fa fa-edit"></i> {{ __('messages.edit') }}
</button>
<form action="{{ url('account-types/' . $sub_type->id) }}" method="POST" style="display:inline;">
@csrf
@method('DELETE')
<button type="submit" class="btn btn-danger btn-sm">
<i class="fa fa-trash"></i> {{ __('messages.delete') }}
</button>
</form>
</td>
</tr>
@endforeach
@endforeach
</tbody>
</table>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
@endcan
<div class="modal fade account_model" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel"></div>
<div class="modal fade" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel" id="account_type_modal"></div>
</section>
@endsection
@section('javascript')
<script>
$(document).ready(function(){
$(document).on('click', 'button.close_account', function(){
swal({
title: LANG.sure,
icon: "warning",
buttons: true,
dangerMode: true,
}).then((willDelete)=>{
if(willDelete){
var url = $(this).data('url');
$.ajax({
method: "PATCH",
url: url,
dataType: "json",
success: function(result){
if(result.success == true){
toastr.success(result.msg);
capital_account_table.ajax.reload();
other_account_table.ajax.reload();
}else{
toastr.error(result.msg);
}
},
error: function(xhr){
__show_ajax_error(xhr, 'No se pudo desactivar la cuenta.');
}
});
}
});
});
$(document).on('submit', 'form#edit_payment_account_form', function(e){
e.preventDefault();
var data = $(this).serialize();
$.ajax({
method: "POST",
url: $(this).attr("action"),
dataType: "json",
data: data,
beforeSend: function(xhr){
__disable_submit_button($('form#edit_payment_account_form').find('button[type="submit"]'));
},
success:function(result){
if(result.success == true){
window.hideBootstrapModal($('div.account_model'));
toastr.success(result.msg);
capital_account_table.ajax.reload();
other_account_table.ajax.reload();
}else{
toastr.error(result.msg);
}
},
error: function(xhr){
__show_ajax_error(xhr, 'No se pudo actualizar la cuenta.');
}
});
});
$(document).on('submit', 'form#payment_account_form', function(e){
e.preventDefault();
var data = $(this).serialize();
$.ajax({
method: "post",
url: $(this).attr("action"),
dataType: "json",
data: data,
beforeSend: function(xhr){
__disable_submit_button($('form#payment_account_form').find('button[type="submit"]'));
},
success:function(result){
if(result.success == true){
window.hideBootstrapModal($('div.account_model'));
toastr.success(result.msg);
capital_account_table.ajax.reload();
other_account_table.ajax.reload();
}else{
toastr.error(result.msg);
}
},
error: function(xhr){
__show_ajax_error(xhr, 'No se pudo crear la cuenta.');
}
});
});
capital_account_table = $('#capital_account_table').DataTable({
processing: true,
serverSide: true,
ajax: '/account/account?account_type=capital',
columnDefs:[{
"targets": 5,
"orderable": false,
"searchable": false
}],
columns: [
{data: 'name', name: 'name'},
{data: 'account_number', name: 'account_number'},
{data: 'note', name: 'note'},
{data: 'balance', name: 'balance', searchable: false},
{data: 'action', name: 'action'}
],
"fnDrawCallback": function (oSettings) {
__currency_convert_recursively($('#capital_account_table'));
}
});
other_account_table = $('#other_account_table').DataTable({
processing: true,
serverSide: true,
ajax: {
url: '/account/account?account_type=other',
data: function(d){
d.account_status = $('#account_status').val();
}
},
columnDefs:[{
"targets": [6,8],
"orderable": false,
"searchable": false
}],
columns: [
{data: 'name', name: 'accounts.name'},
{data: 'parent_account_type_name', name: 'pat.name'},
{data: 'account_type_name', name: 'ats.name'},
{data: 'account_number', name: 'accounts.account_number'},
{data: 'note', name: 'accounts.note'},
{data: 'balance', name: 'balance', searchable: false},
{data: 'account_details', name: 'account_details'},
{data: 'added_by', name: 'u.first_name'},
{data: 'action', name: 'action'}
],
"fnDrawCallback": function (oSettings) {
__currency_convert_recursively($('#other_account_table'));
}
});
});
$('#account_status').change( function(){
other_account_table.ajax.reload();
});
$(document).on('submit', 'form#deposit_form', function(e){
e.preventDefault();
var data = $(this).serialize();
$.ajax({
method: "POST",
url: $(this).attr("action"),
dataType: "json",
data: data,
beforeSend: function(xhr){
__disable_submit_button($('form#deposit_form').find('button[type="submit"]'));
},
success: function(result){
if(result.success == true){
window.hideBootstrapModal($('div.view_modal'));
toastr.success(result.msg);
capital_account_table.ajax.reload();
other_account_table.ajax.reload();
} else {
toastr.error(result.msg);
}
},
error: function(xhr){
__show_ajax_error(xhr, 'No se pudo registrar el depósito.');
}
});
});
$('.account_model').on('shown.bs.modal', function(e) {
$('.account_model .select2').select2({ dropdownParent: $(this) })
});
$(document).on('click', 'button.delete_account_type', function(){
swal({
title: LANG.sure,
icon: "warning",
buttons: true,
dangerMode: true,
}).then((willDelete)=>{
if(willDelete){
$(this).closest('form').submit();
}
});
})
$(document).on('click', 'button.activate_account', function(){
swal({
title: LANG.sure,
icon: "warning",
buttons: true,
dangerMode: true,
}).then((willActivate)=>{
if(willActivate){
var url = $(this).data('url');
$.ajax({
method: "PATCH",
url: url,
dataType: "json",
success: function(result){
if(result.success == true){
toastr.success(result.msg);
capital_account_table.ajax.reload();
other_account_table.ajax.reload();
}else{
toastr.error(result.msg);
}
},
error: function(xhr){
__show_ajax_error(xhr, 'No se pudo activar la cuenta.');
}
});
}
});
});
</script>
@endsection
