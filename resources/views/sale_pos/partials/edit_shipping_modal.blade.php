<div class="modal fade" tabindex="-1" role="dialog" id="posShippingModal">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title fs-5">@lang('sale.shipping')</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="shipping_details_modal" class="form-label">{{ __('sale.shipping_details') }}:*</label>
                            <textarea id="shipping_details_modal" name="shipping_details_modal" class="form-control form-control-sm"
                                placeholder="{{ __('sale.shipping_details') }}" required rows="4">
{{ !empty($transaction->shipping_details) ? $transaction->shipping_details : '' }}
</textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="shipping_address_modal" class="form-label">{{ __('lang_v1.shipping_address') }}:</label>
                            <textarea id="shipping_address_modal" name="shipping_address_modal" class="form-control form-control-sm"
                                placeholder="{{ __('lang_v1.shipping_address') }}" rows="4">
{{ !empty($transaction->shipping_address) ? $transaction->shipping_address : '' }}
</textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="shipping_charges_modal" class="form-label">{{ __('sale.shipping_charges') }}:*</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">
                                    <i class="fa fa-info"></i>
                                </span>
                                <input type="text" id="shipping_charges_modal" name="shipping_charges_modal"
                                    class="form-control form-control-sm input_number" placeholder="{{ __('sale.shipping_charges') }}"
                                    value="{{ !empty($transaction->shipping_charges) ? @num_format($transaction->shipping_charges) : 0 }}">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="shipping_status_modal" class="form-label">{{ __('lang_v1.shipping_status') }}:</label>
                            <select id="shipping_status_modal" name="shipping_status_modal" class="form-select form-select-sm">
                                <option value="">{{ __('messages.please_select') }}</option>
                                @foreach ($shipping_statuses as $key => $status)
                                    <option value="{{ $key }}"
                                        {{ !empty($transaction->shipping_status) && $transaction->shipping_status == $key ? 'selected' : '' }}>
                                        {{ $status }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="delivered_to_modal" class="form-label">{{ __('lang_v1.delivered_to') }}:</label>
                            <input type="text" id="delivered_to_modal" name="delivered_to_modal" class="form-control form-control-sm"
                                placeholder="{{ __('lang_v1.delivered_to') }}"
                                value="{{ !empty($transaction->delivered_to) ? $transaction->delivered_to : '' }}">
                        </div>
                    </div>
                    @php
                        $custom_labels = json_decode(session('business.custom_labels'), true);
                        $shipping_custom_label_1 = !empty($custom_labels['shipping']['custom_field_1'])
                            ? $custom_labels['shipping']['custom_field_1']
                            : '';
                        $is_shipping_custom_field_1_required =
                            !empty($custom_labels['shipping']['is_custom_field_1_required']) &&
                            $custom_labels['shipping']['is_custom_field_1_required'] == 1
                                ? true
                                : false;
                        $shipping_custom_label_2 = !empty($custom_labels['shipping']['custom_field_2'])
                            ? $custom_labels['shipping']['custom_field_2']
                            : '';
                        $is_shipping_custom_field_2_required =
                            !empty($custom_labels['shipping']['is_custom_field_2_required']) &&
                            $custom_labels['shipping']['is_custom_field_2_required'] == 1
                                ? true
                                : false;
                        $shipping_custom_label_3 = !empty($custom_labels['shipping']['custom_field_3'])
                            ? $custom_labels['shipping']['custom_field_3']
                            : '';
                        $is_shipping_custom_field_3_required =
                            !empty($custom_labels['shipping']['is_custom_field_3_required']) &&
                            $custom_labels['shipping']['is_custom_field_3_required'] == 1
                                ? true
                                : false;
                        $shipping_custom_label_4 = !empty($custom_labels['shipping']['custom_field_4'])
                            ? $custom_labels['shipping']['custom_field_4']
                            : '';
                        $is_shipping_custom_field_4_required =
                            !empty($custom_labels['shipping']['is_custom_field_4_required']) &&
                            $custom_labels['shipping']['is_custom_field_4_required'] == 1
                                ? true
                                : false;
                        $shipping_custom_label_5 = !empty($custom_labels['shipping']['custom_field_5'])
                            ? $custom_labels['shipping']['custom_field_5']
                            : '';
                        $is_shipping_custom_field_5_required =
                            !empty($custom_labels['shipping']['is_custom_field_5_required']) &&
                            $custom_labels['shipping']['is_custom_field_5_required'] == 1
                                ? true
                                : false;
                    @endphp
                    @if (!empty($shipping_custom_label_1))
                        @php
                            $label_1 = $shipping_custom_label_1 . ':';
                            if ($is_shipping_custom_field_1_required) {
                                $label_1 .= '*';
                            }
                        @endphp
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="shipping_custom_field_1" class="form-label">{{ $label_1 }}</label>
                                <input type="text" id="shipping_custom_field_1" name="shipping_custom_field_1"
                                    class="form-control form-control-sm" placeholder="{{ $shipping_custom_label_1 }}"
                                    value="{{ old('shipping_custom_field_1', $transaction->shipping_custom_field_1 ?? '') }}"
                                    @if ($is_shipping_custom_field_1_required) required @endif>
                            </div>
                        </div>
                    @endif
                    @if (!empty($shipping_custom_label_2))
                        @php
                            $label_2 = $shipping_custom_label_2 . ':';
                            if ($is_shipping_custom_field_2_required) {
                                $label_2 .= '*';
                            }
                        @endphp
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="shipping_custom_field_2" class="form-label">{{ $label_2 }}</label>
                                <input type="text" id="shipping_custom_field_2" name="shipping_custom_field_2"
                                    class="form-control form-control-sm" placeholder="{{ $shipping_custom_label_2 }}"
                                    value="{{ old('shipping_custom_field_2', $transaction->shipping_custom_field_2 ?? '') }}"
                                    @if ($is_shipping_custom_field_2_required) required @endif>
                            </div>
                        </div>
                    @endif
                    @if (!empty($shipping_custom_label_3))
                        @php
                            $label_3 = $shipping_custom_label_3 . ':';
                            if ($is_shipping_custom_field_3_required) {
                                $label_3 .= '*';
                            }
                        @endphp
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="shipping_custom_field_3" class="form-label">{{ $label_3 }}</label>
                                <input type="text" id="shipping_custom_field_3" name="shipping_custom_field_3"
                                    class="form-control form-control-sm" placeholder="{{ $shipping_custom_label_3 }}"
                                    value="{{ old('shipping_custom_field_3', $transaction->shipping_custom_field_3 ?? '') }}"
                                    @if ($is_shipping_custom_field_3_required) required @endif>
                            </div>
                        </div>
                    @endif
                    @if (!empty($shipping_custom_label_4))
                        @php
                            $label_4 = $shipping_custom_label_4 . ':';
                            if ($is_shipping_custom_field_4_required) {
                                $label_4 .= '*';
                            }
                        @endphp
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="shipping_custom_field_4" class="form-label">{{ $label_4 }}</label>
                                <input type="text" id="shipping_custom_field_4" name="shipping_custom_field_4"
                                    class="form-control form-control-sm" placeholder="{{ $shipping_custom_label_4 }}"
                                    value="{{ old('shipping_custom_field_4', $transaction->shipping_custom_field_4 ?? '') }}"
                                    @if ($is_shipping_custom_field_4_required) required @endif>
                            </div>
                        </div>
                    @endif
                    @if (!empty($shipping_custom_label_5))
                        @php
                            $label_5 = $shipping_custom_label_5 . ':';
                            if ($is_shipping_custom_field_5_required) {
                                $label_5 .= '*';
                            }
                        @endphp
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="shipping_custom_field_5" class="form-label">{{ $label_5 }}</label>
                                <input type="text" id="shipping_custom_field_5" name="shipping_custom_field_5"
                                    class="form-control form-control-sm" placeholder="{{ $shipping_custom_label_5 }}"
                                    value="{{ old('shipping_custom_field_5', $transaction->shipping_custom_field_5 ?? '') }}"
                                    @if ($is_shipping_custom_field_5_required) required @endif>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-primary" id="posShippingModalUpdate">@lang('messages.update')</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.cancel')</button>
            </div>
        </div>
    </div>
</div>
