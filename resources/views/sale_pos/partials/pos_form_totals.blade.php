@php
    $posTransaction = $transaction ?? null;
@endphp
<div class="pos_form_totals border rounded-3 bg-white mb-2 overflow-hidden shadow-sm">
    {{-- Una sola fila: descuento, impuesto y total. En celular los conceptos se
         muestran con icono (texto en el title); en PC con su etiqueta. --}}
    <div class="d-flex flex-nowrap align-items-stretch text-center">

        @if ($is_discount_enabled || $is_rp_enabled)
            <div class="pos-tot-item px-2 px-md-3 py-2 border-end d-flex flex-column justify-content-center">
                <span class="small text-muted d-none d-md-block">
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
                        title="@lang('sale.edit_discount')" aria-label="@lang('sale.edit_discount')" data-bs-toggle="modal" data-bs-target="#posEditDiscountModal">
                        <i class="fas fa-percent text-warning me-1 d-md-none" aria-hidden="true"></i>
                        <span id="total_discount" class="fw-bold text-dark">0</span>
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

        <div class="pos-tot-item px-2 px-md-3 py-2 border-end flex-column justify-content-center @if ($pos_settings['disable_order_tax'] != 0) d-none @else d-flex @endif">
            <span class="small text-muted d-none d-md-block">
                <i class="fas fa-receipt text-primary me-1"></i>@lang('sale.order_tax') @show_tooltip(__('tooltip.sale_tax'))
            </span>
            <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none" id="pos-edit-tax"
                title="@lang('sale.edit_order_tax')" aria-label="@lang('sale.edit_order_tax')" data-bs-toggle="modal" data-bs-target="#posEditOrderTaxModal">
                <i class="fas fa-receipt text-primary me-1 d-md-none" aria-hidden="true"></i>
                <span id="order_tax" class="fw-bold text-dark">{{ $posTransaction->tax_amount ?? 0 }}</span>
            </button>
            <input type="hidden" name="tax_rate_id" id="tax_rate_id"
                value="{{ $posTransaction->tax_id ?? $business_details->default_sales_tax }}"
                data-default="{{ $business_details->default_sales_tax }}">
            <input type="hidden" name="tax_calculation_amount" id="tax_calculation_amount"
                value="{{ @num_format($posTransaction->tax->amount ?? $business_details->tax_calculation_amount) }}"
                data-default="{{ $business_details->tax_calculation_amount }}">
        </div>

        {{-- Transporte: sin cuadro visible (no se usa en mostrador). Se conservan
             los campos ocultos porque el cálculo del total los lee (valor 0). --}}
        <div class="d-none">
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
            <div class="pos-tot-item px-2 px-md-3 py-2 border-end d-flex flex-column justify-content-center">
                <span class="small text-muted d-none d-md-block"><i class="fas fa-box text-primary me-1"></i>@lang('lang_v1.packing_charge')</span>
                <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none service_modal_btn" title="@lang('lang_v1.packing_charge')">
                    <i class="fas fa-box text-primary me-1 d-md-none" aria-hidden="true"></i>
                    <span id="packing_charge_text" class="fw-bold text-dark">0</span>
                </button>
            </div>
        @endif

        @if (!empty($pos_settings['amount_rounding_method']) && $pos_settings['amount_rounding_method'] > 0)
            <div class="pos-tot-item px-2 px-md-3 py-2 border-end d-flex flex-column justify-content-center" title="@lang('lang_v1.round_off')">
                <span class="small text-muted d-none d-md-block"><i class="fas fa-dollar-sign text-warning me-1"></i>@lang('lang_v1.round_off')</span>
                <span><i class="fas fa-dollar-sign text-warning me-1 d-md-none" aria-hidden="true"></i><span id="round_off_text" class="fw-bold">0</span></span>
                <input type="hidden" name="round_off_amount" id="round_off_amount" value="0">
            </div>
        @endif
        <div class="d-flex align-items-center justify-content-end gap-2 px-2 px-md-3 py-2 bg-primary-subtle pos-total-payable-box"
            style="flex: 1 1 auto; min-width: 0;">
            <span class="fw-semibold text-primary text-nowrap"><span class="d-md-none">@lang('sale.total')</span><span class="d-none d-md-inline">@lang('sale.total_payable')</span></span>
            <input type="hidden" name="final_total" id="final_total_input" value="0">
            <span id="total_payable" class="text-dark fs-4 fw-bold text-nowrap">0</span>
        </div>
    </div>
</div>
