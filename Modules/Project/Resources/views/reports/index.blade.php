@extends('layouts.app')
@section('title', __('project::lang.project_report'))

@section('content')
@include('project::layouts.nav')
<section class="app-content-header">
	<h1 class="mb-0 fs-3">
    	@lang('project::lang.project_report')
    </h1>
</section>
<section class="app-content">
	<div class="row">
		<div class="col-md-4">
			<div class="card">
				<div class="card-body text-center">
					<i class="fas fa-hourglass-half fs-5"></i> <br>
					<span class="fs-5">
						@lang('project::lang.time_log_report') <br>
						<small class="d-block fs-6 fw-normal text-body-secondary">@lang('project::lang.by_employees')</small>
					</span>
				</div>
				<div class="card-footer text-center">
					<a href="{{action('\Modules\Project\Http\Controllers\ReportController@getEmployeeTimeLogReport')}}" class="btn btn-sm btn-primary w-100">
						<i class="fa fa-eye"></i>
						@lang("messages.view")
					</a>
				</div>
			</div>
		</div>
		<div class="col-md-4">
			<div class="card">
				<div class="card-body text-center">
					<i class="fas fa-hourglass-half fs-5"></i> <br>
					<span class="fs-5">
						@lang('project::lang.time_log_report') <br>
						<small class="d-block fs-6 fw-normal text-body-secondary">@lang('project::lang.by_projects')</small>
					</span>
				</div>
				<div class="card-footer text-center">
					<a href="{{action('\Modules\Project\Http\Controllers\ReportController@getProjectTimeLogReport')}}" class="btn btn-sm btn-primary w-100">
						<i class="fa fa-eye"></i>
						@lang("messages.view")
					</a>
				</div>
			</div>
		</div>
	</div>
{!! module_frontend_vite('Project', 'Resources/assets/sass/project.css') !!}
</section>
@endsection
