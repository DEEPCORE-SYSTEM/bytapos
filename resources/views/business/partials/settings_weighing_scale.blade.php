<div class="row">
    <div class="col-sm-12">
        <h4 class="fs-6 fw-semibold">@lang('lang_v1.weighing_scale_setting'):</h4>
        <p>@lang('lang_v1.weighing_scale_setting_help')</p>
        <br />
    </div>
    <div class="col-sm-3">
        <div class="mb-3">
            <label for="label_prefix" class="form-label">{{ __('lang_v1.weighing_barcode_prefix') }}:</label>
            <input type="text" name="weighing_scale_setting[label_prefix]" id="label_prefix" class="form-control form-control-sm"
                value="{{ isset($weighing_scale_setting['label_prefix']) ? $weighing_scale_setting['label_prefix'] : null }}">
        </div>
    </div>
    <div class="col-sm-3">
        <div class="mb-3">
            <label for="product_sku_length" class="form-label">{{ __('lang_v1.weighing_product_sku_length') }}:</label>
            <select name="weighing_scale_setting[product_sku_length]" id="product_sku_length"
                class="form-select form-select-sm">
                @for ($i = 1; $i <= 9; $i++)
                    <option value="{{ $i }}"
                        {{ (isset($weighing_scale_setting['product_sku_length']) ? $weighing_scale_setting['product_sku_length'] : 4) == $i ? 'selected' : '' }}>
                        {{ $i }}
                    </option>
                @endfor
            </select>
        </div>
    </div>
    <div class="col-sm-3">
        <div class="mb-3">
            <label for="qty_length" class="form-label">{{ __('lang_v1.weighing_qty_integer_part_length') }}:</label>
            <select name="weighing_scale_setting[qty_length]" id="qty_length" class="form-select form-select-sm">
                @for ($i = 1; $i <= 5; $i++)
                    <option value="{{ $i }}"
                        {{ (isset($weighing_scale_setting['qty_length']) ? $weighing_scale_setting['qty_length'] : 3) == $i ? 'selected' : '' }}>
                        {{ $i }}
                    </option>
                @endfor
            </select>
        </div>
    </div>
    <div class="col-sm-3">
        <div class="mb-3">
            <label for="qty_length_decimal" class="form-label">{{ __('lang_v1.weighing_qty_fractional_part_length') }}:</label>
            <select name="weighing_scale_setting[qty_length_decimal]" id="qty_length_decimal"
                class="form-select form-select-sm">
                @for ($i = 1; $i <= 4; $i++)
                    <option value="{{ $i }}"
                        {{ (isset($weighing_scale_setting['qty_length_decimal']) ? $weighing_scale_setting['qty_length_decimal'] : 2) == $i ? 'selected' : '' }}>
                        {{ $i }}
                    </option>
                @endfor
            </select>
        </div>
    </div>
</div>
