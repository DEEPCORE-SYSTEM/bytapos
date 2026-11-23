@if ($__is_repair_enabled)
    @can('repair.create')
        <li class="nav-item">
            <a href="{{ action('SellPosController@create') . '?sub_type=repair' }}"
                title="{{ __('repair::lang.add_repair') }}" data-bs-toggle="tooltip" data-bs-placement="bottom"
                class="nav-link text-success">
                <i class="fa fa-wrench" aria-hidden="true"></i>
                <span class="d-none d-xl-inline ms-1">@lang('repair::lang.repair')</span>
            </a>
        </li>
    @endcan
@endif
