@if ($__is_repair_enabled)
    @can('repair.create')
        <a href="{{ action('SellPosController@create') . '?sub_type=repair' }}"
            title="{{ __('repair::lang.add_repair') }}" class="btn btn-sm btn-primary">
            <i class="fa fa-wrench me-md-1" aria-hidden="true"></i><span class="d-none d-md-inline">@lang('repair::lang.repair')</span>
        </a>
    @endcan
@endif
