@extends('layouts.app')
@section('title', __('project::lang.project'))

@section('content')
@include('project::layouts.nav')
<section class="app-content-header">
	<h1 class="mb-0 fs-3">
    	@lang('project::lang.projects')
    	<small class="d-block fs-6 fw-normal text-body-secondary"> @lang('project::lang.all_projects')</small>
    </h1>
</section>

<section class="app-content">
    
    @if($project_view == 'list_view')
        <div class="row">
            @foreach($project_stats as $project)
                <div class="col-md-3 col-sm-6 col-12 project_stats">
                    <div class="info-box">
                        
                        <span class="info-box-icon text-white
 {{ $project->status == 'not_started' ? 'bg-danger' : '' }}
 {{ $project->status == 'on_hold' ? 'bg-warning' : '' }}
 {{ $project->status == 'cancelled' ? 'bg-danger' : '' }}
 {{ $project->status == 'in_progress' ? 'bg-info' : '' }}
 {{ $project->status == 'completed' ? 'bg-success' : '' }}">
                            <i class="fas 
 {{ $project->status == 'not_started' ? 'fa-exclamation' : '' }}
 {{ $project->status == 'on_hold' ? 'fa-exclamation-triangle' : '' }}
 {{ $project->status == 'cancelled' ? 'fa-times-circle' : '' }}
 {{ $project->status == 'in_progress' ? 'fa-sync' : '' }}
 {{ $project->status == 'completed' ? 'fa-check' : '' }}">
                            </i>
                        </span>
                        <div class="info-box-content">
                            <span class="info-box-text">{{ $statuses[$project->status] }}</span>
                            <span class="info-box-number">{{ $project->count }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3">
            <h3 class="card-title fs-6 fw-semibold mb-0">@lang('project::lang.projects')</h3>
            <div class="card-tools float-end">
                
                <div class="btn-group" role="group">
                        <input type="radio" name="project_view" value="list_view" id="project_view_list"
                            class="btn-check project_view" {{ $project_view == 'list_view' ? 'checked' : '' }}
                            data-href="{{ action('\Modules\Project\Http\Controllers\ProjectController@index', ['project_view' => 'list_view']) }}" autocomplete="off">
                    <label class="btn btn-info btn-sm" for="project_view_list">
                        @lang('project::lang.list_view')
                    </label>
                        <input type="radio" name="project_view" value="kanban" id="project_view_kanban"
                            class="btn-check project_view" {{ $project_view == 'kanban' ? 'checked' : '' }}
                            data-href="{{ action('\Modules\Project\Http\Controllers\ProjectController@index', ['project_view' => 'kanban']) }}" autocomplete="off">
                    <label class="btn btn-info btn-sm" for="project_view_kanban">
                        @lang('project::lang.kanban_board')
                    </label>
                </div>

                
                @can('project.create_project')
                    <button type="button" class="btn btn-primary btn-sm add_new_project"
                        data-href="{{ action('\Modules\Project\Http\Controllers\ProjectController@create') }}">
                        @lang('project::lang.new_project')&nbsp;<i class="fa fa-plus"></i>
                    </button>
                @endcan
            </div>
        </div>

        <div class="card-body">
            <div class="row">
                
                @if($project_view == 'list_view')
                    <div class="col-md-3 project_status_filter">
                        <div class="mb-3">
                            <label for="project_status_filter" class="form-label">@lang('sale.status'):</label>
                            <select id="project_status_filter" name="project_status_filter" class="form-select form-select-sm select2 w-100" style="width: 100%;">
                                <option value="">{{ __('messages.all') }}</option>
                                @foreach($statuses as $key => $status)
                                    <option value="{{ $key }}">{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                @endif

                
                <div class="col-md-3">
                    <div class="mb-3">
                        <label for="project_end_date_filter" class="form-label">@lang('project::lang.end_date'):</label>
                        <select id="project_end_date_filter" name="project_end_date_filter" class="form-select form-select-sm select2 w-100" style="width: 100%;">
                            <option value="">{{ __('messages.all') }}</option>
                            @foreach($due_dates as $key => $date)
                                <option value="{{ $key }}">{{ $date }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                
                <div class="col-md-3">
                    <div class="mb-3">
                        <label for="project_categories_filter" class="form-label">@lang('project::lang.category'):</label>
                        <select id="project_categories_filter" name="project_categories_filter" class="form-select form-select-sm select2 w-100" style="width: 100%;">
                            <option value="">{{ __('messages.all') }}</option>
                            @foreach($categories as $key => $category)
                                <option value="{{ $key }}">{{ $category }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            
            @if($project_view == 'list_view')
                <div class="project_html"></div>
            @endif

            
            @if($project_view == 'kanban')
                <div class="project-kanban-board">
                    <div class="page">
                        <div class="main">
                            <div class="meta-tasks-wrapper">
                                <div id="myKanban" class="meta-tasks"></div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    
    <div class="modal fade" tabindex="-1" role="dialog" id="project_model"></div>
</section>

{!! module_frontend_vite('Project', 'Resources/assets/sass/project.css') !!}
@endsection
@section('javascript')
{!! module_frontend_vite('Project', 'Resources/assets/js/project.js') !!}

@endsection
