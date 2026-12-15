
<div class="pos-tab-content">
    <div class="form-check mb-3">
        <input type="hidden" name="common_settings[enable_product_equivalences]" value="0">
        <input type="checkbox" class="form-check-input" id="enable_product_equivalences"
            name="common_settings[enable_product_equivalences]" value="1"
            {{ !empty($common_settings['enable_product_equivalences']) ? 'checked' : '' }}>
        <label class="form-check-label" for="enable_product_equivalences">Habilitar equivalencias de productos</label>
        <div class="form-text">Agrupa productos intercambiables. Cada código conserva sus precios y existencias. Al desactivar, los grupos se conservan.</div>
    </div>
    <div class="row">
        
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="sku_prefix" class="form-label">{{ __('business.sku_prefix') }}:</label>
                <input type="text" name="sku_prefix" id="sku_prefix" class="form-control form-control-sm text-uppercase"
                    value="{{ $business->sku_prefix }}">
            </div>
        </div>

        
        <div class="col-sm-4">
            <label for="enable_product_expiry" class="form-label">{{ __('product.enable_product_expiry') }}:</label>
            @show_tooltip(__('lang_v1.tooltip_enable_expiry'))

            <div class="input-group input-group-sm">
                <span class="input-group-text">
                    <input class="form-check-input" type="checkbox" name="enable_product_expiry" id="enable_product_expiry" value="1"
                        {{ $business->enable_product_expiry ? 'checked' : '' }}>
                </span>

                <select class="form-select form-select-sm" id="expiry_type" name="expiry_type"
                    {{ !$business->enable_product_expiry ? 'disabled' : '' }}>
                    <option value="add_expiry" {{ $business->expiry_type == 'add_expiry' ? 'selected' : '' }}>
                        {{ __('lang_v1.add_expiry') }}
                    </option>
                    <option value="add_manufacturing"
                        {{ $business->expiry_type == 'add_manufacturing' ? 'selected' : '' }}>
                        {{ __('lang_v1.add_manufacturing_auto_expiry') }}
                    </option>
                </select>
            </div>
        </div>

        
        <div class="col-sm-4 {{ !$business->enable_product_expiry ? 'd-none' : '' }}" id="on_expiry_div">
            <div class="mb-3">
                <label for="on_product_expiry" class="form-label">{{ __('lang_v1.on_product_expiry') }}:</label>
                @show_tooltip(__('lang_v1.tooltip_on_product_expiry'))
                <div class="row g-2">
                    <div class="col-7">
                    <select name="on_product_expiry" id="on_product_expiry" class="form-select form-select-sm">
                        <option value="keep_selling"
                            {{ $business->on_product_expiry == 'keep_selling' ? 'selected' : '' }}>
                            {{ __('lang_v1.keep_selling') }}
                        </option>
                        <option value="stop_selling"
                            {{ $business->on_product_expiry == 'stop_selling' ? 'selected' : '' }}>
                            {{ __('lang_v1.stop_selling') }}
                        </option>
                    </select>
                    </div>

                    @php
                    $disabled = !$business->enable_product_expiry || $business->on_product_expiry == 'keep_selling' ? 'disabled' : '';
                    @endphp

                    <div class="col-5">
                        <input type="number" name="stop_selling_before" id="stop_selling_before"
                            class="form-control form-control-sm" placeholder="stop n days before"
                            {{ $disabled }} required value="{{ $business->stop_selling_before }}">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" name="enable_brand" id="enable_brand" value="1" class="form-check-input input-icheck"
                        {{ $business->enable_brand ? 'checked' : '' }}>
                    <label class="form-check-label" for="enable_brand">{{ __('lang_v1.enable_brand') }}</label>
                </div>
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" name="enable_category" id="enable_category" value="1"
                        class="form-check-input input-icheck" {{ $business->enable_category ? 'checked' : '' }}>
                    <label class="form-check-label" for="enable_category">{{ __('lang_v1.enable_category') }}</label>
                </div>
            </div>
        </div>

        
        <div class="col-sm-4 enable_sub_category {{ $business->enable_category != 1 ? 'd-none' : '' }}">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" name="enable_sub_category" id="enable_sub_category" value="1"
                        class="form-check-input input-icheck" {{ $business->enable_sub_category ? 'checked' : '' }}
                        {{ $business->enable_category != 1 ? 'disabled' : '' }}>
                    <label class="form-check-label" for="enable_sub_category">{{ __('lang_v1.enable_sub_category') }}</label>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" name="enable_price_tax" id="enable_price_tax" value="1" class="form-check-input input-icheck"
                        {{ $business->enable_price_tax ? 'checked' : '' }}>
                    <label class="form-check-label" for="enable_price_tax">{{ __('lang_v1.enable_price_tax') }}</label>
                </div>
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="default_unit" class="form-label">{{ __('lang_v1.default_unit') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-balance-scale"></i>
                    </span>
                    <select name="default_unit" id="default_unit" class="form-select form-select-sm">
                        @foreach($units_dropdown as $key => $value)
                        <option value="{{ $key }}" {{ $business->default_unit == $key ? 'selected' : '' }}>
                            {{ $value }}
                        </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" name="enable_sub_units" id="enable_sub_units" value="1" class="form-check-input input-icheck"
                        {{ $business->enable_sub_units ? 'checked' : '' }}>
                    <label class="form-check-label" for="enable_sub_units">{{ __('lang_v1.enable_sub_units') }}</label>
                    @show_tooltip(__('lang_v1.sub_units_tooltip'))
                </div>
            </div>
        </div>

        <div class="clearfix"></div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" name="enable_racks" id="enable_racks" value="1" class="form-check-input input-icheck"
                        {{ $business->enable_racks ? 'checked' : '' }}>
                    <label class="form-check-label" for="enable_racks">{{ __('lang_v1.enable_racks') }}</label>
                    @show_tooltip(__('lang_v1.tooltip_enable_racks'))
                </div>
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" name="enable_row" id="enable_row" value="1" class="form-check-input input-icheck"
                        {{ $business->enable_row ? 'checked' : '' }}>
                    <label class="form-check-label" for="enable_row">{{ __('lang_v1.enable_row') }}</label>
                </div>
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" name="enable_position" id="enable_position" value="1" class="form-check-input input-icheck"
                        {{ $business->enable_position ? 'checked' : '' }}>
                    <label class="form-check-label" for="enable_position">{{ __('lang_v1.enable_position') }}</label>
                </div>
            </div>
        </div>

        <div class="clearfix"></div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" name="common_settings[enable_product_warranty]" id="enable_product_warranty"
                        value="1" class="form-check-input input-icheck"
                        {{ !empty($common_settings['enable_product_warranty']) ? 'checked' : '' }}>
                    <label class="form-check-label" for="enable_product_warranty">{{ __('lang_v1.enable_product_warranty') }}</label>
                </div>
            </div>
        </div>
    </div>
</div>
