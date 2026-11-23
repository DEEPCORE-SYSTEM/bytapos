
<input type="hidden" name="has_module_data" value="true">

<div class="col-sm-4">
    <div class="mb-3">
        
        <label for="repair_model_id" class="form-label">@lang('repair::lang.device_model'):</label>

        
        <select name="repair_model_id" id="repair_model_id" class="form-select form-select-sm select2 w-100">
            <option value="">{{ __('messages.please_select') }}</option>
            @foreach($view_data['device_models'] as $key => $model)
                <option value="{{ $key }}" {{ !empty($product->repair_model_id) && $product->repair_model_id == $key ? 'selected' : '' }}>
                    {{ $model }}
                </option>
            @endforeach
        </select>
    </div>
</div>
