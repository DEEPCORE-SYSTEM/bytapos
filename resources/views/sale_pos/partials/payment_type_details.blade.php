{{-- Tarjeta: solo lo que da el datáfono (voucher). No se piden mes, año ni
     código de seguridad: el POS no procesa la tarjeta y no deben guardarse. --}}
<div class="payment_details_div col-12 @if ($payment_line['method'] !== 'card') d-none @endif" data-type="card">
    <div class="row g-2">
        <div class="col-md-6">
            <div class="mb-2">
                <label for="card_type_{{ $row_index }}" class="form-label">{{ __('lang_v1.card_type') }}</label>
                <select name="payment[{{ $row_index }}][card_type]" id="card_type_{{ $row_index }}"
                    class="form-select form-select-sm">
                    @foreach (['credit' => __('lang_v1.card_credit'), 'debit' => __('lang_v1.card_debit'), 'visa' => 'Visa', 'master' => 'MasterCard'] as $card_key => $card_label)
                        <option value="{{ $card_key }}" @selected(($payment_line['card_type'] ?? '') === $card_key)>{{ $card_label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-2">
                <label for="card_transaction_number_{{ $row_index }}" class="form-label">{{ __('lang_v1.card_voucher_no') }}</label>
                <input type="text" name="payment[{{ $row_index }}][card_transaction_number]"
                    id="card_transaction_number_{{ $row_index }}" class="form-control form-control-sm"
                    maxlength="100" placeholder="{{ __('lang_v1.card_voucher_no') }}"
                    value="{{ $payment_line['card_transaction_number'] ?? '' }}">
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-2">
                <label for="card_number_{{ $row_index }}" class="form-label">{{ __('lang_v1.card_last_digits') }}</label>
                <input type="text" name="payment[{{ $row_index }}][card_number]" id="card_number_{{ $row_index }}"
                    class="form-control form-control-sm" inputmode="numeric" placeholder="1234"
                    value="{{ $payment_line['card_number'] ?? '' }}">
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-2">
                <label for="card_holder_name_{{ $row_index }}" class="form-label">{{ __('lang_v1.card_holder_name') }} <small class="text-muted">({{ __('lang_v1.optional') }})</small></label>
                <input type="text" name="payment[{{ $row_index }}][card_holder_name]"
                    id="card_holder_name_{{ $row_index }}" class="form-control form-control-sm"
                    placeholder="{{ __('lang_v1.card_holder_name') }}"
                    value="{{ $payment_line['card_holder_name'] ?? '' }}">
            </div>
        </div>
    </div>
</div>
<div class="payment_details_div col-12 @if ($payment_line['method'] !== 'cheque') d-none @endif" data-type="cheque">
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
<div class="payment_details_div col-12 @if ($payment_line['method'] !== 'bank_transfer') d-none @endif" data-type="bank_transfer">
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
<div class="payment_details_div col-12 mb-3 @if ($payment_line['method'] !== 'yape_plin') d-none @endif" data-type="yape_plin">
    <label for="wallet_operation_{{ $row_index }}" class="form-label">Número de operación</label>
    <input type="text" maxlength="100" class="form-control form-control-sm" id="wallet_operation_{{ $row_index }}"
        name="payment[{{ $row_index }}][wallet_operation]" value="{{ $payment_line['method'] === 'yape_plin' ? ($payment_line['transaction_no'] ?? '') : '' }}">
</div>
@for ($i = 1; $i < 8; $i++)
    <div class="payment_details_div col-12 @if ($payment_line['method'] !== 'custom_pay_' . $i) d-none @endif"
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
