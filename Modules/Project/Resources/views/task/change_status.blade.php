
<div class="modal-dialog" role="document">
    <form action="{{ action('\Modules\Project\Http\Controllers\TaskController@postTaskStatus', $project_task->id) }}" 
          method="POST" 
          id="change_status">
        @csrf  
        @method('PUT')  

        <div class="modal-content">
            
            <div class="modal-header">
                <h4 class="modal-title fs-5">
                    {{ __("project::lang.change_status") }}  
                </h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        
                        <div class="mb-3">
                            <label for="status" class="form-label">{{ __('sale.status') }}:*</label>
                            <select name="status" id="status" class="form-select form-select-sm select2 w-100" required style="width: 100%;">
                                @foreach($statuses as $key => $value)
                                    <option value="{{ $key }}" {{ $project_task->status == $key ? 'selected' : '' }}>
                                        {{ $value }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                
                <input type="hidden" name="project_id" value="{{ $project_task->project_id }}">
            </div>

            
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">
                    {{ __('messages.update') }}  
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">
                    {{ __('messages.close') }}  
                </button>
            </div>
        </div>
    </form>
</div>
