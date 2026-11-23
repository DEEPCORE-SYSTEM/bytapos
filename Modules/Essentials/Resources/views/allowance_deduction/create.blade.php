<div class="modal-dialog" role="document">
  <div class="modal-content">

	<form action="{{ action('\Modules\Essentials\Http\Controllers\EssentialsAllowanceAndDeductionController@store') }}" 
		method="POST" id="add_allowance_form">
		@csrf

			<div class="modal-header">
				<h4 class="modal-title fs-5">@lang('essentials::lang.add_allowance_and_deduction')</h4>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
		</div>

		<div class="modal-body">
				<div class="row g-3">
					<div class="col-12">
					<label for="description" class="form-label">@lang('lang_v1.description')*</label>
						<input type="text" name="description" id="description" class="form-control form-control-sm" required
						placeholder="@lang('lang_v1.description')">
				</div>

					<div class="col-12">
					<label for="type" class="form-label">@lang('lang_v1.type')*</label>
						<select name="type" id="type" class="form-select form-select-sm" required>
						<option value="allowance">@lang('essentials::lang.allowance')</option>
						<option value="deduction">@lang('essentials::lang.deduction')</option>
					</select>
				</div>

					<div class="col-12">
					<label for="employees" class="form-label">@lang('essentials::lang.employee')*</label>
						<select name="employees[]" id="employees" class="form-select form-select-sm select2 w-100" required multiple>
						@foreach($users as $key => $value)
							<option value="{{ $key }}">{{ $value }}</option>
						@endforeach
					</select>
				</div>

					<div class="col-md-6">
					<label for="amount_type" class="form-label">@lang('essentials::lang.amount_type')*</label>
						<select name="amount_type" id="amount_type" class="form-select form-select-sm" required>
						<option value="fixed">@lang('lang_v1.fixed')</option>
						<option value="percent">@lang('lang_v1.percentage')</option>
					</select>
				</div>

					<div class="col-md-6">
					<label for="amount" class="form-label">@lang('sale.amount')*</label>
						<input type="text" name="amount" id="amount" class="form-control form-control-sm input_number" required
						placeholder="@lang('sale.amount')">
				</div>

					<div class="col-12">
					<label for="applicable_date" class="form-label">
						@lang('essentials::lang.applicable_date') 
						@show_tooltip(__('essentials::lang.applicable_date_help'))
					</label>
						<div class="input-group input-group-sm data">
						<input type="text" name="applicable_date" id="applicable_date" class="form-control form-control-sm" 
							placeholder="@lang('essentials::lang.applicable_date')" readonly>
						<span class="input-group-text"><i class="fa fa-calendar"></i></span>
					</div>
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
