<div class="payment_details_div @if ($payment_line['method'] !== 'card') d-none @endif" data-type="card">
    <div class="col-md-4">
        <div class="mb-3">
            <label for="card_number_{{ $row_index }}" class="form-label">{{ __('lang_v1.card_no') }}</label>
            <input type="text" name="payment[{{ $row_index }}][card_number]" id="card_number_{{ $row_index }}"
                class="form-control form-control-sm" placeholder="{{ __('lang_v1.card_no') }}"
                value="{{ !empty($payment_line['card_number']) ? $payment_line['card_number'] : '' }}">
        </div>
    </div>
    <div class="col-md-4">
        <div class="mb-3">
            <label for="card_holder_name_{{ $row_index }}" class="form-label">{{ __('lang_v1.card_holder_name') }}</label>
            <input type="text" name="payment[{{ $row_index }}][card_holder_name]"
                id="card_holder_name_{{ $row_index }}" class="form-control form-control-sm"
                placeholder="{{ __('lang_v1.card_holder_name') }}"
                value="{{ !empty($payment_line['card_holder_name']) ? $payment_line['card_holder_name'] : '' }}">
        </div>
    </div>
    <div class="col-md-4">
        <div class="mb-3">
            <label for="card_transaction_number_{{ $row_index }}" class="form-label">{{ __('lang_v1.card_transaction_no') }}</label>
            <input type="text" name="payment[{{ $row_index }}][card_transaction_number]"
                id="card_transaction_number_{{ $row_index }}" class="form-control form-control-sm"
                placeholder="{{ __('lang_v1.card_transaction_no') }}"
                value="{{ !empty($payment_line['card_transaction_number']) ? $payment_line['card_transaction_number'] : '' }}">
        </div>
    </div>
    <div class="clearfix"></div>
    <div class="col-md-3">
        <div class="mb-3">
            <label for="card_type_{{ $row_index }}" class="form-label">{{ __('lang_v1.card_type') }}</label>
            <select name="payment[{{ $row_index }}][card_type]" id="card_type_{{ $row_index }}"
                class="form-select form-select-sm">
                <option value="credit"
                    {{ !empty($payment_line['card_type']) && $payment_line['card_type'] == 'credit' ? 'selected' : '' }}>
                    Credit Card</option>
                <option value="debit"
                    {{ !empty($payment_line['card_type']) && $payment_line['card_type'] == 'debit' ? 'selected' : '' }}>
                    Debit Card</option>
                <option value="visa"
                    {{ !empty($payment_line['card_type']) && $payment_line['card_type'] == 'visa' ? 'selected' : '' }}>
                    Visa</option>
                <option value="master"
                    {{ !empty($payment_line['card_type']) && $payment_line['card_type'] == 'master' ? 'selected' : '' }}>
                    MasterCard</option>
            </select>
        </div>
    </div>
    <div class="col-md-3">
        <div class="mb-3">
            <label for="card_month_{{ $row_index }}" class="form-label">{{ __('lang_v1.month') }}</label>
            <input type="text" name="payment[{{ $row_index }}][card_month]" id="card_month_{{ $row_index }}"
                class="form-control form-control-sm" placeholder="{{ __('lang_v1.month') }}"
                value="{{ !empty($payment_line['card_month']) ? $payment_line['card_month'] : '' }}">
        </div>
    </div>
    <div class="col-md-3">
        <div class="mb-3">
            <label for="card_year_{{ $row_index }}" class="form-label">{{ __('lang_v1.year') }}</label>
            <input type="text" name="payment[{{ $row_index }}][card_year]" id="card_year_{{ $row_index }}"
                class="form-control form-control-sm" placeholder="{{ __('lang_v1.year') }}"
                value="{{ !empty($payment_line['card_year']) ? $payment_line['card_year'] : '' }}">
        </div>
    </div>
    <div class="col-md-3">
        <div class="mb-3">
            <label for="card_security_{{ $row_index }}" class="form-label">{{ __('lang_v1.security_code') }}</label>
            <input type="text" name="payment[{{ $row_index }}][card_security]"
                id="card_security_{{ $row_index }}" class="form-control form-control-sm"
                placeholder="{{ __('lang_v1.security_code') }}"
                value="{{ !empty($payment_line['card_security']) ? $payment_line['card_security'] : '' }}">
        </div>
    </div>
    <div class="clearfix"></div>
