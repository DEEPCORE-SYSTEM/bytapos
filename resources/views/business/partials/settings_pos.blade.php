
<div class="pos-tab-content">
    <div class="form-check mb-3">
        <input type="hidden" name="common_settings[pos_show_other_locations_stock]" value="0">
        <input type="checkbox" class="form-check-input" id="pos_show_other_locations_stock"
            name="common_settings[pos_show_other_locations_stock]" value="1"
            {{ !empty($common_settings['pos_show_other_locations_stock']) ? 'checked' : '' }}>
        <label class="form-check-label" for="pos_show_other_locations_stock">Mostrar stock de otras sucursales en el POS</label>
        <div class="form-text">Solo consulta. Cada usuario ve las sucursales a las que tiene acceso o permiso de "ver stock" (Usuarios → Editar). La venta descuenta solo de la sucursal actual.</div>
    </div>

    <h4 class="fs-6 fw-semibold">@lang('business.add_keyboard_shortcuts'):</h4>
    <p class="form-text">@lang('lang_v1.shortcut_help'); @lang('lang_v1.example'): <b>ctrl+shift+b</b>, <b>ctrl+h</b></p>
    <p class="form-text">
        <b>@lang('lang_v1.available_key_names_are'):</b>
        <br> shift, ctrl, alt, backspace, tab, enter, return, capslock, esc, escape, space, pageup, pagedown, end, home, <br>left, up, right, down, ins, del, and plus
    </p>

    <div class="row">
        
        <div class="col-sm-6">
            <table class="table table-sm align-middle table-striped">
                <tr>
                    <th>@lang('business.operations')</th>
                    <th>@lang('business.keyboard_shortcut')</th>
                </tr>
                <tr>
                    <td>{{ __('sale.express_finalize') }}:</td>
                    <td>
                        <input type="text" 
                               name="shortcuts[pos][express_checkout]" 
                               class="form-control form-control-sm" 
                               value="{{ !empty($shortcuts['pos']['express_checkout']) ? $shortcuts['pos']['express_checkout'] : null }}">
                    </td>
                </tr>
                <tr>
                    <td>@lang('sale.finalize'):</td>
                    <td>
                        <input type="text" 
                               name="shortcuts[pos][pay_n_ckeckout]" 
                               class="form-control form-control-sm" 
                               value="{{ !empty($shortcuts['pos']['pay_n_ckeckout']) ? $shortcuts['pos']['pay_n_ckeckout'] : null }}">
                    </td>
                </tr>
                <tr>
                    <td>@lang('sale.draft'):</td>
                    <td>
                        <input type="text" 
                               name="shortcuts[pos][draft]" 
                               class="form-control form-control-sm" 
                               value="{{ !empty($shortcuts['pos']['draft']) ? $shortcuts['pos']['draft'] : null }}">
                    </td>
                </tr>
                <tr>
                    <td>@lang('messages.cancel'):</td>
                    <td>
                        <input type="text" 
                               name="shortcuts[pos][cancel]" 
                               class="form-control form-control-sm" 
                               value="{{ !empty($shortcuts['pos']['cancel']) ? $shortcuts['pos']['cancel'] : null }}">
                    </td>
                </tr>
                <tr>
                    <td>@lang('lang_v1.recent_product_quantity'):</td>
                    <td>
                        <input type="text" 
                               name="shortcuts[pos][recent_product_quantity]" 
                               class="form-control form-control-sm" 
                               value="{{ !empty($shortcuts['pos']['recent_product_quantity']) ? $shortcuts['pos']['recent_product_quantity'] : null }}">
                    </td>
                </tr>
                <tr>
                    <td>@lang('lang_v1.weighing_scale'):</td>
                    <td>
                        <input type="text" 
                               name="shortcuts[pos][weighing_scale]" 
                               class="form-control form-control-sm" 
                               value="{{ !empty($shortcuts['pos']['weighing_scale']) ? $shortcuts['pos']['weighing_scale'] : null }}">
                    </td>
                </tr>
            </table>
        </div>

        
        <div class="col-sm-6">
            <table class="table table-sm align-middle table-striped">
                <tr>
                    <th>@lang('business.operations')</th>
                    <th>@lang('business.keyboard_shortcut')</th>
                </tr>
                <tr>
                    <td>@lang('sale.edit_discount'):</td>
                    <td>
                        <input type="text" 
                               name="shortcuts[pos][edit_discount]" 
                               class="form-control form-control-sm" 
                               value="{{ !empty($shortcuts['pos']['edit_discount']) ? $shortcuts['pos']['edit_discount'] : null }}">
                    </td>
                </tr>
                <tr>
                    <td>@lang('sale.edit_order_tax'):</td>
                    <td>
                        <input type="text" 
                               name="shortcuts[pos][edit_order_tax]" 
                               class="form-control form-control-sm" 
                               value="{{ !empty($shortcuts['pos']['edit_order_tax']) ? $shortcuts['pos']['edit_order_tax'] : null }}">
                    </td>
                </tr>
                <tr>
                    <td>@lang('sale.add_payment_row'):</td>
                    <td>
                        <input type="text" 
                               name="shortcuts[pos][add_payment_row]" 
                               class="form-control form-control-sm" 
                               value="{{ !empty($shortcuts['pos']['add_payment_row']) ? $shortcuts['pos']['add_payment_row'] : null }}">
                    </td>
                </tr>
                <tr>
                    <td>@lang('sale.finalize_payment'):</td>
                    <td>
                        <input type="text" 
                               name="shortcuts[pos][finalize_payment]" 
                               class="form-control form-control-sm" 
                               value="{{ !empty($shortcuts['pos']['finalize_payment']) ? $shortcuts['pos']['finalize_payment'] : null }}">
                    </td>
                </tr>
                <tr>
                    <td>@lang('lang_v1.add_new_product'):</td>
                    <td>
                        <input type="text" 
                               name="shortcuts[pos][add_new_product]" 
                               class="form-control form-control-sm" 
                               value="{{ !empty($shortcuts['pos']['add_new_product']) ? $shortcuts['pos']['add_new_product'] : null }}">
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <div class="row">
        
        <div class="col-sm-12">
            <h4 class="fs-6 fw-semibold">@lang('lang_v1.pos_settings'):</h4>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" 
                               name="pos_settings[disable_pay_checkout]" id="pos_settings_disable_pay_checkout" 
                               value="1" 
                               class="form-check-input input-icheck"
                               {{ $pos_settings['disable_pay_checkout'] ? 'checked' : '' }}>
                    <label class="form-check-label" for="pos_settings_disable_pay_checkout">{{ __('lang_v1.disable_pay_checkout') }}</label>
                </div>
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" 
                               name="pos_settings[disable_draft]" id="pos_settings_disable_draft" 
                               value="1" 
                               class="form-check-input input-icheck"
                               {{ $pos_settings['disable_draft'] ? 'checked' : '' }}>
                    <label class="form-check-label" for="pos_settings_disable_draft">{{ __('lang_v1.disable_draft') }}</label>
                </div>
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="form-check mb-3">
                <input type="checkbox" name="pos_settings[show_all_payment_methods]" value="1"
                    id="show_all_payment_methods" class="form-check-input"
                    @checked(!empty($pos_settings['show_all_payment_methods']))>
                <label class="form-check-label" for="show_all_payment_methods">Mostrar todos los métodos de pago en el POS</label>
                <div class="form-text">Incluye tarjeta, cheque y métodos personalizados habilitados en la sucursal.</div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" 
                               name="pos_settings[disable_express_checkout]" id="pos_settings_disable_express_checkout" 
                               value="1" 
                               class="form-check-input input-icheck"
                               {{ $pos_settings['disable_express_checkout'] ? 'checked' : '' }}>
                    <label class="form-check-label" for="pos_settings_disable_express_checkout">{{ __('lang_v1.disable_express_checkout') }}</label>
                </div>
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" 
                               name="pos_settings[hide_product_suggestion]" id="pos_settings_hide_product_suggestion" 
                               value="1" 
                               class="form-check-input input-icheck"
                               {{ $pos_settings['hide_product_suggestion'] ? 'checked' : '' }}>
                    <label class="form-check-label" for="pos_settings_hide_product_suggestion">{{ __('lang_v1.hide_product_suggestion') }}</label>
                </div>
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" 
                               name="pos_settings[hide_recent_trans]" id="pos_settings_hide_recent_trans" 
                               value="1" 
                               class="form-check-input input-icheck"
                               {{ $pos_settings['hide_recent_trans'] ? 'checked' : '' }}>
                    <label class="form-check-label" for="pos_settings_hide_recent_trans">{{ __('lang_v1.hide_recent_trans') }}</label>
                </div>
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" 
                               name="pos_settings[disable_discount]" id="pos_settings_disable_discount" 
                               value="1" 
                               class="form-check-input input-icheck"
                               {{ $pos_settings['disable_discount'] ? 'checked' : '' }}>
                    <label class="form-check-label" for="pos_settings_disable_discount">{{ __('lang_v1.disable_discount') }}</label>
                </div>
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" 
                               name="pos_settings[disable_order_tax]" id="pos_settings_disable_order_tax" 
                               value="1" 
                               class="form-check-input input-icheck"
                               {{ $pos_settings['disable_order_tax'] ? 'checked' : '' }}>
                    <label class="form-check-label" for="pos_settings_disable_order_tax">{{ __('lang_v1.disable_order_tax') }}</label>
                </div>
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" 
                               name="pos_settings[is_pos_subtotal_editable]" id="pos_settings_is_pos_subtotal_editable" 
                               value="1" 
                               class="form-check-input input-icheck"
                               {{ empty($pos_settings['is_pos_subtotal_editable']) ? '' : 'checked' }}>
                    <label class="form-check-label" for="pos_settings_is_pos_subtotal_editable">{{ __('lang_v1.subtotal_editable') }}</label>
                    @show_tooltip(__('lang_v1.subtotal_editable_help_text'))
                </div>
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" 
                               name="pos_settings[disable_suspend]" id="pos_settings_disable_suspend" 
                               value="1" 
                               class="form-check-input input-icheck"
                               {{ empty($pos_settings['disable_suspend']) ? '' : 'checked' }}>
                    <label class="form-check-label" for="pos_settings_disable_suspend">{{ __('lang_v1.disable_suspend_sale') }}</label>
                </div>
            </div>
        </div>

        <div class="clearfix"></div>

        
        <div class="col-sm-6">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" 
                               name="pos_settings[enable_transaction_date]" id="pos_settings_enable_transaction_date" 
                               value="1" 
                               class="form-check-input input-icheck"
                               {{ empty($pos_settings['enable_transaction_date']) ? '' : 'checked' }}>
                    <label class="form-check-label" for="pos_settings_enable_transaction_date">{{ __('lang_v1.enable_pos_transaction_date') }}</label>
                </div>
            </div>
        </div>

        
        <div class="col-sm-6">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" 
                               name="pos_settings[inline_service_staff]" id="pos_settings_inline_service_staff" 
                               value="1" 
                               class="form-check-input input-icheck"
                               {{ !empty($pos_settings['inline_service_staff']) ? 'checked' : '' }}>
                    <label class="form-check-label" for="pos_settings_inline_service_staff">{{ __('lang_v1.enable_service_staff_in_product_line') }}</label>
                    @show_tooltip(__('lang_v1.inline_service_staff_tooltip'))
                </div>
            </div>
        </div>

        <div class="clearfix"></div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" 
                               name="pos_settings[is_service_staff_required]" id="pos_settings_is_service_staff_required" 
                               value="1" 
                               class="form-check-input input-icheck"
                               {{ empty($pos_settings['is_service_staff_required']) ? '' : 'checked' }}>
                    <label class="form-check-label" for="pos_settings_is_service_staff_required">{{ __('lang_v1.is_service_staff_required') }}</label>
                </div>
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" 
                               name="pos_settings[disable_credit_sale_button]" id="pos_settings_disable_credit_sale_button" 
                               value="1" 
                               class="form-check-input input-icheck"
                               {{ empty($pos_settings['disable_credit_sale_button']) ? '' : 'checked' }}>
                    <label class="form-check-label" for="pos_settings_disable_credit_sale_button">{{ __('lang_v1.disable_credit_sale_button') }}</label>
                    @show_tooltip(__('lang_v1.show_credit_sale_btn_help'))
                </div>
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" 
                               name="pos_settings[enable_weighing_scale]" id="pos_settings_enable_weighing_scale" 
                               value="1" 
                               class="form-check-input input-icheck"
                               {{ empty($pos_settings['enable_weighing_scale']) ? '' : 'checked' }}>
                    <label class="form-check-label" for="pos_settings_enable_weighing_scale">{{ __('lang_v1.enable_weighing_scale') }}</label>
                </div>
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" 
                               name="pos_settings[show_invoice_scheme]" id="pos_settings_show_invoice_scheme" 
                               value="1" 
                               class="form-check-input input-icheck"
                               {{ empty($pos_settings['show_invoice_scheme']) ? '' : 'checked' }}>
                    <label class="form-check-label" for="pos_settings_show_invoice_scheme">{{ __('lang_v1.show_invoice_scheme') }}</label>
                </div>
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" 
                               name="pos_settings[show_invoice_layout]" id="pos_settings_show_invoice_layout" 
                               value="1" 
                               class="form-check-input input-icheck"
                               {{ !empty($pos_settings['show_invoice_layout']) ? 'checked' : '' }}>
                    <label class="form-check-label" for="pos_settings_show_invoice_layout">{{ __('lang_v1.show_invoice_layout') }}</label>
                </div>
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" 
                               name="pos_settings[print_on_suspend]" id="pos_settings_print_on_suspend" 
                               value="1" 
                               class="form-check-input input-icheck"
                               {{ !empty($pos_settings['print_on_suspend']) ? 'checked' : '' }}>
                    <label class="form-check-label" for="pos_settings_print_on_suspend">{{ __('lang_v1.print_on_suspend') }}</label>
                </div>
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" 
                               name="pos_settings[show_pricing_on_product_sugesstion]" id="pos_settings_show_pricing_on_product_sugesstion" 
                               value="1" 
                               class="form-check-input input-icheck"
                               {{ !empty($pos_settings['show_pricing_on_product_sugesstion']) ? 'checked' : '' }}>
                    <label class="form-check-label" for="pos_settings_show_pricing_on_product_sugesstion">{{ __('lang_v1.show_pricing_on_product_sugesstion') }}</label>
                </div>
            </div>
        </div>
    </div>

    <hr>

    
    <div class="row">
        <div class="col-md-12">
            <div class="mb-3">
                <label for="cash_denominations" class="form-label">{{ __('lang_v1.cash_denominations') }}:</label>
                <input type="text" 
                       name="pos_settings[cash_denominations]" 
                       id="cash_denominations" 
                       class="form-control form-control-sm" 
                       value="{{ isset($pos_settings['cash_denominations']) ? $pos_settings['cash_denominations'] : null }}">
                <p class="form-text">{{ __('lang_v1.cash_denominations_help') }}</p>
            </div>
        </div>
    </div>

    <hr>

    
    @include('business.partials.settings_weighing_scale')
</div>
