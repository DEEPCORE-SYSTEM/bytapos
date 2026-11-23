@extends('layouts.app')
@section('title', __('project::lang.invoices'))

@section('content')
<section class="app-content">
    <h1>
        <i class="fa fa-file"></i>
        @lang('project::lang.invoice')
        <small>@lang('project::lang.create')</small>
    </h1>

    
    <form action="{{ action('\Modules\Project\Http\Controllers\InvoiceController@store') }}" method="POST" id="invoice_form">
        @csrf 
        
        <div class="card card-primary card-outline">
            <div class="card-body">
                <div class="row">
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="pjt_title" class="form-label">@lang('project::lang.title') *</label>
                            <input type="text" name="pjt_title" class="form-control form-control-sm" required>
                        </div>
                    </div>

                    
                    <input type="hidden" name="pjt_project_id" value="{{ $project->id }}">

                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="invoice_scheme_id" class="form-label">@lang('invoice.invoice_scheme') *</label>
                            <select name="invoice_scheme_id" id="invoice_scheme_id" class="form-select form-select-sm select2 w-100" required>
                                <option value="">{{ __('messages.please_select') }}</option>
                                @foreach($invoice_schemes as $id => $scheme)
                                    <option value="{{ $id }}" {{ $id == $default_scheme->id ? 'selected' : '' }}>{{ $scheme }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="contact_id" class="form-label">@lang('role.customer') *</label>
                            <select name="contact_id" id="contact_id" class="form-select form-select-sm select2 w-100" required>
                                <option value="">{{ __('messages.please_select') }}</option>
                                @foreach($customers as $id => $customer)
                                    <option value="{{ $id }}" {{ $id == $project->contact_id ? 'selected' : '' }}>{{ $customer }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="location_id" class="form-label">@lang('business.business_location') *</label>
                            <select name="location_id" id="location_id" class="form-select form-select-sm select2 w-100" required>
                                <option value="">{{ __('messages.please_select') }}</option>
                                @foreach($business_locations as $id => $location)
                                    <option value="{{ $id }}">{{ $location }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="transaction_date" class="form-label">@lang('project::lang.invoice_date') *</label>
                            <input type="text" name="transaction_date" class="form-control form-control-sm date-picker" required readonly>
                        </div>
                    </div>

                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="pay_term_number" class="form-label">@lang('contact.pay_term')</label>
                            <div class="input-group input-group-sm">
                                <input type="number" name="pay_term_number" id="pay_term_number" class="form-control form-control-sm">
                                <select name="pay_term_type" class="form-select form-select-sm">
                                    <option value="">{{ __('messages.please_select') }}</option>
                                    <option value="months">@lang('lang_v1.months')</option>
                                    <option value="days">@lang('lang_v1.days')</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="status" class="form-label">@lang('sale.status') *</label>
                            <select name="status" id="status" class="form-select form-select-sm select2 w-100" required>
                                <option value="">{{ __('messages.please_select') }}</option>
                                @foreach($statuses as $id => $status)
                                    <option value="{{ $id }}">{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div> 

        
        <div class="card card-primary card-outline">
            <div class="card-body">
                <div class="invoice_lines">
                    <div class="col-md-12 il-bg invoice_line">
                        <div class="row">
                            
                            <div class="col-md-3">
                                <input type="text" name="task[]" class="form-control form-control-sm" required placeholder="@lang('project::lang.task')">
                            </div>
                            
                            <div class="col-md-2">
                                <input type="text" name="rate[]" class="form-control form-control-sm input_number rate" required placeholder="@lang('project::lang.rate')">
                            </div>
                            
                            <div class="col-md-2">
                                <input type="text" name="quantity[]" class="form-control form-control-sm input_number quantity" required placeholder="@lang('project::lang.qty')">
                            </div>
                            
                            <div class="col-md-2">
                                <select name="tax_rate_id[]" class="form-select form-select-sm tax">
                                    <option value="">{{ __('messages.please_select') }}</option>
                                    @foreach($taxes as $id => $tax)
                                        <option value="{{ $id }}">{{ $tax }}</option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <div class="col-md-2">
                                <input type="text" name="total[]" class="form-control form-control-sm input_number total" required readonly placeholder="@lang('receipt.total')">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 offset-md-4">
                    <button type="button" class="btn btn-primary btn-sm add_invoice_line">
                        @lang('project::lang.add_a_row') <i class="fa fa-plus-circle"></i>
                    </button>
                </div>
            </div>
        </div> 

        
        <div class="card card-primary card-outline">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 offset-md-6 text-md-end">
                        <b>@lang('sale.subtotal'):</b>
                        <span class="subtotal display_currency" data-currency_symbol="true">0.00</span>
                    </div>
                </div>

                <div class="row">
                    
                    <div class="col-md-6">
                        <label for="discount_type" class="form-label">@lang('sale.discount_type')</label>
                        <select name="discount_type" id="discount_type" class="form-select form-select-sm select2 w-100">
                            <option value="">{{ __('messages.please_select') }}</option>
                            @foreach($discount_types as $id => $type)
                                <option value="{{ $id }}">{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="discount_amount" class="form-label">@lang('sale.discount_amount')</label>
                        <input type="text" name="discount_amount" id="discount_amount" class="form-control form-control-sm input_number">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 offset-md-6 text-md-end">
                        <b>@lang('project::lang.invoice_total'):</b>
                        <span class="invoice_total display_currency" data-currency_symbol="true">0.00</span>
                    </div>
                </div>

                <button type="submit" class="btn btn-sm btn-primary float-end">@lang('messages.save')</button>
            </div>
        </div>
    </form>
</section>

{!! module_frontend_vite('Project', 'Resources/assets/sass/project.css') !!}
@endsection
@section('javascript')
{!! module_frontend_vite('Project', 'Resources/assets/js/project.js') !!}
@endsection
