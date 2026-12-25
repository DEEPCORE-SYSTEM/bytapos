@extends('layouts.app')

@section('title', __('repair::lang.edit_job_sheet'))

@section('content')
    @include('repair::layouts.nav')

    <section class="app-content-header d-print-none">
        <h1 class="mb-0 fs-3">
            @lang('repair::lang.job_sheet')
            (<code>{{ $job_sheet->job_sheet_no }}</code>)
        </h1>
    </section>
    <section class="app-content">
        @if (!empty($repair_settings))
            @php
                $product_conf = isset($repair_settings['product_configuration'])
                    ? explode(',', $repair_settings['product_configuration'])
                    : [];

                $defects = isset($repair_settings['problem_reported_by_customer'])
                    ? explode(',', $repair_settings['problem_reported_by_customer'])
                    : [];

                $product_cond = isset($repair_settings['product_condition'])
                    ? explode(',', $repair_settings['product_condition'])
                    : [];
            @endphp
        @else
            @php
                $product_conf = [];
                $defects = [];
                $product_cond = [];
            @endphp
        @endif


        <form action="{{ action('\Modules\Repair\Http\Controllers\JobSheetController@update', [$job_sheet->id]) }}"
            method="POST" id="edit_job_sheet_form" enctype="multipart/form-data">

            @csrf
            @method('PUT')

            @includeIf('repair::job_sheet.partials.scurity_modal')

            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">

                            <input type="hidden" id="job_sheet_id" value="{{ $job_sheet->id }}">


                            <div class="mb-3">
                                <label for="customer_id" class="form-label">@lang('role.customer'):</label>
                                <div class="input-group input-group-sm">
                                    <input type="hidden" id="default_customer_id" value="{{ $job_sheet->customer->id }}">
                                    <input type="hidden" id="default_customer_name"
                                        value="{{ $job_sheet->customer->name }}">
                                    <input type="hidden" id="default_customer_balance"
                                        value="{{ $job_sheet->customer->balance }}">

                                    <select name="contact_id" id="customer_id" class="form-select form-select-sm mousetrap"
                                        required style="width: 100%;">
                                        <option value="">{{ __('Enter Customer name / phone') }}</option>
                                    </select>
                                    <button type="button"
                                        class="btn btn-sm btn-outline-secondary bg-white add_new_customer" data-name=""
                                        @if (!auth()->user()->can('customer.create')) disabled @endif>
                                        <i class="fa fa-plus-circle text-primary fa-lg"></i>
                                    </button>
                                </div>
                            </div>
                        </div>


                        <div class="col-md-6">
                            <span class="form-label d-block">@lang('repair::lang.service_type'):</span>
                            <div class="form-check form-check-inline">
                                <input type="radio" name="service_type" id="service_type_carry_in" value="carry_in"
                                    class="form-check-input input-icheck" required
                                    {{ $job_sheet->service_type == 'carry_in' ? 'checked' : '' }}>
                                <label class="form-check-label" for="service_type_carry_in">@lang('repair::lang.carry_in')</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input type="radio" name="service_type" id="service_type_pick_up" value="pick_up"
                                    class="form-check-input input-icheck"
                                    {{ $job_sheet->service_type == 'pick_up' ? 'checked' : '' }}>
                                <label class="form-check-label" for="service_type_pick_up">@lang('repair::lang.pick_up')</label>
                            </div>
                            <div class="form-check form-check-inline radio_btns">
                                <input type="radio" name="service_type" id="service_type_on_site" value="on_site"
                                    class="form-check-input input-icheck"
                                    {{ $job_sheet->service_type == 'on_site' ? 'checked' : '' }}>
                                <label class="form-check-label" for="service_type_on_site">@lang('repair::lang.on_site')</label>
                            </div>
                        </div>
                    </div>


                    @php $avail_addr = in_array($job_sheet->service_type, ['pick_up', 'on_site']); @endphp
                    <div class="row pick_up_onsite_addr" @if (!$avail_addr) style="display: none;" @endif>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="pick_up_on_site_addr" class="form-label">@lang('repair::lang.pick_up_on_site_addr'):</label>
                                <textarea name="pick_up_on_site_addr" id="pick_up_on_site_addr" class="form-control form-control-sm" rows="3">
                                {{ $job_sheet->pick_up_on_site_addr }}
                            </textarea>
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
                                        <select name="brand_id" id="brand_id"
                                            class="form-select form-select-sm select2 w-100">
                                            <option value="">{{ __('messages.please_select') }}</option>
                                            @foreach ($brands as $key => $brand)
                                                <option value="{{ $key }}"
                                                    {{ $job_sheet->brand_id == $key ? 'selected' : '' }}>
                                                    {{ $brand }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @can('brand.create')
                                        <button type="button"
                                            class="btn btn-sm btn-outline-primary flex-shrink-0 repair-quick-add"
                                            data-kind="brand" title="{{ __('messages.add') }} {{ __('product.brand') }}"
                                            aria-label="{{ __('messages.add') }} {{ __('product.brand') }}"><i
                                                class="fas fa-plus" aria-hidden="true"></i></button>
                                    @endcan
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="mb-3">
                                <label for="device_id" class="form-label">@lang('repair::lang.device'):</label>
                                <div class="d-flex align-items-stretch gap-2">
                                    <div class="flex-grow-1" style="min-width: 0;">
                                        <select name="device_id" id="device_id"
                                            class="form-select form-select-sm select2 w-100">
                                            <option value="">{{ __('messages.please_select') }}</option>
                                            @foreach ($devices as $key => $device)
                                                <option value="{{ $key }}"
                                                    {{ $job_sheet->device_id == $key ? 'selected' : '' }}>
                                                    {{ $device }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <button type="button"
                                        class="btn btn-sm btn-outline-primary flex-shrink-0 repair-quick-add"
                                        data-kind="device"
                                        title="{{ __('messages.add') }} {{ __('repair::lang.device') }}"
                                        aria-label="{{ __('messages.add') }} {{ __('repair::lang.device') }}"><i
                                            class="fas fa-plus" aria-hidden="true"></i></button>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="mb-3">
                                <label for="device_model_id" class="form-label">@lang('repair::lang.device_model'):</label>
                                <div class="d-flex align-items-stretch gap-2">
                                    <div class="flex-grow-1" style="min-width: 0;">
                                        <select name="device_model_id" id="device_model_id"
                                            class="form-select form-select-sm select2 w-100">
                                            <option value="">{{ __('messages.please_select') }}</option>
                                            @foreach ($device_models as $key => $model)
                                                <option value="{{ $key }}"
                                                    {{ $job_sheet->device_model_id == $key ? 'selected' : '' }}>
                                                    {{ $model }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <button type="button"
                                        class="btn btn-sm btn-outline-primary flex-shrink-0 repair-quick-add"
                                        data-kind="model"
                                        title="{{ __('messages.add') }} {{ __('repair::lang.device_model') }}"
                                        aria-label="{{ __('messages.add') }} {{ __('repair::lang.device_model') }}"><i
                                            class="fas fa-plus" aria-hidden="true"></i></button>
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
                                        <small class="d-block fs-6 fw-normal text-body-secondary">@lang('repair::lang.not_applicable_key') =
                                            @lang('repair::lang.not_applicable')</small>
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
                                <input type="text" name="serial_no" id="serial_no"
                                    class="form-control form-control-sm" value="{{ $job_sheet->serial_no }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="security_pwd" class="form-label">@lang('repair::lang.repair_passcode'):</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" name="security_pwd" id="security_pwd"
                                        class="form-control form-control-sm" placeholder="@lang('lang_v1.password')"
                                        value="{{ $job_sheet->security_pwd }}">
                                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal"
                                        data-bs-target="#security_pattern">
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
                                <textarea name="product_configuration" id="product_configuration" class="form-control form-control-sm tags-look"
                                    rows="4">{{ $job_sheet->product_configuration }}</textarea>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="defects" class="form-label">@lang('repair::lang.problem_reported_by_customer'):</label>
                                <textarea name="defects" id="defects" class="form-control form-control-sm tags-look" rows="4">{{ $job_sheet->defects }}</textarea>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="product_condition" class="form-label">@lang('repair::lang.condition_of_product'):</label>
                                <textarea name="product_condition" id="product_condition" class="form-control form-control-sm tags-look"
                                    rows="4">{{ $job_sheet->product_condition }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        @if (in_array('service_staff', $enabled_modules))
                            <div class="col-sm-4">
                                <div class="mb-3">
                                    <label for="service_staff" class="form-label">@lang('repair::lang.assign_service_staff'):</label>
                                    <select name="service_staff" id="service_staff"
                                        class="form-select form-select-sm select2 w-100">
                                        <option value="">{{ __('restaurant.select_service_staff') }}</option>
                                        @foreach ($technecians as $key => $technician)
                                            <option value="{{ $key }}"
                                                {{ $job_sheet->service_staff == $key ? 'selected' : '' }}>
                                                {{ $technician }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endif
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label for="comment_by_ss" class="form-label">@lang('repair::lang.comment_by_ss'):</label>
                                <textarea name="comment_by_ss" id="comment_by_ss" class="form-control form-control-sm" rows="3">{{ $job_sheet->comment_by_ss }}</textarea>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="mb-3">
                                <label for="estimated_cost" class="form-label">@lang('repair::lang.estimated_cost'):</label>
                                <input type="text" name="estimated_cost" id="estimated_cost"
                                    class="form-control form-control-sm input_number" placeholder="@lang('repair::lang.estimated_cost')"
                                    value="{{ !empty($job_sheet->estimated_cost) ? @num_format($job_sheet->estimated_cost) : '' }}">
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="mb-3">
                                <label for="status_id" class="form-label">@lang('sale.status'):</label>
                                <select name="status_id" id="status_id" class="form-select form-select-sm status"
                                    required>
                                    <option value="">{{ __('messages.please_select') }}</option>
                                    @foreach ($repair_statuses as $repair_status)
                                        <option value="{{ $repair_status->id }}"
                                            data-color="{{ $repair_status->color }}"
                                            {{ old('status_id', $job_sheet->status_id ?? ($default_status ?? '')) == $repair_status->id ? 'selected' : '' }}>
                                            {{ $repair_status->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="delivery_date" class="form-label">@lang('repair::lang.expected_delivery_date'):</label>
                                @show_tooltip(__('repair::lang.delivery_date_tooltip'))
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="fa fa-calendar"></i></span>
                                    <input type="text" name="delivery_date" id="delivery_date"
                                        class="form-control form-control-sm" readonly
                                        value="{{ !empty($job_sheet->delivery_date) ? @format_datetime($job_sheet->delivery_date) : '' }}">
                                    <span class="input-group-text">
                                        <i class="fas fa-times-circle cursor-pointer clear_delivery_date"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="mb-3">
                                <label for="upload_job_sheet_image" class="form-label">@lang('repair::lang.document'):</label>
                                <input type="file" class="form-control form-control-sm" name="images[]"
                                    id="upload_job_sheet_image" multiple
                                    accept="{{ implode(',', array_keys(config('constants.document_upload_mimes_types'))) }}">
                                <small class="d-block fs-6 fw-normal text-body-secondary">
                                    <p class="form-text">
                                        @lang('purchase.max_file_size', ['size' => config('constants.document_size_limit') / 1000000])
                                        @includeIf('components.document_help_text')
                                    </p>
                                </small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <span class="form-label d-block">@lang('repair::lang.send_notification')</span>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="send_notification[]"
                                        id="send_notification_sms" value="sms">
                                    <label class="form-check-label" for="send_notification_sms">@lang('repair::lang.sms')</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="send_notification[]"
                                        id="send_notification_email" value="email">
                                    <label class="form-check-label"
                                        for="send_notification_email">@lang('business.email')</label>
                                </div>
                            </div>
                        </div>
                        @for ($i = 1; $i <= 5; $i++)
                            @php
                                $custom_field_label = !empty($repair_settings["job_sheet_custom_field_$i"])
                                    ? $repair_settings["job_sheet_custom_field_$i"]
                                    : __('lang_v1.custom_field', ['number' => $i]);
                                $custom_field_value = "custom_field_$i";
                            @endphp
                            <div class="col-sm-4">
                                <div class="mb-3">
                                    <label for="custom_field_{{ $i }}"
                                        class="form-label">{{ $custom_field_label }}:</label>
                                    <input type="text" name="custom_field_{{ $i }}"
                                        id="custom_field_{{ $i }}" class="form-control form-control-sm"
                                        value="{{ $job_sheet->$custom_field_value }}">
                                </div>
                            </div>
                        @endfor
                        <div class="col-sm-12 text-end">
                            <input type="hidden" name="submit_type" id="submit_type">
                            <button type="submit" class="btn btn-sm btn-success submit_button"
                                value="save_and_add_parts">
                                @lang('repair::lang.save_and_add_parts')
                            </button>
                            <button type="submit" class="btn btn-sm btn-primary submit_button" value="submit">
                                @lang('messages.save')
                            </button>
                            <button type="submit" class="btn btn-sm btn-info submit_button"
                                value="save_and_upload_docs">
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
        $(document).ready(function() {
            $('.submit_button').click(function() {
                $('#submit_type').val($(this).attr('value'));
            });
            $('form#edit_job_sheet_form').validate({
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
                    form.submit();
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
                onDraw: function(pattern) {
                    $('input[name=security_pattern]').val(pattern);
                },
                enableSetPattern: true
            });
            @if (!empty($job_sheet->security_pattern))
                lock.setPattern("{{ $job_sheet->security_pattern }}");
            @endif
            $(document).on('change', '#brand_id', function() {
                getModelForDevice();
                getModelRepairChecklists();
            });
            $(document).on('change', '#device_id', function() {
                getModelForDevice();
            });
            $(document).on('change', '#device_model_id', function() {
                getModelRepairChecklists();
            });

            function getModelForDevice() {
                var data = {
                    device_id: $("#device_id").val(),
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
                    model_id: $("#device_model_id").val(),
                    job_sheet_id: $("#job_sheet_id").val()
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
            getModelRepairChecklists();
            $('input[type=radio][name=service_type]').on('ifChecked', function() {
                if ($(this).val() == 'pick_up' || $(this).val() == 'on_site') {
                    $("div.pick_up_onsite_addr").show();
                } else {
                    $("div.pick_up_onsite_addr").hide();
                }
            });
            $('#upload_job_sheet_image').fileinput({
                showUpload: false,
                showPreview: false,
                browseLabel: LANG.file_browse_label,
                removeLabel: LANG.remove
            });
            var product_configuration = document.querySelector('textarea#product_configuration');
            tagify_pc = new Tagify(product_configuration, {
                whitelist: {!! json_encode($product_conf) !!},
                maxTags: 100,
                dropdown: {
                    maxItems: 100,
                    classname: "tags-look",
                    enabled: 0,
                    closeOnSelect: false
                }
            });

            var product_defects = document.querySelector('textarea#defects');
            tagify_pd = new Tagify(product_defects, {
                whitelist: {!! json_encode($defects) !!},
                maxTags: 100,
                dropdown: {
                    maxItems: 100,
                    classname: "tags-look",
                    enabled: 0,
                    closeOnSelect: false
                }
            });

            var product_condition = document.querySelector('textarea#product_condition');
            tagify_p_condition = new Tagify(product_condition, {
                whitelist: {!! json_encode($product_cond) !!},
                maxTags: 100,
                dropdown: {
                    maxItems: 100,
                    classname: "tags-look",
                    enabled: 0,
                    closeOnSelect: false
                }
            });

        });
    </script>
@endsection
