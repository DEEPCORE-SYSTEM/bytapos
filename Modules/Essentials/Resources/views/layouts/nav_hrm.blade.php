<section class="d-print-none">
    <nav class="navbar navbar-expand-lg bg-body border-bottom px-3" aria-label="HRM">
        <div class="container-fluid">
            <a class="navbar-brand" href="{{ action('\Modules\Essentials\Http\Controllers\DashboardController@hrmDashboard') }}"><i class="fas fa-users me-1" aria-hidden="true"></i>@lang('essentials::lang.hrm')</a>
            <button type="button" class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#hrm-navbar" aria-controls="hrm-navbar" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="hrm-navbar">
                <ul class="navbar-nav">
                    @can('essentials.crud_leave_type')
                        <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'leave-type') active @endif" href="{{ action('\Modules\Essentials\Http\Controllers\EssentialsLeaveTypeController@index') }}">@lang('essentials::lang.leave_type')</a></li>
                    @endcan
                    @if(auth()->user()->can('essentials.crud_all_leave') || auth()->user()->can('essentials.crud_own_leave'))
                        <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'leave') active @endif" href="{{ action('\Modules\Essentials\Http\Controllers\EssentialsLeaveController@index') }}">@lang('essentials::lang.leave')</a></li>
                    @endif
                    @if(auth()->user()->can('essentials.crud_all_attendance') || auth()->user()->can('essentials.view_own_attendance'))
                        <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'attendance') active @endif" href="{{ action('\Modules\Essentials\Http\Controllers\AttendanceController@index') }}">@lang('essentials::lang.attendance')</a></li>
                    @endif
                    @if(auth()->user()->can('essentials.view_allowance_and_deduction') || auth()->user()->can('essentials.add_allowance_and_deduction'))
                        <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'allowance-deduction') active @endif" href="{{ action('\Modules\Essentials\Http\Controllers\EssentialsAllowanceAndDeductionController@index') }}">@lang('essentials::lang.allowance_and_deduction')</a></li>
                    @endif
                    <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'payroll') active @endif" href="{{ action('\Modules\Essentials\Http\Controllers\PayrollController@index') }}">@lang('essentials::lang.payroll')</a></li>
                    <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'holiday') active @endif" href="{{ action('\Modules\Essentials\Http\Controllers\EssentialsHolidayController@index') }}">@lang('essentials::lang.holiday')</a></li>
                    @can('essentials.crud_department')
                        <li class="nav-item"><a class="nav-link @if(request()->get('type') == 'hrm_department') active @endif" href="{{ action('TaxonomyController@index') . '?type=hrm_department' }}">@lang('essentials::lang.departments')</a></li>
                    @endcan
                    @can('essentials.crud_designation')
                        <li class="nav-item"><a class="nav-link @if(request()->get('type') == 'hrm_designation') active @endif" href="{{ action('TaxonomyController@index') . '?type=hrm_designation' }}">@lang('essentials::lang.designations')</a></li>
                    @endcan
                    @can('edit_essentials_settings')
                        <li class="nav-item"><a class="nav-link @if(request()->segment(1) == 'hrm' && request()->segment(2) == 'settings') active @endif" href="{{ action('\Modules\Essentials\Http\Controllers\EssentialsSettingsController@edit') }}">@lang('business.settings')</a></li>
                    @endcan
                </ul>
            </div>
        </div>
    </nav>
</section>