</div>
<div class="payment_details_div @if ($payment_line['method'] !== 'cheque') d-none @endif" data-type="cheque">
    <div class="col-md-12">
        <div class="mb-3">
            <label for="cheque_number_{{ $row_index }}" class="form-label">{{ __('lang_v1.cheque_no') }}</label>
            <input type="text" name="payment[{{ $row_index }}][cheque_number]"
                id="cheque_number_{{ $row_index }}" class="form-control form-control-sm"
                placeholder="{{ __('lang_v1.cheque_no') }}"
                value="{{ !empty($payment_line['cheque_number']) ? $payment_line['cheque_number'] : '' }}">
        </div>
    </div>
</div>
<div class="payment_details_div @if ($payment_line['method'] !== 'bank_transfer') d-none @endif" data-type="bank_transfer">
    <div class="col-md-12">
        <div class="mb-3">
            @if(!empty($isPosPayment) && count($accounts ?? []) <= 1)
                @php
                    $banks = ['BCP', 'Interbank', 'BBVA', 'Scotiabank', 'Banco de la Nación', 'Otro banco'];
                    $destination = $payment_line['bank_account_number'] ?? '';
                    if ($destination !== '' && !in_array($destination, $banks, true)) {
                        $banks[] = $destination;
                    }
                @endphp
                <label class="form-label" for="bank_account_number_{{ $row_index }}">Banco de destino</label>
                <select name="payment[{{ $row_index }}][bank_account_number]" class="form-select form-select-sm" id="bank_account_number_{{ $row_index }}">
                    <option value="">Seleccionar banco</option>
                    @foreach($banks as $bank)
                        <option @selected($destination === $bank)>{{ $bank }}</option>
                    @endforeach
                </select>
            @elseif(empty($isPosPayment) || !empty($payment_line['bank_account_number']))
            <label for="bank_account_number_{{ $row_index }}" class="form-label">{{ __('lang_v1.bank_account_number') }}</label>
            <input type="text" name="payment[{{ $row_index }}][bank_account_number]"
                id="bank_account_number_{{ $row_index }}" class="form-control form-control-sm"
                placeholder="{{ __('lang_v1.bank_account_number') }}"
                value="{{ !empty($payment_line['bank_account_number']) ? $payment_line['bank_account_number'] : '' }}">
            @endif
            <label for="transfer_operation_{{ $row_index }}" class="form-label">Número de operación</label>
            <input type="text" maxlength="100" class="form-control form-control-sm" id="transfer_operation_{{ $row_index }}"
                name="payment[{{ $row_index }}][transfer_operation]" value="{{ $payment_line['method'] === 'bank_transfer' ? ($payment_line['transaction_no'] ?? '') : '' }}">
        </div>
    </div>
</div>
<div class="payment_details_div mb-3 @if ($payment_line['method'] !== 'yape_plin') d-none @endif" data-type="yape_plin">
    <label for="wallet_operation_{{ $row_index }}" class="form-label">Número de operación</label>
    <input type="text" maxlength="100" class="form-control form-control-sm" id="wallet_operation_{{ $row_index }}"
        name="payment[{{ $row_index }}][wallet_operation]" value="{{ $payment_line['method'] === 'yape_plin' ? ($payment_line['transaction_no'] ?? '') : '' }}">
</div>
@for ($i = 1; $i < 8; $i++)
    <div class="payment_details_div @if ($payment_line['method'] !== 'custom_pay_' . $i) d-none @endif"
        data-type="custom_pay_{{ $i }}">
        <div class="col-md-12">
            <div class="mb-3">
                <label
                    for="transaction_no_{{ $i }}_{{ $row_index }}">{{ __('lang_v1.transaction_no') }}</label>
                <input type="text" name="payment[{{ $row_index }}][transaction_no_{{ $i }}]"
                    id="transaction_no_{{ $i }}_{{ $row_index }}" class="form-control form-control-sm"
                    placeholder="{{ __('lang_v1.transaction_no') }}"
                    value="{{ !empty($payment_line['transaction_no']) ? $payment_line['transaction_no'] : '' }}">
            </div>
        </div>
    </div>
@endfor
