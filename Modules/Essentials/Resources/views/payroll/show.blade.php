<div class="modal-dialog" role="document">
  	<div class="modal-content">
  		<div class="modal-header d-print-none">
	      	<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
	      	<h4 class="modal-title d-print-none fs-5">{!! __('essentials::lang.payroll_of_employee', ['employee' => $payroll->transaction_for->user_full_name, 'date' => $month_name . ' ' . $year]) !!}</h4>
	    </div>
	    <div class="modal-body">
	      	<div class="row">
	      		<div class="col-md-12 print_section">
	      			<h2 class="text-center">
	      				{{session()->get('business.name')}}<br>
	      			</h2>
	      			<h4 class="text-center fs-6 fw-semibold">{!! __('essentials::lang.payroll_of_employee', ['employee' => $payroll->transaction_for->user_full_name, 'date' => $month_name . ' ' . $year]) !!}</h4>
	      		</div>
	      		<div class="col-md-12">
	      			<strong>@lang('purchase.ref_no'): </strong>{{$payroll->ref_no}}
	      			<br><br>
	      			<table class="table align-middle table-sm">
	      				<tr>
	      					<th width="50%">@lang( 'essentials::lang.total_work_duration' ):</th>
	      					<td width="50%">{{@num_format($payroll->essentials_duration)}} {{$payroll->essentials_duration_unit}}</td>
	      				</tr>
	      				<tr>
	      					<th>
	      						@lang( 'essentials::lang.amount_per_unit_duartion' ):
	      					</th>
	      					<td>
	      						<span class="display_currency" data-currency_symbol="true">{{$payroll->essentials_amount_per_unit_duration}} </span>
	      					</td>
	      				</tr>
	      				<tr class="bg-body-secondary">
	      					<th>@lang('sale.total'): <small>({{@num_format($payroll->essentials_duration)}} * {{@num_format($payroll->essentials_amount_per_unit_duration)}}) = </small></th>
	      					<td>
	      						<span class="display_currency" data-currency_symbol="true">{{$payroll->essentials_duration * $payroll->essentials_amount_per_unit_duration}} </span>
	      					</td>
	      				</tr>
	      			</table>
	      			<h4 class="fs-6 fw-semibold">@lang('essentials::lang.allowances'):</h4>
	      			<table class="table align-middle table-sm">
	      				@php
	                        $total_allowances = 0;
	                    @endphp
	                    @forelse($allowances['allowance_names'] as $key => $value)
	                    	<tr>
		                    	<th width="50%">{{$value}}:</th>
		                    	<td width="50%"><span class="display_currency" data-currency_symbol="true">{{$allowances['allowance_amounts'][$key]}}</span>
		                    		@if(!empty($allowances['allowance_types'][$key]) 
		                    		&& $allowances['allowance_types'][$key] == 'percent')
		                    			({{@num_format($allowances['allowance_percents'][$key])}}%)
		                    		@endif
		                    	</td>

		                        @php
		                            $total_allowances += !empty($allowances['allowance_amounts'][$key]) ? $allowances['allowance_amounts'][$key] : 0;
		                        @endphp
	                        </tr>
	                    @empty
	                       <tr><td colspan="2" class="text-center">@lang('lang_v1.none')</td></tr>
	                    @endforelse
	                    <tr class="bg-body-secondary">
	                    	<th>@lang('sale.total'):</th>
	                    	<td><span class="display_currency" data-currency_symbol="true">{{$total_allowances}}</span></td>
	                    </tr>
	      			</table>
	      			<h4 class="fs-6 fw-semibold">@lang('essentials::lang.deductions'):</h4>
	      			<table class="table align-middle table-sm">
	      				@php
	                        $total_deduction = 0;
	                    @endphp
	                    @forelse($deductions['deduction_names'] as $key => $value)
	                    	<tr>
		                    	<th width="50%">{{$value}}:</th>
		                    	<td width="50%"><span class="display_currency" data-currency_symbol="true">{{$deductions['deduction_amounts'][$key]}}</span>
		                    	@if(!empty($deductions['deduction_types'][$key]) 
		                    		&& $deductions['deduction_types'][$key] == 'percent')
	                    			({{@num_format($deductions['deduction_percents'][$key])}}%)
	                    		@endif
		                    	</td>

		                        @php
		                            $total_deduction += !empty($deductions['deduction_amounts'][$key]) ? $deductions['deduction_amounts'][$key] : 0;
		                        @endphp
	                        </tr>
	                    @empty
	                       <tr><td colspan="2" class="text-center">@lang('lang_v1.none')</td></tr>
	                    @endforelse
	                    <tr class="bg-body-secondary">
	                    	<th>@lang('sale.total'):</th>
	                    	<td><span class="display_currency" data-currency_symbol="true">{{$total_deduction}}</span></td>
	                    </tr>
	      			</table>
	      			<table class="table align-middle table-sm">
	      				<tr class="bg-body-secondary">
	      					<th width="50%">@lang('essentials::lang.gross_amount'): <br><small>({{@num_format($payroll->essentials_duration * $payroll->essentials_amount_per_unit_duration)}} + {{@num_format($total_allowances)}} -  {{@num_format($total_deduction)}})</small> = </th>
	      					<td>&nbsp;<br><span class="display_currency" data-currency_symbol="true">{{$payroll->final_total}}</span></td>
	      				</tr>
	      			</table>
	      		</div>
	      	</div>
	      	<div class="row">
	      		<div class="col-sm-12 col-12">
			        <h4 class="fs-6 fw-semibold">{{ __('sale.payment_info') }}:</h4>
			    </div>
				<div class="col-md-12">
					<table class="table align-middle bg-body-secondary table-sm">
						<tr class="table-success">
							<th>#</th>
							<th>{{ __('messages.date') }}</th>
							<th>{{ __('purchase.ref_no') }}</th>
							<th>{{ __('sale.amount') }}</th>
							<th>{{ __('sale.payment_mode') }}</th>
							<th>{{ __('sale.payment_note') }}</th>
						</tr>
						@php
							$total_paid = 0;
						@endphp
						@forelse($payroll->payment_lines as $payment_line)
							@php
								if($payment_line->is_return == 1){
								  $total_paid -= $payment_line->amount;
								} else {
								  $total_paid += $payment_line->amount;
								}
							@endphp
							<tr>
								<td>{{ $loop->iteration }}</td>
								<td>{{ @format_date($payment_line->paid_on) }}</td>
								<td>{{ $payment_line->payment_ref_no }}</td>
								<td><span class="display_currency" data-currency_symbol="true">{{ $payment_line->amount }}</span></td>
								<td>
								  	{{ $payment_types[$payment_line->method]}}
								</td>
								<td>@if($payment_line->note) 
								  {{ ucfirst($payment_line->note) }}
								  @else
								  --
								  @endif
								</td>
							</tr>
						@empty
							<tr><td colspan="6" class="text-center">@lang('purchase.no_records_found')</td></tr>
						@endforelse
					</table>
				</div>
	    </div>
	    <div class="modal-footer d-print-none">
	      	<button type="button" class="btn btn-sm btn-primary" aria-label="Print" 
      onclick="$(this).closest('div.modal-content').find('.modal-body').printThis();"><i class="fa fa-print"></i> @lang( 'messages.print' )
      </button>
	      	<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang( 'messages.close' )</button>
	    </div>

  	</div>
</div>
