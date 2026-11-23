<div class="pos-tab-content">
    <div class="row">
        
        <div class="col-md-6">
            <div class="form-check">
                <input type="checkbox" name="allow_users_for_attendance" id="attendance_allow_users" value="1"
                    class="form-check-input input-icheck" {{ !empty($settings['allow_users_for_attendance']) ? 'checked' : '' }}>
                <label class="form-check-label" for="attendance_allow_users">@lang('essentials::lang.allow_users_for_attendance')</label>
            </div>
        </div>

        
        <div class="col-md-6">
            <div class="form-check">
                <input type="checkbox" name="is_location_required" id="is_location_required" value="1"
                    class="form-check-input input-icheck" {{ !empty($settings['is_location_required']) ? 'checked' : '' }}>
                <label class="form-check-label" for="is_location_required">@lang('essentials::lang.is_location_required')</label>
            </div>
        </div>

        <div class="clearfix"></div>

        
        <div class="col-12">
            <strong>@lang('essentials::lang.grace_time'):</strong>
        </div>

        
        <div class="col-md-6">
            <div class="mb-3">
                <label for="grace_before_checkin" class="form-label">@lang('essentials::lang.grace_before_checkin'):</label>
                <input type="number" name="grace_before_checkin" id="grace_before_checkin" class="form-control form-control-sm" 
                       placeholder="@lang('essentials::lang.grace_before_checkin')" step="1" 
                       value="{{ $settings['grace_before_checkin'] ?? '' }}">
                <p class="form-text">@lang('essentials::lang.grace_before_checkin_help')</p>
            </div>
        </div>

        
        <div class="col-md-6">
            <div class="mb-3">
                <label for="grace_after_checkin" class="form-label">@lang('essentials::lang.grace_after_checkin'):</label>
                <input type="number" name="grace_after_checkin" id="grace_after_checkin" class="form-control form-control-sm" 
                       placeholder="@lang('essentials::lang.grace_after_checkin')" step="1" 
                       value="{{ $settings['grace_after_checkin'] ?? '' }}">
                <p class="form-text">@lang('essentials::lang.grace_after_checkin_help')</p>
            </div>
        </div>

        
        <div class="col-md-6">
            <div class="mb-3">
                <label for="grace_before_checkout" class="form-label">@lang('essentials::lang.grace_before_checkout'):</label>
                <input type="number" name="grace_before_checkout" id="grace_before_checkout" class="form-control form-control-sm" 
                       placeholder="@lang('essentials::lang.grace_before_checkout')" step="1" 
                       value="{{ $settings['grace_before_checkout'] ?? '' }}">
                <p class="form-text">@lang('essentials::lang.grace_before_checkout_help')</p>
            </div>
        </div>

        
        <div class="col-md-6">
            <div class="mb-3">
                <label for="grace_after_checkout" class="form-label">@lang('essentials::lang.grace_after_checkout'):</label>
                <input type="number" name="grace_after_checkout" id="grace_after_checkout" class="form-control form-control-sm" 
                       placeholder="@lang('essentials::lang.grace_after_checkout')" step="1" 
                       value="{{ $settings['grace_after_checkout'] ?? '' }}">
                <p class="form-text">@lang('essentials::lang.grace_before_checkin_help')</p>
            </div>
        </div>
    </div>
</div>
