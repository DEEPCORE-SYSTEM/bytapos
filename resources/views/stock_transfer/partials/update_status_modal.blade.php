<div class="modal fade" id="update_stock_transfer_status_modal" tabindex="-1" role="dialog"
aria-labelledby="gridSystemModalLabel">
<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="#" method="post" id="update_stock_transfer_status_form">
@csrf
<div class="modal-header">
<h4 class="modal-title fs-5">
{{ __('lang_v1.update_status') }}
<span data-bs-toggle="tooltip" title="{{ __('lang_v1.completed_status_help') }}">&#x1F6C8;</span>
</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="mb-3">
<label for="update_status" class="form-label">{{ __('sale.status') }}:*</label>
<select name="status" id="update_status" class="form-select form-select-sm select2 w-100" required style="width: 100%;">
<option value="">{{ __('messages.please_select') }}</option>
@foreach($statuses as $key => $value)
<option value="{{ $key }}" {{ old('status') == $key ? 'selected' : '' }}>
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
</div>
