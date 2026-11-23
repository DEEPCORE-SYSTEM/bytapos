@extends('layouts.app')

@section('title', __( 'essentials::lang.add_payroll' ))

@section('content')
@include('essentials::layouts.nav_hrm')

<section class="app-content-header">
  <h1 class="mb-0 fs-3">@lang( 'essentials::lang.add_payroll' )</h1>
</section>


<section class="app-content">
    
    <form action="{{ action('\Modules\Essentials\Http\Controllers\PayrollController@store') }}" 
          method="POST" id="add_payroll_form">
        @csrf

        <input type="hidden" name="expense_for" value="{{ $employee->id }}">
        <input type="hidden" name="transaction_date" value="{{ $transaction_date }}">

        <div class="row">
            <div class="col-md-12">
                @component('components.widget')
                    <div class="col-md-12">
                        <h4 class="fs-6 fw-semibold">{!! __('essentials::lang.payroll_of_employee', ['employee' => $employee->user_full_name, 'date' => $month_name . ' ' . $year]) !!}</h4>
                        <br>
                    </div>

                    
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="essentials_duration" class="form-label">@lang('essentials::lang.total_work_duration')*</label>
                            <input type="text" name="essentials_duration" id="essentials_duration" class="form-control form-control-sm input_number" 
                                   required placeholder="@lang('essentials::lang.total_work_duration')" 
                                   value="{{ $total_work_duration }}">
                        </div>
                    </div>

                    
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="essentials_duration_unit" class="form-label">@lang('essentials::lang.duration_unit')</label>
                            <input type="text" name="essentials_duration_unit" id="essentials_duration_unit" class="form-control form-control-sm" 
                                   placeholder="@lang('essentials::lang.duration_unit')" value="Hour">
                        </div>
                    </div>

                    
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="essentials_amount_per_unit_duration" class="form-label">@lang('essentials::lang.amount_per_unit_duartion')*</label>
                            <input type="text" name="essentials_amount_per_unit_duration" id="essentials_amount_per_unit_duration" 
                                   class="form-control form-control-sm input_number" required placeholder="@lang('essentials::lang.amount_per_unit_duartion')" value="0">
                        </div>
                    </div>

                    
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="total" class="form-label">@lang('sale.total')</label>
                            <input type="text" name="total" id="total" class="form-control form-control-sm input_number" placeholder="@lang('sale.total')" value="0">
                        </div>
                    </div>
                @endcomponent
            </div>

            
            <div class="col-md-12">
                @component('components.widget')
                    <h4 class="fs-6 fw-semibold">@lang('essentials::lang.allowances'):</h4>
                    <table class="table align-middle table-sm" id="allowance_table">
                        <thead>
                            <tr>
                                <th class="col-md-5">@lang('essentials::lang.allowance')</th>
                                <th class="col-md-3">@lang('essentials::lang.amount_type')</th>
                                <th class="col-md-3">@lang('sale.amount')</th>
                                <th class="col-md-1">&nbsp;</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $total_allowances = 0; @endphp
                            @if(!empty($allowances))
                                @foreach($allowances['allowance_names'] as $key => $value)
                                    @include('essentials::payroll.allowance_and_deduction_row', [
                                        'add_button' => $loop->first,
                                        'type' => 'allowance',
                                        'name' => $value,
                                        'value' => $allowances['allowance_amounts'][$key],
                                        'amount_type' => $allowances['allowance_types'][$key],
                                        'percent' => $allowances['allowance_percents'][$key]
                                    ])
                                    @php $total_allowances += $allowances['allowance_amounts'][$key]; @endphp
                                @endforeach
                            @else
                                @include('essentials::payroll.allowance_and_deduction_row', ['add_button' => true, 'type' => 'allowance'])
                                @include('essentials::payroll.allowance_and_deduction_row', ['type' => 'allowance'])
                                @include('essentials::payroll.allowance_and_deduction_row', ['type' => 'allowance'])
                            @endif
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="2">@lang('sale.total')</th>
                                <td><span id="total_allowances" class="display_currency" data-currency_symbol="true">{{ $total_allowances }}</span></td>
                                <td>&nbsp;</td>
                            </tr>
                        </tfoot>
                    </table>
                @endcomponent
            </div>

            
            <div class="col-md-12">
                @component('components.widget')
                    <h4 class="fs-6 fw-semibold">@lang('essentials::lang.deductions'):</h4>
                    <table class="table align-middle table-sm" id="deductions_table">
                        <thead>
                            <tr>
                                <th class="col-md-5">@lang('essentials::lang.deduction')</th>
                                <th class="col-md-3">@lang('essentials::lang.amount_type')</th>
                                <th class="col-md-3">@lang('sale.amount')</th>
                                <th class="col-md-1">&nbsp;</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $total_deductions = 0; @endphp
                            @if(!empty($deductions))
                                @foreach($deductions['deduction_names'] as $key => $value)
                                    @include('essentials::payroll.allowance_and_deduction_row', [
                                        'add_button' => $loop->first,
                                        'type' => 'deduction',
                                        'name' => $value,
                                        'value' => $deductions['deduction_amounts'][$key],
                                        'amount_type' => $deductions['deduction_types'][$key],
                                        'percent' => $deductions['deduction_percents'][$key]
                                    ])
                                    @php $total_deductions += $deductions['deduction_amounts'][$key]; @endphp
                                @endforeach
                            @else
                                @include('essentials::payroll.allowance_and_deduction_row', ['add_button' => true, 'type' => 'deduction'])
                                @include('essentials::payroll.allowance_and_deduction_row', ['type' => 'deduction'])
                                @include('essentials::payroll.allowance_and_deduction_row', ['type' => 'deduction'])
                            @endif
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="2">@lang('sale.total')</th>
                                <td><span id="total_deductions" class="display_currency" data-currency_symbol="true">{{ $total_deductions }}</span></td>
                                <td>&nbsp;</td>
                            </tr>
                        </tfoot>
                    </table>
                @endcomponent
            </div>

            
            <div class="col-md-12">
                <h4 class="float-end fs-6 fw-semibold">@lang('essentials::lang.gross_amount'): <span id="gross_amount_text">0</span></h4>
                <br>
                <input type="hidden" name="final_total" id="gross_amount" value="0">
            </div>
        </div>

        
        <div class="row">
            <div class="col-md-12">
                <button type="submit" class="btn btn-sm btn-primary float-end" id="submit_user_button">@lang('messages.save')</button>
            </div>
        </div>
    </form>
</section>

@stop
@section('javascript')
@includeIf('essentials::payroll.form_script')
@endsection
