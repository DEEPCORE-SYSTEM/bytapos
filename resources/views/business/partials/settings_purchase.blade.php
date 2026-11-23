
<div class="pos-tab-content">
    <div class="row">
        
        @if(!config('constants.disable_purchase_in_other_currency', true))

            
            <div class="col-sm-4">
                <div class="mb-3">
                    <div class="form-check">
                        <input class="form-check-input input-icheck" type="checkbox" name="purchase_in_diff_currency" value="1"
                            {{ $business->purchase_in_diff_currency ? 'checked' : '' }} id="purchase_in_diff_currency">
                        <label class="form-check-label" for="purchase_in_diff_currency">
                            {{ __('purchase.allow_purchase_different_currency') }}
                        </label>
                        @show_tooltip(__('tooltip.purchase_different_currency'))
                    </div>
                </div>
            </div>

            
            <div class="col-sm-4 {{ $business->purchase_in_diff_currency != 1 ? 'd-none' : '' }}" id="settings_purchase_currency_div">
                <div class="mb-3">
                    <label for="purchase_currency_id" class="form-label">{{ __('purchase.purchase_currency') }}:</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text">
                            <i class="fas fa-money-bill-alt"></i>
                        </span>
                        <select name="purchase_currency_id" id="purchase_currency_id" class="form-select form-select-sm" required
                            {{ $business->purchase_in_diff_currency != 1 ? 'disabled' : '' }}>
                            <option value="">{{ __('business.currency') }}</option>
                            @foreach($currencies as $key => $currency)
                                <option value="{{ $key }}" {{ $business->purchase_currency_id == $key ? 'selected' : '' }}>
                                    {{ $currency }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            
            <div class="col-sm-4 {{ $business->purchase_in_diff_currency != 1 ? 'd-none' : '' }}" id="settings_currency_exchange_div">
                <div class="mb-3">
                    <label for="p_exchange_rate" class="form-label">{{ __('purchase.p_exchange_rate') }}:</label>
                    @show_tooltip(__('tooltip.currency_exchange_factor'))
                    <div class="input-group input-group-sm">
                        <span class="input-group-text">
                            <i class="fa fa-info"></i>
                        </span>
                        <input type="number" name="p_exchange_rate" id="p_exchange_rate"
                            class="form-control form-control-sm" placeholder="{{ __('business.p_exchange_rate') }}"
                            value="{{ $business->p_exchange_rate }}" required step="0.001"
                            {{ $business->purchase_in_diff_currency != 1 ? 'disabled' : '' }}>
                    </div>
                </div>
            </div>

        @endif

        <div class="clearfix"></div>

        
        <div class="col-sm-6">
            <div class="mb-3">
                    <div class="form-check">
                        <input class="form-check-input input-icheck" type="checkbox" name="enable_editing_product_from_purchase"
                            id="enable_editing_product_from_purchase" value="1"
                            {{ $business->enable_editing_product_from_purchase ? 'checked' : '' }}>
                        <label class="form-check-label" for="enable_editing_product_from_purchase">
                            {{ __('lang_v1.enable_editing_product_from_purchase') }}
                        </label>
                    @show_tooltip(__('lang_v1.enable_updating_product_price_tooltip'))
                </div>
            </div>
        </div>

        
        <div class="col-sm-6">
            <div class="mb-3">
                    <div class="form-check">
                        <input class="form-check-input input-icheck" type="checkbox" name="enable_purchase_status" value="1"
                            {{ $business->enable_purchase_status ? 'checked' : '' }} id="enable_purchase_status">
                        <label class="form-check-label" for="enable_purchase_status">
                            {{ __('lang_v1.enable_purchase_status') }}
                        </label>
                    @show_tooltip(__('lang_v1.tooltip_enable_purchase_status'))
                </div>
            </div>
        </div>

        <div class="clearfix"></div>

        
        <div class="col-sm-6">
            <div class="mb-3">
                    <div class="form-check">
                        <input class="form-check-input input-icheck" type="checkbox" name="enable_lot_number" value="1"
                            {{ $business->enable_lot_number ? 'checked' : '' }} id="enable_lot_number">
                        <label class="form-check-label" for="enable_lot_number">
                            {{ __('lang_v1.enable_lot_number') }}
                        </label>
                    @show_tooltip(__('lang_v1.tooltip_enable_lot_number'))
                </div>
            </div>
        </div>

        
        <div class="col-sm-6">
            <div class="mb-3">
                    <div class="form-check">
                        <input class="form-check-input input-icheck" type="checkbox" name="common_settings[enable_purchase_order]"
                            value="1" {{ !empty($common_settings['enable_purchase_order']) ? 'checked' : '' }}
                            id="enable_purchase_order">
                        <label class="form-check-label" for="enable_purchase_order">
                            {{ __('lang_v1.enable_purchase_order') }}
                        </label>
                    @show_tooltip(__('lang_v1.purchase_order_help_text'))
                </div>
            </div>
        </div>

    </div>
</div>
