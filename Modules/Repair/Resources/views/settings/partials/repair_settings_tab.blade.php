<form action="{{ action('\Modules\Repair\Http\Controllers\RepairSettingsController@store') }}" method="POST">
    @csrf

    <div class="row">
        
        <div class="mb-3">
            <label for="barcode_id" class="form-label">{{ __('barcode.barcode_setting') }}:</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text">
                    <i class="fa fa-cog"></i>
                </span>
                <select name="barcode_id" id="barcode_id" class="form-select form-select-sm select2 w-100">
                    <option value="">{{ __('messages.please_select') }}</option>
                    @foreach($barcode_settings as $key => $value)
                        <option value="{{ $key }}" {{ !empty($repair_settings['barcode_id']) && $repair_settings['barcode_id'] == $key ? 'selected' : '' }}>{{ $value }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="col-sm-4">
      <div class="mb-3">
        <label for="barcode_type" class="form-label">{{ __('product.barcode_type') }}:</label>
        <select name="barcode_type" id="barcode_type" class="form-select form-select-sm select2 w-100" required>
            <option value="">{{ __('messages.please_select') }}</option>
            @foreach($barcode_types as $key => $value)
                <option value="{{ $key }}" {{ !empty($repair_settings['barcode_type']) && $repair_settings['barcode_type'] == $key ? 'selected' : '' }}>{{ $value }}</option>
            @endforeach
        </select>
      </div>
    </div>

    <div class="col-sm-4">
        <div class="mb-3">
            <label for="search_product" class="form-label">{{ __('repair::lang.search_default_product') }}:</label> @show_tooltip(__('repair::lang.default_product_tooltip'))
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-search"></i>
                    </span>
                    <input type="hidden" value="" id="variation_id">
                    <input type="text" name="search_product" id="search_product" class="form-control form-control-sm" placeholder="{{ __('lang_v1.search_product_placeholder') }}"> 
                    <input type="hidden" name="default_product" id="default_product" value="{{ !empty($repair_settings['default_product']) ? $repair_settings['default_product'] : '' }}">
                </div>
                <p class="form-text">
                    <strong>@lang('repair::lang.selected_default_product'):</strong>
                    <span id="selected_default_product">{{$default_product_name}}</span>
                    <br>
                </p>
        </div>
    </div>-->
    </div>
    <div class="row">
        <div class="col-md-3">
            <div class="mb-3">
                <label for="repair_status_id" class="form-label">
                    {{ __('repair::lang.default_job_sheet_status') }}:
                    @show_tooltip(__('repair::lang.default_job_sheet_status_tooltip'))
                </label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fas fa-info-circle"></i>
                    </span>
                    <select name="default_status" class="form-select form-select-sm" id="repair_status_id"></select>
                </div>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="mb-3">
                <label for="job_sheet_prefix" class="form-label">{{ __('repair::lang.job_sheet_prefix') }}:</label>
                <input type="text" name="job_sheet_prefix" id="job_sheet_prefix" class="form-control form-control-sm"
                    placeholder="{{ __('repair::lang.job_sheet_prefix') }}"
                    value="{{ $repair_settings['job_sheet_prefix'] ?? '' }}">
            </div>
        </div>
    </div>

    <div class="row">
        @foreach([
        'product_configuration' => __('repair::lang.product_configuration'),
        'problem_reported_by_customer' => __('repair::lang.problem_reported_by_customer'),
        'product_condition' => __('repair::lang.condition_of_product')
        ] as $field => $label)
        <div class="col-md-4">
            <div class="mb-3">
                <label for="{{ $field }}" class="form-label">{{ $label }}:</label>
                @show_tooltip(__("repair::lang.{$field}_tooltip"))
                <textarea name="{{ $field }}" id="{{ $field }}" class="form-control form-control-sm" rows="4">
                        {{ $repair_settings[$field] ?? '' }}
                    </textarea>
            </div>
        </div>
        @endforeach
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="mb-3">
                <label for="repair_tc_condition" class="form-label">{{ __('repair::lang.repair_tc_conditions') }}:</label>
                <textarea name="repair_tc_condition" id="repair_tc_condition" class="form-control form-control-sm">
                    {{ $repair_settings['repair_tc_condition'] ?? '' }}
                </textarea>
            </div>
        </div>
    </div>

    <hr>

    <div class="row">
        @foreach(range(1, 5) as $number)
        <div class="col-md-3">
            <div class="mb-3">
                <label for="job_sheet_custom_field_{{ $number }}" class="form-label">
                    {{ __('repair::lang.label_for_job_sheet_custom_field', ['number' => $number]) }}:
                </label>
                <input type="text" name="job_sheet_custom_field_{{ $number }}" id="job_sheet_custom_field_{{ $number }}"
                    class="form-control form-control-sm" value="{{ $repair_settings["job_sheet_custom_field_{$number}"] ?? '' }}">
            </div>
        </div>
        @endforeach
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="mb-3 float-end">
                <button type="submit" class="btn btn-sm btn-danger">Update</button>
            </div>
        </div>
    </div>
</form>
