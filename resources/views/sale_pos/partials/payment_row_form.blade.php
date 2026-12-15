<div class="row">
    <input type="hidden" class="payment_row_index" value="{{ $row_index }}">
    @php
        $col_class = 'col-md-6';
        if (!empty($accounts) && (empty($isPosPayment) || count($accounts) > 1)) {
            $col_class = 'col-md-4';
        }
        $readonly = $payment_line['method'] == 'advance' ? true : false;
    @endphp
    <div class="{{ $col_class }}">
        <div class="mb-3">
            <label for="amount_{{ $row_index }}" class="form-label">{{ __('sale.amount') }}:*</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text">
                    <i class="fas fa-money-bill-alt"></i>
                </span>
                <input type="text" name="payment[{{ $row_index }}][amount]"
                    value="{{ @num_format($payment_line['amount']) }}" class="form-control form-control-sm payment-amount input_number"
                    required id="amount_{{ $row_index }}" placeholder="{{ __('sale.amount') }}"
                    @if ($readonly) readonly @endif>
            </div>
        </div>
    </div>
    @if (!empty($show_date))
        <div class="{{ $col_class }}">
            <div class="mb-3">
                <label for="paid_on_{{ $row_index }}" class="form-label">{{ __('lang_v1.paid_on') }}:*</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-calendar"></i>
                    </span>
                    <input type="text" name="payment[{{ $row_index }}][paid_on]"
                        value="{{ business_input_date($payment_line['paid_on'] ?? now(), true) }}"
                        class="form-control form-control-sm paid_on" readonly required id="paid_on_{{ $row_index }}">
                </div>
            </div>
        </div>
    @endif
    <div class="{{ $col_class }}">
        <div class="mb-3">
            <label for="method_{{ $row_index }}" class="form-label">{{ __('lang_v1.payment_method') }}:*</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text">
                    <i class="fas fa-money-bill-alt"></i>
                </span>
                @php
                    $_payment_method =
                        empty($payment_line['method']) && array_key_exists('cash', $payment_types)
                            ? 'cash'
                            : $payment_line['method'];
                @endphp
                <select name="payment[{{ $row_index }}][method]"
                    class="form-select form-select-sm col-md-12 payment_types_dropdown" required
                    @if(!empty($payment_line['id'])) data-saved-method="{{ $payment_line['method'] }}" @endif
                    id="{{ !$readonly ? "method_$row_index" : "method_advance_$row_index" }}" style="width:100%;"
                    @if ($readonly) disabled @endif>
                    @foreach ($payment_types as $key => $value)
                        <option value="{{ $key }}" {{ $_payment_method == $key ? 'selected' : '' }}>
                            {{ $value }}
                        </option>
                    @endforeach
                </select>
                @if ($readonly)
                    <input type="hidden" name="payment[{{ $row_index }}][method]"
                        value="{{ $payment_line['method'] }}" class="payment_types_dropdown" required
                        id="method_{{ $row_index }}">
                @endif
            </div>
        </div>
    </div>
    @if (!empty($accounts) && (empty($isPosPayment) || count($accounts) > 1))
        <div class="{{ $col_class }}">
            <div class="mb-3 @if ($readonly) d-none @endif">
                <label for="account_{{ $row_index }}" class="form-label" data-account-label="{{ __('lang_v1.payment_account') }}">{{ !empty($isPosPayment) && $payment_line['method'] === 'bank_transfer' ? 'Cuenta de destino' : __('lang_v1.payment_account') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fas fa-money-bill-alt"></i>
                    </span>
                    <select name="payment[{{ $row_index }}][account_id]"
                        class="form-select form-select-sm select2 w-100 account-dropdown"
                        id="{{ !$readonly ? "account_$row_index" : "account_advance_$row_index" }}" style="width:100%;"
                        @if ($readonly) disabled @endif>
                        @foreach ($accounts as $key => $value)
                            <option value="{{ $key }}"
                                {{ !empty($payment_line['account_id']) && $payment_line['account_id'] == $key ? 'selected' : '' }}>
                                {{ $value }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    @endif
    <div class="clearfix"></div>
    @include('sale_pos.partials.payment_type_details')
    <div class="col-md-12">
        <div class="mb-3">
            <label for="note_{{ $row_index }}" class="form-label">{{ __('sale.payment_note') }}:</label>
            <textarea name="payment[{{ $row_index }}][note]" id="note_{{ $row_index }}" class="form-control form-control-sm" rows="3">{{ $payment_line['note'] ?? '' }}</textarea>
        </div>
    </div>
</div>
