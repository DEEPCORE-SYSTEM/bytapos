
<div class="pos-tab-content">
     <div class="row">
        <div class="col-sm-4">
            <div class="mb-3">
                
                <label for="stock_expiry_alert_days" class="form-label">{{ __('business.view_stock_expiry_alert_for') }}:*</label>

                
                <div class="input-group input-group-sm">
                    <span class="input-group-text">
                        <i class="fas fa-calendar-times"></i>
                    </span>

                    
                    <input type="number" name="stock_expiry_alert_days" id="stock_expiry_alert_days" 
                        value="{{ $business->stock_expiry_alert_days }}" 
                        class="form-control form-control-sm" required>

                    <span class="input-group-text">
                        {{ __('business.days') }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>
