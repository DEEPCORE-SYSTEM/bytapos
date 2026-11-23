@extends('layouts.app')
@section('title', __('restaurant.service_staff_report'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">{{ __('restaurant.service_staff_report')}}</h1>
</section>
<section class="app-content">
<div class="row">
<div class="col-md-12">
@component('components.filters', ['title' => __('report.filters')])
<div class="col-md-3">
<div class="mb-3">
<label for="ssr_location_id" class="form-label">{{ __('purchase.business_location') }}:</label>
<select name="ssr_location_id" id="ssr_location_id" class="form-select form-select-sm select2 w-100" style="width:100%">
@foreach($business_locations as $key => $location)
<option value="{{ $key }}">{{ $location }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="service_staff_id" class="form-label">{{ __('restaurant.service_staff') }}:</label>
<select name="service_staff_id" id="service_staff_id" class="form-select form-select-sm select2 w-100" style="width:100%" placeholder="{{ __('lang_v1.all') }}">
<option value="">{{ __('lang_v1.all') }}</option>
@foreach($waiters as $key => $waiter)
<option value="{{ $key }}">{{ $waiter }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="ssr_date_range" class="form-label">{{ __('report.date_range') }}:</label>
<input type="text" name="date_range" id="ssr_date_range" class="form-control form-control-sm" value="{{ format_date('first day of this month') }} ~ {{ format_date('last day of this month') }}" placeholder="{{ __('lang_v1.select_a_date_range') }}" readonly>
</div>
</div>
@endcomponent
</div>
</div>
<div class="row">
<div class="col-md-12">
<div class="border rounded bg-body mb-3 overflow-hidden">
<ul class="nav nav-tabs px-3 pt-2 bg-body-tertiary flex-nowrap overflow-x-auto text-nowrap">
<li class="nav-item">
<a href="#ss_orders_tab" data-bs-toggle="tab" aria-expanded="true" class="nav-link active">@lang('restaurant.orders')</a>
</li>
<li class="nav-item">
<a href="#ss_line_orders_tab" data-bs-toggle="tab" aria-expanded="true" class="nav-link">@lang('lang_v1.line_orders')</a>
</li>
</ul>
<div class="tab-content p-3">
<div class="tab-pane active" id="ss_orders_tab">
@include('report.partials.service_staff_orders_table')
</div>
<div class="tab-pane" id="ss_line_orders_tab">
@include('report.partials.service_staff_line_orders_table')
</div>
</div>
</div>
</div>
</div>
</section>
@endsection
@section('javascript')
<script type="text/javascript">
$(document).ready(function() {
if ($('#ssr_date_range').length == 1) {
$('#ssr_date_range').daterangepicker({
ranges: ranges,
autoUpdateInput: false,
startDate: moment().startOf('month'),
endDate: moment().endOf('month'),
locale: {
format: moment_date_format
}
});
$('#ssr_date_range').on('apply.daterangepicker', function(ev, picker) {
$(this).val(picker.startDate.format(moment_date_format) + ' ~ ' + picker.endDate.format(moment_date_format));
service_staff_report.ajax.reload();
service_staff_line_orders.ajax.reload();
});
$('#ssr_date_range').on('cancel.daterangepicker', function(ev, picker) {
$(this).val('');
service_staff_report.ajax.reload();
service_staff_line_orders.ajax.reload();
});
}
service_staff_report = $('table#service_staff_report').DataTable({
processing: true,
serverSide: true,
aaSorting: [
[0, 'desc']
],
"ajax": {
"url": "/sells",
"data": function(d) {
var start = $('input#ssr_date_range').data('daterangepicker').startDate.format('YYYY-MM-DD');
var end = $('input#ssr_date_range').data('daterangepicker').endDate.format('YYYY-MM-DD');
d.list_for = 'service_staff_report';
d.location_id = $('select#ssr_location_id').val();
d.start_date = start;
d.end_date = end;
d.res_waiter_id = $('select#service_staff_id').val();
}
},
columns: [{
data: 'transaction_date',
name: 'transaction_date'
},
{
data: 'invoice_no',
name: 'invoice_no'
},
{
data: 'waiter',
name: 'ss.first_name'
},
{
data: 'business_location',
name: 'bl.name'
},
{
data: 'total_before_tax',
name: 'transactions.total_before_tax'
},
{
data: 'discount_amount',
name: 'transactions.discount_amount'
},
{
data: 'tax_amount',
name: 'transactions.tax_amount'
},
{
data: 'final_total',
name: 'final_total'
}
],
columnDefs: [{
'searchable': false,
'targets': [4, 5, 6]
}, ],
"fnDrawCallback": function(oSettings) {
$('#footer_total_amount').text(sum_table_col($('#service_staff_report'), 'final-total'));
$('#footer_subtotal').text(sum_table_col($('#service_staff_report'), 'total_before_tax'));
$('#footer_total_tax').text(sum_table_col($('#service_staff_report'), 'total-tax'));
$('#footer_total_discount').text(sum_table_col($('#service_staff_report'), 'total-discount'));
__currency_convert_recursively($('#service_staff_report'));
}
});
service_staff_line_orders = $('table#service_staff_line_orders').DataTable({
processing: true,
serverSide: true,
aaSorting: [
[0, 'desc']
],
"ajax": {
"url": "/reports/service-staff-line-orders",
"data": function(d) {
var start = $('input#ssr_date_range').data('daterangepicker').startDate.format('YYYY-MM-DD');
var end = $('input#ssr_date_range').data('daterangepicker').endDate.format('YYYY-MM-DD');
d.location_id = $('select#ssr_location_id').val();
d.start_date = start;
d.end_date = end;
d.service_staff_id = $('select#service_staff_id').val();
}
},
columns: [{
data: 'transaction_date',
name: 't.transaction_date'
},
{
data: 'invoice_no',
name: 't.invoice_no'
},
{
data: 'service_staff',
name: 'ss.first_name'
},
{
data: 'product_name',
name: 'p.name'
},
{
data: 'quantity',
name: 'quantity'
},
{
data: 'unit_price_before_discount',
name: 'unit_price_before_discount'
},
{
data: 'line_discount_amount',
name: 'line_discount_amount'
},
{
data: 'item_tax',
name: 'item_tax'
},
{
data: 'unit_price_inc_tax',
name: 'unit_price_inc_tax'
},
{
data: 'total',
searchable: false
}
],
"fnDrawCallback": function(oSettings) {
$('#sslo_quantity').html(__sum_stock($('#service_staff_line_orders'), 'quantity'));
$('#sslo_total_tax').text(sum_table_col($('#service_staff_line_orders'), 'item_tax'));
$('#sslo_unit_price').text(sum_table_col($('#service_staff_line_orders'), 'unit_price_before_discount'));
$('#sslo_total_discount').text(sum_table_col($('#service_staff_line_orders'), 'total-discount'));
$('#sslo_subtotal').text(sum_table_col($('#service_staff_line_orders'), 'unit_price_inc_tax'));
$('#sslo_total').text(sum_table_col($('#service_staff_line_orders'), 'total'));
__currency_convert_recursively($('#service_staff_line_orders'));
}
});
$('select#ssr_location_id, #ssr_date_range, #service_staff_id').change(function() {
service_staff_report.ajax.reload();
service_staff_line_orders.ajax.reload();
});
})
</script>
@endsection
