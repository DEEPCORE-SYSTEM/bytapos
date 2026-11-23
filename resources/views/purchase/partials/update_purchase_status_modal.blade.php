<div class="modal fade" id="update_purchase_status_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ url('purchases/update-status') }}" method="POST" id="update_purchase_status_form">
@csrf
<div class="modal-header">
<h4 class="modal-title fs-5">@lang('lang_v1.update_status')</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="mb-3">
<label for="status" class="form-label">@lang('purchase.purchase_status'):</label>
<select name="status" id="status" class="form-select form-select-sm" required>
<option value="">{{ __('messages.please_select') }}</option>
@foreach($orderStatuses as $key => $status)
<option value="{{ $key }}">{{ $status }}</option>
@endforeach
</select>
<input type="hidden" name="purchase_id" id="purchase_id">
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">@lang('messages.update')</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
</div>
</form>
</div>
</div>
</div>
