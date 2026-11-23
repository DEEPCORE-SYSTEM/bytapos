
<div class="modal-dialog modal-lg" role="document">
    <form action="{{ action('\Modules\Project\Http\Controllers\TaskController@update', $project_task->id) }}" 
          method="POST" 
          id="project_task_form">
        @csrf  
        @method('PUT') 

        <div class="modal-content">
            
            <div class="modal-header">
                <h4 class="modal-title fs-5">
                    {{ __('project::lang.edit_task') }}  
                </h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        
                        <div class="mb-3">
                            <label for="subject" class="form-label">{{ __('project::lang.subject') }}:*</label>
                            <input type="text" name="subject" id="subject" class="form-control form-control-sm" value="{{ $project_task->subject }}" required>
                        </div>
                    </div>
                </div>

                
                <input type="hidden" name="project_id" value="{{ $project_task->project_id }}">

                <div class="row">
                    <div class="col-md-12">
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">{{ __('lang_v1.description') }}:</label>
                            <textarea name="description" id="description" class="form-control form-control-sm">{{ $project_task->description }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="row">
                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="start_date" class="form-label">{{ __('business.start_date') }}:</label>
                            <input type="text" name="start_date" id="start_date" class="form-control form-control-sm datepicker" value="{{ !empty($project_task->start_date) ? format_date($project_task->start_date) : '' }}" readonly>
                        </div>
                    </div>

                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="due_date" class="form-label">{{ __('project::lang.due_date') }}:</label>
                            <input type="text" name="due_date" id="due_date" class="form-control form-control-sm datepicker" value="{{ !empty($project_task->due_date) ? format_date($project_task->due_date) : '' }}" readonly>
                        </div>
                    </div>

                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="priority" class="form-label">{{ __('project::lang.priority') }}:*</label>
                            <select name="priority" id="priority" class="form-select form-select-sm select2 w-100" required style="width: 100%;">
                                <option value="">{{ __('messages.please_select') }}</option>
                                @foreach($priorities as $key => $value)
                                    <option value="{{ $key }}" {{ $project_task->priority == $key ? 'selected' : '' }}>
                                        {{ $value }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="status" class="form-label">{{ __('sale.status') }}:*</label>
                            <select name="status" id="status" class="form-select form-select-sm select2 w-100" required style="width: 100%;">
                                <option value="">{{ __('messages.please_select') }}</option>
                                @foreach($statuses as $key => $value)
                                    <option value="{{ $key }}" {{ $project_task->status == $key ? 'selected' : '' }}>
                                        {{ $value }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="user_id" class="form-label">{{ __('project::lang.members') }}:*</label>
                            <select name="user_id[]" id="user_id" class="form-select form-select-sm select2 w-100" multiple required style="width: 100%;">
                                @foreach($project_members as $id => $name)
                                    <option value="{{ $id }}" {{ $project_task->members->pluck('id')->contains($id) ? 'selected' : '' }}>
                                        {{ $name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="custom_field_1" class="form-label">{{ __('project::lang.task_custom_field_1') }}:</label>
                            <input type="text" name="custom_field_1" id="custom_field_1" class="form-control form-control-sm" value="{{ $project_task->custom_field_1 }}">
                        </div>
                    </div>
                </div>

                <div class="row">
                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="custom_field_2" class="form-label">{{ __('project::lang.task_custom_field_2') }}:</label>
                            <input type="text" name="custom_field_2" id="custom_field_2" class="form-control form-control-sm" value="{{ $project_task->custom_field_2 }}">
                        </div>
                    </div>

                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="custom_field_3" class="form-label">{{ __('project::lang.task_custom_field_3') }}:</label>
                            <input type="text" name="custom_field_3" id="custom_field_3" class="form-control form-control-sm" value="{{ $project_task->custom_field_3 }}">
                        </div>
                    </div>

                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="custom_field_4" class="form-label">{{ __('project::lang.task_custom_field_4') }}:</label>
                            <input type="text" name="custom_field_4" id="custom_field_4" class="form-control form-control-sm" value="{{ $project_task->custom_field_4 }}">
                        </div>
                    </div>
                </div>
            </div>

            
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm ladda-button" data-style="expand-right">
                    <span class="ladda-label">{{ __('messages.update') }}</span>
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">
                    {{ __('messages.close') }}
                </button>
            </div>
        </div>
    </form>
</div>
