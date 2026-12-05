@extends('layouts.app')
@section('title', __('superadmin::lang.superadmin') . ' | Superadmin Settings')

@section('content')
    @include('superadmin::layouts.nav')

    <section class="app-content-header">
        <h1 class="mb-0 fs-3">@lang('superadmin::lang.super_admin_settings')<small class="d-block fs-6 fw-normal text-body-secondary">@lang('superadmin::lang.edit_super_admin_settings')</small></h1>

    </section>


    <section class="app-content">
        @include('layouts.partials.search_settings')
        <br>

        <form action="{{ action('\Modules\Superadmin\Http\Controllers\SuperadminSettingsController@update') }}"
            method="POST">
            @csrf
            @method('PUT')

            <div class="row">
                <div class="col-12">
                    <div class="row g-0 pos-tab-container border rounded-3 overflow-hidden bg-body shadow-sm mb-3">
                        <div class="col-12 col-lg-3 pos-tab-menu">
                            <div class="list-group list-group-flush">
                                <a href="#" class="list-group-item list-group-item-action active">@lang('superadmin::lang.super_admin_settings')</a>
                                <a href="#" class="list-group-item list-group-item-action">@lang('superadmin::lang.application_settings')</a>
                                <a href="#" class="list-group-item list-group-item-action">@lang('superadmin::lang.email_smtp_settings')</a>
                                <a href="#" class="list-group-item list-group-item-action">@lang('superadmin::lang.payment_gateways')</a>
                                <a href="#" class="list-group-item list-group-item-action">@lang('superadmin::lang.cron')</a>
                                <a href="#" class="list-group-item list-group-item-action">@lang('superadmin::lang.pusher_settings')</a>
                                <a href="#" class="list-group-item list-group-item-action">@lang('superadmin::lang.additional_js_css')</a>
                            </div>
                        </div>

                        <div class="col-12 col-lg-9 pos-tab p-3">
                            @include('superadmin::superadmin_settings.partials.super_admin_settings')
                            @include('superadmin::superadmin_settings.partials.application_settings')
                            @include('superadmin::superadmin_settings.partials.email_smtp_settings')
                            @include('superadmin::superadmin_settings.partials.payment_gateways')
                            @include('superadmin::superadmin_settings.partials.cron')
                            @include('superadmin::superadmin_settings.partials.pusher_setting')
                            @include('superadmin::superadmin_settings.partials.additional_js_css')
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
        $(document).ready(function() {
            if ($('#welcome_email_body').length) {
                initRichTextEditor({
                    selector: 'textarea#welcome_email_body',
                });
            }

            if ($('#superadmin_register_tc').length) {
                initRichTextEditor({
                    selector: 'textarea#superadmin_register_tc'
                });
            }
        });
    </script>
@endsection
