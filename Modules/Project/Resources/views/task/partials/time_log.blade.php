<div class="card card-info card-outline">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3">
        <h4 class="card-title fs-6 fw-semibold">
            <a data-bs-toggle="collapse" data-bs-parent="#accordion" href="#project_task_time_log" class="collapsed" aria-expanded="false">
                @lang('project::lang.time_logs')
            </a>
        </h4>
        @if($can_crud_timelog || $is_lead_or_admin)
            <div class="card-tools float-end">
                <button type="button" class="btn btn-sm btn-primary add_time_log float-end" data-href="{{action('\Modules\Project\Http\Controllers\ProjectTimeLogController@create', ['task_id' => $project_task->id, 'project_id' => $project_task->project_id])}}">
                    @lang('messages.add')&nbsp;
                    <i class="fa fa-plus"></i>
                </button>
            </div>
        @endif
    </div>
    <div id="project_task_time_log" class="collapse" aria-expanded="false">
        <div class="card-body">
            <table class="table align-middle table-striped table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th> @lang('project::lang.start_date_time')</th>
                        <th>@lang('project::lang.end_date_time')</th>
                        <th>@lang('project::lang.work_hour')</th>
                        <th>@lang('role.user')</th>
                        <th>@lang('brand.note')</th>
                    </tr>
                </thead>
                <tbody id="task-timelog">
                    @includeIf('project::task.partials.time_log_table_body')
                </tbody>
            </table>
        </div>
    </div>
</div>
