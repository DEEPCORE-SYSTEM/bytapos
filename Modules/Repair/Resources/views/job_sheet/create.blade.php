@extends('layouts.app')

@section('title', __('repair::lang.add_job_sheet'))

@section('content')
@include('repair::layouts.nav')

<section class="app-content-header d-print-none">
    <h1 class="mb-0 fs-3">
    	@lang('repair::lang.job_sheet')
        <small class="d-block fs-6 fw-normal text-body-secondary">@lang('repair::lang.create')</small>
    </h1>
</section>
<section class="app-content">
    @if(!empty($repair_settings))
        @php
            $product_conf = isset($repair_settings['product_configuration']) ? explode(',', $repair_settings['product_configuration']) : [];

            $defects = isset($repair_settings['problem_reported_by_customer']) ? explode(',', $repair_settings['problem_reported_by_customer']) : [];

            $product_cond = isset($repair_settings['product_condition']) ? explode(',', $repair_settings['product_condition']) : [];
        @endphp
    @else
        @php
            $product_conf = [];
            $defects = [];
            $product_cond = [];
        @endphp
    @endif



<form action="{{ route('job-sheet.store') }}" method="POST" id="job_sheet_form" enctype="multipart/form-data">
    @csrf
    <div id="job_sheet_save_errors" class="alert alert-danger d-none" role="alert" tabindex="-1"></div>

    
    @includeIf('repair::job_sheet.partials.scurity_modal')

    <div class="card">
        <div class="card-body">
            <div class="row">
                @php
                    $default_location = count($business_locations) == 1 
                        ? array_key_first($business_locations->toArray()) 
                        : null;
                @endphp

                
                <div class="col-md-3">
                    <div class="mb-3">
                        <label for="location_id" class="form-label">@lang('business.business_location'):</label>
                        <select name="location_id" id="location_id" class="form-select form-select-sm" required style="width: 100%;">
                            <option value="">{{ __('messages.please_select') }}</option>
                            @foreach($business_locations as $key => $location)
                                <option value="{{ $key }}" {{ $default_location == $key ? 'selected' : '' }}>
                                    {{ $location }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="contact_id" class="form-label">@lang('role.customer'):</label>
                        <div class="input-group input-group-sm">
                            <input type="hidden" id="default_customer_id" value="{{ $walk_in_customer['id'] ?? '' }}">
                            <input type="hidden" id="default_customer_name" value="{{ $walk_in_customer['name'] ?? '' }}">
                            <input type="hidden" id="default_customer_balance" value="{{ $walk_in_customer['balance'] ?? '' }}">

                            <select name="contact_id" id="customer_id" class="form-select form-select-sm mousetrap" required style="width: 100%;">
                                <option value="">{{ __('Enter Customer name / phone') }}</option>
                            </select>
                            <button type="button" class="btn btn-sm btn-outline-secondary bg-white add_new_customer"
                                    data-name="" @if(!auth()->user()->can('customer.create')) disabled @endif>
                                    <i class="fa fa-plus-circle text-primary fa-lg"></i>
                                </button>
                        </div>
                    </div>
                </div>

                
                <div class="col-md-5">
                        <span class="form-label d-block">@lang('repair::lang.service_type'):</span>
                    <div class="form-check form-check-inline">
                        <input type="radio" name="service_type" id="service_type_carry_in" value="carry_in" class="form-check-input input-icheck" required>
                        <label class="form-check-label" for="service_type_carry_in">@lang('repair::lang.carry_in')</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input type="radio" name="service_type" id="service_type_pick_up" value="pick_up" class="form-check-input input-icheck">
                        <label class="form-check-label" for="service_type_pick_up">@lang('repair::lang.pick_up')</label>
                    </div>
                    <div class="form-check form-check-inline radio_btns">
                        <input type="radio" name="service_type" id="service_type_on_site" value="on_site" class="form-check-input input-icheck">
                        <label class="form-check-label" for="service_type_on_site">@lang('repair::lang.on_site')</label>
                    </div>
                </div>
            </div>

            
            <div class="row pick_up_onsite_addr" style="display: none;">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="pick_up_on_site_addr" class="form-label">@lang('repair::lang.pick_up_on_site_addr'):</label>
                        <textarea name="pick_up_on_site_addr" id="pick_up_on_site_addr" class="form-control form-control-sm" rows="3"></textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>


        <div class="card">
            <div class="card-body">

                    <div class="row">
                        
                        <div class="col-sm-4">
                            <div class="mb-3">
                                <label for="brand_id" class="form-label">@lang('product.brand'):</label>
                            <div class="d-flex align-items-stretch gap-2">
                                <div class="flex-grow-1" style="min-width: 0;">
                                    <select name="brand_id" id="brand_id" class="form-select form-select-sm select2 w-100">
                                    <option value="">{{ __('messages.please_select') }}</option>
                                    @foreach($brands as $key => $brand)
                                        <option value="{{ $key }}">{{ $brand }}</option>
                                    @endforeach
                                </select>
                                </div>
                                @can("brand.create")
<button type="button" class="btn btn-sm btn-outline-primary flex-shrink-0 repair-quick-add" data-kind="brand" title="{{ __('messages.add') }} {{ __('product.brand') }}" aria-label="{{ __('messages.add') }} {{ __('product.brand') }}"><i class="fas fa-plus" aria-hidden="true"></i></button>
@endcan
                            </div>
                            </div>
                        </div>

                        
                        <div class="col-sm-4">
                            <div class="mb-3">
                                <label for="device_id" class="form-label">@lang('repair::lang.device'):</label>
                            <div class="d-flex align-items-stretch gap-2">
                                <div class="flex-grow-1" style="min-width: 0;">
                                    <select name="device_id" id="device_id" class="form-select form-select-sm select2 w-100">
                                    <option value="">{{ __('messages.please_select') }}</option>
                                    @foreach($devices as $key => $device)
                                        <option value="{{ $key }}">{{ $device }}</option>
                                    @endforeach
                                </select>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary flex-shrink-0 repair-quick-add" data-kind="device" title="{{ __('messages.add') }} {{ __('repair::lang.device') }}" aria-label="{{ __('messages.add') }} {{ __('repair::lang.device') }}"><i class="fas fa-plus" aria-hidden="true"></i></button>
                            </div>
                            </div>
                        </div>

                        
                        <div class="col-sm-4">
                            <div class="mb-3">
                                <label for="device_model_id" class="form-label">@lang('repair::lang.device_model'):</label>
                            <div class="d-flex align-items-stretch gap-2">
                                <div class="flex-grow-1" style="min-width: 0;">
                                    <select name="device_model_id" id="device_model_id" class="form-select form-select-sm select2 w-100">
                                    <option value="">{{ __('messages.please_select') }}</option>
                                    @foreach($device_models as $key => $model)
                                        <option value="{{ $key }}">{{ $model }}</option>
                                    @endforeach
                                </select>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary flex-shrink-0 repair-quick-add" data-kind="model" title="{{ __('messages.add') }} {{ __('repair::lang.device_model') }}" aria-label="{{ __('messages.add') }} {{ __('repair::lang.device_model') }}"><i class="fas fa-plus" aria-hidden="true"></i></button>
                            </div>
                            </div>
                        </div>
                    </div>


                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title">
                                    @lang('repair::lang.pre_repair_checklist'):
                                    @show_tooltip(__('repair::lang.prechecklist_help_text'))
                                    <small class="d-block fs-6 fw-normal text-body-secondary">
                                        @lang('repair::lang.not_applicable_key') = @lang('repair::lang.not_applicable')
                                    </small>
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="append_checklists"></div>  
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                        
                        <div class="col-sm-6">
                            <div class="mb-3">
                                <label for="serial_no" class="form-label">@lang('repair::lang.serial_no'):</label>
                                <input type="text" name="serial_no" id="serial_no" class="form-control form-control-sm" placeholder="@lang('repair::lang.serial_no')" required>
                            </div>
                        </div>

                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="security_pwd" class="form-label">@lang('repair::lang.repair_passcode'):</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" name="security_pwd" id="security_pwd" class="form-control form-control-sm" placeholder="@lang('lang_v1.password')">
                                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#security_pattern">
                                            <i class="fas fa-lock"></i> @lang('repair::lang.pattern_lock')
                                        </button>
                                </div>
                            </div>
                        </div>
                    </div>


                            <div class="row">
                                
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="product_configuration" class="form-label">@lang('repair::lang.product_configuration'):</label>
                                        <textarea name="product_configuration" id="product_configuration" class="form-control form-control-sm tags-look" rows="3"></textarea>
                                    </div>
                                </div>

                                
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="defects" class="form-label">@lang('repair::lang.problem_reported_by_customer'):</label>
                                        <textarea name="defects" id="defects" class="form-control form-control-sm tags-look" rows="3"></textarea>
                                    </div>
                                </div>

                                
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="product_condition" class="form-label">@lang('repair::lang.condition_of_product'):</label>
                                        <textarea name="product_condition" id="product_condition" class="form-control form-control-sm tags-look" rows="3"></textarea>
                                    </div>
                                </div>
                            </div>



                                <div class="card">
                                    <div class="card-body">

                                        <div class="row">
                                        @if(in_array('service_staff', $enabled_modules))
                            <div class="col-sm-4">
                                <div class="mb-3">
                                    
                                    <label for="service_staff" class="form-label">@lang('repair::lang.assign_service_staff'):</label>

                                    
                                    <select name="service_staff" id="service_staff" class="form-select form-select-sm select2 w-100">
                                        <option value="">{{ __('restaurant.select_service_staff') }}</option>
                                        @foreach($technecians as $key => $technician)
                                            <option value="{{ $key }}">{{ $technician }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endif

                        <div class="col-md-12">
                            <div class="mb-3">
                                
                                <label for="comment_by_ss" class="form-label">@lang('repair::lang.comment_by_ss'):</label>
                                <textarea name="comment_by_ss" id="comment_by_ss" class="form-control form-control-sm" rows="3"></textarea>
                            </div>
                        </div>

                        <div class="col-sm-4">
                            <div class="mb-3">
                                
                                <label for="estimated_cost" class="form-label">@lang('repair::lang.estimated_cost'):</label>
                                <input type="text" name="estimated_cost" id="estimated_cost" class="form-control form-control-sm input_number" placeholder="@lang('repair::lang.estimated_cost')">
                            </div>
                        </div>

                    <div class="col-sm-4">
                        <div class="mb-3">
                            <label for="status_id" class="form-label">{{__('sale.status') . ':*'}}</label>
                            <select name="status_id" class="form-select form-select-sm status" id="status_id" required>
                                <option value="">{{ __('messages.please_select') }}</option>
                                @foreach($repair_statuses as $repair_status)
                                    <option value="{{ $repair_status->id }}" data-color="{{ $repair_status->color }}" {{ old('status_id', $job_sheet->status_id ?? $default_status ?? '') == $repair_status->id ? 'selected' : '' }}>{{ $repair_status->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="mb-3">
                            
                            <label for="delivery_date" class="form-label">@lang('repair::lang.expected_delivery_date'):</label>
                            @show_tooltip(__('repair::lang.delivery_date_tooltip'))
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">
                                    <i class="fa fa-calendar"></i>
                                </span>
                                <input type="text" name="delivery_date" id="delivery_date" class="form-control form-control-sm" readonly>
                                <span class="input-group-text">
                                    <i class="fas fa-times-circle cursor-pointer clear_delivery_date"></i>
                                </span>
                            </div>
                        </div>
                    </div>


                    <div class="clearfix">
                    </div>

                <div class="col-sm-4">
                    <div class="mb-3">
                        
                        <label for="upload_job_sheet_image" class="form-label">@lang('repair::lang.document'):</label>
                        <input type="file" class="form-control form-control-sm" name="images[]" id="upload_job_sheet_image" multiple
                            accept="{{ implode(',', array_keys(config('constants.document_upload_mimes_types'))) }}">

                        <small class="d-block fs-6 fw-normal text-body-secondary">
                            <p class="form-text">
                                @lang('purchase.max_file_size', ['size' => (config('constants.document_size_limit') / 1000000)])
                                @includeIf('components.document_help_text')
                            </p>
                        </small>
                    </div>
                </div>

                    <div class="col-md-4">
                        <div class="mb-3">
                            <span class="form-label d-block">@lang('repair::lang.send_notification')</span>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="send_notification[]" id="send_notification_sms" value="sms">
                                <label class="form-check-label cursor-pointer" for="send_notification_sms">@lang('repair::lang.sms')</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="send_notification[]" id="send_notification_email" value="email">
                                <label class="form-check-label cursor-pointer" for="send_notification_email">@lang('business.email')</label>
                            </div>
                        </div>
                    </div>
                    <div class="clearfix"></div>
                    <hr>
                    <div class="clearfix"></div>
                    <div class="col-sm-4">
                        <div class="mb-3">
                            @php
                                $custom_field_1_label = !empty($repair_settings['job_sheet_custom_field_1']) 
                                    ? $repair_settings['job_sheet_custom_field_1'] 
                                    : __('lang_v1.custom_field', ['number' => 1]);
                            @endphp
                            
                            <label for="custom_field_1" class="form-label">{{ $custom_field_1_label }}:</label>
                            <input type="text" name="custom_field_1" id="custom_field_1" class="form-control form-control-sm">
                        </div>
                    </div>


                    <div class="col-sm-4">
                        <div class="mb-3">
                            @php
                                $custom_field_2_label = !empty($repair_settings['job_sheet_custom_field_2']) 
                                    ? $repair_settings['job_sheet_custom_field_2'] 
                                    : __('lang_v1.custom_field', ['number' => 2]);
                            @endphp
                            
                            <label for="custom_field_2" class="form-label">{{ $custom_field_2_label }}:</label>
                            <input type="text" name="custom_field_2" id="custom_field_2" class="form-control form-control-sm">
                        </div>
                    </div>

                    <div class="col-sm-4">
                        <div class="mb-3">
                            @php
                                $custom_field_3_label = !empty($repair_settings['job_sheet_custom_field_3']) 
                                    ? $repair_settings['job_sheet_custom_field_3'] 
                                    : __('lang_v1.custom_field', ['number' => 3]);
                            @endphp
                            
                            <label for="custom_field_3" class="form-label">{{ $custom_field_3_label }}:</label>
                            <input type="text" name="custom_field_3" id="custom_field_3" class="form-control form-control-sm">
                        </div>
                    </div>


                <div class="col-sm-4">
                    <div class="mb-3">
                        @php
                            $custom_field_4_label = !empty($repair_settings['job_sheet_custom_field_4']) 
                                ? $repair_settings['job_sheet_custom_field_4'] 
                                : __('lang_v1.custom_field', ['number' => 4]);
                        @endphp
                        
                        <label for="custom_field_4" class="form-label">{{ $custom_field_4_label }}:</label>
                        <input type="text" name="custom_field_4" id="custom_field_4" class="form-control form-control-sm">
                    </div>
                </div>

                <div class="col-sm-4">
                    <div class="mb-3">
                        @php
                            $custom_field_5_label = !empty($repair_settings['job_sheet_custom_field_5']) 
                                ? $repair_settings['job_sheet_custom_field_5'] 
                                : __('lang_v1.custom_field', ['number' => 5]);
                        @endphp
                        
                        <label for="custom_field_5" class="form-label">{{ $custom_field_5_label }}:</label>
                        <input type="text" name="custom_field_5" id="custom_field_5" class="form-control form-control-sm">
                    </div>
                </div>


                <div class="col-sm-12 text-end">
                    <input type="hidden" name="submit_type" id="submit_type">
                    <button type="submit" class="btn btn-sm btn-success submit_button" value="save_and_add_parts">
                    @lang('repair::lang.save_and_add_parts')
                    </button>
                    <button type="submit" class="btn btn-sm btn-primary submit_button" value="submit">
                        @lang('messages.save')
                    </button>
                    <button type="submit" class="btn btn-sm btn-info submit_button" value="save_and_upload_docs">
                        @lang('repair::lang.save_and_upload_docs')
                    </button>
                </div>
                </div>
                
            </div>
        </div>
    
</form> 

    <div class="modal fade contact_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
        @include('contact.create', ['quick_add' => true])
    </div>
@include('repair::job_sheet.partials.quick_add')
</section>
@stop
@section('css')
    @include('repair::job_sheet.tagify_css')
@stop
@section('javascript')
    @include('repair::job_sheet.partials.quick_add_script')
    <script src="{{ frontend_asset('js/pos.js') }}"></script>
    <script type="text/javascript">
        $(document).ready( function() {
            $('.submit_button').click( function(){
                $('#submit_type').val($(this).attr('value'));
            });
            $('form#job_sheet_form').validate({
                errorPlacement: function(error, element) {
                    if (element.parent('.iradio_square-blue').length) {
                        error.insertAfter($(".radio_btns"));
                    } else if (element.hasClass('status')) {
                        error.insertAfter(element.parent());
                    } else {
                        error.insertAfter(element);
                    }
                },
                submitHandler: function(form) {
                    if ($(form).data('saving')) return false;
                    var payload = new FormData(form);
                    $(form).data('saving', true);
                    var buttons = $(form).find(':submit').prop('disabled', true);
                    var errors = $('#job_sheet_save_errors').empty().addClass('d-none');
                    $.ajax({
                        url: form.action, method: 'POST', data: payload,
                        processData: false, contentType: false, dataType: 'json',
                        headers: {Accept: 'application/json'}
                    }).done(function (result) {
                        if (result.success && result.redirect) {
                            window.location.assign(result.redirect);
                        } else {
                            errors.text(result.message || @json(__('messages.something_went_wrong'))).removeClass('d-none').trigger('focus');
                        }
                    }).fail(function (xhr) {
                        var response = xhr.responseJSON || {};
                        var messages = response.errors ? Object.values(response.errors).flat() : [response.message || @json(__('messages.something_went_wrong'))];
                        var list = $('<ul class="mb-0"></ul>');
                        messages.forEach(function (message) { $('<li></li>').text(message).appendTo(list); });
                        errors.append(list).removeClass('d-none').trigger('focus');
                    }).always(function () {
                        $(form).data('saving', false);
                        buttons.prop('disabled', false);
                    });
                    return false;
                }
            });

            function renderRepairStatus(option) {
                if (!option.id || !option.element) return option.text;
                var color = $(option.element).attr('data-color');
                if (!color) return option.text;
                var label = $('<span></span>');
                $('<i class="fa fa-circle me-1" aria-hidden="true"></i>').css('color', color).appendTo(label);
                label.append(document.createTextNode(option.text));
                return label;
            }
            $("select#status_id").select2({
                templateResult: renderRepairStatus,
                templateSelection: renderRepairStatus,
                width: '100%'
            });

            $('#delivery_date').datetimepicker({
                format: moment_date_format + ' ' + moment_time_format,
                ignoreReadonly: true,
            });

            $(document).on('click', '.clear_delivery_date', function() {
                $('#delivery_date').data("DateTimePicker").clear();
            });

            var lock = new PatternLock("#pattern_container", {
                onDraw:function(pattern){
                    $('input[name=security_pattern]').val(pattern);
                },
                enableSetPattern: true
            });

            //filter device model id based on brand & device
            $(document).on('change', '#brand_id', function() {
                getModelForDevice();
                getModelRepairChecklists();
            });

            // get models for particular device
            $(document).on('change', '#device_id', function() {
                getModelForDevice();
            });
            
            $(document).on('change', '#device_model_id', function() {
                getModelRepairChecklists();
            });
            
            function getModelForDevice() {
                var data = {
                    device_id : $("#device_id").val(),
                    brand_id: $("#brand_id").val()
                };

                $.ajax({
                    method: 'GET',
                    url: '/repair/get-device-models',
                    dataType: 'html',
                    data: data,
                    success: function(result) {
                        $('select#device_model_id').html(result);
                    }
                });
            }

            function getModelRepairChecklists() {
                console.log('here');
                var data = {
                        model_id : $("#device_model_id").val(),
                    };
                $.ajax({
                    method: 'GET',
                    url: '/repair/models-repair-checklist',
                    dataType: 'html',
                    data: data,
                    success: function(result) {
                        $(".append_checklists").html(result);
                    }
                });
            }

            $('input[type=radio][name=service_type]').on('ifChecked', function(){
              if ($(this).val() == 'pick_up' || $(this).val() == 'on_site') {
                $("div.pick_up_onsite_addr").show();
              } else {
                $("div.pick_up_onsite_addr").hide();
              }
            });

            //initialize file input
            $('#upload_job_sheet_image').fileinput({
                showUpload: false,
                showPreview: false,
                browseLabel: LANG.file_browse_label,
                removeLabel: LANG.remove
            });

            //initialize tags input (tagify)
            var product_configuration = document.querySelector('textarea#product_configuration');
            tagify_pc = new Tagify(product_configuration, {
              whitelist: {!!json_encode($product_conf)!!},
              maxTags: 100,
              dropdown: {
                maxItems: 100,           // <- mixumum allowed rendered suggestions
                classname: "tags-look", // <- custom classname for this dropdown, so it could be targeted
                enabled: 0,             // <- show suggestions on focus
                closeOnSelect: false    // <- do not hide the suggestions dropdown once an item has been selected
              }
            });

            var product_defects = document.querySelector('textarea#defects');
            tagify_pd = new Tagify(product_defects, {
              whitelist: {!!json_encode($defects)!!},
              maxTags: 100,
              dropdown: {
                maxItems: 100,           // <- mixumum allowed rendered suggestions
                classname: "tags-look", // <- custom classname for this dropdown, so it could be targeted
                enabled: 0,             // <- show suggestions on focus
                closeOnSelect: false    // <- do not hide the suggestions dropdown once an item has been selected
              }
            });

            var product_condition = document.querySelector('textarea#product_condition');
            tagify_p_condition = new Tagify(product_condition, {
              whitelist: {!!json_encode($product_cond)!!},
              maxTags: 100,
              dropdown: {
                maxItems: 100,           // <- mixumum allowed rendered suggestions
                classname: "tags-look", // <- custom classname for this dropdown, so it could be targeted
                enabled: 0,             // <- show suggestions on focus
                closeOnSelect: false    // <- do not hide the suggestions dropdown once an item has been selected
              }
            });
        });
    </script>
@endsection
