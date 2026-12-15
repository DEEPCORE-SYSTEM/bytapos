@php
    $is_mobile = isMobile();
@endphp
<div class="pos-form-actions">
    <div class="container-fluid px-2 px-md-3">
        @include('sale_pos.partials.pos_form_totals')
        <div class="d-flex flex-wrap align-items-center gap-1 gap-md-2 pos-action-buttons-wrap">
            @if(app(\App\Services\ProductEquivalenceService::class)->enabled((int) session('user.business_id')))
                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#equivalences-modal">
                    <i class="fas fa-exchange-alt"></i> Equivalentes
                </button>
            @endif

            <button type="button"
                class="btn btn-outline-secondary rounded-2 @if ($pos_settings['disable_draft'] != 0) d-none @endif btn-sm px-2 px-md-3"
                id="pos-draft"><i class="fas fa-edit"></i> <span class="btn-text">@lang('sale.draft')</span></button>
            <button type="button"
                class="btn btn-outline-warning rounded-2 btn-sm px-2 px-md-3"
                id="pos-quotation"><i class="fas fa-edit"></i> <span class="btn-text">@lang('lang_v1.quotation')</span></button>
            @if (empty($pos_settings['disable_suspend']))
                <button type="button"
                    class="btn btn-outline-danger rounded-2 d-print-none pos-express-finalize btn-sm px-2 px-md-3"
                    data-pay_method="suspend" title="@lang('lang_v1.tooltip_suspend')">
                    <i class="fas fa-pause" aria-hidden="true"></i>
                    <span class="btn-text">@lang('lang_v1.suspend')</span>
                </button>
            @endif
            @if (empty($pos_settings['disable_credit_sale_button']))
                <input type="hidden" name="is_credit_sale" value="0" id="is_credit_sale">
                <button type="button"
                    class="btn btn-outline-primary rounded-2 d-print-none pos-express-finalize btn-sm px-2 px-md-3"
                    data-pay_method="credit_sale" title="@lang('lang_v1.tooltip_credit_sale')">
                    <i class="fas fa-check" aria-hidden="true"></i> <span class="btn-text">@lang('lang_v1.credit_sale')</span>
                </button>
            @endif
            @if(!empty($pos_settings['show_all_payment_methods']) && isset($payment_types['card']))
            <button type="button"
                class="btn btn-outline-danger rounded-2 d-print-none pos-express-finalize btn-sm px-2 px-md-3"
                data-pay_method="card" title="@lang('lang_v1.tooltip_express_checkout_card')">
                <i class="fas fa-credit-card" aria-hidden="true"></i> <span class="btn-text">@lang('lang_v1.express_checkout_card')</span>
            </button>
            @endif
            <button type="button"
                class="btn btn-outline-dark rounded-2 d-print-none @if ($pos_settings['disable_pay_checkout'] != 0) d-none @endif btn-sm px-2 px-md-3"
                id="pos-finalize" title="@lang('lang_v1.tooltip_checkout_multi_pay')">
                <i class="fas fa-money-check-alt me-1" aria-hidden="true"></i><span class="btn-text">@lang('lang_v1.checkout_multi_pay')</span>
            </button>
            <button type="button"
                class="btn btn-outline-success rounded-2 d-print-none @if ($pos_settings['disable_express_checkout'] != 0 || !array_key_exists('cash', $payment_types)) d-none @endif pos-express-finalize btn-sm px-2 px-md-3"
                data-pay_method="cash" title="@lang('tooltip.express_checkout')"> <i class="fas fa-money-bill-alt"
                    aria-hidden="true"></i> <span class="btn-text">@lang('lang_v1.express_checkout_cash')</span></button>
            @if (empty($edit))
                <button type="button"
                    class="btn btn-outline-danger rounded-2 btn-sm px-2 px-md-3"
                    id="pos-cancel"> <i class="fas fa-window-close"></i> <span class="btn-text">@lang('sale.cancel')</span></button>
            @else
                <button type="button"
                    class="btn btn-outline-danger rounded-2 d-none btn-sm px-2 px-md-3"
                    id="pos-delete"> <i class="fas fa-trash-alt"></i> <span class="btn-text">@lang('messages.delete')</span></button>
            @endif
            <button type="button"
                class="btn btn-primary rounded-2 d-print-none ms-md-auto btn-sm px-3 px-md-5 fw-bold"
                id="pos-charge" title="@lang('sale.finalize_payment')">
                <i class="fas fa-credit-card me-1" aria-hidden="true"></i>COBRAR
            </button>
            @if (!isset($pos_settings['hide_recent_trans']) || $pos_settings['hide_recent_trans'] == 0)
                <button type="button"
                    class="btn btn-outline-primary rounded-2 btn-sm px-2 px-md-3"
                    data-bs-toggle="modal" data-bs-target="#recent_transactions_modal" id="recent-transactions"> <i
                        class="fas fa-clock"></i> <span class="btn-text">@lang('lang_v1.recent_transactions')</span></button>
            @endif
        </div>
    </div>
</div>
<script>
document.addEventListener('click', function (event) {
    if (event.target.closest('#pos-charge')) {
        document.getElementById('pos-finalize')?.click();
    }
});
</script>
@if (isset($transaction))
    @include('sale_pos.partials.edit_discount_modal', [
        'sales_discount' => $transaction->discount_amount,
        'discount_type' => $transaction->discount_type,
        'rp_redeemed' => $transaction->rp_redeemed,
        'rp_redeemed_amount' => $transaction->rp_redeemed_amount,
        'max_available' => !empty($redeem_details['points']) ? $redeem_details['points'] : 0,
    ])
@else
    @include('sale_pos.partials.edit_discount_modal', [
        'sales_discount' => $business_details->default_sales_discount,
        'discount_type' => 'percentage',
        'rp_redeemed' => 0,
        'rp_redeemed_amount' => 0,
        'max_available' => 0,
    ])
@endif
@if (isset($transaction))
    @include('sale_pos.partials.edit_order_tax_modal', ['selected_tax' => $transaction->tax_id])
@else
    @include('sale_pos.partials.edit_order_tax_modal', [
        'selected_tax' => $business_details->default_sales_tax,
    ])
@endif
@include('sale_pos.partials.edit_shipping_modal')
