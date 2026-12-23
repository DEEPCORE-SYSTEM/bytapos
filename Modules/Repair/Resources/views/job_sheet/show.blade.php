@extends('layouts.app')

@section('title', __('repair::lang.view_job_sheet'))

@section('content')
    @include('repair::layouts.nav')

    <section class="app-content-header d-print-none">
        <h1 class="mb-0 fs-3">
            @lang('repair::lang.job_sheet')
            (<code>{{ $job_sheet->job_sheet_no }}</code>)
        </h1>
    </section>

    <section class="app-content">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3 d-print-none">
                        <div class="card-tools">
                            @if (auth()->user()->can('job_sheet.edit'))
                                <a href="{{ action('\Modules\Repair\Http\Controllers\JobSheetController@edit', [$job_sheet->id]) }}"
                                    class="btn btn-sm btn-info cursor-pointer">
                                    <i class="fa fa-edit"></i>
                                    @lang('messages.edit')
                                </a>
                            @endif
                            <button type="button" class="btn btn-sm btn-primary" aria-label="Print" id="print_jobsheet">
                                <i class="fa fa-print"></i>
                                @lang('repair::lang.print_format_1')
                            </button>

                            <a class="btn btn-sm btn-success"
                                href="{{ action('\Modules\Repair\Http\Controllers\JobSheetController@print', [$job_sheet->id]) }}"
                                target="_blank">
                                <i class="fas fa-file-pdf"></i>
                                @lang('repair::lang.print_format_2')
                            </a>

                            @if (!empty($ai_settings))
                                <a href="{{ route('ai.index') }}" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-robot"></i>
                                    @lang('ai::lang.ai_center')
                                </a>
                            @endif
                        </div>
                    </div>
                    <div class="card-body" id="job_sheet">

                        <div class="w-100">
                            <div class="w-50 float-start" style="padding-top: 40px;">
                                @if (!empty(Session::get('business.logo')))
                                    <img src="{{ asset('uploads/business_logos/' . Session::get('business.logo')) }}"
                                        alt="Logo" style="width: auto; max-height: 90px; margin: auto;">
                                @endif
                            </div>
                            <div class="w-50 float-start">
                                <p style="text-align: center;padding-top: 40px;padding-left: 110px;">
                                    <strong class="fs-4">
                                        {{ $job_sheet->customer->business->name }}
                                    </strong>
                                    <br>
                                    @if (!empty($job_sheet->businessLocation))
                                        {{ $job_sheet->businessLocation->name }}<br>
                                    @endif
                                    <span>
                                        {!! $job_sheet->businessLocation->location_address !!}
                                    </span>
                                </p>
                            </div>
                        </div>

                        <table class="table table-sm align-middle table-borderless bg-body-tertiary rounded-3 overflow-hidden mt-3 job-sheet-summary">
                            <tr>
                                <th rowspan="3">
                                    @lang('receipt.date'):
                                    <span style="font-weight: 100">
                                        {{ @format_datetime($job_sheet->created_at) }}
                                    </span>
                                </th>
                            </tr>
                            <tr>
                                <td>
                                    <b>@lang('repair::lang.service_type'):</b>
                                    @lang('repair::lang.' . $job_sheet->service_type)
                                </td>
                                <th rowspan="2">
                                    <b>
                                        @lang('repair::lang.expected_delivery_date'):
                                    </b>
                                    @if (!empty($job_sheet->delivery_date))
                                        <span style="font-weight: 100">
                                            {{ @format_datetime($job_sheet->delivery_date) }}
                                        </span>
                                    @endif
                                </th>
                            </tr>
                            <tr>
                                <td>
                                    <b>@lang('repair::lang.job_sheet_no'):</b>
                                    {{ $job_sheet->job_sheet_no }}
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2">
                                    <strong>@lang('role.customer'):</strong><br>
                                    <p>
                                        {{ $job_sheet->customer->name }} <br>
                                        {!! $job_sheet->customer->contact_address !!}
                                        @if (!empty($contact->email))
                                            <br>@lang('business.email'):
                                            {{ $job_sheet->customer->email }}
                                        @endif
                                        <br>@lang('contact.mobile'):
                                        {{ $job_sheet->customer->mobile }}
                                        @if (!empty($contact->tax_number))
                                            <br>@lang('contact.tax_no'):
                                            {{ $job_sheet->customer->tax_number }}
                                        @endif
                                    </p>
                                </td>
                                <td>
                                    <b>@lang('product.brand'):</b>
                                    {{ optional($job_sheet->brand)->name }}
                                    <br>
                                    <b>@lang('repair::lang.device'):</b>
                                    {{ optional($job_sheet->device)->name }}
                                    <br>
                                    <b>@lang('repair::lang.device_model'):</b>
                                    {{ optional($job_sheet->deviceModel)->name }}
                                    <br>
                                    <b>@lang('repair::lang.serial_no'):</b>
                                    {{ $job_sheet->serial_no }}
                                    <br>
                                    <b>@lang('lang_v1.password'):</b>
                                    {{ $job_sheet->security_pwd }}
                                    <br>
                                    <b>
                                        @lang('repair::lang.security_pattern_code'):
                                    </b>
                                    {{ $job_sheet->security_pattern }}
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2">
                                    <b>
                                        @lang('sale.invoice_no'):
                                    </b>
                                </td>
                                <td>
                                    @if ($job_sheet->invoices->count() > 0)
                                        @foreach ($job_sheet->invoices as $invoice)
                                            {{ $invoice->invoice_no }}
                                            @if (!$loop->last)
                                                {{ ', ' }}
                                            @endif
                                        @endforeach
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2">
                                    <b>
                                        @lang('repair::lang.estimated_cost'):
                                    </b>
                                </td>
                                <td>
                                    <span class="display_currency" data-currency_symbol="true">
                                        {{ $job_sheet->estimated_cost }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2">
                                    <b>
                                        @lang('sale.status'):
                                    </b>
                                </td>
                                <td>
                                    {{ optional($job_sheet->status)->name }}
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2">
                                    <b>
                                        @lang('business.location'):
                                    </b>
                                </td>
                                <td>
                                    {{ optional($job_sheet->businessLocation)->name }}
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2">
                                    <b>
                                        @lang('repair::lang.technician'):
                                    </b>
                                </td>
                                <td>
                                    {{ optional($job_sheet->technician)->user_full_name }}
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2">
                                    <b>
                                        @lang('repair::lang.pre_repair_checklist'):
                                    </b>
                                </td>
                                <td>
                                    @php
                                        $checklists = [];
                                        if (
                                            !empty($job_sheet->deviceModel) &&
                                            !empty($job_sheet->deviceModel->repair_checklist)
                                        ) {
                                            $checklists = explode('|', $job_sheet->deviceModel->repair_checklist);
                                        }
                                    @endphp
                                    @if (!empty($job_sheet->checklist))
                                        @foreach ($checklists as $check)
                                            <div class="col-4">
                                                @if (($job_sheet->checklist[$check] ?? null) == 'yes')
                                                    <i class="fas fa-check-square text-success fa-lg"></i>
                                                @elseif(($job_sheet->checklist[$check] ?? null) == 'no')
                                                    <i class="fas fa-window-close text-danger fa-lg"></i>
                                                @elseif(($job_sheet->checklist[$check] ?? null) == 'not_applicable')
                                                    <i class="fas fa-square fa-lg"></i>
                                                @endif
                                                {{ $check }}
                                                <br>
                                            </div>
                                        @endforeach
                                    @endif
                                </td>
                            </tr>
                            @if ($job_sheet->service_type == 'pick_up' || $job_sheet->service_type == 'on_site')
                                <tr>
                                    <td colspan="3">
                                        <b>
                                            @lang('repair::lang.pick_up_on_site_addr'):
                                        </b> <br>
                                        {!! $job_sheet->pick_up_on_site_addr !!}
                                    </td>
                                </tr>
                            @endif
                            <tr>
                                <td colspan="3">
                                    <b>
                                        @lang('repair::lang.product_configuration'):
                                    </b> <br>
                                    @php
                                        $product_configuration = json_decode($job_sheet->product_configuration, true);
                                    @endphp
                                    @if (!empty($product_configuration))
                                        @foreach ($product_configuration as $product_conf)
                                            {{ $product_conf['value'] }}
                                            @if (!$loop->last)
                                                {{ ',' }}
                                            @endif
                                        @endforeach
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td colspan="3">
                                    <b>
                                        @lang('repair::lang.condition_of_product'):
                                    </b> <br>
                                    @php
                                        $product_condition = json_decode($job_sheet->product_condition, true);
                                    @endphp
                                    @if (!empty($product_condition))
                                        @foreach ($product_condition as $product_cond)
                                            {{ $product_cond['value'] }}
                                            @if (!$loop->last)
                                                {{ ',' }}
                                            @endif
                                        @endforeach
                                    @endif
                                </td>
                            </tr>
                            @if (!empty($job_sheet->custom_field_1))
                                <tr>
                                    <td colspan="2">
                                        <b>
                                            {{ $repair_settings['job_sheet_custom_field_1'] ?? __('lang_v1.custom_field', ['number' => 1]) }}:
                                        </b>
                                    </td>
                                    <td>
                                        {{ $job_sheet->custom_field_1 }}
                                    </td>
                                </tr>
                            @endif
                            </td>
                            </tr>
                            <tr>
                                <th colspan="2">@lang('repair::lang.parts_used'):</th>
                                <td>
                                    @if (!empty($parts))
                                        <table>
                                            @foreach ($parts as $part)
                                                <tr>
                                                    <td>{{ $part['variation_name'] }}: &nbsp;</td>
                                                    <td>{{ $part['quantity'] }} {{ $part['unit'] }}</td>
                                                </tr>
                                            @endforeach
                                        </table>
                                    @endif
                                </td>
                            </tr>
                            @if (!empty($job_sheet->custom_field_2))
                                <tr>
                                    <td colspan="2">
                                        <b>
                                            {{ $repair_settings['job_sheet_custom_field_2'] ?? __('lang_v1.custom_field', ['number' => 2]) }}:
                                        </b>
                                    </td>
                                    <td>
                                        {{ $job_sheet->custom_field_2 }}
                                    </td>
                                </tr>
                            @endif
                            @if (!empty($job_sheet->custom_field_3))
                                <tr>
                                    <td colspan="2">
                                        <b>
                                            {{ $repair_settings['job_sheet_custom_field_3'] ?? __('lang_v1.custom_field', ['number' => 3]) }}:
                                        </b>
                                    </td>
                                    <td>
                                        {{ $job_sheet->custom_field_3 }}
                                    </td>
                                </tr>
                            @endif
                            @if (!empty($job_sheet->custom_field_4))
                                <tr>
                                    <td colspan="2">
                                        <b>
                                            {{ $repair_settings['job_sheet_custom_field_4'] ?? __('lang_v1.custom_field', ['number' => 4]) }}:
                                        </b>
                                    </td>
                                    <td>
                                        {{ $job_sheet->custom_field_4 }}
                                    </td>
                                </tr>
                            @endif
                            @if (!empty($job_sheet->custom_field_5))
                                <tr>
                                    <td colspan="2">
                                        <b>
                                            {{ $repair_settings['job_sheet_custom_field_5'] ?? __('lang_v1.custom_field', ['number' => 5]) }}:
                                        </b>
                                    </td>
                                    <td>
                                        {{ $job_sheet->custom_field_5 }}
                                    </td>
                                </tr>
                            @endif
                            <tr>
                                <td colspan="3">
                                    <b>
                                        @lang('repair::lang.problem_reported_by_customer'):
                                    </b> <br>
                                    @php
                                        $defects = json_decode($job_sheet->defects, true);
                                    @endphp
                                    @if (!empty($defects))
                                        @foreach ($defects as $product_defect)
                                            {{ $product_defect['value'] }}
                                            @if (!$loop->last)
                                                {{ ',' }}
                                            @endif
                                        @endforeach
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td colspan="3">
                                    <strong>
                                        @lang('lang_v1.terms_conditions'):
                                    </strong>
                                    @if (!empty($repair_settings['repair_tc_condition']))
                                        {!! $repair_settings['repair_tc_condition'] !!}
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2">
                                    <b>
                                        @lang('repair::lang.customer_signature'):
                                    </b>
                                </td>
                                <td>
                                    <b>
                                        @lang('repair::lang.authorized_signature'):
                                    </b>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        @if (!empty($ai_settings))
            <div class="row d-print-none">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title fs-6 fw-semibold mb-0">@lang('ai::lang.repair_vision_analysis')</h3>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-5">
                                    <p><strong>@lang('ai::lang.vision_configuration'):</strong> {{ !empty($ai_settings['vision_enabled']) ? __('ai::lang.enabled') : __('ai::lang.disabled') }}</p>
                                    <p><strong>@lang('ai::lang.runtime_base_url'):</strong> {{ $ai_settings['runtime_base_url'] ?? '--' }}</p>
                                    <p><strong>@lang('ai::lang.model'):</strong> {{ $ai_settings['vision_model'] ?? '--' }}</p>
                                    <p><strong>@lang('lang_v1.image'):</strong> {{ $job_sheet->media->count() }}</p>
                                </div>
                                <div class="col-md-7">
                                    <form action="{{ route('ai.repair.job_sheets.analyze', ['jobSheet' => $job_sheet->id]) }}" method="POST">
                                        @csrf
                                        <div class="mb-3">
                                            <label for="prompt_override" class="form-label">@lang('ai::lang.operator_context')</label>
                                            <textarea name="prompt_override" id="prompt_override" rows="3" class="form-control form-control-sm"
                                                placeholder="@lang('ai::lang.operator_context_placeholder')"></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-sm btn-primary"
                                            @if (empty($can_analyze_with_ai)) disabled @endif>
                                            <i class="fas fa-stethoscope"></i>
                                            @lang('ai::lang.analyze_job_sheet_images')
                                        </button>
                                        @if (empty($can_analyze_with_ai))
                                            <p class="form-text" style="margin-top: 8px;">
                                                @lang('ai::lang.repair_analysis_requirements_hint')
                                            </p>
                                        @endif
                                    </form>
                                </div>
                            </div>

                            <hr>

                            <div class="table-responsive">
                                <table class="table align-middle table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>@lang('ai::lang.created_at')</th>
                                            <th>@lang('ai::lang.status')</th>
                                            <th>@lang('ai::lang.model')</th>
                                            <th>@lang('ai::lang.analysis_result')</th>
                                            <th>Maquinaria Recomendada</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($job_sheet_analyses as $analysis)
                                            @php
                                                $machinery = $analysis->runtime_meta['machinery'] ?? [];
                                            @endphp
                                            <tr>
                                                <td>{{ format_date($analysis->created_at, true) ?? '--' }}</td>
                                                <td>
                                                    @if($analysis->status === 'rejected')
                                                        <span class="badge text-bg-danger">Rechazado</span>
                                                    @elseif($analysis->status === 'ok')
                                                        <span class="badge text-bg-success">OK</span>
                                                    @else
                                                        {{ $analysis->status }}
                                                    @endif
                                                </td>
                                                <td>{{ $analysis->model ?? '--' }}</td>
                                                <td style="white-space: pre-wrap; min-width: 320px;">{{ $analysis->analysis ?? '--' }}</td>
                                                <td style="min-width: 280px;">
                                                    @if(!empty($machinery))
                                                        <strong>Maquinaria recomendada:</strong>
                                                        <div style="margin-top:6px;">
                                                            @foreach($machinery as $machine)
                                                                <div style="border:1px solid #ddd; border-radius:4px; padding:6px 8px; margin-bottom:4px; background:#f9f9f9;">
                                                                    <a href="{{ route('products.show', $machine['id']) }}" target="_blank" style="font-weight:600;">
                                                                        {{ $machine['name'] }}
                                                                    </a>
                                                                    <br>
                                                                    <small class="text-muted">{{ $machine['category'] ?? '' }}</small>
                                                                    @if(!empty($machine['price']))
                                                                        &nbsp;·&nbsp;
                                                                        <small class="d-block fs-6 fw-normal text-body-secondary"><span class="display_currency" data-currency_symbol="true">{{ $machine['price'] }}</span></small>
                                                                    @endif
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <span class="text-muted">--</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center">@lang('ai::lang.no_job_sheet_analyses')</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        <div class="row">
            @if ($job_sheet->media->count() > 0)
                <div class="col-md-6">
                    <div class="card d-print-none">
                        <div class="card-header">
                            <h4 class="card-title fs-6 fw-semibold">
                                @lang('repair::lang.uploaded_image_for', ['job_sheet_no' => $job_sheet->job_sheet_no])
                            </h4>
                        </div>
                        <div class="card-body">
                            @includeIf('repair::job_sheet.partials.document_table_view', [
                                'medias' => $job_sheet->media,
                            ])
                        </div>
                    </div>
                </div>
            @endif
            <div class="col-md-6">
                <div class="card d-print-none">
                    <div class="card-header">
                        <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('repair::lang.activities') }}:</h3>
                    </div>

                    @include('repair::repair.partials.activities')
                </div>
            </div>
        </div>
    </section>

@stop
@section('css')
    <style type="text/css">
        @media print {
            .job-sheet-summary > :not(caption) > * > * {
                border: 1px solid #6c757d;
            }
        }
    </style>
@stop
@section('javascript')
    <script type="text/javascript">
        $(document).ready(function() {
            $('#print_jobsheet').click(function() {
                $('#job_sheet').printThis();
            });
            $(document).on('click', '.delete_media', function(e) {
                e.preventDefault();
                var url = $(this).data('href');
                var this_btn = $(this);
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
                                if (result.success == true) {
                                    this_btn.closest('tr').remove();
                                    toastr.success(result.msg);
                                } else {
                                    toastr.error(result.msg);
                                }
                            }
                        });
                    }
                });
            });
        });
    </script>
@stop
