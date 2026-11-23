<form action="{{ action('\Modules\Project\Http\Controllers\ProjectController@postSettings', ['project_id' => $project->id]) }}" id="settings_form" method="POST">
    @csrf
    @method('PUT')

    <div class="row g-3 mb-3">
        
        <div class="col-md-4">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="enable_timelog" id="enable_timelog" value="1"
                    {{ isset($project->settings['enable_timelog']) && $project->settings['enable_timelog'] ? 'checked' : '' }}>
                <label class="form-check-label" for="enable_timelog">@lang('project::lang.enable_timelog')</label>
            </div>
        </div>

        
        <div class="col-md-4">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="enable_notes_documents" id="enable_notes_documents" value="1"
                    {{ isset($project->settings['enable_notes_documents']) && $project->settings['enable_notes_documents'] ? 'checked' : '' }}>
                <label class="form-check-label" for="enable_notes_documents">@lang('project::lang.enable_notes_documents')</label>
            </div>
        </div>

        
        <div class="col-md-4">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="enable_invoice" id="enable_invoice" value="1"
                    {{ isset($project->settings['enable_invoice']) && $project->settings['enable_invoice'] ? 'checked' : '' }}>
                <label class="form-check-label" for="enable_invoice">@lang('project::lang.enable_invoice')</label>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        
        <div class="col-md-4">
                        <span class="form-label d-block">@lang('project::lang.task_view'):</span>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="task_view" id="task_view_list" value="list_view" required
                    {{ isset($project->settings['task_view']) && $project->settings['task_view'] == 'list_view' ? 'checked' : '' }}>
                <label class="form-check-label" for="task_view_list">@lang('project::lang.list_view')</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="task_view" id="task_view_kanban" value="kanban" required
                    {{ isset($project->settings['task_view']) && $project->settings['task_view'] == 'kanban' ? 'checked' : '' }}>
                <label class="form-check-label" for="task_view_kanban">@lang('project::lang.kanban_board')</label>
            </div>
        </div>

        
        <div class="col-md-4">
            <div class="mb-3">
                <label for="task_id_prefix" class="form-label">@lang('project::lang.task_id_prefix'):</label>
                <input type="text" id="task_id_prefix" name="task_id_prefix" class="form-control form-control-sm" required 
                    value="{{ $project->settings['task_id_prefix'] ?? '' }}">
            </div>
        </div>
    </div>

    <div class="row border-bottom pb-2 mb-2">
        <div class="col-md-6 fw-semibold">@lang('user.permissions')</div>
        <div class="col-md-3 fw-semibold">@lang('project::lang.members')</div>
    </div>

    
    <div class="row align-items-center py-2 border-bottom">
        <div class="col-md-6">
            <label for="members_crud_task" class="form-label">@lang('project::lang.add_a_task')</label>
        </div>
        <div class="col-md-3">
            <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" id="members_crud_task" name="members_crud_task" value="1"
                    {{ isset($project->settings['members_crud_task']) && $project->settings['members_crud_task'] ? 'checked' : '' }}>
            </div>
        </div>
    </div>

    <div class="row align-items-center py-2 border-bottom">
        <div class="col-md-6">
            <label for="members_crud_timelog" class="form-label">@lang('project::lang.add_time_log')</label>
        </div>
        <div class="col-md-3">
            <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" id="members_crud_timelog" name="members_crud_timelog" value="1"
                    {{ isset($project->settings['members_crud_timelog']) && $project->settings['members_crud_timelog'] ? 'checked' : '' }}>
            </div>
        </div>
    </div>

    <div class="row align-items-center py-2 mb-3">
        <div class="col-md-6">
            <label for="members_crud_note" class="form-label">@lang('project::lang.add_notes_docs')</label>
        </div>
        <div class="col-md-3">
            <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" id="members_crud_note" name="members_crud_note" value="1"
                    {{ isset($project->settings['members_crud_note']) && $project->settings['members_crud_note'] ? 'checked' : '' }}>
            </div>
        </div>
    </div>

    
    <div class="row">
        <div class="col-md-12">
            <button type="submit" class="btn btn-primary btn-sm float-end">
                @lang('messages.update')
            </button>
        </div>
    </div>
</form>
