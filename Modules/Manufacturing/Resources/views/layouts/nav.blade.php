<section class="d-print-none">
    <nav class="navbar navbar-expand-lg bg-body border-bottom px-3" aria-label="Manufacturing">
        <div class="container-fluid">
            <a class="navbar-brand" href="{{action('\Modules\Manufacturing\Http\Controllers\RecipeController@index')}}"><i class="fas fa-industry me-1"></i>@lang('manufacturing::lang.manufacturing')</a>
            <button type="button" class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#manufacturing-navbar" aria-controls="manufacturing-navbar" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="manufacturing-navbar">
                <ul class="navbar-nav">
                    @can('manufacturing.access_recipe')
                        <li class="nav-item"><a class="nav-link @if(request()->segment(1) == 'manufacturing' && in_array(request()->segment(2), ['recipe', 'add-ingredient'])) active @endif" href="{{action('\Modules\Manufacturing\Http\Controllers\RecipeController@index')}}">@lang('manufacturing::lang.recipe')</a></li>
                    @endcan

                    @can('manufacturing.access_production')
                        <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'production') active @endif" href="{{action('\Modules\Manufacturing\Http\Controllers\ProductionController@index')}}">@lang('manufacturing::lang.production')</a></li>
                        <li class="nav-item"><a class="nav-link @if(request()->segment(1) == 'manufacturing' && request()->segment(2) == 'settings') active @endif" href="{{action('\Modules\Manufacturing\Http\Controllers\SettingsController@index')}}">@lang('messages.settings')</a></li>
                        <li class="nav-item"><a class="nav-link @if(request()->segment(2) == 'report') active @endif" href="{{action('\Modules\Manufacturing\Http\Controllers\ProductionController@getManufacturingReport')}}">@lang('manufacturing::lang.manufacturing_report')</a></li>
                    @endcan
                </ul>
            </div>
        </div>
    </nav>
</section>
