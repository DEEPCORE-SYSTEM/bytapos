<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('TaxRateController@update', [$tax_rate->id]) }}" method="post" id="tax_rate_edit_form" data-skip-choices data-settings-form>
@csrf
@method('PUT')
<div class="modal-header">
<h5 class="modal-title">{{ __('tax_rate.edit_taxt_rate') }}</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="mb-3">
<label for="name" class="form-label">{{ __('tax_rate.name') }}:*</label>
<input type="text" name="name" id="name" class="form-control form-control-sm" required
placeholder="{{ __('tax_rate.name') }}" value="{{ old('name', $tax_rate->name) }}">
</div>
<div class="mb-3">
<label for="amount" class="form-label">{{ __('tax_rate.rate') }}:*</label>
<span data-bs-toggle="tooltip" title="{{ __('lang_v1.tax_exempt_help') }}">&#x1F6C8;</span>
<input type="text" name="amount" id="amount" class="form-control form-control-sm input_number" required
value="{{ old('amount', $tax_rate->amount) }}">
</div>
<div class="form-check mb-3">
<input type="checkbox" name="for_tax_group" id="for_tax_group" value="1" class="form-check-input input_icheck"
{{ !empty($tax_rate->for_tax_group) ? 'checked' : '' }}>
<label class="form-check-label" for="for_tax_group">
{{ __('lang_v1.for_tax_group_only') }}
</label>
<span data-bs-toggle="tooltip" title="{{ __('lang_v1.for_tax_group_only_help') }}">&#x1F6C8;</span>
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">{{ __('messages.update') }}</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.close') }}</button>
</div>
</form>
</div>
</div>
