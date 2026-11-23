@extends('layouts.app')
@section('title', __('project::lang.project_report'))

@section('content')
@include('project::layouts.nav')
<section class="app-content-header">
    <h1 class="mb-0 fs-3">
        @lang('report.reports')
        <small class="d-block fs-6 fw-normal text-body-secondary">
            @lang('project::lang.time_logs') @lang('project::lang.by_employees')
        </small>
    </h1>
</section>
<section class="app-content">
    @component('components.filters', ['title' => __('report.filters')])
        <div class="row w-100">
            
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="employee_timelog_report_user_id" class="form-label">@lang('role.user'):</label>
                    <select id="employee_timelog_report_user_id" name="user_id[]" class="form-select form-select-sm select2 w-100" multiple style="width: 100%;">
                        @foreach($employees as $key => $employee)
                            <option value="{{ $key }}">{{ $employee }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="employee_timelog_report_project_id" class="form-label">@lang('project::lang.project'):</label>
                    <select id="employee_timelog_report_project_id" name="project_id[]" class="form-select form-select-sm select2 w-100" multiple style="width: 100%;">
                        @foreach($projects as $key => $project)
                            <option value="{{ $key }}">{{ $project }}</option>
                        @endforeach
                    </select>
                </div>    
            </div>

            
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="employee_timelog_report_daterange" class="form-label">@lang('report.date_range'):</label>
                    <input type="text" id="employee_timelog_report_daterange" name="date_range" class="form-control form-control-sm" placeholder="{{ __('lang_v1.select_a_date_range') }}" readonly>
                </div>
            </div>
        </div>
    @endcomponent

    
    <div class="card">
        <div class="card-body employee_time_logs_report">
            
        </div>
    </div>
</section>

@endsection
@section('javascript')
{!! module_frontend_vite('Project', 'Resources/assets/js/project.js') !!}
<script type="text/javascript">
    $(document).ready(function() {
        getEmployeeTimeLogReport();
    });
</script>
@endsection
