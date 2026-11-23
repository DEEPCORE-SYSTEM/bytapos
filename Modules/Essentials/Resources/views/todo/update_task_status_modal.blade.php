
<div class="modal fade" id="update_task_status_modal" tabindex="-1" role="dialog" 
     aria-labelledby="gridSystemModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            
            <div class="modal-header">
                <h4 class="modal-title fs-5">@lang('essentials::lang.change_status')</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            
            <div class="modal-body">
                <div class="mb-3">
                    <label for="updated_status" class="form-label">@lang('sale.status'):</label>
                    <select name="status" id="updated_status" class="form-select form-select-sm" style="width: 100%;">
                        <option value="">@lang('messages.please_select')</option>
                        @foreach($task_statuses as $key => $status)
                            <option value="{{ $key }}">{{ $status }}</option>
                        @endforeach
                    </select>
                    
                    <input type="hidden" id="task_id" name="task_id">
                </div>
            </div>

            
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-primary" id="update_status_btn">
                    @lang('messages.update')
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">
                    @lang('messages.close')
                </button>
            </div>
        </div>
    </div>
</div>
