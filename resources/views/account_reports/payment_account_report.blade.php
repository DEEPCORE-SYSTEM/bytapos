@extends('layouts.app')
@section('title', __('account.payment_account_report'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">{{ __('account.payment_account_report')}}</h1>
</section>
<section class="app-content d-print-none">
<div class="row">
<div class="col-md-12">
<div class="card card-primary card-outline" id="accordion">
<div class="card-header">
<h3 class="card-title fs-6 fw-semibold mb-0">
<a data-bs-toggle="collapse" data-bs-parent="#accordion" href="#collapseFilter">
<i class="fa fa-filter" aria-hidden="true"></i> @lang('report.filters')
</a>
</h3>
</div>
<div id="collapseFilter" class="collapse show" aria-expanded="true">
<div class="card-body">
<div class="row">
<div class="col-md-3">
<div class="mb-3">
<label for="account_id" class="form-label">{{ __('account.account') }}:</label>
<select name="account_id" id="account_id" class="form-select form-select-sm select2 w-100">
@foreach($accounts as $id => $account)
<option value="{{ $id }}">{{ $account }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="date_filter" class="form-label">{{ __('report.date_range') }}:</label>
<input type="text" name="date_range" id="date_filter" class="form-control form-control-sm"
placeholder="{{ __('lang_v1.select_a_date_range') }}" readonly>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
<div class="row">
<div class="col-md-12">
<div class="card">
<div class="card-body">
<div class="table-responsive">
<table class="table table-sm align-middle table-striped table-hover" id="payment_account_report">
<thead>
<tr>
<th>@lang('messages.date')</th>
<th>@lang('account.payment_ref_no')</th>
<th>@lang('account.invoice_ref_no')</th>
<th>@lang('lang_v1.payment_type')</th>
<th>@lang('account.account')</th>
<th>@lang('messages.action')</th>
</tr>
</thead>
</table>
</div>
</div>
</div>
</div>
</div>
</section>
@endsection
@section('javascript')
<script type="text/javascript">
$(document).ready(function(){
if($('#date_filter').length == 1){
$('#date_filter').daterangepicker(
dateRangeSettings,
function (start, end) {
$('#date_filter').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
payment_account_report.ajax.reload();
}
);
$('#date_filter').on('cancel.daterangepicker', function(ev, picker) {
$(this).val('');
payment_account_report.ajax.reload();
});
}
payment_account_report = $('#payment_account_report').DataTable({
processing: true,
serverSide: true,
"ajax": {
"url": "{{action('AccountReportsController@paymentAccountReport')}}",
"data": function ( d ) {
d.account_id = $('#account_id').val();
var start_date = '';
var endDate = '';
if($('#date_filter').val()){
var start_date = $('#date_filter').data('daterangepicker').startDate.format('YYYY-MM-DD');
var endDate = $('#date_filter').data('daterangepicker').endDate.format('YYYY-MM-DD');
}
d.start_date = start_date;
d.end_date = endDate;
}
},
columnDefs:[{
"targets": 5,
"orderable": false,
"searchable": false
}],
columns: [
{data: 'paid_on', name: 'paid_on'},
{data: 'payment_ref_no', name: 'payment_ref_no'},
{data: 'transaction_number', name: 'transaction_number'},
{data: 'type', name: 'T.type'},
{data: 'account', name: 'account'},
{data: 'action', name: 'action'}
],
"fnDrawCallback": function (oSettings) {
__currency_convert_recursively($('#payment_account_report'));
}
});
$('select#account_id, #date_filter').change( function(){
payment_account_report.ajax.reload();
});
})
$(document).on('submit', 'form#link_account_form', function(e){
e.preventDefault();
var data = $(this).serialize();
$.ajax({
method: $(this).attr("method"),
url: $(this).attr("action"),
dataType: "json",
data: data,
beforeSend: function(xhr){
__disable_submit_button($('form#link_account_form').find('button[type="submit"]'));
},
success: function(result){
if(result.success === true){
window.hideBootstrapModal($('div.view_modal'));
toastr.success(result.msg);
payment_account_report.ajax.reload();
} else {
toastr.error(result.msg);
}
},
error: function(xhr){
__show_ajax_error(xhr, 'No se pudo vincular la cuenta.');
}
});
});
</script>
@endsection
