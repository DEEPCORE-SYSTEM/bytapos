@if ($__is_repair_enabled)
    @can('repair.create')
        <a href="{{ action('SellPosController@create') . '?sub_type=repair' }}"
            title="{{ __('repair::lang.add_repair') }}" class="btn btn-sm btn-primary">
            <i class="fa fa-wrench me-1" aria-hidden="true"></i>@lang('repair::lang.repair')
        </a>
    @endcan
@endif
