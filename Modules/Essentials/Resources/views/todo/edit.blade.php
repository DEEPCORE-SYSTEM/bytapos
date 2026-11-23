<div class="modal-dialog" role="document">
  <div class="modal-content">
    <form action="{{ action('\Modules\Essentials\Http\Controllers\ToDoController@update', $todo->id) }}" 
          id="task_form" method="POST">
      @csrf
      @method('PUT')

      <div class="modal-header">
        <h4 class="modal-title fs-5">@lang('essentials::lang.edit_to_do')</h4>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body">
        <div class="row">
          
          <div class="col-md-12">
            <div class="mb-3">
              <label for="task" class="form-label">@lang('essentials::lang.task'):</label>
              <input type="text" name="task" id="task" class="form-control form-control-sm" value="{{ $todo->task }}" required>
            </div>
          </div>

          
          @can('essentials.assign_todos')
            <div class="col-md-12">
              <div class="mb-3">
                <label for="users" class="form-label">@lang('essentials::lang.assigned_to'):</label>
                <div class="input-group input-group-sm">
                  <span class="input-group-text"><i class="fa fa-user"></i></span>
                  <select name="users[]" id="users" class="form-select form-select-sm select2 w-100" multiple required style="width: 100%;">
                    @foreach($users as $id => $name)
                      <option value="{{ $id }}" {{ in_array($id, $todo->users->pluck('id')->toArray()) ? 'selected' : '' }}>
                        {{ $name }}
                      </option>
                    @endforeach
                  </select>
                </div>
              </div>
            </div>
          @endcan

          <div class="clearfix"></div>

          
          <div class="col-md-6">
            <div class="mb-3">
              <label for="priority" class="form-label">@lang('essentials::lang.priority'):</label>
              <select name="priority" id="priority" class="form-select form-select-sm select2 w-100" style="width: 100%;">
                <option value="">@lang('messages.please_select')</option>
                @foreach($priorities as $key => $priority)
                  <option value="{{ $key }}" {{ $todo->priority == $key ? 'selected' : '' }}>{{ $priority }}</option>
                @endforeach
              </select>
            </div>
          </div>

          
          <div class="col-md-6">
            <div class="mb-3">
              <label for="status" class="form-label">@lang('sale.status'):</label>
              <select name="status" id="status" class="form-select form-select-sm select2 w-100" style="width: 100%;">
                <option value="">@lang('messages.please_select')</option>
                @foreach($task_statuses as $key => $status)
                  <option value="{{ $key }}" {{ $todo->status == $key ? 'selected' : '' }}>{{ $status }}</option>
                @endforeach
              </select>
            </div>
          </div>

          <div class="clearfix"></div>

          
          <div class="col-md-6">
            <div class="mb-3">
              <label for="date" class="form-label">@lang('business.start_date'):</label>
              <div class="input-group input-group-sm">
                <span class="input-group-text"><i class="fa fa-calendar"></i></span>
                <input type="text" name="date" id="date" class="form-control form-control-sm datepicker text-center" 
                       value="{{ \Carbon\Carbon::parse($todo->date)->format('Y-m-d') }}" required readonly>
              </div>
            </div>
          </div>

          
          <div class="col-md-6">
            <div class="mb-3">
              <label for="end_date" class="form-label">@lang('essentials::lang.end_date'):</label>
              <div class="input-group input-group-sm">
                <span class="input-group-text"><i class="fa fa-calendar"></i></span>
                <input type="text" name="end_date" id="end_date" class="form-control form-control-sm datepicker text-center" 
                       value="{{ $todo->end_date ? \Carbon\Carbon::parse($todo->end_date)->format('Y-m-d') : '' }}" readonly>
              </div>
            </div>
          </div>

          <div class="clearfix"></div>

          
          <div class="col-md-6">
            <div class="mb-3">
              <label for="estimated_hours" class="form-label">@lang('essentials::lang.estimated_hours'):</label>
              <div class="input-group input-group-sm">
                <span class="input-group-text"><i class="fas fa-clock"></i></span>
                <input type="text" name="estimated_hours" id="estimated_hours" class="form-control form-control-sm" value="{{ $todo->estimated_hours }}">
              </div>
            </div>
          </div>

          <div class="clearfix"></div>

          
          <div class="col-md-12">
            <div class="mb-3">
              <label for="to_do_description" class="form-label">@lang('lang_v1.description'):</label>
              <textarea name="description" id="to_do_description" class="form-control form-control-sm">{{ $todo->description }}</textarea>
            </div>
          </div>

          
          <div class="col-md-12">
            <div class="mb-3">
              <label for="media_upload" class="form-label">@lang('lang_v1.upload_documents'):</label>
              <div class="dropzone" id="media_upload"></div>

              
              <input type="hidden" id="media_upload_url" value="{{ route('attach.medias.to.model') }}">
              <input type="hidden" id="model_id" value="{{ $todo->id }}">
              <input type="hidden" id="model_type" value="Modules\Essentials\Entities\ToDo">
              <input type="hidden" id="model_media_type" value="">
            </div>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="submit" class="btn btn-sm btn-primary ladda-button" data-style="expand-right">
          <span class="ladda-label">@lang('messages.save')</span>
        </button>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
      </div>

    </form>
  </div>
</div>
