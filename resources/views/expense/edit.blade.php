@extends('layouts.app')
@section('title', __('expense.edit_expense'))
@section('content')
    <section class="app-content-header">
        <h1 class="mb-0 fs-3">@lang('expense.edit_expense')</h1>
    </section>
    <section class="app-content">
        <form action="{{ action('ExpenseController@update', [$expense->id]) }}" method="POST" id="add_expense_form"
            enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-4">
                            <div class="mb-3">
                                <label for="location_id" class="form-label">{{ __('purchase.business_location') }}:*</label>
                                <select name="location_id" id="location_id" class="form-select form-select-sm select2 w-100" required>
                                    <option value="">{{ __('messages.please_select') }}</option>
                                    @foreach ($business_locations as $key => $location)
                                        <option value="{{ $key }}"
                                            {{ $expense->location_id == $key ? 'selected' : '' }}>
                                            {{ $location }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="mb-3">
                                <label for="expense_category_id" class="form-label">{{ __('expense.expense_category') }}:</label>
                                <select name="expense_category_id" id="expense_category_id" class="form-select form-select-sm select2 w-100">
                                    <option value="">{{ __('messages.please_select') }}</option>
                                    @foreach ($expense_categories as $key => $category)
                                        <option value="{{ $key }}"
                                            {{ $expense->expense_category_id == $key ? 'selected' : '' }}>
                                            {{ $category }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="mb-3">
                                <label for="ref_no" class="form-label">{{ __('purchase.ref_no') }}:*</label>
                                <input type="text" name="ref_no" id="ref_no" class="form-control form-control-sm"
                                    value="{{ $expense->ref_no }}" required>
                                <p class="form-text">@lang('lang_v1.leave_empty_to_autogenerate')</p>
                            </div>
                        </div>
                        <div class="clearfix"></div>
                        <div class="col-sm-4">
                            <div class="mb-3">
                                <label for="transaction_date" class="form-label">{{ __('messages.date') }}:*</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="fa fa-calendar"></i></span>
                                    <input type="text" name="transaction_date" id="transaction_date" class="form-control form-control-sm"
                                        value="{{ \Carbon\Carbon::parse($expense->transaction_date)->format('Y-m-d H:i:s') }}"
                                        readonly required>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="mb-3">
                                <label for="expense_for" class="form-label">{{ __('expense.expense_for') }}:</label>
                                <select name="expense_for" id="expense_for" class="form-select form-select-sm select2 w-100">
                                    <option value="">{{ __('messages.please_select') }}</option>
                                    @foreach ($users as $key => $user)
                                        <option value="{{ $key }}"
                                            {{ $expense->expense_for == $key ? 'selected' : '' }}>
                                            {{ $user }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="mb-3">
                                <label for="contact_id" class="form-label">{{ __('lang_v1.expense_for_contact') }}:</label>
                                <select name="contact_id" id="contact_id" class="form-select form-select-sm select2 w-100">
                                    <option value="">{{ __('messages.please_select') }}</option>
                                    @foreach ($contacts as $key => $contact)
                                        <option value="{{ $key }}"
                                            {{ $expense->contact_id == $key ? 'selected' : '' }}>
                                            {{ $contact }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="clearfix"></div>
                        <div class="col-sm-4">
                            <div class="mb-3">
                                <label for="document" class="form-label">{{ __('purchase.attach_document') }}:</label>
                                <input type="file" class="form-control form-control-sm" name="document" id="document"
                                    accept="{{ implode(',', array_keys(config('constants.document_upload_mimes_types'))) }}">
                                <p class="form-text">
                                    @lang('purchase.max_file_size', ['size' => config('constants.document_size_limit') / 1000000])
                                    @includeIf('components.document_help_text')
                                </p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="tax_id" class="form-label">{{ __('product.applicable_tax') }}:</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="fa fa-info"></i></span>
                                    <select name="tax_id" id="tax_id" class="form-select form-select-sm">
                                        <option value="">{{ __('messages.please_select') }}</option>
                                        @foreach ($taxes['tax_rates'] as $key => $tax)
                                            <option value="{{ $key }}"
                                                {{ $expense->tax_id == $key ? 'selected' : '' }}>
                                                {{ $tax }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="mb-3">
                                <label for="final_total" class="form-label">{{ __('sale.total_amount') }}:*</label>
                                <input type="text" name="final_total" id="final_total" class="form-control form-control-sm input_number"
                                    value="{{ number_format($expense->final_total, 2) }}" required>
                            </div>
                        </div>
                        <div class="clearfix"></div>
                        <div class="col-sm-4">
                            <div class="mb-3">
                                <label for="additional_notes" class="form-label">{{ __('expense.expense_note') }}:</label>
                                <textarea name="additional_notes" id="additional_notes" class="form-control form-control-sm" rows="3">{{ $expense->additional_notes }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @include('expense.recur_expense_form_part')
            <div class="col-sm-12 text-center">
                <button type="submit" class="btn btn-primary btn-sm">@lang('messages.update')</button>
            </div>
        </form>
    </section>
@endsection

@section('javascript')
    <script type="text/javascript">
        __page_leave_confirmation('#add_expense_form');
    </script>
@endsection
