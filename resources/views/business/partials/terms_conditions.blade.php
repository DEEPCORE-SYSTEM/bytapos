<div class="modal fade" id="tc_modal" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h4 class="modal-title float-start fs-5">
          @lang('lang_v1.terms_conditions')
        </h4> 
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="row">
            <div class="col-md-12">
              @if(!empty($system_settings['superadmin_register_tc']))
                {!!$system_settings['superadmin_register_tc']!!}
              @endif
            </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
      </div>
    </div>
  </div>
</div>
