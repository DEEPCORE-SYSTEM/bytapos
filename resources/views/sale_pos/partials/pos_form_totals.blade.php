@php
    $posTransaction = $transaction ?? null;
@endphp
<div class="pos_form_totals border rounded-3 bg-white mb-2 overflow-hidden shadow-sm">
    <div class="d-flex flex-wrap align-items-stretch text-center">
        <div class="flex-fill px-3 py-2 border-end">
            <span class="small text-muted d-block"><i class="fas fa-cube text-primary me-1"></i>@lang('sale.item')</span>
            <span class="fw-bold total_quantity">0</span>
        </div>
        <div class="flex-fill px-3 py-2 border-end">
            <span class="small text-muted d-block"><i class="fas fa-coins text-warning me-1"></i>@lang('sale.total')</span>
            <span class="fw-bold price_total">0</span>
        </div>

        @if ($is_discount_enabled || $is_rp_enabled)
            <div class="flex-fill px-3 py-2 border-end">
                <span class="small text-muted d-block">
                    <i class="fas fa-percent text-warning me-1"></i>
                    @if ($is_discount_enabled)
                        @lang('sale.discount') @show_tooltip(__('tooltip.sale_discount'))
                    @endif
                    @if ($is_rp_enabled)
                        {{ session('business.rp_name') }}
                    @endif
                </span>
                @if ($is_discount_enabled)
                    <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none" id="pos-edit-discount"
                        title="@lang('sale.edit_discount')" data-bs-toggle="modal" data-bs-target="#posEditDiscountModal">
                        <span id="total_discount" class="fw-bold text-dark">0</span>
                        <i class="fas fa-pen small ms-1"></i>
                    </button>
                @endif
                <input type="hidden" name="discount_type" id="discount_type"
                    value="{{ $posTransaction->discount_type ?? 'percentage' }}" data-default="percentage">
                <input type="hidden" name="discount_amount" id="discount_amount"
                    value="{{ @num_format($posTransaction->discount_amount ?? $business_details->default_sales_discount) }}"
                    data-default="{{ $business_details->default_sales_discount }}">
                <input type="hidden" name="rp_redeemed" id="rp_redeemed"
                    value="{{ $posTransaction->rp_redeemed ?? 0 }}">
                <input type="hidden" name="rp_redeemed_amount" id="rp_redeemed_amount"
                    value="{{ $posTransaction->rp_redeemed_amount ?? 0 }}">
            </div>
        @endif

        <div class="flex-fill px-3 py-2 border-end @if ($pos_settings['disable_order_tax'] != 0) d-none @endif">
            <span class="small text-muted d-block">
                <i class="fas fa-receipt text-primary me-1"></i>@lang('sale.order_tax') @show_tooltip(__('tooltip.sale_tax'))
            </span>
            <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none" id="pos-edit-tax"
                title="@lang('sale.edit_order_tax')" data-bs-toggle="modal" data-bs-target="#posEditOrderTaxModal">
                <span id="order_tax" class="fw-bold text-dark">{{ $posTransaction->tax_amount ?? 0 }}</span>
                <i class="fas fa-pen small ms-1"></i>
            </button>
            <input type="hidden" name="tax_rate_id" id="tax_rate_id"
                value="{{ $posTransaction->tax_id ?? $business_details->default_sales_tax }}"
                data-default="{{ $business_details->default_sales_tax }}">
            <input type="hidden" name="tax_calculation_amount" id="tax_calculation_amount"
                value="{{ @num_format($posTransaction->tax->amount ?? $business_details->tax_calculation_amount) }}"
                data-default="{{ $business_details->tax_calculation_amount }}">
        </div>

        <div class="flex-fill px-3 py-2 border-end">
            <span class="small text-muted d-block">
                <i class="fas fa-truck text-primary me-1"></i>@lang('sale.shipping') @show_tooltip(__('tooltip.shipping'))
            </span>
            <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none" title="@lang('sale.shipping')"
                data-bs-toggle="modal" data-bs-target="#posShippingModal">
                <span id="shipping_charges_amount" class="fw-bold text-dark">0</span>
                <i class="fas fa-pen small ms-1"></i>
            </button>
            <input type="hidden" name="shipping_details" id="shipping_details"
                value="{{ $posTransaction->shipping_details ?? '' }}" data-default="">
            <input type="hidden" name="shipping_address" id="shipping_address"
                value="{{ $posTransaction->shipping_address ?? '' }}">
            <input type="hidden" name="shipping_status" id="shipping_status"
                value="{{ $posTransaction->shipping_status ?? '' }}">
            <input type="hidden" name="delivered_to" id="delivered_to"
                value="{{ $posTransaction->delivered_to ?? '' }}">
            <input type="hidden" name="shipping_charges" id="shipping_charges"
                value="{{ @num_format($posTransaction->shipping_charges ?? 0.0) }}" data-default="0.00">
        </div>

        @if (in_array('types_of_service', $enabled_modules))
            <div class="flex-fill px-3 py-2 border-end">
                <span class="small text-muted d-block"><i class="fas fa-box text-primary me-1"></i>@lang('lang_v1.packing_charge')</span>
                <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none service_modal_btn">
                    <span id="packing_charge_text" class="fw-bold text-dark">0</span>
                    <i class="fas fa-pen small ms-1"></i>
                </button>
            </div>
        @endif

        @if (!empty($pos_settings['amount_rounding_method']) && $pos_settings['amount_rounding_method'] > 0)
            <div class="flex-fill px-3 py-2 border-end">
                <span class="small text-muted d-block"><i class="fas fa-dollar-sign text-warning me-1"></i>@lang('lang_v1.round_off')</span>
                <span id="round_off_text" class="fw-bold">0</span>
                <input type="hidden" name="round_off_amount" id="round_off_amount" value="0">
            </div>
        @endif
        <div class="d-flex align-items-center justify-content-between gap-3 px-3 py-2 bg-primary-subtle text-start pos-total-payable-box"
            style="min-width: 200px; flex-grow: 1;">
            <span class="fw-semibold text-primary">@lang('sale.total_payable')</span>
            <input type="hidden" name="final_total" id="final_total_input" value="0">
            <span id="total_payable" class="text-dark fs-4 fw-bold text-nowrap">0</span>
        </div>
    </div>
</div>
