@inject('request', 'Illuminate\Http\Request')
@php
    $business_logo = Session::get('business.logo');
    $business_logo_exists = !empty($business_logo)
        && file_exists(public_path('uploads/business_logos/' . $business_logo));
@endphp
<nav class="app-header navbar navbar-expand bg-body d-print-none" role="navigation">
    <div class="container-fluid">
        <ul class="navbar-nav align-items-center">
            <li class="nav-item">
                <a href="#" class="nav-link" data-lte-toggle="sidebar" role="button" aria-label="Toggle navigation">
                    <i class="bi bi-list" aria-hidden="true"></i>
                </a>
            </li>
            @if (app(\App\Utils\ModuleUtil::class)->isSuperadminInstalled())
                @includeIf('superadmin::layouts.partials.active_subscription')
            @endif
            @if ($business_logo_exists)
                <li class="nav-item d-lg-none">
                    <a href="{{ route('home') }}" class="d-inline-flex align-items-center px-1 text-decoration-none"
                        aria-label="{{ Session::get('business.name') }}">
                        <img src="{{ asset('uploads/business_logos/' . $business_logo) }}"
                            alt="{{ Session::get('business.name') }}"
                            style="max-height: 30px; max-width: 140px; width: auto; object-fit: contain;">
                    </a>
                </li>
            @endif
        </ul>

        <ul class="navbar-nav ms-auto align-items-center">
            @if (Module::has('Essentials'))
                @includeIf('essentials::layouts.partials.header_part')
            @endif

            <li class="nav-item dropdown">
                <button id="header_shortcut_dropdown" type="button"
                    class="nav-link border-0 bg-transparent text-success dropdown-toggle"
                    data-bs-toggle="dropdown" aria-expanded="false" title="@lang('messages.add')">
                    <i class="fas fa-plus-circle" aria-hidden="true"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    @if (config('app.env') != 'demo')
                        <li><a class="dropdown-item" href="{{ route('calendar') }}"><i
                                    class="fas fa-calendar-alt me-2" aria-hidden="true"></i>@lang('lang_v1.calendar')</a></li>
                    @endif
                    @if (Module::has('Essentials'))
                        <li><a href="#" class="dropdown-item btn-modal"
                                data-href="{{ action('\Modules\Essentials\Http\Controllers\ToDoController@create') }}"
                                data-container="#task_modal"><i class="fas fa-clipboard-check me-2"
                                    aria-hidden="true"></i>@lang('essentials::lang.add_to_do')</a></li>
                    @endif
                    @if (auth()->user()->hasRole('Admin#' . auth()->user()->business_id))
                        <li><a id="start_tour" class="dropdown-item" href="#"><i
                                    class="fas fa-question-circle me-2" aria-hidden="true"></i>@lang('lang_v1.application_tour')</a></li>
                    @endif
                </ul>
            </li>

            <li class="nav-item d-none d-sm-block">
                <button id="btnCalculator" title="@lang('lang_v1.calculator')" type="button"
                    class="nav-link border-0 bg-transparent text-success popover-default" data-bs-toggle="popover"
                    data-bs-trigger="click" data-bs-content='@include("layouts.partials.calculator")' data-bs-html="true"
                    data-bs-placement="bottom"><i class="fa fa-calculator" aria-hidden="true"></i></button>
            </li>

            @if ($request->segment(1) == 'pos')
                @can('view_cash_register')
                    <li class="nav-item"><button type="button" id="register_details"
                            title="{{ __('cash_register.register_details') }}" data-bs-toggle="tooltip"
                            data-bs-placement="bottom" class="nav-link border-0 bg-transparent text-success btn-modal"
                            data-container=".register_details_modal"
                            data-href="{{ action('CashRegisterController@getRegisterDetails') }}"><i
                                class="fa fa-briefcase" aria-hidden="true"></i></button></li>
                @endcan
                @can('close_cash_register')
                    <li class="nav-item"><button type="button" id="close_register"
                            title="{{ __('cash_register.close_register') }}" data-bs-toggle="tooltip"
                            data-bs-placement="bottom" class="nav-link border-0 bg-transparent text-danger btn-modal"
                            data-container=".close_register_modal"
                            data-href="{{ action('CashRegisterController@getCloseRegister') }}"><i
                                class="fa fa-window-close" aria-hidden="true"></i></button></li>
                @endcan
            @endif

            @if (in_array('pos_sale', $enabled_modules))
                @can('sell.create')
                    <li class="nav-item"><a href="{{ action('SellPosController@create') }}" title="@lang('sale.pos_sale')"
                            data-bs-toggle="tooltip" data-bs-placement="bottom" class="nav-link text-success"><i
                                class="fa fa-th-large" aria-hidden="true"></i><span
                                class="d-none d-lg-inline ms-1">@lang('sale.pos_sale')</span></a></li>
                @endcan
            @endif

            @if (Module::has('Repair'))
                @includeIf('repair::layouts.partials.header')
            @endif

            @can('profit_loss_report.view')
                <li class="nav-item"><button type="button" id="view_todays_profit"
                        title="{{ __('home.todays_profit') }}" data-bs-toggle="tooltip" data-bs-placement="bottom"
                        class="nav-link border-0 bg-transparent text-success"><i class="fas fa-money-bill-alt"
                            aria-hidden="true"></i></button></li>
            @endcan

            @include('layouts.partials.header-notifications')

            <li class="nav-item dropdown user-menu">
                <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    @php $profile_photo = auth()->user()->media; @endphp
                    @if (!empty($profile_photo) && is_file(public_path('uploads/media/' . basename($profile_photo->file_name))))
                        <img src="{{ $profile_photo->display_url }}" class="user-image" alt="User Image">
                    @else
                        <i class="fas fa-user-circle fa-lg" aria-hidden="true"></i>
                    @endif
                    <span class="d-none d-md-inline">{{ Auth::user()->first_name }} {{ Auth::user()->last_name }}</span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li class="user-header">
                        @if ($business_logo_exists)
                            <img src="{{ asset('uploads/business_logos/' . $business_logo) }}" alt="Logo">
                        @endif
                        <p>{{ Auth::user()->first_name }} {{ Auth::user()->last_name }}</p>
                    </li>
                    <li class="user-footer">
                        <a href="{{ action('UserController@getProfile') }}"
                            class="btn btn-outline-secondary btn-sm">@lang('lang_v1.profile')</a>
                        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
                        <a href="#" class="btn btn-outline-secondary btn-sm"
                            onclick="event.preventDefault(); document.getElementById('logout-form').submit();">@lang('lang_v1.sign_out')</a>
                    </li>
                </ul>
            </li>
        </ul>
    </div>
</nav>
