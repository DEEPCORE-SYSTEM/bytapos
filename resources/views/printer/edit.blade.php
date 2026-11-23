@extends('layouts.app')
@section('title', __('printer.edit_printer_setting'))
@section('content')
<section class="app-content-header">
<div class="container-fluid">
<h1 class="mb-0 fs-3">@lang('printer.edit_printer_setting')</h1>
</div>
</section>
<section class="app-content">
<div class="container-fluid">
<form action="{{ action('PrinterController@update', [$printer->id]) }}" method="post" id="add_printer_form" data-skip-choices data-settings-form>
@csrf
@method('PUT')
<div class="card card-primary card-outline">
<div class="card-body">
<div class="row g-3">
<div class="col-12">
<label for="name" class="form-label">@lang('printer.name'):</label>
<input type="text" name="name" id="name" value="{{ $printer->name }}" class="form-control form-control-sm" required placeholder="@lang('lang_v1.printer_name_help')">
</div>
<div class="col-12">
<label for="connection_type" class="form-label">@lang('printer.connection_type'):</label>
<select name="connection_type" id="connection_type" class="form-select form-select-sm select2 w-100">
@foreach($connection_types as $key => $value)
<option value="{{ $key }}" {{ $printer->connection_type == $key ? 'selected' : '' }}>{{ $value }}</option>
@endforeach
</select>
</div>
<div class="col-12">
<label for="capability_profile" class="form-label">@lang('printer.capability_profile'):</label>
@show_tooltip(__('tooltip.capability_profile'))
<select name="capability_profile" id="capability_profile" class="form-select form-select-sm select2 w-100">
@foreach($capability_profiles as $key => $value)
<option value="{{ $key }}" {{ $printer->capability_profile == $key ? 'selected' : '' }}>{{ $value }}</option>
@endforeach
</select>
</div>
<div class="col-12">
<label for="char_per_line" class="form-label">@lang('printer.character_per_line'):</label>
<input type="number" name="char_per_line" id="char_per_line" value="{{ $printer->char_per_line }}" class="form-control form-control-sm" required placeholder="@lang('lang_v1.char_per_line_help')">
</div>
<div class="col-12" id="ip_address_div">
<label for="ip_address" class="form-label">@lang('printer.ip_address'):</label>
<input type="text" name="ip_address" id="ip_address" value="{{ $printer->ip_address }}" class="form-control form-control-sm" required placeholder="@lang('lang_v1.ip_address_help')">
</div>
<div class="col-12" id="port_div">
<label for="port" class="form-label">@lang('printer.port'):</label>
<input type="text" name="port" id="port" value="{{ $printer->port }}" class="form-control form-control-sm" required>
<span class="form-text">@lang('lang_v1.port_help')</span>
</div>
<div class="col-12 d-none" id="path_div">
<label for="path" class="form-label">@lang('printer.path'):</label>
<input type="text" name="path" id="path" value="{{ $printer->path }}" class="form-control form-control-sm" required>
<span class="form-text">
<b>@lang('lang_v1.connection_type_windows'):</b> @lang('lang_v1.windows_type_help') <code>LPT1</code> (parallel) / <code>COM1</code> (serial).<br>
<b>@lang('lang_v1.connection_type_linux'):</b> @lang('lang_v1.linux_type_help') <code>/dev/lp0</code> (parallel), <code>/dev/usb/lp1</code> (USB), <code>/dev/ttyUSB0</code> (USB-Serial), <code>/dev/ttyS0</code> (serial).<br>
</span>
</div>
<div class="col-12">
<button type="submit" class="btn btn-sm btn-primary float-end">@lang('messages.update')</button>
</div>
</div>
</div>
</div>
</form>
</div>
</section>
@endsection
