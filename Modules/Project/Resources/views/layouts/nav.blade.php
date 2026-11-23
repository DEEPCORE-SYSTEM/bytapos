<section class="d-print-none">
    <nav class="navbar navbar-expand-lg bg-body border-bottom px-3" aria-label="Projects">
        <div class="container-fluid">
            <a class="navbar-brand" href="{{action('\Modules\Project\Http\Controllers\ProjectController@index') . '?project_view=list_view'}}"><i class="fas fa-project-diagram me-1"></i>@lang('project::lang.project')</a>
            <button type="button" class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#project-navbar" aria-controls="project-navbar" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="project-navbar">
                <ul class="navbar-nav">
                        <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'project') active @endif" href="{{action('\Modules\Project\Http\Controllers\ProjectController@index') . '?project_view=list_view'}}">@lang('project::lang.projects')</a></li>
                        <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'project-task') active @endif" href="{{action('\Modules\Project\Http\Controllers\TaskController@index')}}">@lang('project::lang.my_tasks')</a></li>

                    @if($__is_admin)
                        <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'project-reports') active @endif" href="{{action('\Modules\Project\Http\Controllers\ReportController@index')}}">@lang('report.reports')</a></li>
                        <li class="nav-item"><a class="nav-link @if(request()->get('type') == 'project') active @endif" href="{{action('TaxonomyController@index') . '?type=project'}}">@lang('project::lang.project_categories')</a></li>
                    @endif
                </ul>
            </div>
        </div>
    </nav>
</section>
