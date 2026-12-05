<div class="col-md-3">
    <div class="mb-3">
        
        <label for="repair_model_id" class="form-label">@lang('repair::lang.device_model'):</label>
        
        
        <select name="repair_model_id" id="repair_model_id" class="form-select form-select-sm border-0 shadow-sm rounded-2" data-native-select data-product-search-select>
            <option value="">{{ __('messages.all') }}</option>
            @foreach($view_data['device_models'] as $key => $model)
                <option value="{{ $key }}">{{ $model }}</option>
            @endforeach
        </select>
    </div>
</div>
