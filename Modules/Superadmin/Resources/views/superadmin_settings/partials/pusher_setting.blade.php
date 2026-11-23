
<div class="pos-tab-content">
    <div class="row">
        
        <div class="col-6">
            <div class="mb-3">
                <label for="PUSHER_APP_ID" class="form-label">{{ __('superadmin::lang.pusher_app_id') }}:</label>
                <input type="text" name="PUSHER_APP_ID" id="PUSHER_APP_ID" class="form-control form-control-sm" 
                    placeholder="{{ __('superadmin::lang.pusher_app_id') }}" 
                    value="{{ $default_values['PUSHER_APP_ID'] }}">
            </div>
        </div>

        
        <div class="col-6">
            <div class="mb-3">
                <label for="PUSHER_APP_KEY" class="form-label">{{ __('superadmin::lang.pusher_app_key') }}:</label>
                <input type="text" name="PUSHER_APP_KEY" id="PUSHER_APP_KEY" class="form-control form-control-sm" 
                    placeholder="{{ __('superadmin::lang.pusher_app_key') }}" 
                    value="{{ $default_values['PUSHER_APP_KEY'] }}">
            </div>
        </div>
    </div>

    <div class="row">
        
        <div class="col-6">
            <div class="mb-3">
                <label for="PUSHER_APP_SECRET" class="form-label">{{ __('superadmin::lang.pusher_app_secret') }}:</label>
                <input type="text" name="PUSHER_APP_SECRET" id="PUSHER_APP_SECRET" class="form-control form-control-sm" 
                    placeholder="{{ __('superadmin::lang.pusher_app_secret') }}" 
                    value="{{ $default_values['PUSHER_APP_SECRET'] }}">
            </div>
        </div>

        
        <div class="col-6">
            <div class="mb-3">
                <label for="PUSHER_APP_CLUSTER" class="form-label">{{ __('superadmin::lang.pusher_app_cluster') }}:</label>
                <input type="text" name="PUSHER_APP_CLUSTER" id="PUSHER_APP_CLUSTER" class="form-control form-control-sm" 
                    placeholder="{{ __('superadmin::lang.pusher_app_cluster') }}" 
                    value="{{ $default_values['PUSHER_APP_CLUSTER'] }}">
            </div>
        </div>
    </div>
</div>
