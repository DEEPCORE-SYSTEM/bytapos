@extends('layouts.app')
@section('title', __('restaurant.table_report'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">{{ __('restaurant.table_report')}}</h1>
</section>
<section class="app-content">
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
<div class="row g-3">
<div class="col-md-3">
<div class="mb-3">
<label for="tr_location_id" class="form-label">{{ __('purchase.business_location') }}:</label>
<select name="tr_location_id" id="tr_location_id" class="form-select form-select-sm select2 w-100" style="width:100%">
@foreach($business_locations as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="tr_date_range" class="form-label">{{ __('report.date_range') }}:</label>
<input type="text" name="date_range" value="{{ \Carbon\Carbon::parse('first day of this month')->format('Y-m-d') . ' ~ ' . \Carbon\Carbon::parse('last day of this month')->format('Y-m-d') }}"
placeholder="{{ __('lang_v1.select_a_date_range') }}" class="form-control form-control-sm" id="tr_date_range" readonly>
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
<table class="table table-sm align-middle table-striped table-hover w-100" id="table_report">
<thead>
<tr>
<th>@lang('restaurant.table')</th>
<th>@lang('report.total_sell')</th>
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
$(document).ready(function() {
if ($('#tr_date_range').length == 1) {
$('#tr_date_range').daterangepicker({
ranges: ranges,
autoUpdateInput: false,
startDate: moment().startOf('month'),
endDate: moment().endOf('month'),
locale: {
format: moment_date_format
}
});
$('#tr_date_range').on('apply.daterangepicker', function(ev, picker) {
$(this).val(picker.startDate.format(moment_date_format) + ' ~ ' + picker.endDate.format(moment_date_format));
table_report.ajax.reload();
});
$('#tr_date_range').on('cancel.daterangepicker', function(ev, picker) {
$(this).val('');
table_report.ajax.reload();
});
}
table_report = $('#table_report').DataTable({
processing: true,
serverSide: true,
"ajax": {
"url": "/reports/table-report",
"data": function(d) {
d.location_id = $('#tr_location_id').val();
d.start_date = $('#tr_date_range').data('daterangepicker').startDate.format('YYYY-MM-DD');
d.end_date = $('#tr_date_range').data('daterangepicker').endDate.format('YYYY-MM-DD');
}
},
columns: [{
data: 'table',
name: 'res_tables.name'
},
{
data: 'total_sell',
name: 'total_sell',
searchable: false
}
],
"fnDrawCallback": function(oSettings) {
__currency_convert_recursively($('#table_report'));
}
});
$('select#tr_location_id, #tr_date_range').change(function() {
table_report.ajax.reload();
});
})
</script>
@endsection
