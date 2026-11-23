<div class="pos-tab-content active">
    <div class="row">
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="name" class="form-label">{{ __('business.business_name') }}:*</label>
                <input type="text" name="name" id="name" value="{{ $business->name }}" class="form-control form-control-sm" required placeholder="{{ __('business.business_name') }}">
            </div>
        </div>
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="start_date" class="form-label">{{ __('business.start_date') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-calendar"></i>
                    </span>
                    <input type="text" name="start_date" id="start_date" value="{{ @format_date($business->start_date) }}" class="form-control form-control-sm start-date-picker" placeholder="{{ __('business.start_date') }}" readonly>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="default_profit_percent" class="form-label">{{ __('business.default_profit_percent') }}:*</label>
                @show_tooltip(__('tooltip.default_profit_percent'))
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-plus-circle"></i>
                    </span>
                    <input type="text" name="default_profit_percent" id="default_profit_percent" value="{{ @num_format($business->default_profit_percent) }}" class="form-control form-control-sm input_number">
                </div>
            </div>
        </div>

        <div class="clearfix"></div>
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="currency_id" class="form-label">{{ __('business.currency') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fas fa-money-bill-alt"></i>
                    </span>
                    <select name="currency_id" id="currency_id" class="form-select form-select-sm" required>
                        <option value="" disabled>{{ __('business.currency') }}</option>
                        @foreach($currencies as $id => $currency)
                            <option value="{{ $id }}" {{ $business->currency_id == $id ? 'selected' : '' }}>
                                {{ $currency }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="mb-3">
                <label for="currency_symbol_placement" class="form-label">{{ __('lang_v1.currency_symbol_placement') }}:</label>
                <select name="currency_symbol_placement" id="currency_symbol_placement" class="form-select form-select-sm" required>
                    <option value="before" {{ $business->currency_symbol_placement == 'before' ? 'selected' : '' }}>
                        {{ __('lang_v1.before_amount') }}
                    </option>
                    <option value="after" {{ $business->currency_symbol_placement == 'after' ? 'selected' : '' }}>
                        {{ __('lang_v1.after_amount') }}
                    </option>
                </select>
            </div>
        </div>
        <div class="col-md-4">
            <div class="mb-3">
                <label for="time_zone" class="form-label">{{ __('business.time_zone') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fas fa-clock"></i>
                    </span>
                    <select name="time_zone" id="time_zone" class="form-select form-select-sm" required>
                        @foreach($timezone_list as $key => $value)
                            <option value="{{ $key }}" {{ $business->time_zone == $key ? 'selected' : '' }}>
                                {{ $value }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="clearfix"></div>
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="business_logo" class="form-label">{{ __('business.upload_logo') }}:</label>
                <input type="file" name="business_logo" id="business_logo" class="form-control form-control-sm" accept="image/*">
                <p class="form-text"><i>@lang('business.logo_help')</i></p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="mb-3">
                <label for="fy_start_month" class="form-label">{{ __('business.fy_start_month') }}:</label>
                @show_tooltip(__('tooltip.fy_start_month'))
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-calendar"></i>
                    </span>
                    <select name="fy_start_month" id="fy_start_month" class="form-select form-select-sm" required>
                        @foreach($months as $key => $month)
                            <option value="{{ $key }}" {{ $business->fy_start_month == $key ? 'selected' : '' }}>
                                {{ $month }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="accounting_method" class="form-label">{{ __('business.accounting_method') }}:*</label>
                @show_tooltip(__('tooltip.accounting_method'))
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-calculator"></i>
                    </span>
                    <select name="accounting_method" id="accounting_method" class="form-select form-select-sm" required>
                        @foreach($accounting_methods as $key => $method)
                            <option value="{{ $key }}" {{ $business->accounting_method == $key ? 'selected' : '' }}>
                                {{ $method }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        
        <div class="clearfix"></div>
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="transaction_edit_days" class="form-label">{{ __('business.transaction_edit_days') }}:*</label>
                @show_tooltip(__('tooltip.transaction_edit_days'))
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-edit"></i>
                    </span>
                    <input type="number" name="transaction_edit_days" id="transaction_edit_days" value="{{ $business->transaction_edit_days }}" class="form-control form-control-sm" placeholder="{{ __('business.transaction_edit_days') }}" required>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="date_format" class="form-label">{{ __('lang_v1.date_format') }}:*</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fa fa-calendar"></i>
                    </span>
                    <select name="date_format" id="date_format" class="form-select form-select-sm" required>
                        @foreach($date_formats as $key => $format)
                            <option value="{{ $key }}" {{ $business->date_format == $key ? 'selected' : '' }}>
                                {{ $format }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="time_format" class="form-label">{{ __('lang_v1.time_format') }}:*</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fas fa-clock"></i>
                    </span>
                    <select name="time_format" id="time_format" class="form-select form-select-sm" required>
                        <option value="12" {{ $business->time_format == 12 ? 'selected' : '' }}>
                            {{ __('lang_v1.12_hour') }}
                        </option>
                        <option value="24" {{ $business->time_format == 24 ? 'selected' : '' }}>
                            {{ __('lang_v1.24_hour') }}
                        </option>
                    </select>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-12">
            <h4 class="fs-6 fw-semibold text-primary mb-0">{{ __('lang_v1.custom_labels') }}</h4>
        </div>
        <div class="col-sm-6">
            <div class="mb-3">
                <label for="code_label_1" class="form-label">{{ __('lang_v1.code_1_name') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="fa fa-info"></i></span>
                    <input type="text" name="code_label_1" id="code_label_1" value="{{ $business->code_label_1 }}" class="form-control form-control-sm">
                </div>
            </div>
        </div>
        <div class="col-sm-6">
            <div class="mb-3">
                <label for="code_1" class="form-label">{{ __('lang_v1.code_1') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="fa fa-info"></i></span>
                    <input type="text" name="code_1" id="code_1" value="{{ $business->code_1 }}" class="form-control form-control-sm">
                </div>
            </div>
        </div>
        <div class="col-sm-6">
            <div class="mb-3">
                <label for="code_label_2" class="form-label">{{ __('lang_v1.code_2_name') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="fa fa-info"></i></span>
                    <input type="text" name="code_label_2" id="code_label_2" value="{{ $business->code_label_2 }}" class="form-control form-control-sm">
                </div>
            </div>
        </div>
        <div class="col-sm-6">
            <div class="mb-3">
                <label for="code_2" class="form-label">{{ __('lang_v1.code_2') }}:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="fa fa-info"></i></span>
                    <input type="text" name="code_2" id="code_2" value="{{ $business->code_2 }}" class="form-control form-control-sm">
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-sm-8">
            <div class="mb-3 form-check">
                <input type="checkbox" name="common_settings[is_enabled_export]" id="is_enabled_export" value="true"
                    class="form-check-input input-icheck" @if(!empty($common_settings['is_enabled_export'])) checked @endif>
                <label class="form-check-label" for="is_enabled_export">{{ __('lang_v1.enable_export') }}</label>
            </div>
        </div>
    </div>
</div>
