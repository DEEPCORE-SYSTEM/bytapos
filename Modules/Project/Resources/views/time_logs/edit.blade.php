<div class="modal-dialog" role="document">
    
    <form action="{{ url('project/time-log/update', $project_task_time_log->id) }}" id="time_log_form" method="POST">
        @csrf
        @method('PUT')

        <div class="modal-content">
            <div class="modal-header">
                
                <h4 class="modal-title fs-5">@lang('project::lang.edit_time_log')</h4>
                
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="row">
                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="project_task_id" class="form-label">@lang('project::lang.task'):</label>
                            <select name="project_task_id" id="project_task_id" class="form-select form-select-sm select2 w-100" style="width: 100%;">
                                <option value="">{{ __('messages.please_select') }}</option>
                                @foreach($project_tasks as $key => $task)
                                    <option value="{{ $key }}" {{ $project_task_time_log->project_task_id == $key ? 'selected' : '' }}>
                                        {{ $task }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    
                    <input type="hidden" name="project_id" value="{{ $project_task_time_log->project_id }}">

                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="start_datetime" class="form-label">@lang('project::lang.start_date_time'):* </label>
                            <input type="text" name="start_datetime" class="form-control form-control-sm datetimepicker" 
                                   value="{{ date('Y-m-d H:i:s', strtotime($project_task_time_log->start_datetime)) }}" 
                                   readonly required>
                        </div>
                    </div>

                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="end_datetime" class="form-label">@lang('project::lang.end_date_time'):* </label>
                            <input type="text" name="end_datetime" class="form-control form-control-sm datetimepicker" 
                                   value="{{ date('Y-m-d H:i:s', strtotime($project_task_time_log->end_datetime)) }}" 
                                   readonly required>
                        </div>
                    </div>

                    @if($is_lead_or_admin)
                        
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="user_id" class="form-label">@lang('role.user'):* </label>
                                <select name="user_id" id="user_id" class="form-select form-select-sm select2 w-100" required style="width: 100%;">
                                    <option value="">{{ __('messages.please_select') }}</option>
                                    @foreach($project_members as $key => $member)
                                        <option value="{{ $key }}" {{ $project_task_time_log->user_id == $key ? 'selected' : '' }}>
                                            {{ $member }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @endif
                </div>

                
                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label for="note" class="form-label">@lang('brand.note'):</label>
                            <textarea name="note" class="form-control form-control-sm" rows="4">{{ $project_task_time_log->note }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">
                    @lang('messages.update')
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">
                    @lang('messages.close')
                </button>
            </div>
        </div>
    </form>
</div>
