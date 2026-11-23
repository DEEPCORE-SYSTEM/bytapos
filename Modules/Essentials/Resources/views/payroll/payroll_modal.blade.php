<div class="modal fade" id="payroll_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">

            
            <form action="{{ action('\Modules\Essentials\Http\Controllers\PayrollController@create') }}" 
                  method="GET" id="add_payroll_step1">
                @csrf

                <div class="modal-body">
                    
                    <div class="mb-3">
                        <label for="employee_id" class="form-label">@lang('essentials::lang.employee')*</label>
                        <select name="employee_id" id="employee_id" class="form-select form-select-sm select2 w-100" required style="width: 100%;">
                            <option value="">{{ __('messages.please_select') }}</option>
                            @foreach($employees as $key => $employee)
                                <option value="{{ $key }}">{{ $employee }}</option>
                            @endforeach
                        </select>
                    </div>

                    
                    <div class="mb-3">
                        <label for="month_year" class="form-label">@lang('essentials::lang.month_year')*</label>
                        <div class="input-group input-group-sm">
                            <input type="text" name="month_year" id="month_year" class="form-control form-control-sm" 
                                   placeholder="@lang('essentials::lang.month_year')" required readonly>
                            <span class="input-group-text"><i class="fa fa-calendar"></i></span>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-sm btn-primary">@lang('essentials::lang.proceed')</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
                </div>
            </form>

        </div>
    </div>
</div>
