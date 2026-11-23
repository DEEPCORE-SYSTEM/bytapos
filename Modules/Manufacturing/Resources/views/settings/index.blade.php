@extends('layouts.app')
@section('title', __('messages.settings'))

@section('content')
@include('manufacturing::layouts.nav')

<section class="app-content-header">
    <h1 class="mb-0 fs-3">@lang('messages.settings')</h1>
</section>


<section class="app-content">
    <form action="{{ action('\Modules\Manufacturing\Http\Controllers\SettingsController@store') }}" method="POST" id="manufacturing_settings_form">
        @csrf
        <div class="row">
            <div class="col-12">
                <div class="row g-0 pos-tab-container border rounded-3 overflow-hidden bg-body shadow-sm mb-3">
                    
                    <div class="col-12 col-lg-3 pos-tab-menu">
                        <div class="list-group list-group-flush">
                            <a href="#" class="list-group-item list-group-item-action active">@lang('messages.settings')</a>
                        </div>
                    </div>

                    
                    <div class="col-12 col-lg-9 pos-tab p-3">
                        <div class="pos-tab-content active">
                            <div class="row">
                                
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="ref_no_prefix" class="form-label">@lang('manufacturing::lang.mfg_ref_no_prefix'):</label>
                                        <input type="text" name="ref_no_prefix" id="ref_no_prefix" class="form-control form-control-sm"
                                            placeholder="@lang('manufacturing::lang.mfg_ref_no_prefix')"
                                            value="{{ $manufacturing_settings['ref_no_prefix'] ?? '' }}">
                                    </div>
                                </div>

                                
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <br>
                                        <div class="form-check">
                                            <input type="checkbox" name="disable_editing_ingredient_qty" id="disable_editing_ingredient_qty"
                                                class="form-check-input input-icheck" value="1"
                                                {{ !empty($manufacturing_settings['disable_editing_ingredient_qty']) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="disable_editing_ingredient_qty">@lang('manufacturing::lang.disable_editing_ingredient_qty')</label>
                                        </div>
                                    </div>
                                </div>

                                
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <br>
                                        <div class="form-check">
                                            <input type="checkbox" name="enable_updating_product_price" id="enable_updating_product_price"
                                                class="form-check-input input-icheck" value="1"
                                                {{ !empty($manufacturing_settings['enable_updating_product_price']) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="enable_updating_product_price">@lang('manufacturing::lang.enable_editing_product_price_after_production')</label>
                                        </div>
                                    </div>
                                </div>
                            </div> 
                        </div>
                    </div>
                </div>
            </div>
        </div>

        
        <div class="row">
            <div class="col-md-12">
                <button type="submit" class="btn btn-sm btn-primary float-end">@lang('messages.update')</button>
            </div>
        </div>

        
        <div class="col-12">
            <p class="form-text">
                <i>{!! __('manufacturing::lang.version_info', ['version' => $version]) !!}</i>
            </p>
        </div>
    </form>
</section>

@stop
@section('javascript')
<script type="text/javascript">
    $(document).ready( function () {
        $(".file-input").fileinput(fileinput_setting);
    });
</script>

@endsection
