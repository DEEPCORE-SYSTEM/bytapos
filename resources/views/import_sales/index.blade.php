@extends('layouts.app')
@section('title', __('lang_v1.import_sales'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">@lang('lang_v1.import_sales')</h1>
</section>
<section class="app-content">
@if (session('notification') || !empty($notification))
<div class="row">
<div class="col-sm-12">
<div class="alert alert-danger alert-dismissible">
<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
@if(!empty($notification['msg']))
{{$notification['msg']}}
@elseif(session('notification.msg'))
{{ session('notification.msg') }}
@endif
</div>
</div>
</div>
@endif
<div class="row">
<div class="col-md-12">
@component('components.widget')
<form action="{{ action('ImportSalesController@preview') }}" method="POST" enctype="multipart/form-data">
@csrf
<div class="row">
<div class="col-sm-6">
<div class="col-sm-8">
<div class="mb-3">
<label for="sales" class="form-label">@lang('product.file_to_import'):</label>
<input type="file" class="form-control form-control-sm" name="sales" id="sales" required>
</div>
</div>
<div class="col-sm-4">
<br>
<button type="submit" class="btn btn-sm btn-primary">@lang('lang_v1.upload_and_review')</button>
</div>
</div>
</div>
<div class="row">
<div class="col-sm-12">
<br>
<a href="{{ asset('files/import_sales_template.xlsx') }}" class="btn btn-sm btn-success" download>
<i class="fa fa-download"></i> @lang('lang_v1.download_template_file')
</a>
</div>
</div>
</form>
@endcomponent
</div>
</div>
<div class="row">
<div class="col-md-12">
@component('components.widget', ['title' => __('lang_v1.instructions')])
<table class="table align-middle table-sm">
<tr>
<td>1.</td>
<td>@lang('lang_v1.upload_data_in_excel_format')</td>
</tr>
<tr>
<td>2.</td>
<td>@lang('lang_v1.choose_location_and_group_by')</td>
</tr>
<tr>
<td>3.</td>
<td>@lang('lang_v1.map_columns_with_respective_sales_fields')</td>
</tr>
<tr>
<td>4.</td>
<td>
<table class="table table-sm align-middle table-striped">
<tr>
<th>@lang('lang_v1.importable_fields')</th>
<th>@lang('lang_v1.instructions')</th>
</tr>
@foreach($import_fields as $key => $value)
<tr>
<td>
{{$value['label']}}
</td>
<td>
<small class="d-block fs-6 fw-normal text-body-secondary">{{$value['instruction'] ?? ''}}</small>
</td>
</tr>
@endforeach
</table>
</td>
</tr>
</table>
@endcomponent
</div>
</div>
<div class="row">
<div class="col-md-12">
@component('components.widget', ['title' => __('lang_v1.imports')])
<table class="table table-sm align-middle table-striped">
<thead>
<tr>
<th>@lang('lang_v1.import_batch')</th>
<th>@lang('lang_v1.import_time')</th>
<th>@lang('business.created_by')</th>
<th>@lang('lang_v1.invoices')</th>
@can('sell.delete')
<th>@lang('messages.action')</th>
@endcan
</tr>
</thead>
<tbody>
@foreach($imported_sales_array as $key => $value)
<tr>
<td>{{$key}}</td>
<td>{{@format_datetime($value['import_time'])}}</td>
<td>{{$value['created_by']}}</td>
<td>
{{implode(', ', $value['invoices'])}} <br>
<p class="text-muted text-end">
<small class="d-block fs-6 fw-normal text-body-secondary">(@lang('sale.total'): {{count($value['invoices'])}})</small>
</p>
</td>
@can('sell.delete')
<td>
<form action="{{ action('ImportSalesController@revertSaleImport', $key) }}" method="POST" class="revert_import_form d-inline">
@csrf
@method('DELETE')
<button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-undo"></i>
@lang('lang_v1.revert_import')</button>
</form>
</td>
@endcan
</tr>
@endforeach
</tbody>
</table>
@endcomponent
</div>
</div>
</section>
@stop
@section('javascript')
<script type="text/javascript">
$(document).on('submit', 'form.revert_import_form', function(e) {
e.preventDefault();
var form = this;
swal({
title: LANG.sure,
icon: 'warning',
buttons: true,
dangerMode: true,
}).then(willDelete => {
if (willDelete) {
form.submit();
} else {
return false;
}
});
});
</script>
@endsection
