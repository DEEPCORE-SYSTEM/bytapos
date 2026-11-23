<div class="modal-dialog" role="document">
  <div class="modal-content">

    
    <form action="{{ action('\Modules\Repair\Http\Controllers\RepairStatusController@update', [$status->id]) }}" method="POST" id="status_form">
      @csrf
      @method('PUT')

      
      <div class="modal-header">
        <h4 class="modal-title fs-5">@lang('repair::lang.edit_status')</h4>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      
      <div class="modal-body">
        <div class="row">
          
          <div class="col-md-6">
            <div class="mb-3">
              <label for="name" class="form-label">@lang('repair::lang.status_name') *</label>
              <input type="text" name="name" class="form-control form-control-sm" required placeholder="@lang('repair::lang.status_name')" value="{{ $status->name }}">
            </div>
          </div>

          
          <div class="col-md-6">
            <div class="mb-3">
              <label for="color" class="form-label">@lang('repair::lang.color')</label>
              <input type="color" name="color" id="color" class="form-control form-control-color form-control-sm" value="{{ $status->color }}" title="@lang('repair::lang.color')">
            </div>
          </div>
        </div>

        <div class="row">
          
          <div class="col-md-6">
            <div class="mb-3">
              <label for="sort_order" class="form-label">@lang('repair::lang.sort_order')</label>
              <input type="number" name="sort_order" class="form-control form-control-sm" placeholder="@lang('repair::lang.sort_order')" value="{{ $status->sort_order }}">
            </div>
          </div>

          
          <div class="col-md-6 mt-3">
            <div class="mb-3">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_completed_status" value="1" id="is_completed_status" {{ $status->is_completed_status ? 'checked' : '' }}>
                <label class="form-check-label" for="is_completed_status">@lang('repair::lang.mark_this_status_as_complete')</label>
              </div>
            </div>
          </div>
        </div>

        <div class="row">
          
          <div class="col-md-12">
            <div class="mb-3">
              <label for="sms_template" class="form-label">@lang('repair::lang.sms_template')</label>
              <textarea name="sms_template" class="form-control form-control-sm" placeholder="@lang('repair::lang.sms_template')" rows="4" id="sms_template">{{ $status->sms_template }}</textarea>
            </div>
          </div>

          
          <div class="col-md-12">
            <div class="mb-3">
              <label for="email_subject" class="form-label">@lang('lang_v1.email_subject')</label>
              <input type="text" name="email_subject" class="form-control form-control-sm" placeholder="@lang('lang_v1.email_subject')" id="email_subject" value="{{ $status->email_subject }}">
            </div>
          </div>

          
          <div class="col-md-12">
            <div class="mb-3">
              <label for="email_body" class="form-label">@lang('lang_v1.email_body')</label>
              <textarea name="email_body" class="form-control form-control-sm" placeholder="@lang('lang_v1.email_body')" rows="5" id="email_body">{{ $status->email_body }}</textarea>
              <p class="form-text">
                <strong class="d-block">{{ $status_template_tags['help_text'] }}:</strong>
                {{ implode(', ', $status_template_tags['tags']) }}
              </p>
            </div>
          </div>
        </div>
      </div>

      
      <div class="modal-footer">
        <button type="submit" class="btn btn-sm btn-primary">@lang('messages.update')</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
      </div>

    </form> 

  </div> 
</div> 
