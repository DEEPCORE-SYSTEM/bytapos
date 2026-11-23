@if($can_crud_task || $is_lead_or_admin)
<button type="button" class="btn btn-sm btn-primary task_btn float-end m-1" data-href="{{action('\Modules\Project\Http\Controllers\TaskController@create', ['project_id' => $project->id])}}">
    @lang('messages.add')&nbsp;
    <i class="fa fa-plus"></i>
</button>
@endif
<div class="btn-group float-end m-1" role="group">
        <input type="radio" name="task_view" value="list_view" id="task_view_list" class="btn-check task_view"
           @if((!empty($project->settings) && !isset($project->settings['task_view'])) || (isset($project->settings['task_view']) &&
                $project->settings['task_view'] == 'list_view'))
                checked
            @endif autocomplete="off">
    <label class="btn btn-info btn-sm" for="task_view_list">
        @lang('project::lang.list_view')
    </label>
        <input type="radio" name="task_view" value="kanban" id="task_view_kanban" class="btn-check task_view"
            @if(isset($project->settings['task_view']) &&
            $project->settings['task_view'] == 'kanban')
                checked
            @endif autocomplete="off">
    <label class="btn btn-info btn-sm" for="task_view_kanban">
        @lang('project::lang.kanban_board')
    </label>
</div>
<br><br>
<div class="table-responsive
    @if(isset($project->settings['task_view']) &&
        $project->settings['task_view'] != 'list_view')
        hide
    @endif">
    <table class="table table-sm table-striped table-hover align-middle" id="project_task_table">
        <thead>
            <tr>
                <th> @lang('messages.action')</th>
                <th class="col-md-4"> @lang('project::lang.subject')</th>
                <th class="col-md-2"> @lang('project::lang.assigned_to')</th>
                <th> @lang('project::lang.priority')</th>
                <th> @lang('business.start_date')</th>
                <th>@lang('project::lang.due_date')</th>
                <th>@lang('sale.status')</th>
                <th>@lang('project::lang.assigned_by')</th>
                <th>@lang('project::lang.task_custom_field_1')</th>
                <th>@lang('project::lang.task_custom_field_2')</th>
                <th>@lang('project::lang.task_custom_field_3')</th>
                <th>@lang('project::lang.task_custom_field_4')</th>
            </tr>
        </thead>
    </table>
</div>

<div class="custom-kanban-board
    @if(isset($project->settings['task_view']) &&
    $project->settings['task_view'] != 'kanban')
        hide
    @endif">
    <div class="page">
        <div class="main">
            <div class="meta-tasks-wrapper">
                <div id="myKanban" class="meta-tasks"></div>
            </div>
        </div>
    </div>
</div>
