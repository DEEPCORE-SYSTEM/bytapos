@extends('layouts.app')
@section('title', __('messages.business_location_settings'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">@lang('messages.business_location_settings') - {{ $location->name }}</h1>
</section>
<section class="app-content">
<div class="row">
<div class="col-md-12">
<div class="border rounded-3 bg-body mb-3 overflow-hidden shadow-sm">
<ul class="nav nav-tabs px-3 pt-2 bg-body-tertiary">
<li class="nav-item"><a href="#tab_1" data-bs-toggle="tab" aria-expanded="true" class="nav-link active">@lang('receipt.receipt_settings')</a></li>
</ul>
<div class="tab-content p-3">
<div class="tab-pane active" id="tab_1">
<div class="row">
<div class="col-md-12">
<h4 class="fs-6 fw-semibold">@lang('receipt.receipt_settings')
<small class="d-block fs-6 fw-normal text-body-secondary">@lang('receipt.receipt_settings_mgs')</small>
</h4>
</div>
</div>
<div class="row">
<div class="col-md-12">
<form action="{{ route('location.settings_update', [$location->id]) }}" method="POST"
id="bl_receipt_setting_form" class="row gx-3 gy-2">
@csrf
<div class="col-sm-4">
<div class="mb-3">
<label class="form-label"
for="print_receipt_on_invoice">{{ __('receipt.print_receipt_on_invoice') }}:</label>
@show_tooltip(__('tooltip.print_receipt_on_invoice'))
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-file-alt"></i>
</span>
<select name="print_receipt_on_invoice" id="print_receipt_on_invoice"
class="form-select form-select-sm select2 w-100" required>
@foreach ($printReceiptOnInvoice as $key => $value)
<option value="{{ $key }}"
{{ $location->print_receipt_on_invoice == $key ? 'selected' : '' }}>
{{ $value }}
</option>
@endforeach
</select>
</div>
</div>
</div>
<div class="col-sm-4">
<div class="mb-3">
<label class="form-label"
for="receipt_printer_type">{{ __('receipt.receipt_printer_type') }}:*</label>
@show_tooltip(__('tooltip.receipt_printer_type'))
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-print"></i>
</span>
<select name="receipt_printer_type" id="receipt_printer_type"
class="form-select form-select-sm select2 w-100" required>
@foreach ($receiptPrinterType as $key => $value)
<option value="{{ $key }}"
{{ $location->receipt_printer_type == $key ? 'selected' : '' }}>
{{ $value }}
</option>
@endforeach
</select>
</div>
@if (config('app.env') == 'demo')
<span class="form-text">Only Browser based option is enabled in
demo.</span>
@endif
</div>
</div>
<div class="col-sm-4" id="location_printer_div">
<div class="mb-3">
<label for="printer_id" class="form-label">{{ __('printer.receipt_printers') }}:*</label>
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-share-alt"></i>
</span>
<select name="printer_id" id="printer_id" class="form-select form-select-sm select2 w-100"
required>
@foreach ($printers as $key => $value)
<option value="{{ $key }}"
{{ $location->printer_id == $key ? 'selected' : '' }}>
{{ $value }}
</option>
@endforeach
</select>
</div>
</div>
</div>
<div class="col-sm-4">
<div class="mb-3">
<label for="invoice_layout_id" class="form-label">{{ __('invoice.invoice_layout') }}:*</label>
@show_tooltip(__('tooltip.invoice_layout'))
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-info"></i>
</span>
<select name="invoice_layout_id" id="invoice_layout_id"
class="form-select form-select-sm select2 w-100" required>
@foreach ($invoice_layouts as $key => $value)
<option value="{{ $key }}"
{{ $location->invoice_layout_id == $key ? 'selected' : '' }}>
{{ $value }}
</option>
@endforeach
</select>
</div>
</div>
</div>
<div class="col-sm-4">
<div class="mb-3">
<label for="invoice_scheme_id" class="form-label">{{ __('invoice.invoice_scheme') }}:*</label>
@show_tooltip(__('tooltip.invoice_scheme'))
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-info"></i>
</span>
<select name="invoice_scheme_id" id="invoice_scheme_id"
class="form-select form-select-sm select2 w-100" required>
@foreach ($invoice_schemes as $key => $value)
<option value="{{ $key }}"
{{ $location->invoice_scheme_id == $key ? 'selected' : '' }}>
{{ $value }}
</option>
@endforeach
</select>
</div>
</div>
</div>
<div class="col-12">
<button class="btn btn-sm btn-primary float-end"
type="submit">{{ __('messages.update') }}</button>
</div>
</form>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
<div class="modal fade invoice_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
<div class="modal fade invoice_edit_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
</section>
@endsection
