@extends('layouts.app')
@section('title', __('project::lang.view_project'))
@section('content')
<section class="app-content-header">
    <h1 class="mb-0 fs-3">
        <i class="fas fa-check-circle"></i>
        {{ucFirst($project->name)}}
    </h1>
</section>
<section class="app-content">
	<div class="row">
		<div class="col-md-12">
           
           
           	<input type="hidden" name="project_id" id="project_id" value="{{$project->id}}">
            <div class="border rounded bg-body mb-3 overflow-hidden">
                <ul class="nav nav-tabs px-3 pt-2 bg-body-tertiary">
                    <li class="nav-item">
                        <a href="#project_overview" data-bs-toggle="tab" aria-expanded="true" class="nav-link {{ $tab_view == 'overview' ? 'active' : '' }}"
                            data-url="{{ action('\Modules\Project\Http\Controllers\ProjectController@show', ['project' => $project->id]).'?view=overview' }}">
                        	<i class="fas fa-tachometer-alt"></i>
                        	@lang('project::lang.overview')
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="#activities" data-bs-toggle="tab" aria-expanded="true" class="nav-link {{ $tab_view == 'activities' ? 'active' : '' }}">
                            <i class="fas fa-chart-line"></i>
                            @lang('lang_v1.activities')
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="#project_task" data-bs-toggle="tab" aria-expanded="true" class="nav-link {{ $tab_view == 'project_task' ? 'active' : '' }}">
                        	<i class="fa fa-tasks"></i>
                        	@lang('project::lang.task')
                        </a>
                    </li>

                    @if(isset($project->settings['enable_timelog']) && $project->settings['enable_timelog'])
                        <li class="nav-item">
	                        	<a href="#time_log" data-bs-toggle="tab" aria-expanded="true" class="nav-link {{ $tab_view == 'time_log' ? 'active' : '' }}">
                        		<i class="fas fa-clock"></i>
                        		@lang('project::lang.time_logs')
                        	</a>
                        </li>
                    @endif

                    @if(isset($project->settings['enable_notes_documents']) && $project->settings['enable_notes_documents'])
                        <li class="nav-item">
                            <a href="#documents_and_notes" data-bs-toggle="tab" aria-expanded="true" class="nav-link {{ $tab_view == 'documents_and_notes' ? 'active' : '' }}">
                                <i class="fas fa-file-image"></i>
                                @lang('project::lang.documents_and_notes')
                            </a>
                        </li>
                    @endif
                    
                    @if((isset($project->settings['enable_invoice']) && $project->settings['enable_invoice']) && $is_lead_or_admin)
                    <li class="nav-item">
                        <a href="#project_invoices" data-bs-toggle="tab" aria-expanded="true" class="nav-link {{ $tab_view == 'project_invoices' ? 'active' : '' }}">
                            <i class="fa fa-file"></i>
                            @lang('project::lang.invoices')
                        </a>
                    </li>
                    @endif

                    @if($is_lead_or_admin)
                    <li class="nav-item">
                        <a href="#project_settings" data-bs-toggle="tab" aria-expanded="true" class="nav-link {{ $tab_view == 'project_settings' ? 'active' : '' }}">
                            <i class="fa fa-cogs"></i>
                            @lang('role.settings')
                        </a>
                    </li>
                    @endif
                </ul>

                <div class="tab-content p-3">
                    <div class="tab-pane
                        @if($tab_view == 'overview')
                            active
                        @else
                            ''
                        @endif" id="project_overview"> 
                        @includeIf('project::project.partials.overview')
                    </div>

                    <div class="tab-pane
                        @if($tab_view == 'activities')
                            active
                        @else
                            ''
                        @endif" id="activities">
                        <ul class="timeline">
                        </ul>
                    </div>

                    <div class="tab-pane
                        @if($tab_view == 'project_task')
                            active
                        @else
                            ''
                        @endif" id="project_task">

                        <div class="row">
                            
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="assigned_to_filter" class="form-label">@lang('project::lang.assigned_to'):</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">
                                            <i class="fa fa-user"></i>
                                        </span>
                                        <select id="assigned_to_filter" name="assigned_to_filter" class="form-select form-select-sm select2 w-100" style="width: 100%;">
                                            <option value="">{{ __('messages.all') }}</option>
                                            @foreach($project_members as $key => $member)
                                                <option value="{{ $key }}">{{ $member }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>

                            
                            <div class="col-md-3 status_filter {{ isset($project->settings['task_view']) && $project->settings['task_view'] == 'kanban' ? 'd-none' : '' }}">
                                <div class="mb-3">
                                    <label for="status_filter" class="form-label">@lang('sale.status'):</label>
                                    <select id="status_filter" name="status_filter" class="form-select form-select-sm select2 w-100" style="width: 100%;">
                                        <option value="">{{ __('messages.all') }}</option>
                                        @foreach($statuses as $key => $status)
                                            <option value="{{ $key }}">{{ $status }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="priority_filter" class="form-label">@lang('project::lang.priority'):</label>
                                    <select id="priority_filter" name="priority_filter" class="form-select form-select-sm select2 w-100" style="width: 100%;">
                                        <option value="">{{ __('messages.all') }}</option>
                                        @foreach($priorities as $key => $priority)
                                            <option value="{{ $key }}">{{ $priority }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="due_date_filter" class="form-label">@lang('project::lang.due_date'):</label>
                                    <select id="due_date_filter" name="due_date_filter" class="form-select form-select-sm select2 w-100" style="width: 100%;">
                                        <option value="">{{ __('messages.all') }}</option>
                                        @foreach($due_dates as $key => $date)
                                            <option value="{{ $key }}">{{ $date }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>


                        @includeIf('project::task.index')
                    </div>

                    @if(isset($project->settings['enable_timelog']) && $project->settings['enable_timelog'])
                        <div class="tab-pane
                            @if($tab_view == 'time_log')
                                active
                            @else
                                ''
                            @endif" id="time_log">
                        	@includeIf('project::time_logs.index')
                        </div>
                    @endif

                    @if(isset($project->settings['enable_notes_documents']) && $project->settings['enable_notes_documents'])
                        
                        <input type="hidden" name="notable_id" id="notable_id" value="{{$project->id}}">
                        
                        <input type="hidden" name="notable_type" id="notable_type" value="Modules\Project\Entities\Project">
                        <div class="tab-pane document_note_body
                            @if($tab_view == 'documents_and_notes')
                                active
                            @else
                                ''
                            @endif" id="documents_and_notes">
                        </div>
                    @endif

                    @if((isset($project->settings['enable_invoice']) && $project->settings['enable_invoice']) && $is_lead_or_admin)
                        <div class="tab-pane
                            @if($tab_view == 'project_invoices')
                                active
                            @else
                                ''
                            @endif" id="project_invoices">
                            @includeif('project::invoice.index')
                        </div>
                    @endif
                    @if($is_lead_or_admin)
                        <div class="tab-pane
                            @if($tab_view == 'project_settings')
                                active
                            @else
                                ''
                            @endif" id="project_settings">
                            @includeIf('project::settings.create')
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade project_task_model" tabindex="-1" role="dialog"></div>
    <div class="modal fade" tabindex="-1" role="dialog" id="time_log_model"></div>
    <div class="modal fade view_project_task_model" tabindex="-1" role="dialog"></div>
    <div class="modal fade payment_modal" tabindex="-1" role="dialog" 
    aria-labelledby="gridSystemModalLabel"></div>
    <div class="modal fade edit_payment_modal" tabindex="-1" role="dialog" 
    aria-labelledby="gridSystemModalLabel"></div>
</section>
{!! module_frontend_vite('Project', 'Resources/assets/sass/project.css') !!}
@endsection
@section('javascript')
{!! module_frontend_vite('Project', 'Resources/assets/js/project.js') !!}
<script src="{{ frontend_asset('js/payment.js') }}"></script>
<script type="text/javascript">
    var tab_view = '{!!$tab_view!!}';

    if (tab_view == 'activities') {
        initializeActivities();
    } else if (tab_view == 'project_task') {
        initializeProjectTaskDatatable();
    } else if (tab_view == 'time_log') {
        initializeTimeLogDatatable();
    } else if (tab_view == 'documents_and_notes') {
        initializeNotesDataTable();
    } else if (tab_view == 'project_invoices') {
        initializeInvoiceDatatable();
    }
</script>
@endsection
