@extends('layouts.app')
@section('title', __('lang_v1.purchase_order'))
@section('content')
<section class="app-content-header d-print-none">
<h1 class="mb-0 fs-3">@lang('lang_v1.purchase_order')
</h1>
</section>
<section class="app-content d-print-none">
@component('components.filters', ['title' => __('report.filters')])
<div class="col-md-3">
<div class="mb-3">
<label for="po_list_filter_location_id" class="form-label">{{ __('purchase.business_location') }}:</label>
<select id="po_list_filter_location_id" name="po_list_filter_location_id" class="form-select form-select-sm select2 w-100" style="width:100%">
<option value="">{{ __('lang_v1.all') }}</option>
@foreach($business_locations as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="po_list_filter_supplier_id" class="form-label">{{ __('purchase.supplier') }}:</label>
<select id="po_list_filter_supplier_id" name="po_list_filter_supplier_id" class="form-select form-select-sm select2 w-100" style="width:100%">
<option value="">{{ __('lang_v1.all') }}</option>
@foreach($suppliers as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="po_list_filter_status" class="form-label">{{ __('sale.status') }}:</label>
<select id="po_list_filter_status" name="po_list_filter_status" class="form-select form-select-sm select2 w-100" style="width:100%">
<option value="">{{ __('lang_v1.all') }}</option>
@foreach($purchaseOrderStatuses as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
@if(!empty($shipping_statuses))
<div class="col-md-3">
<div class="mb-3">
<label for="shipping_status" class="form-label">{{ __('lang_v1.shipping_status') }}:</label>
<select id="shipping_status" name="shipping_status" class="form-select form-select-sm select2 w-100" style="width:100%">
<option value="">{{ __('lang_v1.all') }}</option>
@foreach($shipping_statuses as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
@endif
<div class="col-md-3">
<div class="mb-3">
<label for="po_list_filter_date_range" class="form-label">{{ __('report.date_range') }}:</label>
<input type="text" id="po_list_filter_date_range" name="po_list_filter_date_range" class="form-control form-control-sm" placeholder="{{ __('lang_v1.select_a_date_range') }}" readonly>
</div>
</div>
@endcomponent
@component('components.widget', ['class' => 'card-primary card-outline', 'title' => __('lang_v1.all_purchase_orders')])
@can('purchase_order.create')
@slot('tool')
<div class="card-tools">
<a class="btn btn-sm btn-primary" href="{{action('PurchaseOrderController@create')}}">
<i class="fa fa-plus"></i> @lang('messages.add')</a>
</div>
@endslot
@endcan
<table class="table table-sm table-striped table-hover align-middle ajax_view" id="purchase_order_table" style="width: 100%;">
<thead>
<tr>
<th>@lang('messages.action')</th>
<th>@lang('messages.date')</th>
<th>@lang('purchase.ref_no')</th>
<th>@lang('purchase.location')</th>
<th>@lang('purchase.supplier')</th>
<th>@lang('sale.status')</th>
<th>@lang('lang_v1.quantity_remaining')</th>
<th>@lang('lang_v1.shipping_status')</th>
<th>@lang('lang_v1.added_by')</th>
</tr>
</thead>
</table>
@endcomponent
<div class="modal fade edit_pso_status_modal" tabindex="-1" role="dialog"></div>
</section>
@stop
@section('javascript')
@includeIf('purchase_order.common_js')
<script type="text/javascript">
$(document).ready(function() {
purchase_order_table = $('#purchase_order_table').DataTable({
processing: true,
serverSide: true,
aaSorting: [
[1, 'desc']
],
scrollY: "75vh",
scrollX: true,
scrollCollapse: true,
ajax: {
url: '{{action("PurchaseOrderController@index")}}',
data: function(d) {
if ($('#po_list_filter_location_id').length) {
d.location_id = $('#po_list_filter_location_id').val();
}
if ($('#po_list_filter_supplier_id').length) {
d.supplier_id = $('#po_list_filter_supplier_id').val();
}
if ($('#po_list_filter_status').length) {
d.status = $('#po_list_filter_status').val();
}
if ($('#shipping_status').length) {
d.shipping_status = $('#shipping_status').val();
}
var start = '';
var end = '';
if ($('#po_list_filter_date_range').val()) {
start = $('input#po_list_filter_date_range')
.data('daterangepicker')
.startDate.format('YYYY-MM-DD');
end = $('input#po_list_filter_date_range')
.data('daterangepicker')
.endDate.format('YYYY-MM-DD');
}
d.start_date = start;
d.end_date = end;
d = __datatable_ajax_callback(d);
},
},
columns: [{
data: 'action',
name: 'action',
orderable: false,
searchable: false
},
{
data: 'transaction_date',
name: 'transaction_date'
},
{
data: 'ref_no',
name: 'ref_no'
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
data: 'status',
name: 'transactions.status'
},
{
data: 'po_qty_remaining',
name: 'po_qty_remaining',
"searchable": false
},
{
data: 'shipping_status',
name: 'transactions.shipping_status'
},
{
data: 'added_by',
name: 'u.first_name'
}
]
});
$(document).on(
'change',
'#po_list_filter_location_id, #po_list_filter_supplier_id, #po_list_filter_status, #shipping_status',
function() {
purchase_order_table.ajax.reload();
}
);
$('#po_list_filter_date_range').daterangepicker(
dateRangeSettings,
function(start, end) {
$('#po_list_filter_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
purchase_order_table.ajax.reload();
}
);
$('#po_list_filter_date_range').on('cancel.daterangepicker', function(ev, picker) {
$('#po_list_filter_date_range').val('');
purchase_order_table.ajax.reload();
});
$(document).on('click', 'a.delete-purchase-order', function(e) {
e.preventDefault();
swal({
title: LANG.sure,
icon: 'warning',
buttons: true,
dangerMode: true,
}).then(willDelete => {
if (willDelete) {
var href = $(this).attr('href');
$.ajax({
method: 'DELETE',
url: href,
dataType: 'json',
success: function(result) {
if (result.success == true) {
toastr.success(result.msg);
purchase_order_table.ajax.reload();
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
