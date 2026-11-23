<div class="invoice_line_row d-none">
    <div class="col-md-12 il-bg invoice_line">
        <div class="mt-2">
            
            <div class="col-md-3">
                <div class="mb-3">
                    <div class="input-group input-group-sm">
                        <input type="text" name="task[]" class="form-control form-control-sm" required>
                        <button class="btn btn-sm btn-outline-secondary toggle_description" type="button">
                                <i class="fa fa-info-circle text-info" data-bs-toggle="tooltip" title="@lang('project::lang.toggle_invoice_task_description')"></i>
                            </button>
                    </div>
                </div>
            </div>

            
            <div class="col-md-2">
                <div class="mb-3">
                    <input type="text" name="rate[]" class="form-control form-control-sm rate input_number" required>
                </div>
            </div>

            
            <div class="col-md-2">
                <div class="mb-3">
                    <input type="text" name="quantity[]" class="form-control form-control-sm quantity input_number" required>
                </div>
            </div>

            
            <div class="col-md-2">
                <div class="mb-3">
                    <select name="tax_rate_id[]" class="form-select form-select-sm tax">
                        <option value="">{{ __('messages.please_select') }}</option>
                        @foreach($taxes as $id => $tax)
                            <option value="{{ $id }}">{{ $tax }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            
            <div class="col-md-2">
                <div class="mb-3">
                    <input type="text" name="total[]" class="form-control form-control-sm total input_number" required readonly>
                </div>
            </div>

            
            <div class="col-md-1">
                <i class="fa fa-trash text-danger cursor-pointer remove_this_row"></i>
            </div>

            
            <div class="col-md-11">
                <div class="mb-3 description d-none">
                    <textarea name="description[]" class="form-control form-control-sm" placeholder="@lang('lang_v1.description')" rows="3"></textarea>
                </div>
            </div>
        </div>
    </div>
</div>
