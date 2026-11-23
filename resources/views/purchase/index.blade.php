@extends('layouts.app')
@section('title', __('purchase.purchases'))
@section('content')
<section class="app-content-header d-print-none">
<h1 class="mb-0 fs-3">@lang('purchase.purchases')
<small class="d-block fs-6 fw-normal text-body-secondary"></small>
</h1>
</section>
<section class="app-content d-print-none">
<div class="card">
<div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3">
<h3 class="card-title fs-6 fw-semibold mb-0">@lang('report.filters')</h3>
</div>
<div class="card-body">
<div class="row">
<div class="col-md-3">
<div class="mb-3">
<label for="purchase_list_filter_location_id" class="form-label">@lang('purchase.business_location'):</label>
<select name="purchase_list_filter_location_id" id="purchase_list_filter_location_id"
class="form-select form-select-sm select2 w-100" style="width: 100%;">
<option value="">{{ __('lang_v1.all') }}</option>
@foreach ($business_locations as $key => $location)
<option value="{{ $key }}">{{ $location }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="purchase_list_filter_supplier_id" class="form-label">@lang('purchase.supplier'):</label>
<select name="purchase_list_filter_supplier_id" id="purchase_list_filter_supplier_id"
class="form-select form-select-sm select2 w-100" style="width: 100%;">
<option value="">{{ __('lang_v1.all') }}</option>
@foreach ($suppliers as $key => $supplier)
<option value="{{ $key }}">{{ $supplier }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="purchase_list_filter_status" class="form-label">@lang('purchase.purchase_status'):</label>
<select name="purchase_list_filter_status" id="purchase_list_filter_status"
class="form-select form-select-sm select2 w-100" style="width: 100%;">
<option value="">{{ __('lang_v1.all') }}</option>
@foreach ($orderStatuses as $key => $status)
<option value="{{ $key }}">{{ $status }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="purchase_list_filter_payment_status" class="form-label">@lang('purchase.payment_status'):</label>
<select name="purchase_list_filter_payment_status" id="purchase_list_filter_payment_status"
class="form-select form-select-sm select2 w-100" style="width: 100%;">
<option value="">{{ __('lang_v1.all') }}</option>
<option value="paid">{{ __('lang_v1.paid') }}</option>
<option value="due">{{ __('lang_v1.due') }}</option>
<option value="partial">{{ __('lang_v1.partial') }}</option>
<option value="overdue">{{ __('lang_v1.overdue') }}</option>
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="purchase_list_filter_date_range" class="form-label">@lang('report.date_range'):</label>
<input type="text" name="purchase_list_filter_date_range"
id="purchase_list_filter_date_range" class="form-control form-control-sm"
placeholder="{{ __('lang_v1.select_a_date_range') }}" readonly>
</div>
</div>
</div>
</div>
</div>
<div class="card card-primary card-outline">
<div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3">
<h3 class="card-title fs-6 fw-semibold mb-0">@lang('purchase.all_purchases')</h3>
@can('purchase.create')
<div class="card-tools">
<a class="btn btn-sm btn-primary" href="{{ url('purchases/create') }}">
<i class="fa fa-plus"></i> @lang('messages.add')
</a>
</div>
@endcan
</div>
<div class="card-body">
@include('purchase.partials.purchase_table')
</div>
</div>
<div class="modal fade product_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel"></div>
<div class="modal fade payment_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel"></div>
<div class="modal fade edit_payment_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
@include('purchase.partials.update_purchase_status_modal')
</section>
<section id="receipt_section" class="print_section"></section>
@stop
@section('javascript')
<script src="{{ frontend_asset('js/purchase.js') }}"></script>
<script src="{{ frontend_asset('js/payment.js') }}"></script>
<script>
$('#purchase_list_filter_date_range').daterangepicker(
dateRangeSettings,
function(start, end) {
$('#purchase_list_filter_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(
moment_date_format));
purchase_table.ajax.reload();
}
);
$('#purchase_list_filter_date_range').on('cancel.daterangepicker', function(ev, picker) {
$('#purchase_list_filter_date_range').val('');
purchase_table.ajax.reload();
});
$(document).on('click', '.update_status', function(e) {
e.preventDefault();
$('#update_purchase_status_form').find('#status').val($(this).data('status'));
$('#update_purchase_status_form').find('#purchase_id').val($(this).data('purchase_id'));
window.showBootstrapModal($('#update_purchase_status_modal'));
});
$(document).on('submit', '#update_purchase_status_form', function(e) {
e.preventDefault();
var form = $(this);
var data = form.serialize();
$.ajax({
method: 'POST',
url: $(this).attr('action'),
dataType: 'json',
data: data,
beforeSend: function(xhr) {
__disable_submit_button(form.find('button[type="submit"]'));
},
success: function(result) {
if (result.success == true) {
window.hideBootstrapModal($('#update_purchase_status_modal'));
toastr.success(result.msg);
purchase_table.ajax.reload();
} else {
toastr.error(result.msg);
}
},
error: function(xhr) {
toastr.error(xhr.responseJSON && xhr.responseJSON.message
? xhr.responseJSON.message
: 'No se pudo actualizar el estado de la compra.');
},
complete: function() {
form.find('button[type="submit"]').prop('disabled', false);
},
});
});
</script>
@endsection
