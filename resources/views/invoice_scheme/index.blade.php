@extends('layouts.app')
@section('title', __('invoice.invoice_settings'))
@section('content')
<section class="app-content-header">
    <div class="container-fluid">
        <h1 class="mb-0 fs-3">@lang('invoice.invoice_settings')</h1>
        <p class="text-body-secondary mb-0">@lang('invoice.manage_your_invoices')</p>
    </div>
</section>
<section class="app-content">
    <div class="container-fluid">
        @if((new \App\Utils\ModuleUtil)->isModuleInstalled('Facturacion'))
        <div class="alert alert-info">
            <strong>Configuración de impresión interna.</strong>
            Estas series y diseños controlan el número interno y la apariencia del ticket del sistema.
            Las series oficiales F/B, el certificado y los datos fiscales se configuran en
            <a href="{{ route('facturacion.settings') }}" class="alert-link">Facturación Electrónica &gt; Ajustes
                SUNAT</a>.
        </div>
        @endif
        <div class="card card-primary card-outline">
            <div class="card-header p-0 border-bottom-0">
                <ul class="nav nav-tabs px-3 pt-2" role="tablist">
                    <li class="nav-item" role="presentation">
                        <a href="#tab_1" data-bs-toggle="tab" class="nav-link active"
                            role="tab">@lang('invoice.invoice_schemes')</a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a href="#tab_2" data-bs-toggle="tab" class="nav-link"
                            role="tab">@lang('invoice.invoice_layouts')</a>
                    </li>
                </ul>
            </div>
            <div class="card-body tab-content">
                <div class="tab-pane active" id="tab_1" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
                        <h2 class="h5 mb-0">@lang('invoice.all_your_invoice_schemes')</h2>
                        <button type="button" class="btn btn-primary btn-sm btn-modal"
                            data-href="{{ action('InvoiceSchemeController@create') }}" data-container=".invoice_modal">
                            <i class="fa fa-plus"></i> @lang('messages.add')
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-striped table-hover align-middle" id="invoice_table">
                            <thead>
                                <tr>
                                    <th>@lang('invoice.name') @show_tooltip(__('tooltip.invoice_scheme_name'))</th>
                                    <th>@lang('invoice.prefix') @show_tooltip(__('tooltip.invoice_scheme_prefix'))</th>
                                    <th>@lang('invoice.start_number')
                                        @show_tooltip(__('tooltip.invoice_scheme_start_number'))</th>
                                    <th>@lang('invoice.invoice_count') @show_tooltip(__('tooltip.invoice_scheme_count'))
                                    </th>
                                    <th>@lang('invoice.total_digits')
                                        @show_tooltip(__('tooltip.invoice_scheme_total_digits'))</th>
                                    <th>@lang('messages.action')</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
                <div class="tab-pane" id="tab_2" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
                        <h2 class="h5 mb-0">@lang('invoice.all_your_invoice_layouts')</h2>
                        <a class="btn btn-primary btn-sm" href="{{ action('InvoiceLayoutController@create') }}">
                            <i class="fa fa-plus"></i> @lang('messages.add')
                        </a>
                    </div>
                    <div class="row g-3">
                        @foreach ($invoice_layouts as $layout)
                        <div class="col-sm-6 col-lg-3">
                            <div class="card h-100 mb-0">
                                <div class="card-body text-center">
                                    <a href="{{ action('InvoiceLayoutController@edit', [$layout->id]) }}"
                                        class="d-flex flex-column gap-2 text-decoration-none">
                                        <i class="fa fa-file-alt fa-3x"></i>
                                        <span class="fw-semibold">{{ $layout->name }}</span>
                                    </a>
                                    @if ($layout->is_default)
                                    <span class="badge text-bg-success mt-2">@lang('barcode.default')</span>
                                    @endif
                                    @if ($layout->locations->count())
                                    <div class="small text-body-secondary text-start mt-3">
                                        <strong>@lang('invoice.used_in_locations'):</strong><br>
                                        @foreach ($layout->locations as $location)
                                        {{ $location->name }}@if (!$loop->last), @endif
                                        @endforeach
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <div class="modal fade invoice_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel"></div>
        <div class="modal fade invoice_edit_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
        </div>
    </div>
</section>
@endsection
