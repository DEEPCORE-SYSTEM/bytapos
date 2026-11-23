<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('InvoiceSchemeController@update', [$invoice->id]) }}" method="POST" id="invoice_scheme_add_form" data-skip-choices data-settings-form>
@csrf
@method('PUT')
<div class="modal-header">
<h5 class="modal-title">@lang('invoice.edit_invoice')</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="row g-3 option-div-group">
<div class="col-sm-6">
<div class="option-div card h-100 mb-0 {{ $invoice->scheme_type == 'blank' ? 'active' : '' }}">
<div class="card-body">
<div class="form-check">
<input type="radio" name="scheme_type" id="scheme_type_blank" value="blank" class="form-check-input" {{ $invoice->scheme_type == 'blank' ? 'checked' : '' }}>
<label for="scheme_type_blank" class="form-check-label fw-semibold">FORMAT: XXXX</label>
</div>
</div>
</div>
</div>
<div class="col-sm-6">
<div class="option-div card h-100 mb-0 {{ $invoice->scheme_type == 'year' ? 'active' : '' }}">
<div class="card-body">
<div class="form-check">
<input type="radio" name="scheme_type" id="scheme_type_year" value="year" class="form-check-input" {{ $invoice->scheme_type == 'year' ? 'checked' : '' }}>
<label for="scheme_type_year" class="form-check-label fw-semibold">FORMAT: {{ date('Y') }}{{ config('constants.invoice_scheme_separator') }}XXXX</label>
</div>
</div>
</div>
</div>
<div class="col-12">
<span class="form-label d-block">@lang('invoice.preview'):</span>
<div id="preview_format" class="form-control form-control-sm bg-body-tertiary">@lang('invoice.not_selected')</div>
</div>
<div class="col-12">
<label for="name" class="form-label">@lang('invoice.name'):</label>
<input type="text" name="name" id="name" class="form-control form-control-sm" required placeholder="@lang('invoice.name')" value="{{ $invoice->name }}">
</div>
</div>
<div id="invoice_format_settings" class="row g-3 mt-0">
<div class="col-sm-6">
<label for="prefix" class="form-label">@lang('invoice.prefix'):</label>
<div class="input-group input-group-sm">
<span class="input-group-text"><i class="fa fa-info"></i></span>
<input type="text" name="prefix" id="prefix" class="form-control form-control-sm" value="{{ $invoice->prefix }}">
</div>
</div>
<div class="col-sm-6">
<label for="start_number" class="form-label">@lang('invoice.start_number'):</label>
<div class="input-group input-group-sm">
<span class="input-group-text"><i class="fa fa-info"></i></span>
<input type="number" name="start_number" id="start_number" class="form-control form-control-sm" required min="0" value="{{ $invoice->start_number }}">
</div>
</div>
<div class="col-sm-6">
<label for="total_digits" class="form-label">@lang('invoice.total_digits'):</label>
<div class="input-group input-group-sm">
<span class="input-group-text"><i class="fa fa-info"></i></span>
<select name="total_digits" id="total_digits" class="form-select form-select-sm" required>
@foreach (range(4, 10) as $digit)
<option value="{{ $digit }}" {{ $invoice->total_digits == $digit ? 'selected' : '' }}>{{ $digit }}</option>
@endforeach
</select>
</div>
</div>
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">@lang('messages.save')</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
</div>
</form>
</div>
</div>
