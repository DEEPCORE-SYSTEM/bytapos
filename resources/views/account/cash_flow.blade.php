@extends('layouts.app')
@section('title', __('lang_v1.cash_flow'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">@lang('lang_v1.cash_flow')
</h1>
</section>
<section class="app-content d-print-none">
<div class="row">
<div class="col-sm-12">
<div class="card">
<div class="card-header">
<h3 class="card-title fs-6 fw-semibold mb-0">
<i class="fa fa-filter" aria-hidden="true"></i> @lang('report.filters'):
</h3>
</div>
<div class="card-body">
<div class="row g-2">
<div class="col-sm-4">
<div class="mb-3">
<label for="account_id" class="form-label">@lang('account.account'):</label>
<select name="account_id" id="account_id" class="form-select form-select-sm">
<option value="">@lang('messages.all')</option>
@foreach($accounts as $key => $account)
<option value="{{ $key }}">{{ $account }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<label for="cash_flow_location_id" class="form-label">@lang('purchase.business_location'):</label>
<select name="cash_flow_location_id" id="cash_flow_location_id" class="form-select form-select-sm select2 w-100" style="width:100%">
@foreach($business_locations as $key => $location)
<option value="{{ $key }}">{{ $location }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-sm-4">
<div class="mb-3">
<label for="transaction_date_range" class="form-label">@lang('report.date_range'):</label>
<div class="input-group input-group-sm">
<span class="input-group-text"><i class="fa fa-calendar"></i></span>
<input type="text" name="transaction_date_range" id="transaction_date_range" class="form-control form-control-sm" readonly placeholder="@lang('report.date_range')">
</div>
</div>
</div>
<div class="col-sm-4">
<div class="mb-3">
<label for="transaction_type" class="form-label">@lang('account.transaction_type'):</label>
<div class="input-group input-group-sm">
<span class="input-group-text"><i class="fas fa-exchange-alt"></i></span>
<select name="transaction_type" id="transaction_type" class="form-select form-select-sm">
<option value="">@lang('messages.all')</option>
<option value="debit">@lang('account.debit')</option>
<option value="credit">@lang('account.credit')</option>
</select>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
<div class="row">
<div class="col-sm-12">
<div class="card">
<div class="card-body">
@can('account.access')
<div class="table-responsive">
<table class="table table-sm align-middle table-striped table-hover" id="cash_flow_table">
<thead>
<tr>
<th>@lang('messages.date')</th>
<th>@lang('account.account')</th>
<th>@lang('lang_v1.description')</th>
<th>@lang('account.credit')</th>
<th>@lang('account.debit')</th>
<th>@lang('lang_v1.balance')</th>
</tr>
</thead>
</table>
</div>
@endcan
</div>
</div>
</div>
</div>
<div class="modal fade account_model" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel"></div>
</section>
@endsection
@section('javascript')
<script>
$(document).ready(function(){
$('#transaction_date_range').daterangepicker(
dateRangeSettings,
function (start, end) {
$('#transaction_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
cash_flow_table.ajax.reload();
}
);
cash_flow_table = $('#cash_flow_table').DataTable({
processing: true,
serverSide: true,
"ajax": {
"url": "{{action("AccountController@cashFlow")}}",
"data": function ( d ) {
var start = '';
var end = '';
if($('#transaction_date_range').val() != ''){
start = $('#transaction_date_range').data('daterangepicker').startDate.format('YYYY-MM-DD');
end = $('#transaction_date_range').data('daterangepicker').endDate.format('YYYY-MM-DD');
}
d.account_id = $('#account_id').val();
d.type = $('#transaction_type').val();
d.start_date = start,
d.end_date = end
d.location_id = $('#cash_flow_location_id').val();
}
},
"ordering": false,
"searching": false,
columns: [
{data: 'operation_date', name: 'operation_date'},
{data: 'account_name', name: 'account_name'},
{data: 'sub_type', name: 'sub_type'},
{data: 'credit', name: 'amount'},
{data: 'debit', name: 'amount'},
{data: 'balance', name: 'balance'},
],
"fnDrawCallback": function (oSettings) {
__currency_convert_recursively($('#cash_flow_table'));
}
});
$('#transaction_type, #account_id, #cash_flow_location_id').change( function(){
cash_flow_table.ajax.reload();
});
$('#transaction_date_range').on('cancel.daterangepicker', function(ev, picker) {
$('#transaction_date_range').val('').change();
cash_flow_table.ajax.reload();
});
});
</script>
@endsection
