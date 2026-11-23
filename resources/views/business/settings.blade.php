@extends('layouts.app')
@section('title', __('business.business_settings'))

@section('content')


<section class="app-content-header bg-primary-subtle">
    <div class="container-fluid">
        <div class="row align-items-center g-2">
            <div class="col-12 col-lg-4">
                <h1 class="mb-0 fs-3 text-primary">@lang('business.business_settings')</h1>
            </div>
            <div class="col-12 col-lg-8">
                @include('layouts.partials.search_settings')
            </div>
        </div>
    </div>
</section>

<section class="app-content">
<div class="container-fluid">
<form action="{{ action('BusinessController@postBusinessSettings') }}" method="POST" id="bussiness_edit_form" enctype="multipart/form-data" data-skip-choices data-settings-form>
    @csrf
    <div class="row">
        <div class="col-12">
        <div class="row g-0 pos-tab-container border-0 rounded-3 overflow-hidden bg-body shadow-sm mb-3">
            <div class="col-12 col-lg-2 pos-tab-menu bg-primary-subtle p-2">
                <div class="list-group list-group-flush gap-1 bg-transparent">
                    <a href="#" class="list-group-item list-group-item-action border-0 rounded-2 active">@lang('business.business')</a>
                    <a href="#" class="list-group-item list-group-item-action border-0 rounded-2">@lang('business.tax') @show_tooltip(__('tooltip.business_tax'))</a>
                    <a href="#" class="list-group-item list-group-item-action border-0 rounded-2">@lang('business.product')</a>
                    <a href="#" class="list-group-item list-group-item-action border-0 rounded-2">@lang('contact.contact')</a>
                    <a href="#" class="list-group-item list-group-item-action border-0 rounded-2">@lang('business.sale')</a>
                    <a href="#" class="list-group-item list-group-item-action border-0 rounded-2">@lang('sale.pos_sale')</a>
                    <a href="#" class="list-group-item list-group-item-action border-0 rounded-2">@lang('purchase.purchases')</a>
                    <a href="#" class="list-group-item list-group-item-action border-0 rounded-2">@lang('business.dashboard')</a>
                    <a href="#" class="list-group-item list-group-item-action border-0 rounded-2">@lang('business.system')</a>
                    <a href="#" class="list-group-item list-group-item-action border-0 rounded-2">@lang('lang_v1.prefixes')</a>
                    <a href="#" class="list-group-item list-group-item-action border-0 rounded-2">@lang('lang_v1.email_settings')</a>
                    <a href="#" class="list-group-item list-group-item-action border-0 rounded-2">@lang('lang_v1.sms_settings')</a>
                    <a href="#" class="list-group-item list-group-item-action border-0 rounded-2">@lang('lang_v1.reward_point_settings')</a>
                    <a href="#" class="list-group-item list-group-item-action border-0 rounded-2">@lang('lang_v1.modules')</a>
                    <a href="#" class="list-group-item list-group-item-action border-0 rounded-2">@lang('lang_v1.custom_labels')</a>
                </div>
            </div>
            <div class="col-12 col-lg-10 pos-tab p-3 p-lg-4">
                @include('business.partials.settings_business')
                @include('business.partials.settings_tax')
                @include('business.partials.settings_product')
                @include('business.partials.settings_contact')
                @include('business.partials.settings_sales')
                @include('business.partials.settings_pos')
                @include('business.partials.settings_purchase')
                @include('business.partials.settings_dashboard')
                @include('business.partials.settings_system')
                @include('business.partials.settings_prefixes')
                @include('business.partials.settings_email')
                @include('business.partials.settings_sms')
                @include('business.partials.settings_reward_point')
                @include('business.partials.settings_modules')
                @include('business.partials.settings_custom_labels')
            </div>
        </div>
        </div>
    </div>

    <div class="row">
        <div class="col-sm-12">
            <button class="btn btn-sm btn-primary float-end" type="submit">@lang('business.update_settings')</button>
        </div>
    </div>
</form>
</div>
</section>

@stop
@section('javascript')
<script type="text/javascript">
    const businessSettingsForm = document.getElementById('bussiness_edit_form');

    if (businessSettingsForm) {
        businessSettingsForm.querySelectorAll('.pos-tab-content > .row').forEach(function(row) {
            row.classList.add('g-3');
        });
    }

    __page_leave_confirmation('#bussiness_edit_form');
    $(document).on('change', '#use_superadmin_settings', function() {
        if ($('#use_superadmin_settings').is(':checked')) {
            $('#toggle_visibility').addClass('d-none');
            $('.test_email_btn').addClass('d-none');
        } else {
            $('#toggle_visibility').removeClass('d-none');
            $('.test_email_btn').removeClass('d-none');
        }
    });

    $('#test_email_btn').click( function() {
        var data = {
            mail_driver: $('#mail_driver').val(),
            mail_host: $('#mail_host').val(),
            mail_port: $('#mail_port').val(),
            mail_username: $('#mail_username').val(),
            mail_password: $('#mail_password').val(),
            mail_encryption: $('#mail_encryption').val(),
            mail_from_address: $('#mail_from_address').val(),
            mail_from_name: $('#mail_from_name').val(),
        };
        $.ajax({
            method: 'post',
            data: data,
            url: "{{ action('BusinessController@testEmailConfiguration') }}",
            dataType: 'json',
            success: function(result) {
                if (result.success == true) {
                    swal({
                        text: result.msg,
                        icon: 'success'
                    });
                } else {
                    swal({
                        text: result.msg,
                        icon: 'error'
                    });
                }
            },
        });
    });

    $('#test_sms_btn').click( function() {
        var test_number = $('#test_number').val();
        if (test_number.trim() == '') {
            toastr.error('{{__("lang_v1.test_number_is_required")}}');
            $('#test_number').focus();

            return false;
        }

        var data = {
            url: $('#sms_settings_url').val(),
            send_to_param_name: $('#send_to_param_name').val(),
            msg_param_name: $('#msg_param_name').val(),
            request_method: $('#request_method').val(),
            param_1: $('#sms_settings_param_key1').val(),
            param_2: $('#sms_settings_param_key2').val(),
            param_3: $('#sms_settings_param_key3').val(),
            param_4: $('#sms_settings_param_key4').val(),
            param_5: $('#sms_settings_param_key5').val(),
            param_6: $('#sms_settings_param_key6').val(),
            param_7: $('#sms_settings_param_key7').val(),
            param_8: $('#sms_settings_param_key8').val(),
            param_9: $('#sms_settings_param_key9').val(),
            param_10: $('#sms_settings_param_key10').val(),

            param_val_1: $('#sms_settings_param_val1').val(),
            param_val_2: $('#sms_settings_param_val2').val(),
            param_val_3: $('#sms_settings_param_val3').val(),
            param_val_4: $('#sms_settings_param_val4').val(),
            param_val_5: $('#sms_settings_param_val5').val(),
            param_val_6: $('#sms_settings_param_val6').val(),
            param_val_7: $('#sms_settings_param_val7').val(),
            param_val_8: $('#sms_settings_param_val8').val(),
            param_val_9: $('#sms_settings_param_val9').val(),
            param_val_10: $('#sms_settings_param_val10').val(),
            test_number: test_number
        };

        $.ajax({
            method: 'post',
            data: data,
            url: "{{ action('BusinessController@testSmsConfiguration') }}",
            dataType: 'json',
            success: function(result) {
                if (result.success == true) {
                    swal({
                        text: result.msg,
                        icon: 'success'
                    });
                } else {
                    swal({
                        text: result.msg,
                        icon: 'error'
                    });
                }
            },
        });
    });
</script>
@endsection
