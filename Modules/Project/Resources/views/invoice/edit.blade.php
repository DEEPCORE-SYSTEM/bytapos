@extends('layouts.app')
@section('title', __('project::lang.invoices'))

@section('content')
<section class="app-content">
    <h1>
        <i class="fa fa-file"></i>
        @lang('project::lang.invoice')
        <small>@lang('project::lang.edit')</small>
    </h1>

    
    <form action="{{ action('\Modules\Project\Http\Controllers\InvoiceController@update', $transaction->id) }}" method="POST" id="invoice_form">
        @csrf
        @method('PUT') 

        
        <div class="card card-primary card-outline">
            <div class="card-body">
                <div class="row">
                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="pjt_title" class="form-label">@lang('project::lang.title') *</label>
                            <input type="text" name="pjt_title" class="form-control form-control-sm" value="{{ $transaction->pjt_title }}" required>
                        </div>
                    </div>

                    
                    <input type="hidden" name="pjt_project_id" value="{{ $transaction->pjt_project_id }}">

                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="contact_id" class="form-label">@lang('role.customer') *</label>
                            <select name="contact_id" id="contact_id" class="form-select form-select-sm select2 w-100" required>
                                <option value="">{{ __('messages.please_select') }}</option>
                                @foreach($customers as $id => $customer)
                                    <option value="{{ $id }}" {{ $id == $transaction->contact_id ? 'selected' : '' }}>{{ $customer }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="location_id" class="form-label">@lang('business.business_location') *</label>
                            <select name="location_id" id="location_id" class="form-select form-select-sm select2 w-100" required>
                                <option value="">{{ __('messages.please_select') }}</option>
                                @foreach($business_locations as $id => $location)
                                    <option value="{{ $id }}" {{ $id == $transaction->location_id ? 'selected' : '' }}>{{ $location }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="transaction_date" class="form-label">@lang('project::lang.invoice_date') *</label>
                            <input type="text" name="transaction_date" class="form-control form-control-sm date-picker" value="{{ \Carbon\Carbon::parse($transaction->transaction_date)->format('Y-m-d') }}" required readonly>
                        </div>
                    </div>

                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="pay_term_number" class="form-label">@lang('contact.pay_term')</label>
                            <div class="input-group input-group-sm">
                                <input type="number" id="pay_term_number" name="pay_term_number" class="form-control form-control-sm" value="{{ $transaction->pay_term_number }}">
                                <select name="pay_term_type" class="form-select form-select-sm">
                                    <option value="">{{ __('messages.please_select') }}</option>
                                    <option value="months" {{ $transaction->pay_term_type == 'months' ? 'selected' : '' }}>@lang('lang_v1.months')</option>
                                    <option value="days" {{ $transaction->pay_term_type == 'days' ? 'selected' : '' }}>@lang('lang_v1.days')</option>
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
                                    <option value="{{ $id }}" {{ $id == $transaction->status ? 'selected' : '' }}>{{ $status }}</option>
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
                    @foreach($transaction->invoiceLines as $key => $invoiceLine)
                        <div class="row invoice_line">
                            
                            <input type="hidden" name="invoice_line_id[]" value="{{ $invoiceLine->id }}">

                            
                            <div class="col-md-3">
                                <input type="text" name="existing_task[]" class="form-control form-control-sm" value="{{ $invoiceLine->task }}" required>
                            </div>

                            
                            <div class="col-md-2">
                                <input type="text" name="existing_rate[]" class="form-control form-control-sm input_number rate" value="{{ number_format($invoiceLine->rate, 2) }}" required>
                            </div>

                            
                            <div class="col-md-2">
                                <input type="text" name="existing_quantity[]" class="form-control form-control-sm input_number quantity" value="{{ number_format($invoiceLine->quantity, 2) }}" required>
                            </div>

                            
                            <div class="col-md-2">
                                <select name="existing_tax_rate_id[]" class="form-select form-select-sm tax">
                                    <option value="">{{ __('messages.please_select') }}</option>
                                    @foreach($taxes as $id => $tax)
                                        <option value="{{ $id }}" {{ $id == $invoiceLine->tax_rate_id ? 'selected' : '' }}>{{ $tax }}</option>
                                    @endforeach
                                </select>
                            </div>

                            
                            <div class="col-md-2">
                                <input type="text" name="existing_total[]" class="form-control form-control-sm input_number total" value="{{ number_format($invoiceLine->total, 2) }}" required readonly>
                            </div>

                            
                            @if($key != 0)
                                <div class="col-md-1">
                                    <i class="fa fa-trash text-danger cursor-pointer remove_this_row"></i>
                                </div>
                            @endif
                        </div>
                    @endforeach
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
                                <option value="{{ $id }}" {{ $id == $transaction->discount_type ? 'selected' : '' }}>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>

                    
                    <div class="col-md-6">
                        <label for="discount_amount" class="form-label">@lang('sale.discount_amount')</label>
                        <input type="text" name="discount_amount" id="discount_amount" class="form-control form-control-sm input_number" value="{{ number_format($transaction->discount_amount, 2) }}">
                    </div>
                </div>

                
                <button type="submit" class="btn btn-sm btn-primary float-end">@lang('messages.update')</button>
            </div>
        </div>
    </form>
</section>

{!! module_frontend_vite('Project', 'Resources/assets/sass/project.css') !!}
@endsection
@section('javascript')
{!! module_frontend_vite('Project', 'Resources/assets/js/project.js') !!}

<script type="text/javascript">
	$(document).ready(function() {
		calculateSubtotal();
	});
</script>
@endsection
