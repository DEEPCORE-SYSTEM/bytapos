<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('GroupTaxController@update', [$tax_rate->id]) }}" method="post" id="tax_group_edit_form" data-skip-choices data-settings-form>
@csrf
@method('PUT')
<div class="modal-header">
<h4 class="modal-title fs-5">{{ __('tax_rate.edit_tax_group') }}</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="mb-3">
<label for="name" class="form-label">{{ __('tax_rate.name') }}:*</label>
<input type="text" name="name" id="name" class="form-control form-control-sm" required
placeholder="{{ __('tax_rate.name') }}" value="{{ old('name', $tax_rate->name) }}">
</div>
<div class="mb-3">
<label for="taxes" class="form-label">{{ __('tax_rate.sub_taxes') }}:*</label>
<select name="taxes[]" id="taxes" class="form-select form-select-sm select2 w-100" required multiple>
@foreach($taxes as $key => $value)
<option value="{{ $key }}" {{ in_array($key, old('taxes', $sub_taxes ?? [])) ? 'selected' : '' }}>
{{ $value }}
</option>
@endforeach
</select>
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">{{ __('messages.update') }}</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.close') }}</button>
</div>
</form>
</div>
</div>
