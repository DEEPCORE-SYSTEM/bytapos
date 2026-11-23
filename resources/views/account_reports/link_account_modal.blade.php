<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('AccountReportsController@postLinkAccount') }}" method="POST" id="link_account_form">
@csrf
<div class="modal-header">
<h4 class="modal-title fs-5">
{{ __('account.link_account') }} - {{ __('account.payment_ref_no') }}: {{ $payment->payment_ref_no }}
</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<input type="hidden" name="transaction_payment_id" value="{{ $payment->id }}">
<div class="mb-3">
<label for="account_id" class="form-label">{{ __('account.account') }}:</label>
<select name="account_id" id="account_id" class="form-select form-select-sm" required>
@foreach($accounts as $id => $account)
<option value="{{ $id }}" {{ $payment->account_id == $id ? 'selected' : '' }}>
{{ $account }}
</option>
@endforeach
</select>
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">{{ __('messages.save') }}</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.close') }}</button>
</div>
</form>
</div>
</div>
