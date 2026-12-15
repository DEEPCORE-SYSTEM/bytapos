<div class="payment_details_div @if( $payment_line->method !== 'card' ) {{ 'd-none' }} @endif" data-type="card">
<div class="col-md-4">
<div class="mb-3">
<label for="card_number" class="form-label">{{ __('lang_v1.card_no') }}</label>
<input type="text" name="card_number" id="card_number" class="form-control form-control-sm"
placeholder="{{ __('lang_v1.card_no') }}" value="{{ $payment_line->card_number }}">
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<label for="card_holder_name" class="form-label">{{ __('lang_v1.card_holder_name') }}</label>
<input type="text" name="card_holder_name" id="card_holder_name" class="form-control form-control-sm"
placeholder="{{ __('lang_v1.card_holder_name') }}" value="{{ $payment_line->card_holder_name }}">
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<label for="card_transaction_number" class="form-label">{{ __('lang_v1.card_transaction_no') }}</label>
<input type="text" name="card_transaction_number" id="card_transaction_number" class="form-control form-control-sm"
placeholder="{{ __('lang_v1.card_transaction_no') }}"
value="{{ $payment_line->card_transaction_number }}">
</div>
</div>
<div class="clearfix"></div>
<div class="col-md-3">
<div class="mb-3">
<label for="card_type" class="form-label">{{ __('lang_v1.card_type') }}</label>
<select name="card_type" id="card_type" class="form-select form-select-sm select2 w-100">
<option value="">{{ __('messages.please_select') }}</option>
<option value="credit" {{ $payment_line->card_type == 'credit' ? 'selected' : '' }}>Credit Card</option>
<option value="debit" {{ $payment_line->card_type == 'debit' ? 'selected' : '' }}>Debit Card</option>
<option value="visa" {{ $payment_line->card_type == 'visa' ? 'selected' : '' }}>Visa</option>
<option value="master" {{ $payment_line->card_type == 'master' ? 'selected' : '' }}>MasterCard</option>
</select>
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="card_month" class="form-label">{{ __('lang_v1.month') }}</label>
<input type="text" name="card_month" id="card_month" class="form-control form-control-sm"
placeholder="{{ __('lang_v1.month') }}" value="{{ $payment_line->card_month }}">
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="card_year" class="form-label">{{ __('lang_v1.year') }}</label>
<input type="text" name="card_year" id="card_year" class="form-control form-control-sm"
placeholder="{{ __('lang_v1.year') }}" value="{{ $payment_line->card_year }}">
</div>
</div>
<div class="col-md-3">
<div class="mb-3">
<label for="card_security" class="form-label">{{ __('lang_v1.security_code') }}</label>
<input type="text" name="card_security" id="card_security" class="form-control form-control-sm"
placeholder="{{ __('lang_v1.security_code') }}" value="{{ $payment_line->card_security }}">
</div>
</div>
<div class="clearfix"></div>
</div>
<div class="payment_details_div @if( $payment_line->method !== 'cheque' ) {{ 'd-none' }} @endif" data-type="cheque">
<div class="col-md-12">
<div class="mb-3">
<label for="cheque_number" class="form-label">{{ __('lang_v1.cheque_no') }}</label>
<input type="text" name="cheque_number" id="cheque_number" class="form-control form-control-sm"
placeholder="{{ __('lang_v1.cheque_no') }}" value="{{ $payment_line->cheque_number }}">
</div>
</div>
</div>
<div class="payment_details_div @if( $payment_line->method !== 'bank_transfer' ) {{ 'd-none' }} @endif"
data-type="bank_transfer">
<div class="col-md-12">
<div class="mb-3">
<label for="bank_account_number" class="form-label">{{ __('lang_v1.bank_account_number') }}</label>
<input type="text" name="bank_account_number" id="bank_account_number" class="form-control form-control-sm"
placeholder="{{ __('lang_v1.bank_account_number') }}" value="{{ $payment_line->bank_account_number }}">
<label for="transfer_operation" class="form-label">Número de operación</label>
<input class="form-control form-control-sm" name="transfer_operation" id="transfer_operation" maxlength="100"
    value="{{ $payment_line->method === 'bank_transfer' ? $payment_line->transaction_no : '' }}">
</div>
</div>
</div>
<div class="payment_details_div mb-3 @if($payment_line->method !== 'yape_plin') d-none @endif" data-type="yape_plin">
    <label for="wallet_operation" class="form-label">Número de operación</label>
    <input class="form-control form-control-sm" name="wallet_operation" id="wallet_operation" maxlength="100"
        value="{{ $payment_line->method === 'yape_plin' ? $payment_line->transaction_no : '' }}">
</div>
<div class="payment_details_div @if( $payment_line->method !== 'custom_pay_1' ) {{ 'd-none' }} @endif"
data-type="custom_pay_1">
<div class="col-md-12">
<div class="mb-3">
<label for="transaction_no_1" class="form-label">{{ __('lang_v1.transaction_no') }}</label>
<input type="text" name="transaction_no_1" id="transaction_no_1" class="form-control form-control-sm"
placeholder="{{ __('lang_v1.transaction_no') }}" value="{{ $payment_line->transaction_no }}">
</div>
</div>
</div>
<div class="payment_details_div @if( $payment_line->method !== 'custom_pay_2' ) {{ 'd-none' }} @endif"
data-type="custom_pay_2">
<div class="col-md-12">
<div class="mb-3">
<label for="transaction_no_2" class="form-label">{{ __('lang_v1.transaction_no') }}</label>
<input type="text" name="transaction_no_2" id="transaction_no_2" class="form-control form-control-sm"
placeholder="{{ __('lang_v1.transaction_no') }}" value="{{ $payment_line->transaction_no }}">
</div>
</div>
</div>
<div class="payment_details_div @if( $payment_line->method !== 'custom_pay_3' ) {{ 'd-none' }} @endif"
data-type="custom_pay_3">
<div class="col-md-12">
<div class="mb-3">
<label for="transaction_no_3" class="form-label">{{ __('lang_v1.transaction_no') }}</label>
<input type="text" name="transaction_no_3" id="transaction_no_3" class="form-control form-control-sm"
placeholder="{{ __('lang_v1.transaction_no') }}" value="{{ $payment_line->transaction_no }}">
</div>
</div>
</div>
