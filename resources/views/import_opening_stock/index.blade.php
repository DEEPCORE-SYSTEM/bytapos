@extends('layouts.app')
@section('title', __('lang_v1.import_opening_stock'))
@section('content')
<br />
<section class="app-content-header">
<h1 class="mb-0 fs-3">@lang('lang_v1.import_opening_stock')</h1>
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
<div class="col-sm-12">
@component('components.widget', ['class' => 'card-primary card-outline'])
<form action="{{ action('ImportOpeningStockController@store') }}" method="POST"
enctype="multipart/form-data">
@csrf
<div class="row">
<div class="col-sm-6">
<div class="col-sm-8">
<div class="mb-3">
<label for="products_csv" class="form-label">@lang('product.file_to_import'):</label>
@show_tooltip(__('lang_v1.tooltip_import_opening_stock'))
<input type="file" class="form-control form-control-sm" name="products_csv" id="products_csv" accept=".xls" required>
</div>
</div>
<div class="col-sm-4">
<br>
<button type="submit" class="btn btn-sm btn-primary">@lang('messages.submit')</button>
</div>
</div>
</div>
</form>
<br><br>
<div class="row">
<div class="col-sm-4">
<a href="{{ asset('files/import_opening_stock_csv_template.xls') }}" class="btn btn-sm btn-success"
download><i class="fa fa-download"></i> @lang('lang_v1.download_template_file')</a>
</div>
</div>
@endcomponent
</div>
</div>
<div class="row">
<div class="col-sm-12">
@component('components.widget', ['class' => 'card-primary card-outline', 'title' => __('lang_v1.instructions')])
<strong>@lang('lang_v1.instruction_line1')</strong><br>@lang('lang_v1.instruction_line2')
<br><br>
<table class="table align-middle table-striped">
<tr>
<th>@lang('lang_v1.col_no')</th>
<th>@lang('lang_v1.col_name')</th>
<th>@lang('lang_v1.instruction')</th>
</tr>
<tr>
<td>1</td>
<td>@lang('product.sku')<small class="text-muted">(@lang('lang_v1.required'))</small></td>
<td></td>
</tr>
<tr>
<td>2</td>
<td>@lang('business.location') <small class="text-muted">(@lang('lang_v1.optional'))
<br>@lang('lang_v1.location_ins')</small></td>
<td>@lang('lang_v1.location_ins1')<br>
</td>
</tr>
<tr>
<td>3</td>
<td>@lang('lang_v1.quantity') <small class="text-muted">(@lang('lang_v1.required'))</small></td>
<td></td>
</tr>
<tr>
<td>4</td>
<td>@lang('purchase.unit_cost_before_tax') <small
class="text-muted">(@lang('lang_v1.required'))</small></td>
<td></td>
</tr>
<tr>
<td>5</td>
<td>@lang('lang_v1.lot_number') <small class="text-muted">(@lang('lang_v1.optional'))</small></td>
<td></td>
</tr>
<tr>
<td>6</td>
<td>@lang('lang_v1.expiry_date') <small class="text-muted">(@lang('lang_v1.optional'))</small></td>
<td>{!! __('lang_v1.expiry_date_in_business_date_format') !!} <br /> <b>{{$date_format}}</b></td>
</tr>
</table>
@endcomponent
</div>
</div>
</section>
@endsection
