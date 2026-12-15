<div class="modal-dialog" role="document">
    <div class="modal-content">
        
        <form action="{{ action('\Modules\Repair\Http\Controllers\DeviceModelController@update', [$model->id]) }}" method="POST" id="device_model">
            @csrf
            @method('PUT')

            <div class="modal-header">
                
                <h4 class="modal-title fs-5" id="myModalLabel">@lang('repair::lang.add_device_model')</h4>
                
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="row">
                    
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label for="name" class="form-label">@lang('repair::lang.model_name'):</label>
                            <input type="text" name="name" class="form-control form-control-sm" value="{{ $model->name }}" required>
                        </div>
                    </div>
                </div>

                <div class="row">
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="brand_id" class="form-label">@lang('product.brand'):</label>
                            <select name="brand_id" id="model_brand_id" class="form-select form-select-sm select2 w-100" style="width: 100%;">
                                <option value="">{{ __('messages.please_select') }}</option>
                                @foreach($brands as $key => $brand)
                                    <option value="{{ $key }}" {{ $model->brand_id == $key ? 'selected' : '' }}>{{ $brand }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="device_id" class="form-label">@lang('repair::lang.device'):</label>
                            <select name="device_id" id="model_device_id" class="form-select form-select-sm select2 w-100" style="width: 100%;">
                                <option value="">{{ __('messages.please_select') }}</option>
                                @foreach($devices as $key => $device)
                                    <option value="{{ $key }}" {{ $model->device_id == $key ? 'selected' : '' }}>{{ $device }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label for="repair_checklist" class="form-label">
                                @lang('repair::lang.repair_checklist') @show_tooltip(__('repair::lang.repair_checklist_tooltip'))
                            </label>
                            <textarea name="repair_checklist" id="repair_checklist" class="form-control form-control-sm" rows="3">{{ $model->repair_checklist }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
                
                <button type="submit" class="btn btn-sm btn-primary">@lang('messages.update')</button>
            </div>
        </form>
    </div>
</div>
