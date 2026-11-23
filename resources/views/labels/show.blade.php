@extends('layouts.app')
@section('title', __('barcode.print_labels'))
@section('content')
<section class="app-content-header">
<br>
<h1 class="mb-0 fs-3">@lang('barcode.print_labels') @show_tooltip(__('tooltip.print_label'))</h1>
</section>
<section class="app-content d-print-none">
<form id="preview_setting_form" onsubmit="return false">
@component('components.widget', ['class' => 'card-primary card-outline', 'title' => __('product.add_product_for_labels')])
<div class="row">
<div class="col-sm-8 offset-sm-2">
<div class="mb-3">
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-search"></i>
</span>
<input type="text" name="search_product" id="search_product_for_label" class="form-control form-control-sm"
placeholder="{{ __('lang_v1.enter_product_name_to_print_labels') }}" autofocus>
</div>
</div>
</div>
</div>
<div class="row">
<div class="col-sm-8 offset-sm-2">
<table class="table align-middle table-striped table-hover table-sm" id="product_table">
<thead>
<tr>
<th>{{ __('barcode.products') }}</th>
<th>{{ __('barcode.no_of_labels') }}</th>
@if (session('business.enable_lot_number') == 1)
<th>{{ __('lang_v1.lot_number') }}</th>
@endif
@if (session('business.enable_product_expiry') == 1)
<th>{{ __('product.exp_date') }}</th>
@endif
<th>{{ __('lang_v1.packing_date') }}</th>
</tr>
</thead>
<tbody>
@include('labels.partials.show_table_rows', ['index' => 0])
</tbody>
</table>
</div>
</div>
@endcomponent
@component('components.widget', ['class' => 'card-primary card-outline', 'title' => __('barcode.info_in_labels')])
<div class="row">
<div class="col-sm-3">
<div class="form-check">
<input class="form-check-input" type="checkbox" checked name="print[name]" value="1" id="print_name">
<label class="form-check-label fw-semibold" for="print_name">{{ __('barcode.print_name') }}</label>
</div>
</div>
<div class="col-sm-3">
<div class="form-check">
<input class="form-check-input" type="checkbox" checked name="print[variations]" value="1" id="print_variations">
<label class="form-check-label fw-semibold" for="print_variations">{{ __('barcode.print_variations') }}</label>
</div>
</div>
<div class="col-sm-3">
<div class="form-check">
<input class="form-check-input" type="checkbox" checked name="print[price]" value="1" id="is_show_price">
<label class="form-check-label fw-semibold" for="is_show_price">{{ __('barcode.print_price') }}</label>
</div>
</div>
<div class="col-sm-3" id="price_type_div">
<div class="mb-3">
<label for="label_price_type" class="form-label">{{ __('barcode.show_price') }}:</label>
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-info"></i>
</span>
<select name="print[price_type]" id="label_price_type" class="form-select form-select-sm">
<option value="inclusive">{{ __('product.inc_of_tax') }}</option>
<option value="exclusive">{{ __('product.exc_of_tax') }}</option>
</select>
</div>
</div>
</div>
<div class="col-sm-3">
<div class="form-check">
<input class="form-check-input" type="checkbox" checked name="print[business_name]" value="1" id="print_business_name">
<label class="form-check-label fw-semibold" for="print_business_name">{{ __('barcode.print_business_name') }}</label>
</div>
</div>
@if (session('business.enable_lot_number') == 1)
<div class="col-sm-3">
<div class="form-check">
<input class="form-check-input" type="checkbox" checked name="print[lot_number]" value="1" id="print_lot_number">
<label class="form-check-label fw-semibold" for="print_lot_number">{{ __('lang_v1.print_lot_number') }}</label>
</div>
</div>
@endif
@if (session('business.enable_product_expiry') == 1)
<div class="col-sm-3">
<div class="form-check">
<input class="form-check-input" type="checkbox" checked name="print[exp_date]" value="1" id="print_exp_date">
<label class="form-check-label fw-semibold" for="print_exp_date">{{ __('lang_v1.print_exp_date') }}</label>
</div>
</div>
@endif
<div class="col-sm-3">
<div class="form-check">
<input class="form-check-input" type="checkbox" checked name="print[packing_date]" value="1" id="print_packing_date">
<label class="form-check-label fw-semibold" for="print_packing_date">{{ __('lang_v1.print_packing_date') }}</label>
</div>
</div>
<div class="col-sm-12">
<hr />
</div>
<div class="col-sm-4">
<div class="mb-3">
<label for="barcode_setting" class="form-label">{{ __('barcode.barcode_setting') }}:</label>
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-cog"></i>
</span>
<select name="barcode_setting" id="barcode_setting" class="form-select form-select-sm">
@foreach ($barcode_settings as $id => $setting)
<option value="{{ $id }}"
{{ !empty($default) && $default->id == $id ? 'selected' : '' }}>
{{ $setting }}</option>
@endforeach
</select>
</div>
</div>
</div>
<div class="col-sm-4 offset-sm-8">
<button type="button" id="labels_preview"
class="btn btn-primary btn-sm float-end">{{ __('barcode.preview') }}</button>
</div>
</div>
@endcomponent
</form>
<div class="col-sm-8 d-none display_label_div">
<h3 class="card-title fs-6 fw-semibold mb-0">{{ __('barcode.preview') }}</h3>
<button type="button" class="btn btn-success btn-sm" id="print_label">Print</button>
</div>
<div class="clearfix"></div>
</section>
<div id="preview_box">
</div>
@stop
@section('javascript')
<script src="{{ frontend_asset('js/labels.js') }}"></script>
@endsection
