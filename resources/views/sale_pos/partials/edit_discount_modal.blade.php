<div class="modal fade" tabindex="-1" role="dialog" id="posEditDiscountModal">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title fs-5">
                    @if ($is_discount_enabled)
                        @lang('sale.discount')
                    @endif
                    @if ($is_rp_enabled)
                        {{ session('business.rp_name') }}
                    @endif
                </h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                
            </div>
            <div class="modal-body">
                <div class="row @if (!$is_discount_enabled) d-none @endif">
                    <div class="col-md-12">
                        <h4 class="modal-title fs-5">@lang('sale.edit_discount'):</h4>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="discount_type_modal" class="form-label">@lang('sale.discount_type') :*</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">
                                    <i class="fa fa-info"></i>
                                </span>
                                <select name="discount_type_modal" id="discount_type_modal" class="form-select form-select-sm"
                                    required>
                                    <option value="" disabled selected>@lang('messages.please_select')</option>
                                    <option value="fixed" {{ $discount_type == 'fixed' ? 'selected' : '' }}>
                                        @lang('lang_v1.fixed')</option>
                                    <option value="percentage" {{ $discount_type == 'percentage' ? 'selected' : '' }}>
                                        @lang('lang_v1.percentage')</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    @php
                        $max_discount = !is_null(auth()->user()->max_sales_discount_percent)
                            ? auth()->user()->max_sales_discount_percent
                            : '';
                        if ($discount_type == 'percentage' && $max_discount != '' && $sales_discount > $max_discount) {
                            $sales_discount = $max_discount;
                        }
                    @endphp
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="discount_amount_modal" class="form-label">@lang('sale.discount_amount') :*</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">
                                    <i class="fa fa-info"></i>
                                </span>
                                <input type="text" name="discount_amount_modal" id="discount_amount_modal"
                                    class="form-control form-control-sm input_number" data-max-discount="{{ $max_discount }}"
                                    data-max-discount-error_msg="@lang('lang_v1.max_discount_error_msg', ['discount' => $max_discount != '' ? @num_format($max_discount) : ''])"
                                    value="{{ @num_format($sales_discount) }}">
                            </div>
                        </div>
                    </div>
                </div>
                <br>
                <div class="row @if (!$is_rp_enabled) d-none @endif">
                    <div class="border rounded bg-body-tertiary p-2 col-md-12">
                        <div class="col-md-12">
                            <h4 class="modal-title fs-5">{{ session('business.rp_name') }}:</h4>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="rp_redeemed_modal" class="form-label">@lang('lang_v1.redeemed') :</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-gift"></i>
                                    </span>
                                    <input type="number" name="rp_redeemed_modal" id="rp_redeemed_modal"
                                        class="form-control form-control-sm" min="0"
                                        data-amount_per_unit_point="{{ session('business.redeem_amount_per_unit_rp') }}"
                                        data-max_points="{{ $max_available }}"
                                        data-min_order_total="{{ session('business.min_order_total_for_redeem') }}"
                                        value="{{ $rp_redeemed }}">
                                    <input type="hidden" id="rp_name" value="{{ session('business.rp_name') }}">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <p><strong>@lang('lang_v1.available'):</strong> <span id="available_rp">{{ $max_available }}</span>
                            </p>
                            <h5>
                                <strong>@lang('lang_v1.redeemed_amount'):</strong>
                                <span id="rp_redeemed_amount_text">{{ @num_format($rp_redeemed_amount) }}</span>
                            </h5>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-primary"
                    id="posEditDiscountModalUpdate">@lang('messages.update')</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.cancel')</button>
            </div>
        </div>
    </div>
</div>
