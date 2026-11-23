<div class="modal-dialog modal-xl" role="document">
  <div class="modal-content">

  	<form action="{{ action('\Modules\Essentials\Http\Controllers\AttendanceController@store') }}" 
		method="POST" id="attendance_form">
		@csrf

			<div class="modal-header">
				<h4 class="modal-title fs-5">@lang('essentials::lang.add_latest_attendance')</h4>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
		</div>

		<div class="modal-body">
				<div class="row g-3">
					<div class="col-12">
					<label for="select_employee" class="form-label">@lang('essentials::lang.select_employee'):</label>
						<select name="employee" id="select_employee" class="form-select form-select-sm select2 w-100" style="width: 100%;">
						<option value="">@lang('essentials::lang.select_employee')</option>
						@foreach($employees as $key => $value)
							<option value="{{ $key }}">{{ $value }}</option>
						@endforeach
					</select>
				</div>
				
					<div class="col-12 table-responsive">
					<table class="table table-sm align-middle mb-0" id="employee_attendance_table">
					<thead>
						<tr>
							<th width="10%">@lang('essentials::lang.employee')</th>
							<th width="15%">@lang('essentials::lang.clock_in_time')</th>
							<th width="15%">@lang('essentials::lang.clock_out_time')</th>
							<th width="15%">@lang('essentials::lang.shift')</th>
							<th width="12%">@lang('essentials::lang.ip_address')</th>
							<th width="15%">@lang('essentials::lang.clock_in_note')</th>
							<th width="15%">@lang('essentials::lang.clock_out_note')</th>
							<th width="3%">&nbsp;</th>
						</tr>
					</thead>
					<tbody>
					</tbody>
					</table>
					</div>
			</div>
		</div>

   		 <div class="modal-footer">
			<button type="submit" class="btn btn-sm btn-primary">@lang('messages.save')</button>
			<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
		</div>
	</form>


  </div>
</div>
