<section class="d-print-none">
    <nav class="navbar navbar-expand-lg bg-body border-bottom px-3" aria-label="Repair">
        <div class="container-fluid">
            <a class="navbar-brand" href="{{ action('\Modules\Repair\Http\Controllers\DashboardController@index') }}"><i class="fas fa-wrench me-1" aria-hidden="true"></i>@lang('repair::lang.repair')</a>
            <button type="button" class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#repair-navbar" aria-controls="repair-navbar" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="repair-navbar">
                <ul class="navbar-nav">
                    @if(auth()->user()->can('job_sheet.create') || auth()->user()->can('job_sheet.view_assigned') || auth()->user()->can('job_sheet.view_all'))
                        <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'job-sheet' && empty(request()->segment(3))) active @endif" href="{{ action('\Modules\Repair\Http\Controllers\JobSheetController@index') }}">@lang('repair::lang.job_sheets')</a></li>
                    @endif
                    @can('job_sheet.create')
                        <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'job-sheet' && request()->segment(3) == 'create') active @endif" href="{{ action('\Modules\Repair\Http\Controllers\JobSheetController@create') }}">@lang('repair::lang.add_job_sheet')</a></li>
                    @endcan
                    @can('repair.view')
                        <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'repair' && empty(request()->segment(3))) active @endif" href="{{ action('\Modules\Repair\Http\Controllers\RepairController@index') }}">@lang('repair::lang.list_invoices')</a></li>
                    @endcan
                    @can('repair.create')
                        <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'repair' && request()->segment(3) == 'create') active @endif" href="{{ action('SellPosController@create') . '?sub_type=repair' }}">@lang('repair::lang.add_invoice')</a></li>
                    @endcan
                    @if(auth()->user()->can('brand.view') || auth()->user()->can('brand.create'))
                        <li class="nav-item"><a class="nav-link @if(request()->segment(1) == 'brands') active @endif" href="{{ action('BrandController@index') }}">@lang('brand.brands')</a></li>
                    @endif
                    @can('edit_repair_settings')
                        <li class="nav-item"><a class="nav-link @if(request()->segment(1) == 'repair' && request()->segment(2) == 'repair-settings') active @endif" href="{{ action('\Modules\Repair\Http\Controllers\RepairSettingsController@index') }}">@lang('messages.settings')</a></li>
                    @endcan
                </ul>
            </div>
        </div>
    </nav>
</section>
