@extends('layouts.app')
@section('title', __('lang_v1.activity_log'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">{{ __('lang_v1.activity_log')}}</h1>
</section>
<section class="app-content">
<div class="row">
<div class="col-md-12">
@component('components.filters', ['title' => __('report.filters')])
<div class="col-md-3">
<div class="mb-3">
<label for="al_users_filter" class="form-label">{{ __('lang_v1.by') }}:</label>
<select name="al_users_filter" id="al_users_filter" class="form-select form-select-sm select2 w-100" style="width:100%" placeholder="{{ __('lang_v1.all') }}">
<option value="">{{ __('lang_v1.all') }}</option>
@foreach ($users as $key => $user)
<option value="{{ $key }}">{{ $user }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="subject_type" class="form-label">{{ __('lang_v1.subject_type') }}:</label>
<select name="subject_type" id="subject_type" class="form-select form-select-sm select2 w-100" style="width:100%" placeholder="{{ __('lang_v1.all') }}">
<option value="">{{ __('lang_v1.all') }}</option>
@foreach ($transaction_types as $key => $type)
<option value="{{ $key }}">{{ $type }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="al_date_filter" class="form-label">{{ __('report.date_range') }}:</label>
<input type="text" name="al_date_filter" id="al_date_filter" placeholder="{{ __('lang_v1.select_a_date_range') }}" class="form-control form-control-sm" readonly />
</div>
</div>
@endcomponent
</div>
</div>
<div class="row">
<div class="col-md-12">
@component('components.widget', ['class' => 'card-primary card-outline'])
<div class="table-responsive">
<table class="table table-sm align-middle table-striped table-hover w-100" id="activity_log_table">
<thead>
<tr>
<th>@lang('lang_v1.date')</th>
<th>@lang('lang_v1.subject_type')</th>
<th>@lang('messages.action')</th>
<th>@lang('lang_v1.by')</th>
<th>@lang('brand.note')</th>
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
$('#al_date_filter').daterangepicker(dateRangeSettings, function(start, end) {
$('#al_date_filter').val(
start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format)
);
activity_log_table.ajax.reload();
});
$('#al_date_filter').on('cancel.daterangepicker', function(ev, picker) {
$('#al_date_filter').val('');
activity_log_table.ajax.reload();
});
activity_log_table = $('#activity_log_table').DataTable({
processing: true,
serverSide: true,
aaSorting: [
[0, 'desc']
],
"ajax": {
"url": '{{action("ReportController@activityLog")}}',
"data": function(d) {
var start_date = '';
var end_date = '';
if ($('#al_date_filter').val()) {
d.start_date = $('input#al_date_filter')
.data('daterangepicker')
.startDate.format('YYYY-MM-DD');
d.end_date = $('input#al_date_filter')
.data('daterangepicker')
.endDate.format('YYYY-MM-DD');
}
d.user_id = $('#al_users_filter').val();
d.subject_type = $('#subject_type').val();
}
},
columns: [{
data: 'created_at',
name: 'created_at'
},
{
data: 'subject_type',
"orderable": false,
"searchable": false
},
{
data: 'description',
name: 'description'
},
{
data: 'created_by',
name: 'created_by'
},
{
data: 'note',
name: 'note'
}
]
});
$(document).on('change', '#al_users_filter, #subject_type', function() {
activity_log_table.ajax.reload();
})
});
</script>
@endsection
