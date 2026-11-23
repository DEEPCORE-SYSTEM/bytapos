<div class="modal fade" tabindex="-1" role="dialog" id="posEditOrderTaxModal">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title fs-5">@lang('sale.edit_order_tax')</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="order_tax_modal" class="form-label">{{ __('sale.order_tax') }}:*</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">
                                    <i class="fa fa-info"></i>
                                </span>
                                <select id="order_tax_modal" name="order_tax_modal" class="form-select form-select-sm">
                                    <option value="">{{ __('messages.please_select') }}</option>
                                    @foreach ($taxes['tax_rates'] as $key => $tax)
                                        <option value="{{ $key }}"
                                            {{ $key == $selected_tax ? 'selected' : '' }}>
                                            {{ $tax }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-primary"
                    id="posEditOrderTaxModalUpdate">@lang('messages.update')</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.cancel')</button>
            </div>
        </div>
    </div>
</div>
