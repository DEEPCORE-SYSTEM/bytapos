<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('InvoiceSchemeController@store') }}" method="POST" id="invoice_scheme_add_form" data-skip-choices data-settings-form>
@csrf
<div class="modal-header">
<h5 class="modal-title">@lang('invoice.add_invoice')</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="row g-3 option-div-group">
<div class="col-sm-6">
<div class="option-div card h-100 mb-0">
<div class="card-body">
<div class="form-check">
<input type="radio" name="scheme_type" id="scheme_type_blank" value="blank" class="form-check-input">
<label for="scheme_type_blank" class="form-check-label fw-semibold">FORMAT: XXXX</label>
</div>
</div>
</div>
</div>
<div class="col-sm-6">
<div class="option-div card h-100 mb-0">
<div class="card-body">
<div class="form-check">
<input type="radio" name="scheme_type" id="scheme_type_year" value="year" class="form-check-input">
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
<input type="text" name="name" id="name" class="form-control form-control-sm" required placeholder="@lang('invoice.name')">
</div>
</div>
<div id="invoice_format_settings" class="row g-3 mt-0 d-none">
<div class="col-sm-6">
<label for="prefix" class="form-label">@lang('invoice.prefix'):</label>
<div class="input-group input-group-sm">
<span class="input-group-text"><i class="fa fa-info"></i></span>
<input type="text" name="prefix" id="prefix" class="form-control form-control-sm">
</div>
</div>
<div class="col-sm-6">
<label for="start_number" class="form-label">@lang('invoice.start_number'):</label>
<div class="input-group input-group-sm">
<span class="input-group-text"><i class="fa fa-info"></i></span>
<input type="number" name="start_number" id="start_number" class="form-control form-control-sm" required min="0" value="0">
</div>
</div>
<div class="col-sm-6">
<label for="total_digits" class="form-label">@lang('invoice.total_digits'):</label>
<div class="input-group input-group-sm">
<span class="input-group-text"><i class="fa fa-info"></i></span>
<select name="total_digits" id="total_digits" class="form-select form-select-sm" required>
@foreach (range(4, 10) as $digit)
<option value="{{ $digit }}" {{ $digit == 4 ? 'selected' : '' }}>{{ $digit }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-sm-6 d-flex align-items-end">
<div class="form-check mb-2">
<input type="checkbox" name="is_default" id="is_default" value="1" class="form-check-input">
<label for="is_default" class="form-check-label">@lang('barcode.set_as_default')</label>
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
