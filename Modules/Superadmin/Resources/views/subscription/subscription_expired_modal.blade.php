<div class="modal-dialog modal-dialog-centered" role="document">
  <div class="modal-content">
    <div class="modal-header">
      <h4 class="modal-title fs-5"><i class="fa fa-exclamation-triangle text-warning me-1"></i> @lang('superadmin::lang.subscription_expired')</h4>
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
    </div>

    <div class="modal-body">
      @lang('superadmin::lang.subscription_expired_modal_content', 
      ['app_name' => env('APP_NAME')])
    </div>

    <div class="modal-footer">
      <a href="{{action('\Modules\Superadmin\Http\Controllers\SubscriptionController@index')}}" class="btn btn-sm btn-outline-primary"><i class="fa fa-refresh"></i> @lang( 'superadmin::lang.subscribe')</a>
      <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang( 'messages.close' )</button>
    </div>
  </div>
</div>
