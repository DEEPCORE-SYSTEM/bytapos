@extends('layouts.app')
@section('title', __('lang_v1.customer_groups_report'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">{{ __('lang_v1.customer_groups_report')}}</h1>
</section>
<section class="app-content">
<div class="row">
<div class="col-md-12">
@component('components.filters', ['title' => __('report.filters')])
<form action="{{ action('ReportController@getCustomerGroup') }}" method="get" id="cg_report_filter_form" class="row g-3 w-100">
<div class="col-md-3">
<div class="mb-3">
<label for="cg_customer_group_id" class="form-label">{{ __('lang_v1.customer_group_name') }}:</label>
<select name="cg_customer_group_id" id="cg_customer_group_id" class="form-select form-select-sm select2 w-100" style="width:100%">
@foreach($customer_group as $id => $name)
<option value="{{ $id }}">{{ $name }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="cg_location_id" class="form-label">{{ __('purchase.business_location') }}:</label>
<select name="cg_location_id" id="cg_location_id" class="form-select form-select-sm select2 w-100" style="width:100%">
@foreach($business_locations as $id => $location)
<option value="{{ $id }}">{{ $location }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="cg_date_range" class="form-label">{{ __('report.date_range') }}:</label>
<input type="text" name="date_range" id="cg_date_range" class="form-control form-control-sm" placeholder="{{ __('lang_v1.select_a_date_range') }}" readonly>
</div>
</div>
</form>
@endcomponent
</div>
</div>
<div class="row">
<div class="col-md-12">
@component('components.widget', ['class' => 'card-primary card-outline'])
<div class="table-responsive">
<table class="table table-sm align-middle table-striped table-hover w-100" id="cg_report_table">
<thead>
<tr>
<th>@lang('lang_v1.customer_group')</th>
<th>@lang('report.total_sell')</th>
</tr>
</thead>
</table>
</div>
@endcomponent
</div>
</div>
</section>
@endsection
@section('javascript')
<script type="text/javascript">
$(document).ready(function() {
if ($('#cg_date_range').length == 1) {
$('#cg_date_range').daterangepicker(
dateRangeSettings,
function(start, end) {
$('#cg_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
cg_report_table.ajax.reload();
}
);
$('#cg_date_range').on('cancel.daterangepicker', function(ev, picker) {
$(this).val('');
cg_report_table.ajax.reload();
});
}
cg_report_table = $('#cg_report_table').DataTable({
processing: true,
serverSide: true,
"ajax": {
"url": "/reports/customer-group",
"data": function(d) {
d.location_id = $('#cg_location_id').val();
d.customer_group_id = $('#cg_customer_group_id').val();
d.start_date = $('#cg_date_range').data('daterangepicker').startDate.format('YYYY-MM-DD');
d.end_date = $('#cg_date_range').data('daterangepicker').endDate.format('YYYY-MM-DD');
}
},
columns: [{
data: 'name',
name: 'CG.name'
},
{
data: 'total_sell',
name: 'total_sell',
searchable: false
}
],
"fnDrawCallback": function(oSettings) {
__currency_convert_recursively($('#cg_report_table'));
}
});
$('select#cg_location_id, select#cg_customer_group_id, #cg_date_range').change(function() {
cg_report_table.ajax.reload();
});
})
</script>
@endsection
