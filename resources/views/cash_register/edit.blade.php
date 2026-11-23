<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('BusinessLocationController@update', [$location->id]) }}" method="POST" id="business_location_add_form">
@csrf
@method('PUT')
<div class="modal-header">
<h4 class="modal-title fs-5">@lang('business.edit_business_location')</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>

</div>
<div class="modal-body">
<div class="row">
<div class="col-sm-12">
<div class="mb-3">
<label for="name" class="form-label">@lang('invoice.name') *</label>
<input type="text" name="name" id="name" class="form-control form-control-sm" value="{{ $location->name }}" required placeholder="@lang('invoice.name')">
</div>
</div>
<div class="col-sm-12">
<div class="mb-3">
<label for="landmark" class="form-label">@lang('business.landmark')</label>
<input type="text" name="landmark" id="landmark" class="form-control form-control-sm" value="{{ $location->landmark }}" placeholder="@lang('business.landmark')">
</div>
</div>
<div class="col-sm-12">
<div class="mb-3">
<label for="city" class="form-label">@lang('business.city') *</label>
<input type="text" name="city" id="city" class="form-control form-control-sm" value="{{ $location->city }}" required placeholder="@lang('business.city')">
</div>
</div>
<div class="col-sm-12">
<div class="mb-3">
<label for="zip_code" class="form-label">@lang('business.zip_code') *</label>
<input type="text" name="zip_code" id="zip_code" class="form-control form-control-sm" value="{{ $location->zip_code }}" required placeholder="@lang('business.zip_code')">
</div>
</div>
<div class="col-sm-12">
<div class="mb-3">
<label for="state" class="form-label">@lang('business.state') *</label>
<input type="text" name="state" id="state" class="form-control form-control-sm" value="{{ $location->state }}" required placeholder="@lang('business.state')">
</div>
</div>
<div class="col-sm-12">
<div class="mb-3">
<label for="country" class="form-label">@lang('business.country') *</label>
<input type="text" name="country" id="country" class="form-control form-control-sm" value="{{ $location->country }}" required placeholder="@lang('business.country')">
</div>
</div>
<div class="col-sm-12">
<div class="mb-3">
<label for="invoice_scheme_id" class="form-label">@lang('invoice.invoice_scheme') *</label>
@show_tooltip(__('tooltip.invoice_scheme'))
<select name="invoice_scheme_id" id="invoice_scheme_id" class="form-select form-select-sm" required>
<option value="">@lang('messages.please_select')</option>
@foreach($invoice_schemes as $id => $scheme)
<option value="{{ $id }}" {{ $location->invoice_scheme_id == $id ? 'selected' : '' }}>
{{ $scheme }}
</option>
@endforeach
</select>
</div>
</div>
<div class="col-sm-12">
<div class="mb-3">
<label for="invoice_layout_id" class="form-label">@lang('invoice.invoice_layout') *</label>
@show_tooltip(__('tooltip.invoice_layout'))
<select name="invoice_layout_id" id="invoice_layout_id" class="form-select form-select-sm" required>
<option value="">@lang('messages.please_select')</option>
@foreach($invoice_layouts as $id => $layout)
<option value="{{ $id }}" {{ $location->invoice_layout_id == $id ? 'selected' : '' }}>
{{ $layout }}
</option>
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
