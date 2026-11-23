@php
    $sidebar_colors = [
        'blue' => 'primary',
        'black' => 'dark',
        'green' => 'success',
        'red' => 'danger',
        'cyan' => 'info',
        'gray' => 'secondary',
    ];
    $sidebar_color = $sidebar_colors[Session::get('business.theme_color', 'blue')] ?? 'primary';
@endphp
<aside class="app-sidebar bg-{{ $sidebar_color }} shadow d-print-none" data-bs-theme="dark">
    <div class="sidebar-brand bg-{{ $sidebar_color }} border-bottom border-light border-opacity-25">
        <a href="{{ route('home') }}" class="brand-link text-white">
            <span class="brand-text fw-light">{{ Session::get('business.name') }}</span>
        </a>
    </div>
    <div class="sidebar-wrapper">
        <nav class="mt-2" aria-label="Main navigation">
            @if (isset($admin_sidebar_menu_html))
                {!! $admin_sidebar_menu_html !!}
            @else
                <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu" data-accordion="false">
                    <li class="nav-header text-info">Error loading menu</li>
                    <li class="nav-item"><a class="nav-link bg-white text-primary" href="{{ route('home') }}"><i class="nav-icon fa fa-home"></i> <span>Home</span></a></li>
                </ul>
            @endif
        </nav>
    </div>
</aside>
