<section class="d-print-none">
    <nav class="navbar navbar-expand-lg bg-body border-bottom px-3" aria-label="Superadmin">
        <div class="container-fluid">
            <a class="navbar-brand" href="{{ action('\Modules\Superadmin\Http\Controllers\SuperadminController@index') }}">
                <i class="fas fa-users-cog me-1" aria-hidden="true"></i>@lang('superadmin::lang.superadmin')
            </a>
            <button type="button" class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#superadmin-navbar"
                aria-controls="superadmin-navbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="superadmin-navbar">
                <ul class="navbar-nav">
                    <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'business') active @endif"
                            href="{{ action('\Modules\Superadmin\Http\Controllers\BusinessController@index') }}">@lang('superadmin::lang.all_business')</a></li>
                    <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'superadmin-subscription') active @endif"
                            href="{{ action('\Modules\Superadmin\Http\Controllers\SuperadminSubscriptionsController@index') }}">@lang('superadmin::lang.subscription')</a></li>
                    <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'packages') active @endif"
                            href="{{ action('\Modules\Superadmin\Http\Controllers\PackagesController@index') }}">@lang('superadmin::lang.subscription_packages')</a></li>
                    <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'settings') active @endif"
                            href="{{ action('\Modules\Superadmin\Http\Controllers\SuperadminSettingsController@edit') }}">@lang('superadmin::lang.super_admin_settings')</a></li>
                    <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'communicator') active @endif"
                            href="{{ action('\Modules\Superadmin\Http\Controllers\CommunicatorController@index') }}">@lang('superadmin::lang.communicator')</a></li>
                </ul>
            </div>
        </div>
    </nav>
</section>
