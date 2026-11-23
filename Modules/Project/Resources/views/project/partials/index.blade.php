<div class="row eq-height-row">
    @if ($projects->count() > 0)
        @foreach ($projects as $project)
            <div class="col-md-4 eq-height-col">
                <div class="card card-primary card-outline">
                    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3">
                        <h3 class="card-title fs-6 fw-semibold mb-0">
                            <a
                                href="{{ action('\Modules\Project\Http\Controllers\ProjectController@show', ['project' => $project->id]) }}">
                                {{ ucFirst($project->name) }}
                            </a>
                        </h3>
                        <div class="card-tools float-end">
                            <div class="dropdown">
                                <button class="btn dropdown-toggle btn-sm btn-outline-secondary" type="button" id="action"
                                    data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="true">
                                    <i class="fa fa-ellipsis-v"></i>
                                    &nbsp;@lang('messages.action')
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="action">
                                    <li>
                                        <a class="dropdown-item"
                                            href="{{ action('\Modules\Project\Http\Controllers\ProjectController@show', ['project' => $project->id]) }}">
                                            <i class="fas fa-external-link-alt"></i>
                                            @lang('messages.view')
                                        </a>
                                    </li>
                                    @can('project.edit_project')
                                        <li>
                                            <a data-href="{{ action('\Modules\Project\Http\Controllers\ProjectController@edit', ['project' => $project->id]) }}"
                                                class="dropdown-item cursor-pointer edit_a_project">
                                                <i class="fa fa-edit"></i>
                                                @lang('messages.edit')
                                            </a>
                                        </li>
                                    @endcan
                                    @can('project.delete_project')
                                        <li>
                                            <a data-href="{{ action('\Modules\Project\Http\Controllers\ProjectController@destroy', ['project' => $project->id]) }}"
                                                class="dropdown-item cursor-pointer delete_a_project">
                                                <i class="fas fa-trash"></i>
                                                @lang('messages.delete')
                                            </a>
                                        </li>
                                    @endcan

                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <a class="dropdown-item"
                                            href="{{ action('\Modules\Project\Http\Controllers\ProjectController@show', ['project' => $project->id]) . '?view=overview' }}">
                                            <i class="fas fa-tachometer-alt"></i>
                                            @lang('project::lang.overview')
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item"
                                            href="{{ action('\Modules\Project\Http\Controllers\ProjectController@show', ['project' => $project->id]) . '?view=activities' }}">
                                            <i class="fas fa-chart-line"></i>
                                            @lang('lang_v1.activities')
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item"
                                            href="{{ action('\Modules\Project\Http\Controllers\ProjectController@show', ['project' => $project->id]) . '?view=project_task' }}">
                                            <i class="fa fa-tasks"></i>
                                            @lang('project::lang.task')
                                        </a>
                                    </li>
                                    @if (isset($project->settings['enable_timelog']) && $project->settings['enable_timelog'])
                                        <li>
                                            <a class="dropdown-item"
                                                href="{{ action('\Modules\Project\Http\Controllers\ProjectController@show', ['project' => $project->id]) . '?view=time_log' }}">
                                                <i class="fas fa-clock"></i>
                                                @lang('project::lang.time_logs')
                                            </a>
                                        </li>
                                    @endif

                                    @if (isset($project->settings['enable_notes_documents']) && $project->settings['enable_notes_documents'])
                                        <li>
                                            <a class="dropdown-item"
                                                href="{{ action('\Modules\Project\Http\Controllers\ProjectController@show', ['project' => $project->id]) . '?view=documents_and_notes' }}">
                                                <i class="fas fa-file-image"></i>
                                                @lang('project::lang.documents_and_notes')
                                            </a>
                                        </li>
                                    @endif

                                    @if (isset($project->settings['enable_invoice']) && $project->settings['enable_invoice'] && $project->is_lead_or_admin)
                                        <li>
                                            <a class="dropdown-item"
                                                href="{{ action('\Modules\Project\Http\Controllers\ProjectController@show', ['project' => $project->id]) . '?view=project_invoices' }}">
                                                <i class="fa fa-file"></i>
                                                @lang('project::lang.invoices')
                                            </a>
                                        </li>
                                    @endif

                                    @if ($project->is_lead_or_admin)
                                        <li>
                                            <a class="dropdown-item"
                                                href="{{ action('\Modules\Project\Http\Controllers\ProjectController@show', ['project' => $project->id]) . '?view=project_settings' }}">
                                                <i class="fa fa-cogs"></i>
                                                @lang('role.settings')
                                            </a>
                                        </li>
                                    @endif
                                </ul>
                            </div>
                        </div>

                    </div>

                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                @if (isset($project->customer->name))
                                    <i class="fa fa-briefcase"></i>
                                    {{ $project->customer->name }}
                                @endif <br>
                                <i class="fas fa-user-tie"></i>
                                @lang('project::lang.lead'):
                                {{ $project->lead->user_full_name }}
                                <br>
                                <i class="fas fa-check-circle"></i>
                                @lang('sale.status'):
                                @lang('project::lang.' . $project->status)
                                <br>
                                @if (isset($project->start_date))
                                    <i class="fas fa-calendar-check"></i>
                                    @lang('business.start_date'):
                                    {{ @format_date($project->start_date) }}
                                @endif <br>
                                @if (isset($project->end_date))
                                    <i class="fas fa-calendar-check"></i>
                                    @lang('project::lang.end_date'):
                                    {{ @format_date($project->end_date) }}
                                @endif
                                @if ($project->categories->count() > 0)
                                    <br>
                                    <i class="fa fas fa-gem"></i>
                                    @lang('category.categories'):
                                    <span>
                                        @foreach ($project->categories as $categories)
                                            @if (!$loop->last)
                                                {{ $categories->name . ',' }}
                                            @else
                                                {{ $categories->name }}
                                            @endif
                                        @endforeach
                                    </span>
                                @endif
                            </div>
                            <div class="col-md-4">

                            </div>
                        </div>
                    </div>

                    <div class="card-footer">
                        @includeIf('project::avatar.create', [
                            'max_count' => '10',
                            'members' => $project->members,
                        ])
                    </div>

                </div>

            </div>
            @if ($loop->iteration % 3 == 0)
                <div class="clearfix"></div>
            @endif
        @endforeach
    @else
        <div class="col-md-12">
            <div class="callout callout-info">
                <h4 class="fs-6 fw-semibold">
                    <i class="fa fa-warning"></i>
                    @lang('project::lang.project_not_found')
                </h4>
            </div>
        </div>
    @endif
</div>
@if ($projects->nextPageUrl())
    <a data-href="{{ $projects->nextPageUrl() }}" class="btn w-100 btn-sm btn-info load_more_project">
        @lang('project::lang.load_more')
    </a>
@endif
