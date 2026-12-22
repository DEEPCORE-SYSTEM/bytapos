@php
    $is_mobile = isMobile();
@endphp
<div class="pos-form-actions">
    <div class="container-fluid px-2 px-md-3">
        @include('sale_pos.partials.pos_form_totals')
        <div class="d-flex flex-wrap align-items-center gap-1 gap-md-2 pos-action-buttons-wrap">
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
            {{-- Venta a crédito: solo si está habilitada en Configuración > POS y
                 el cliente tiene un límite de crédito definido (> 0). pos.js lo
                 muestra u oculta al cambiar de cliente. --}}
            @if (!empty($pos_settings['enable_credit_sale_button']))
                @php
                    $initial_credit_limit = isset($transaction)
                        ? optional($transaction->contact)->credit_limit
                        : ($walk_in_customer['credit_limit'] ?? null);
                @endphp
                <input type="hidden" name="is_credit_sale" value="0" id="is_credit_sale">
                <button type="button" id="pos-credit-sale"
                    class="btn btn-outline-primary rounded-2 d-print-none pos-express-finalize btn-sm px-2 px-md-3 @if (!((float) $initial_credit_limit > 0)) d-none @endif"
                    data-pay_method="credit_sale" title="@lang('lang_v1.tooltip_credit_sale')">
                    <i class="fas fa-check" aria-hidden="true"></i> <span class="btn-text">@lang('lang_v1.credit_sale')</span>
                </button>
            @endif
            <button type="button"
                class="btn btn-outline-dark rounded-2 d-print-none @if ($pos_settings['disable_pay_checkout'] != 0) d-none @endif btn-sm px-2 px-md-3"
                id="pos-finalize" title="@lang('lang_v1.tooltip_checkout_multi_pay')">
                <i class="fas fa-money-check-alt me-1" aria-hidden="true"></i><span class="btn-text">@lang('lang_v1.checkout_multi_pay')</span>
            </button>
            {{-- Cobro rápido en efectivo (el más usado), junto a Pago múltiple --}}
            <button type="button" id="pos-cash-main"
                class="btn btn-success rounded-2 d-print-none @if ($pos_settings['disable_express_checkout'] != 0 || !array_key_exists('cash', $payment_types)) d-none @endif pos-express-finalize btn-sm px-2 px-md-3 fw-semibold"
                data-pay_method="cash" title="@lang('tooltip.express_checkout')">
                <i class="fas fa-money-bill-alt me-1" aria-hidden="true"></i><span class="btn-text">@lang('lang_v1.pos_charge_cash')</span>
            </button>
            @if (empty($edit))
                <button type="button"
                    class="btn btn-outline-danger rounded-2 btn-sm px-2 px-md-3"
                    id="pos-cancel"> <i class="fas fa-window-close"></i> <span class="btn-text">@lang('sale.cancel')</span></button>
            @else
                <button type="button"
                    class="btn btn-outline-danger rounded-2 d-none btn-sm px-2 px-md-3"
                    id="pos-delete"> <i class="fas fa-trash-alt"></i> <span class="btn-text">@lang('messages.delete')</span></button>
            @endif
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
// Celular/tablet: la lista de productos ocupa todo el alto libre hasta esta
// barra fija. Va aquí (no en pos.js) para ejecutarse antes del primer dibujo
// y evitar que la lista aparezca corta y luego salte. pos.js lo recalcula al
// girar o redimensionar.
window.fitPosProductList = function () {
    var list = document.querySelector('.pos_product_div');
    var section = document.querySelector('.pos-content-section');
    var bar = document.querySelector('.pos-form-actions');
    if (!list || !section || !bar) return;
    var props = ['height', 'min-height', 'max-height'];
    if (window.innerWidth >= 992) {
        if (list.dataset.posFit) {
            props.forEach(function (p) { list.style.removeProperty(p); });
            section.style.removeProperty('padding-bottom');
            delete list.dataset.posFit;
            window.dispatchEvent(new Event('resize'));
        }
        return;
    }
    list.dataset.posFit = '1';
    section.style.setProperty('padding-bottom', bar.offsetHeight + 8 + 'px', 'important');
    var minHeight = 200;
    list.style.setProperty('min-height', '0', 'important');
    list.style.setProperty('max-height', 'none', 'important');
    list.style.setProperty('height', minHeight + 'px', 'important');
    var footer = document.querySelector('footer');
    // El pie aún no existe en la primera llamada: se estima su alto.
    var footerHeight = footer ? footer.offsetHeight : 24;
    var used = section.getBoundingClientRect().bottom + window.scrollY + footerHeight;
    var free = window.innerHeight - used;
    list.style.setProperty('height', Math.max(minHeight, minHeight + free) + 'px', 'important');
};
window.fitPosProductList();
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
