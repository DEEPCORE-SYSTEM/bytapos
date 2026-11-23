@if (!session('business.enable_price_tax'))
    @php
        $default = 0;
        $class = 'd-none';
    @endphp
@else
    @php
        $default = null;
        $class = '';
    @endphp
@endif
<div class="table-responsive">
    <table class="table add-product-price-table table-sm align-middle mb-0 {{ $class }}">
        <tr>
            <th>@lang('product.default_purchase_price')</th>
            <th>@lang('product.profit_percent') @show_tooltip(__('tooltip.profit_percent'))</th>
            <th>@lang('product.default_selling_price')</th>
            @if (empty($quick_add))
                <th>@lang('lang_v1.product_image')</th>
            @endif
        </tr>
        <tr>
            <td>
                <div class="row g-1">
                <div class="col-sm-6">
                    <label for="single_dpp" class="form-label">{{ trans('product.exc_of_tax') }}:*</label>
                    <input type="text" name="single_dpp" id="single_dpp" value="{{ old('single_dpp', $default) }}"
                        class="form-control form-control-sm dpp input_number" placeholder="{{ __('product.exc_of_tax') }}"
                        required>
                </div>
                <div class="col-sm-6">
                    <label for="single_dpp_inc_tax" class="form-label">{{ trans('product.inc_of_tax') }}:*</label>
                    <input type="text" name="single_dpp_inc_tax" id="single_dpp_inc_tax"
                        value="{{ old('single_dpp_inc_tax', $default) }}"
                        class="form-control form-control-sm dpp_inc_tax input_number"
                        placeholder="{{ __('product.inc_of_tax') }}" required>
                </div>
                </div>
            </td>
            <td>
                <br />
                <input type="text" name="profit_percent" value="{{ number_format($profit_percent) }}"
                    class="form-control form-control-sm input_number" id="profit_percent" required>
            </td>
            <td>
                <label for="single_dsp" class="form-label"><span class="dsp_label">{{ __('product.exc_of_tax') }}</span></label>
                <input type="text" name="single_dsp" value="{{ $default }}"
                    class="form-control form-control-sm dsp input_number" placeholder="{{ __('product.exc_of_tax') }}"
                    id="single_dsp" required>
                <input type="text" name="single_dsp_inc_tax" value="{{ $default }}"
                    class="form-control form-control-sm d-none input_number" placeholder="{{ __('product.inc_of_tax') }}"
                    id="single_dsp_inc_tax" required>
            </td>
            @if (empty($quick_add))
                <td>
                    <div class="mb-3">
                        <label for="variation_images" class="form-label">{{ __('lang_v1.product_image') }}:</label>
                        <input type="file" name="variation_images[]" id="variation_images" class="form-control form-control-sm variation_images"
                            multiple>
                    </div>
                </td>
            @endif
        </tr>
    </table>
</div>
