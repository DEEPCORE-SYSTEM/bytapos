
<div class="pos-tab-content">

    
    <div class="row border rounded bg-body-tertiary">
        <div class="col-sm-4">
            <div class="mb-3">
                <div class="form-check">
                    <input class="form-check-input input-icheck" type="checkbox" name="enable_rp" value="1"
                        {{ $business->enable_rp ? 'checked' : '' }} id="enable_rp">
                    <label class="form-check-label" for="enable_rp">
                        {{ __('lang_v1.enable_rp') }}
                    </label>
                </div>
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="rp_name" class="form-label">{{ __('lang_v1.rp_name') }}:</label>
                <input type="text" name="rp_name" id="rp_name"
                    class="form-control form-control-sm" placeholder="{{ __('lang_v1.rp_name') }}"
                    value="{{ $business->rp_name }}">
            </div>
        </div>
    </div>

    
    <div class="row border rounded bg-body-tertiary">
        <div class="col-sm-12">
            <h4 class="fs-6 fw-semibold">{{ __('lang_v1.earning_points_setting') }}:</h4>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="amount_for_unit_rp" class="form-label">
                    {{ __('lang_v1.amount_for_unit_rp') }}:
                </label>
                @show_tooltip(__('lang_v1.amount_for_unit_rp_tooltip'))
                <input type="text" name="amount_for_unit_rp" id="amount_for_unit_rp"
                    class="form-control form-control-sm input_number" placeholder="{{ __('lang_v1.amount_for_unit_rp') }}"
                    value="{{ number_format($business->amount_for_unit_rp, 2) }}">
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="min_order_total_for_rp" class="form-label">
                    {{ __('lang_v1.min_order_total_for_rp') }}:
                </label>
                @show_tooltip(__('lang_v1.min_order_total_for_rp_tooltip'))
                <input type="text" name="min_order_total_for_rp" id="min_order_total_for_rp"
                    class="form-control form-control-sm input_number" placeholder="{{ __('lang_v1.min_order_total_for_rp') }}"
                    value="{{ number_format($business->min_order_total_for_rp, 2) }}">
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="max_rp_per_order" class="form-label">
                    {{ __('lang_v1.max_rp_per_order') }}:
                </label>
                @show_tooltip(__('lang_v1.max_rp_per_order_tooltip'))
                <input type="number" name="max_rp_per_order" id="max_rp_per_order"
                    class="form-control form-control-sm" placeholder="{{ __('lang_v1.max_rp_per_order') }}"
                    value="{{ $business->max_rp_per_order }}">
            </div>
        </div>
    </div>

    
    <div class="row border rounded bg-body-tertiary">
        <div class="col-sm-12">
            <h4 class="fs-6 fw-semibold">{{ __('lang_v1.redeem_points_setting') }}:</h4>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="redeem_amount_per_unit_rp" class="form-label">
                    {{ __('lang_v1.redeem_amount_per_unit_rp') }}:
                </label>
                @show_tooltip(__('lang_v1.redeem_amount_per_unit_rp_tooltip'))
                <input type="text" name="redeem_amount_per_unit_rp" id="redeem_amount_per_unit_rp"
                    class="form-control form-control-sm input_number" placeholder="{{ __('lang_v1.redeem_amount_per_unit_rp') }}"
                    value="{{ number_format($business->redeem_amount_per_unit_rp, 2) }}">
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="min_order_total_for_redeem" class="form-label">
                    {{ __('lang_v1.min_order_total_for_redeem') }}:
                </label>
                @show_tooltip(__('lang_v1.min_order_total_for_redeem_tooltip'))
                <input type="text" name="min_order_total_for_redeem" id="min_order_total_for_redeem"
                    class="form-control form-control-sm input_number" placeholder="{{ __('lang_v1.min_order_total_for_redeem') }}"
                    value="{{ number_format($business->min_order_total_for_redeem, 2) }}">
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="min_redeem_point" class="form-label">
                    {{ __('lang_v1.min_redeem_point') }}:
                </label>
                @show_tooltip(__('lang_v1.min_redeem_point_tooltip'))
                <input type="number" name="min_redeem_point" id="min_redeem_point"
                    class="form-control form-control-sm" placeholder="{{ __('lang_v1.min_redeem_point') }}"
                    value="{{ $business->min_redeem_point }}">
            </div>
        </div>

        <div class="clearfix"></div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="max_redeem_point" class="form-label">
                    {{ __('lang_v1.max_redeem_point') }}:
                </label>
                @show_tooltip(__('lang_v1.max_redeem_point_tooltip'))
                <input type="number" name="max_redeem_point" id="max_redeem_point"
                    class="form-control form-control-sm" placeholder="{{ __('lang_v1.max_redeem_point') }}"
                    value="{{ $business->max_redeem_point }}">
            </div>
        </div>

        
        <div class="col-sm-6">
            <div class="mb-3">
                <label for="rp_expiry_period" class="form-label">
                    {{ __('lang_v1.rp_expiry_period') }}:
                </label>
                @show_tooltip(__('lang_v1.rp_expiry_period_tooltip'))
                <div class="input-group input-group-sm">
                    <input type="number" name="rp_expiry_period" id="rp_expiry_period"
                        class="form-control form-control-sm" placeholder="{{ __('lang_v1.rp_expiry_period') }}"
                        value="{{ $business->rp_expiry_period }}">
                    <span class="input-group-text">-</span>
                    <select name="rp_expiry_type" class="form-select form-select-sm">
                        <option value="month" {{ $business->rp_expiry_type == 'month' ? 'selected' : '' }}>
                            {{ __('lang_v1.month') }}
                        </option>
                        <option value="year" {{ $business->rp_expiry_type == 'year' ? 'selected' : '' }}>
                            {{ __('lang_v1.year') }}
                        </option>
                    </select>
                </div>
            </div>
        </div>
    </div>

</div>
