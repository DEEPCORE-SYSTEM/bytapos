@extends('layouts.app')
@section('title', __('lang_v1.purchase_return'))
@section('content')
<section class="app-content-header d-print-none">
<h1 class="mb-0 fs-3">@lang('lang_v1.purchase_return')
</h1>
</section>
<section class="app-content d-print-none">
@component('components.filters', ['title' => __('report.filters')])
<div class="col-md-3">
<div class="mb-3">
<label for="purchase_list_filter_location_id" class="form-label">{{ __('purchase.business_location') }}:</label>
<select name="purchase_list_filter_location_id" id="purchase_list_filter_location_id" class="form-select form-select-sm select2 w-100" style="width:100%">
<option value="">{{ __('lang_v1.all') }}</option>
@foreach ($business_locations as $key => $location)
<option value="{{ $key }}">{{ $location }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="purchase_list_filter_date_range" class="form-label">{{ __('report.date_range') }}:</label>
<input type="text" name="purchase_list_filter_date_range" id="purchase_list_filter_date_range" placeholder="{{ __('lang_v1.select_a_date_range') }}" class="form-control form-control-sm" readonly />
</div>
</div>
@endcomponent
@component('components.widget', ['class' => 'card-primary card-outline', 'title' => __('lang_v1.all_purchase_returns')])
@can('purchase.update')
@slot('tool')
<div class="card-tools">
<a class="btn btn-sm btn-primary" href="{{action('CombinedPurchaseReturnController@create')}}">
<i class="fa fa-plus"></i> @lang('messages.add')</a>
</div>
@endslot
@endcan
@can('purchase.view')
@include('purchase_return.partials.purchase_return_list')
@endcan
@endcomponent
<div class="modal fade payment_modal" tabindex="-1" role="dialog"
aria-labelledby="gridSystemModalLabel">
</div>
<div class="modal fade edit_payment_modal" tabindex="-1" role="dialog"
aria-labelledby="gridSystemModalLabel">
</div>
</section>
@stop
@section('javascript')
<script src="{{ frontend_asset('js/payment.js') }}"></script>
<script>
$(document).ready(function() {
$('#purchase_list_filter_date_range').daterangepicker(
dateRangeSettings,
function(start, end) {
$('#purchase_list_filter_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
purchase_return_table.ajax.reload();
}
);
$('#purchase_list_filter_date_range').on('cancel.daterangepicker', function(ev, picker) {
$('#purchase_list_filter_date_range').val('');
purchase_return_table.ajax.reload();
});
purchase_return_table = $('#purchase_return_datatable').DataTable({
processing: true,
serverSide: true,
aaSorting: [
[0, 'desc']
],
ajax: {
url: '/purchase-return',
data: function(d) {
if ($('#purchase_list_filter_location_id').length) {
d.location_id = $('#purchase_list_filter_location_id').val();
}
var start = '';
var end = '';
if ($('#purchase_list_filter_date_range').val()) {
start = $('input#purchase_list_filter_date_range')
.data('daterangepicker')
.startDate.format('YYYY-MM-DD');
end = $('input#purchase_list_filter_date_range')
.data('daterangepicker')
.endDate.format('YYYY-MM-DD');
}
d.start_date = start;
d.end_date = end;
},
},
columnDefs: [{
"targets": [7, 8],
"orderable": false,
"searchable": false
}],
columns: [{
data: 'transaction_date',
name: 'transaction_date'
},
{
data: 'ref_no',
name: 'ref_no'
},
{
data: 'parent_purchase',
name: 'T.ref_no'
},
{
data: 'location_name',
name: 'BS.name'
},
{
data: 'name',
name: 'contacts.name'
},
{
data: 'payment_status',
name: 'payment_status'
},
{
data: 'final_total',
name: 'final_total'
},
{
data: 'payment_due',
name: 'payment_due'
},
{
data: 'action',
name: 'action'
}
],
"fnDrawCallback": function(oSettings) {
var total_purchase = sum_table_col($('#purchase_return_datatable'), 'final_total');
$('#footer_purchase_return_total').text(total_purchase);
$('#footer_payment_status_count').html(__sum_status_html($('#purchase_return_datatable'), 'payment-status-label'));
var total_due = sum_table_col($('#purchase_return_datatable'), 'payment_due');
$('#footer_total_due').text(total_due);
__currency_convert_recursively($('#purchase_return_datatable'));
},
createdRow: function(row, data, dataIndex) {
$(row).find('td:eq(5)').attr('class', 'clickable_td');
}
});
$(document).on(
'change',
'#purchase_list_filter_location_id',
function() {
purchase_return_table.ajax.reload();
}
);
});
</script>
@endsection
