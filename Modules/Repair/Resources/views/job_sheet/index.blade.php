@extends('layouts.app')

@section('title', __('repair::lang.job_sheets'))

@section('content')
    @include('repair::layouts.nav')

    <section class="app-content-header d-print-none">
        <h1 class="mb-0 fs-3">
            @lang('repair::lang.job_sheets')
        </h1>
    </section>

    <section class="app-content d-print-none">
        @component('components.filters', ['title' => __('report.filters'), 'closed' => false])

            <div class="col-md-3">
                <div class="mb-3">
                    <label for="location_id" class="form-label">@lang('purchase.business_location'):</label>
                    <select name="location_id" id="location_id" class="form-select form-select-sm select2 w-100"
                        style="width:100%">
                        <option value="">{{ __('lang_v1.all') }}</option>
                        @foreach ($business_locations as $key => $location)
                            <option value="{{ $key }}">{{ $location }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="contact_id" class="form-label">@lang('role.customer'):</label>
                    <select name="contact_id" id="contact_id" class="form-select form-select-sm select2 w-100"
                        style="width:100%">
                        <option value="">{{ __('lang_v1.all') }}</option>
                        @foreach ($customers as $key => $customer)
                            <option value="{{ $key }}">{{ $customer }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @if (in_array('service_staff', $enabled_modules) && !$is_user_service_staff)
                <div class="col-md-3">
                    <div class="mb-3">
                        <label for="technician" class="form-label">@lang('repair::lang.technician'):</label>
                        <select name="technician" id="technician" class="form-select form-select-sm select2 w-100"
                            style="width:100%">
                            <option value="">{{ __('lang_v1.all') }}</option>
                            @foreach ($service_staffs as $key => $staff)
                                <option value="{{ $key }}">{{ $staff }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            @endif
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="status_id" class="form-label">@lang('sale.status'):</label>
                    <select name="status_id" id="status_id" class="form-select form-select-sm select2 w-100" style="width:100%">
                        <option value="">{{ __('lang_v1.all') }}</option>
                        @foreach ($status_dropdown['statuses'] as $key => $status)
                            <option value="{{ $key }}">{{ $status }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        @endcomponent
        <div class="row">
            <div class="col-md-12">
                <div class="border rounded bg-body mb-3 overflow-hidden">
                    <ul class="nav nav-tabs px-3 pt-2 bg-body-tertiary">
                        <li class="nav-item">
                            <a href="#pending_job_sheet_tab" data-bs-toggle="tab" class="nav-link active">
                                <i class="fas fa-exclamation-circle text-warning"></i>
                                @lang('repair::lang.pending')
                                @show_tooltip(__('repair::lang.common_pending_status_tooltip'))
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#completed_job_sheet_tab" data-bs-toggle="tab" class="nav-link">
                                <i class="fa fas fa-check-circle text-success"></i>
                                @lang('repair::lang.completed')
                                @show_tooltip(__('repair::lang.common_completed_status_tooltip'))
                            </a>
                        </li>
                    </ul>
                    <div class="tab-content p-3">
                        <div class="tab-pane active" id="pending_job_sheet_tab">
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <a class="btn btn-sm btn-primary float-end m-1"
                                        href="{{ action('\Modules\Repair\Http\Controllers\JobSheetController@create') }}"
                                        id="add_job_sheet">
                                        <i class="fa fa-plus"></i> @lang('messages.add')
                                    </a>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-striped table-hover align-middle"
                                    id="pending_job_sheets_table">
                                    <thead>
                                        <tr>
                                            <th>@lang('messages.action')</th>
                                            <th>@lang('repair::lang.service_type')</th>
                                            <th>@lang('repair::lang.expected_delivery_date')</th>
                                            <th>@lang('repair::lang.job_sheet_no')</th>
                                            <th>@lang('sale.invoice_no')</th>
                                            <th>@lang('sale.status')</th>
                                            @if (in_array('service_staff', $enabled_modules))
                                                <th>@lang('repair::lang.technician')</th>
                                            @endif
                                            <th>@lang('role.customer')</th>
                                            <th>@lang('business.location')</th>
                                            <th>@lang('product.brand')</th>
                                            <th>@lang('repair::lang.device')</th>
                                            <th>@lang('repair::lang.device_model')</th>
                                            <th>@lang('repair::lang.serial_no')</th>
                                            <th>@lang('repair::lang.estimated_cost')</th>
                                            <th>@lang('lang_v1.added_by')</th>
                                            <th>@lang('lang_v1.created_at')</th>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                        </div>
                        <div class="tab-pane" id="completed_job_sheet_tab">
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <a class="btn btn-sm btn-primary float-end m-1"
                                        href="{{ action('\Modules\Repair\Http\Controllers\JobSheetController@create') }}"
                                        id="add_job_sheet">
                                        <i class="fa fa-plus"></i> @lang('messages.add')
                                    </a>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-striped table-hover align-middle"
                                    id="completed_job_sheets_table">
                                    <thead>
                                        <tr>
                                            <th>@lang('messages.action')</th>
                                            <th>@lang('repair::lang.service_type')</th>
                                            <th>@lang('repair::lang.expected_delivery_date')</th>
                                            <th>@lang('repair::lang.job_sheet_no')</th>
                                            <th>@lang('sale.invoice_no')</th>
                                            <th>@lang('sale.status')</th>
                                            @if (in_array('service_staff', $enabled_modules))
                                                <th>@lang('repair::lang.technician')</th>
                                            @endif
                                            <th>@lang('role.customer')</th>
                                            <th>@lang('business.location')</th>
                                            <th>@lang('product.brand')</th>
                                            <th>@lang('repair::lang.device')</th>
                                            <th>@lang('repair::lang.device_model')</th>
                                            <th>@lang('repair::lang.serial_no')</th>
                                            <th>@lang('repair::lang.estimated_cost')</th>
                                            <th>@lang('lang_v1.added_by')</th>
                                            <th>@lang('lang_v1.created_at')</th>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal fade" id="status_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
        </div>
    </section>
@stop
@section('javascript')
    <script type="text/javascript">
        $(document).ready(function() {
            pending_job_sheets_datatable = $("#pending_job_sheets_table").DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '/repair/job-sheet',
                    "data": function(d) {
                        d.location_id = $('#location_id').val();
                        d.contact_id = $('#contact_id').val();
                        d.status_id = $('#status_id').val();
                        d.is_completed_status = 0;
                        @if (in_array('service_staff', $enabled_modules))
                            d.technician = $('#technician').val();
                        @endif
                    }
                },
                columnDefs: [{
                    targets: [0, 4],
                    orderable: false,
                    searchable: false
                }],
                aaSorting: [
                    [2, 'asc']
                ],
                columns: [{
                        data: 'action',
                        name: 'action'
                    },
                    {
                        data: 'service_type',
                        name: 'service_type'
                    },
                    {
                        data: 'delivery_date',
                        name: 'delivery_date'
                    },
                    {
                        data: 'job_sheet_no',
                        name: 'job_sheet_no'
                    },
                    {
                        data: 'repair_no',
                        name: 'repair_no'
                    },
                    {
                        data: 'status',
                        name: 'rs.name'
                    },
                    @if (in_array('service_staff', $enabled_modules))
                        {
                            data: 'technecian',
                            name: 'technecian',
                            searchable: false
                        },
                    @endif {
                        data: 'customer',
                        name: 'contacts.name'
                    },
                    {
                        data: 'location',
                        name: 'bl.name'
                    },
                    {
                        data: 'brand',
                        name: 'b.name'
                    },
                    {
                        data: 'device',
                        name: 'device.name'
                    },
                    {
                        data: 'device_model',
                        name: 'rdm.name'
                    },
                    {
                        data: 'serial_no',
                        name: 'serial_no'
                    },
                    {
                        data: 'estimated_cost',
                        name: 'estimated_cost'
                    },
                    {
                        data: 'added_by',
                        name: 'added_by',
                        searchable: false
                    },
                    {
                        data: 'created_at',
                        name: 'repair_job_sheets.created_at'
                    }
                ],
                "fnDrawCallback": function(oSettings) {
                    __currency_convert_recursively($('#pending_job_sheets_table'));
                }
            });

            completed_job_sheets_datatable = $("#completed_job_sheets_table").DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '/repair/job-sheet',
                    "data": function(d) {
                        d.location_id = $('#location_id').val();
                        d.contact_id = $('#contact_id').val();
                        d.status_id = $('#status_id').val();
                        d.is_completed_status = 1;
                        @if (in_array('service_staff', $enabled_modules))
                            d.technician = $('#technician').val();
                        @endif
                    }
                },
                columnDefs: [{
                    targets: [0, 4],
                    orderable: false,
                    searchable: false
                }],
                aaSorting: [
                    [2, 'asc']
                ],
                columns: [{
                        data: 'action',
                        name: 'action'
                    },
                    {
                        data: 'service_type',
                        name: 'service_type'
                    },
                    {
                        data: 'delivery_date',
                        name: 'delivery_date'
                    },
                    {
                        data: 'job_sheet_no',
                        name: 'job_sheet_no'
                    },
                    {
                        data: 'repair_no',
                        name: 'repair_no'
                    },
                    {
                        data: 'status',
                        name: 'rs.name'
                    },
                    @if (in_array('service_staff', $enabled_modules))
                        {
                            data: 'technecian',
                            name: 'technecian',
                            searchable: false
                        },
                    @endif {
                        data: 'customer',
                        name: 'contacts.name'
                    },
                    {
                        data: 'location',
                        name: 'bl.name'
                    },
                    {
                        data: 'brand',
                        name: 'b.name'
                    },
                    {
                        data: 'device',
                        name: 'device.name'
                    },
                    {
                        data: 'device_model',
                        name: 'rdm.name'
                    },
                    {
                        data: 'serial_no',
                        name: 'serial_no'
                    },
                    {
                        data: 'estimated_cost',
                        name: 'estimated_cost'
                    },
                    {
                        data: 'added_by',
                        name: 'added_by',
                        searchable: false
                    },
                    {
                        data: 'created_at',
                        name: 'repair_job_sheets.created_at'
                    }
                ],
                "fnDrawCallback": function(oSettings) {
                    __currency_convert_recursively($('#completed_job_sheets_table'));
                }
            });

            $(document).on('click', '#delete_job_sheet', function(e) {
                e.preventDefault();
                var url = $(this).data('href');
                swal({
                    title: LANG.sure,
                    icon: "warning",
                    buttons: true,
                    dangerMode: true,
                }).then((confirmed) => {
                    if (confirmed) {
                        $.ajax({
                            method: 'DELETE',
                            url: url,
                            dataType: 'json',
                            success: function(result) {
                                if (result.success) {
                                    toastr.success(result.msg);
                                    pending_job_sheets_datatable.ajax.reload();
                                    completed_job_sheets_datatable.ajax.reload();
                                } else {
                                    toastr.error(result.msg);
                                }
                            }
                        });
                    }
                });
            });

            @if (auth()->user()->can('job_sheet.create') || auth()->user()->can('job_sheet.edit'))
                $(document).on('click', '.edit_job_sheet_status', function() {
                    var url = $(this).data('href');
                    $.ajax({
                        method: 'GET',
                        url: url,
                        dataType: 'html',
                        success: function(result) {
                            window.showBootstrapModal($('#status_modal').html(result));
                        }
                    });
                });
            @endif

            $('#status_modal').on('shown.bs.modal', function(e) {

                //initialize editor
                initRichTextEditor({
                    selector: 'textarea#email_body',
                });

                $('#send_sms').change(function() {
                    if ($(this).is(":checked")) {
                        $('div.sms_body').fadeIn();
                    } else {
                        $('div.sms_body').fadeOut();
                    }
                });

                $('#send_email').change(function() {
                    if ($(this).is(":checked")) {
                        $('div.email_template').fadeIn();
                    } else {
                        $('div.email_template').fadeOut();
                    }
                });

                if ($('#status_id_modal').length) {
                    ;
                    $("#sms_body").val($("#status_id_modal :selected").data('sms_template'));
                    $("#email_subject").val($("#status_id_modal :selected").data('email_subject'));
                    $("#email_body").val($("#status_id_modal :selected").data('email_body'));
                    window.tinymce?.get("email_body")?.setContent($("#email_body").val() || "");
                }

                $('#status_id_modal').on('change', function() {
                    var sms_template = $(this).find(':selected').data('sms_template');
                    var email_subject = $(this).find(':selected').data('email_subject');
                    var email_body = $(this).find(':selected').data('email_body');

                    $("#sms_body").val(sms_template);
                    $("#email_subject").val(email_subject);
                    $("#email_body").val(email_body);
                    window.tinymce?.get("email_body")?.setContent($("#email_body").val() || "");

                    if ($('#status_modal .mark-as-complete-btn').length) {
                        if ($(this).find(':selected').data('is_completed_status') == 1) {
                            $('#status_modal').find('.mark-as-complete-btn').removeClass('d-none');
                            $('#status_modal').find('.mark-as-incomplete-btn').addClass('d-none');
                        } else {
                            $('#status_modal').find('.mark-as-complete-btn').addClass('d-none');
                            $('#status_modal').find('.mark-as-incomplete-btn').removeClass(
                            'd-none');
                        }
                    }
                });
            });

            $('#status_modal').on('hidden.bs.modal', function() {
                removeRichTextEditor("textarea#email_body");
            });

            $(document).on('click', '.update_status_button', function() {
                $('#status_form_redirect').val($(this).data('href'));
            })
            $(document).on('submit', 'form#update_status_form', function(e) {
                e.preventDefault();
                var data = $(this).serialize();
                var ladda = Ladda.create(document.querySelector('.ladda-button'));
                ladda.start();
                $.ajax({
                    method: $(this).attr("method"),
                    url: $(this).attr("action"),
                    dataType: "json",
                    data: data,
                    success: function(result) {
                        ladda.stop();
                        if (result.success == true) {
                            window.hideBootstrapModal($('#status_modal'));
                            if (result.msg) {
                                toastr.success(result.msg);
                            }

                            if ($('#status_form_redirect').val()) {
                                window.location = $('#status_form_redirect').val();
                            }
                            pending_job_sheets_datatable.ajax.reload();
                            completed_job_sheets_datatable.ajax.reload();
                        } else {
                            toastr.error(result.msg);
                        }
                    }
                });
            });

            $(document).on('change', '#location_id, #contact_id, #status_id, #technician', function() {
                pending_job_sheets_datatable.ajax.reload();
                completed_job_sheets_datatable.ajax.reload();
            });
        });
    </script>
@endsection
