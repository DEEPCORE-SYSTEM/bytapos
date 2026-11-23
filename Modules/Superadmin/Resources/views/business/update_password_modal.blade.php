
<div class="modal fade" id="update_password_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">

            
            <form action="{{ action('\Modules\Superadmin\Http\Controllers\BusinessController@updatePassword') }}" method="POST" id="password_update_form">
                @csrf

                
                <div class="modal-header">
                    <h4 class="modal-title fs-5">
                        <span id="user_name"></span> - {{ __('superadmin::lang.update_password') }}
                    </h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                
                <div class="modal-body">
                    <div class="row">
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="password" class="form-label">{{ __('business.password') }}:</label>
                                <input type="password" id="password" name="password" class="form-control form-control-sm" placeholder="{{ __('business.password') }}" required>
                                <input type="hidden" name="user_id" id="user_id">
                            </div>
                        </div>

                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">{{ __('business.confirm_password') }}:</label>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control form-control-sm" placeholder="{{ __('business.confirm_password') }}" required data-rule-equalTo="#password">
                            </div>
                        </div>
                    </div>
                </div>

                
                <div class="modal-footer">
                    <button type="submit" class="btn btn-sm btn-primary">{{ __('messages.update') }}</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.close') }}</button>
                </div>
            </form>

        </div> 
    </div> 
</div> 
