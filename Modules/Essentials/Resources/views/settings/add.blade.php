@extends('layouts.app')
@section('title', __('essentials::lang.essentials_n_hrm_settings'))

@section('content')
@include('essentials::layouts.nav_hrm')

<section class="app-content-header">
    <h1 class="mb-0 fs-3">@lang('essentials::lang.essentials_n_hrm_settings')</h1>
</section>


<section class="app-content">
    
    <form action="{{ action('\Modules\Essentials\Http\Controllers\EssentialsSettingsController@update') }}" 
          method="POST" id="essentials_settings_form">
        @csrf
        
        <div class="row">
            <div class="col-12">
                
                <div class="row g-0 pos-tab-container border rounded-3 overflow-hidden bg-body shadow-sm mb-3">
                    <div class="col-12 col-lg-3 pos-tab-menu">
                        <div class="list-group list-group-flush">
                            <a href="#" class="list-group-item list-group-item-action active">@lang('essentials::lang.leave')</a>
                            <a href="#" class="list-group-item list-group-item-action">@lang('essentials::lang.payroll')</a>
                            <a href="#" class="list-group-item list-group-item-action">@lang('essentials::lang.attendance')</a>
                            <a href="#" class="list-group-item list-group-item-action">@lang('essentials::lang.essentials')</a>
                        </div>
                    </div>

                    
                    <div class="col-12 col-lg-9 pos-tab p-3">
                        @include('essentials::settings.partials.leave_settings')
                        @include('essentials::settings.partials.payroll_settings')
                        @include('essentials::settings.partials.attendance_settings')
                        @include('essentials::settings.partials.essentials_settings')
                    </div>
                </div>
            </div>
        </div>

        
        <div class="row">
            <div class="col-12">
                <div class="mb-3 float-end">
                    <button type="submit" class="btn btn-sm btn-primary">@lang('messages.update')</button>
                </div>
            </div>
        </div>
    </form>
</section>

@stop
@section('javascript')
<script type="text/javascript">
    $(document).ready( function () {
        initRichTextEditor({
            selector: 'textarea#leave_instructions',
        });

        $('#essentials_settings_form').validate({ 
            ignore: [],
        });
    });
</script>
@endsection
