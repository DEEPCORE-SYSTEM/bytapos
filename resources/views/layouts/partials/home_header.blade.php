@php
    $business_logo = Session::get('business.logo');
    $business_logo_exists = ! empty($business_logo)
        && file_exists(public_path('uploads/business_logos/'.$business_logo));
    $business_name = Session::get('business.name', env('APP_TITLE', config('app.name')));
@endphp
<nav class="navbar navbar-expand-lg navbar-dark bg-dark border-bottom sticky-top">
    <div class="container-fluid px-3 px-lg-4">
        <a class="navbar-brand fw-semibold d-flex align-items-center gap-2" href="{{ url('/') }}">
            <span>BYTAPOS</span>
            <img src="{{ asset('img/bytahex-brand.png') }}"
                alt="BYTAHEX" style="height: 28px; width: 28px; object-fit: contain; border-radius: 5px;">
        </a>

        <button type="button" class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#public-navbar"
            aria-controls="public-navbar" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div id="public-navbar" class="collapse navbar-collapse">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                @if (Auth::check())
                    <li class="nav-item">
                        <a class="nav-link" href="{{ action('HomeController@index') }}">
                            <i class="fas fa-home me-2" aria-hidden="true"></i>@lang('home.home')
                        </a>
                    </li>
                @endif

                @if (Route::has('frontend-pages') && config('app.env') != 'demo' && !empty($frontend_pages))
                    @foreach ($frontend_pages as $page)
                        <li class="nav-item">
                            <a class="nav-link"
                                href="{{ action('\Modules\Superadmin\Http\Controllers\PageController@showPage', $page->slug) }}">
                                <i class="fas fa-file-alt me-2" aria-hidden="true"></i>{{ $page->title }}
                            </a>
                        </li>
                    @endforeach
                @endif
            </ul>

            @if (Route::has('login'))
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    @guest
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('login') }}">
                                <i class="fas fa-sign-in-alt me-2" aria-hidden="true"></i>@lang('lang_v1.login')
                            </a>
                        </li>
                        @if (app(\App\Utils\BusinessUtil::class)->isBusinessRegistrationOpen())
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('business.getRegister') }}">
                                    <i class="fas fa-user-plus me-2" aria-hidden="true"></i>@lang('lang_v1.register')
                                </a>
                            </li>
                        @endif
                    @else
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="public-user-menu" role="button"
                                data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-user-circle me-2" aria-hidden="true"></i>{{ Auth::user()->first_name }}
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="public-user-menu">
                                <li>
                                    <a class="dropdown-item" href="{{ action('HomeController@index') }}">
                                        <i class="fas fa-tachometer-alt me-2" aria-hidden="true"></i>Dashboard
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item" href="{{ route('logout') }}"
                                        onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                        <i class="fas fa-sign-out-alt me-2" aria-hidden="true"></i>Cerrar sesión
                                    </a>
                                </li>
                            </ul>
                            <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                @csrf
                            </form>
                        </li>
                    @endguest
                </ul>
            @endif
        </div>
    </div>
</nav>
