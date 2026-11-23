@extends('layouts.app')
@section('title', __( 'lang_v1.quotation'))
@section('content')
<section class="app-content-header d-print-none">
<h1 class="mb-0 fs-3">@lang('lang_v1.list_quotations')
<small class="d-block fs-6 fw-normal text-body-secondary"></small>
</h1>
</section>
<section class="app-content d-print-none">
@component('components.filters', ['title' => __('report.filters')])
<div class="col-md-3">
<div class="mb-3">
<label for="sell_list_filter_location_id" class="form-label">{{ __('purchase.business_location') }}:</label>
<select name="sell_list_filter_location_id" id="sell_list_filter_location_id" class="form-select form-select-sm select2 w-100" style="width:100%" placeholder="{{ __('lang_v1.all') }}">
<option value="">{{ __('lang_v1.all') }}</option>
@foreach($business_locations as $key => $location)
<option value="{{ $key }}">{{ $location }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="sell_list_filter_customer_id" class="form-label">{{ __('contact.customer') }}:</label>
<select name="sell_list_filter_customer_id" id="sell_list_filter_customer_id" class="form-select form-select-sm select2 w-100" style="width:100%" placeholder="{{ __('lang_v1.all') }}">
<option value="">{{ __('lang_v1.all') }}</option>
@foreach($customers as $key => $customer)
<option value="{{ $key }}">{{ $customer }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="sell_list_filter_date_range" class="form-label">{{ __('report.date_range') }}:</label>
<input type="text" name="sell_list_filter_date_range" id="sell_list_filter_date_range" class="form-control form-control-sm" placeholder="{{ __('lang_v1.select_a_date_range') }}" readonly>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="created_by" class="form-label">{{ __('report.user') }}:</label>
<select name="created_by" id="created_by" class="form-select form-select-sm select2 w-100" style="width:100%">
@foreach($sales_representative as $key => $representative)
<option value="{{ $key }}">{{ $representative }}</option>
@endforeach
</select>
</div>
</div>
@endcomponent
@component('components.widget', ['class' => 'card-primary card-outline'])
@slot('tool')
<div class="card-tools">
<a class="btn btn-sm btn-primary" href="{{action('SellController@create', ['status' => 'quotation'])}}">
<i class="fa fa-plus"></i> @lang('lang_v1.add_quotation')</a>
</div>
@endslot
<div class="table-responsive">
<table class="table table-sm align-middle table-striped table-hover ajax_view" id="sell_table">
<thead>
<tr>
<th>@lang('messages.date')</th>
<th>@lang('purchase.ref_no')</th>
<th>@lang('sale.customer_name')</th>
<th>@lang('lang_v1.contact_no')</th>
<th>@lang('sale.location')</th>
<th>@lang('lang_v1.total_items')</th>
<th>@lang('lang_v1.added_by')</th>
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
$('#sell_list_filter_date_range').daterangepicker(
dateRangeSettings,
function(start, end) {
$('#sell_list_filter_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
sell_table.ajax.reload();
}
);
$('#sell_list_filter_date_range').on('cancel.daterangepicker', function(ev, picker) {
$('#sell_list_filter_date_range').val('');
sell_table.ajax.reload();
});
sell_table = $('#sell_table').DataTable({
processing: true,
serverSide: true,
aaSorting: [
[0, 'desc']
],
"ajax": {
"url": '/sells/draft-dt?is_quotation=1',
"data": function(d) {
if ($('#sell_list_filter_date_range').val()) {
var start = $('#sell_list_filter_date_range').data('daterangepicker').startDate.format('YYYY-MM-DD');
var end = $('#sell_list_filter_date_range').data('daterangepicker').endDate.format('YYYY-MM-DD');
d.start_date = start;
d.end_date = end;
}
if ($('#sell_list_filter_location_id').length) {
d.location_id = $('#sell_list_filter_location_id').val();
}
d.customer_id = $('#sell_list_filter_customer_id').val();
if ($('#created_by').length) {
d.created_by = $('#created_by').val();
}
}
},
columnDefs: [{
"targets": 7,
"orderable": false,
"searchable": false
}],
columns: [{
data: 'transaction_date',
name: 'transaction_date'
},
{
data: 'invoice_no',
name: 'invoice_no'
},
{
data: 'contact_name',
name: 'contact_name'
},
{
data: 'mobile',
name: 'contacts.mobile'
},
{
data: 'business_location',
name: 'bl.name'
},
{
data: 'total_items',
name: 'total_items',
"searchable": false
},
{
data: 'added_by',
name: 'added_by'
},
{
data: 'action',
name: 'action'
}
],
"fnDrawCallback": function(oSettings) {
__currency_convert_recursively($('#purchase_table'));
}
});
$(document).on('change', '#sell_list_filter_location_id, #sell_list_filter_customer_id, #created_by', function() {
sell_table.ajax.reload();
});
$(document).on('click', 'a.convert-to-proforma', function(e) {
e.preventDefault();
swal({
title: LANG.sure,
icon: 'warning',
buttons: true,
dangerMode: true,
}).then(confirm => {
if (confirm) {
var url = $(this).attr('href');
$.ajax({
method: 'PATCH',
url: url,
dataType: 'json',
success: function(result) {
if (result.success == true) {
toastr.success(result.msg);
sell_table.ajax.reload();
} else {
toastr.error(result.msg);
}
},
});
}
});
});
});
</script>
@endsection
