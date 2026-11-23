<div class="pos-tab-content">
    <div class="row">
        
        <div class="col-4">
            <div class="mb-3">
                <label for="APP_NAME" class="form-label">@lang('superadmin::lang.app_name'):</label>
                <input type="text" name="APP_NAME" value="{{ $default_values['APP_NAME'] }}" class="form-control form-control-sm" placeholder="@lang('superadmin::lang.app_name')">
            </div>
        </div>

        
        <div class="col-4">
            <div class="mb-3">
                <label for="APP_TITLE" class="form-label">@lang('superadmin::lang.app_title'):</label>
                <input type="text" name="APP_TITLE" value="{{ $default_values['APP_TITLE'] }}" class="form-control form-control-sm" placeholder="@lang('superadmin::lang.app_title')">
            </div>
        </div>

        
        <div class="col-4">
            <div class="mb-3">
                <label for="APP_LOCALE" class="form-label">@lang('superadmin::lang.app_default_language'):</label>
                <select name="APP_LOCALE" id="APP_LOCALE" class="form-select form-select-sm">
                    @foreach($languages as $key => $language)
                        <option value="{{ $key }}" {{ $default_values['APP_LOCALE'] == $key ? 'selected' : '' }}>{{ $language }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="row">
        
        <div class="col-6">
            <div class="mb-3 form-check">
                <input type="checkbox" name="ALLOW_REGISTRATION" id="allow_registration" value="1" class="form-check-input input-icheck" {{ !empty($default_values["ALLOW_REGISTRATION"]) ? 'checked' : '' }}>
                <label class="form-check-label" for="allow_registration">@lang('superadmin::lang.allow_registration')</label>
            </div>
        </div>

        
        <div class="col-6">
            <div class="mb-3 form-check">
                <input type="checkbox" name="superadmin_enable_register_tc" id="superadmin_enable_register_tc" value="1" class="form-check-input input-icheck" {{ !empty($settings["superadmin_enable_register_tc"]) ? 'checked' : '' }}>
                <label class="form-check-label" for="superadmin_enable_register_tc">@lang('superadmin::lang.enable_register_tc')</label>
            </div>
        </div>

        <div class="clearfix"></div>

        
        <div class="col-12">
            <div class="mb-3">
                <label for="superadmin_register_tc" class="form-label">@lang('superadmin::lang.register_tc'):</label>
                <textarea name="superadmin_register_tc" class="form-control form-control-sm">{{ !empty($settings['superadmin_register_tc']) ? $settings['superadmin_register_tc'] : '' }}</textarea>
            </div>
        </div>

        <div class="clearfix"></div>

        
        <div class="col-4">
            <div class="mb-3">
                <label for="GOOGLE_MAP_API_KEY" class="form-label">@lang('superadmin::lang.google_map_api_key'):</label>
                <input type="text" name="GOOGLE_MAP_API_KEY" value="{{ $default_values['GOOGLE_MAP_API_KEY'] }}" class="form-control form-control-sm" placeholder="@lang('superadmin::lang.google_map_api_key')">
            </div>
        </div>
    </div>
</div>
