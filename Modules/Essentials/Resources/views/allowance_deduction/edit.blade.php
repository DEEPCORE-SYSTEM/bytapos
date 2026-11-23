<div class="modal-dialog" role="document">
  <div class="modal-content">
	<form action="{{ action('\Modules\Essentials\Http\Controllers\EssentialsAllowanceAndDeductionController@update', $allowance->id) }}" 
		method="POST" id="add_allowance_form">
		@csrf
			@method('PUT')

			<div class="modal-header">
				<h4 class="modal-title fs-5">@lang('essentials::lang.edit_allowance_and_deduction')</h4>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
		</div>

		<div class="modal-body">
				<div class="row g-3">
					<div class="col-12">
					<label for="description" class="form-label">@lang('lang_v1.description')*</label>
						<input type="text" name="description" id="description" class="form-control form-control-sm" required
						placeholder="@lang('lang_v1.description')" value="{{ $allowance->description }}">
				</div>

					<div class="col-12">
					<label for="type" class="form-label">@lang('lang_v1.type')*</label>
						<select name="type" id="type" class="form-select form-select-sm" required>
						<option value="allowance" {{ $allowance->type == 'allowance' ? 'selected' : '' }}>
							@lang('essentials::lang.allowance')
						</option>
						<option value="deduction" {{ $allowance->type == 'deduction' ? 'selected' : '' }}>
							@lang('essentials::lang.deduction')
						</option>
					</select>
				</div>

					<div class="col-12">
					<label for="employees" class="form-label">@lang('essentials::lang.employee')*</label>
						<select name="employees[]" id="employees" class="form-select form-select-sm select2 w-100" required multiple>
						@foreach($users as $key => $value)
							<option value="{{ $key }}" {{ in_array($key, $selected_users) ? 'selected' : '' }}>
								{{ $value }}
							</option>
						@endforeach
					</select>
				</div>

					<div class="col-md-6">
					<label for="amount_type" class="form-label">@lang('essentials::lang.amount_type')*</label>
						<select name="amount_type" id="amount_type" class="form-select form-select-sm" required>
						<option value="fixed" {{ $allowance->amount_type == 'fixed' ? 'selected' : '' }}>
							@lang('lang_v1.fixed')
						</option>
						<option value="percent" {{ $allowance->amount_type == 'percent' ? 'selected' : '' }}>
							@lang('lang_v1.percentage')
						</option>
					</select>
				</div>

					<div class="col-md-6">
					<label for="amount" class="form-label">@lang('sale.amount')*</label>
						<input type="text" name="amount" id="amount" class="form-control form-control-sm input_number" required
						placeholder="@lang('sale.amount')" value="{{ num_format($allowance->amount) }}">
				</div>

					<div class="col-12">
					<label for="applicable_date" class="form-label">
						@lang('essentials::lang.applicable_date') 
						@show_tooltip(__('essentials::lang.applicable_date_help'))
					</label>
						<div class="input-group input-group-sm data">
						<input type="text" name="applicable_date" id="applicable_date" class="form-control form-control-sm" 
							placeholder="@lang('essentials::lang.applicable_date')" readonly value="{{ $applicable_date }}">
						<span class="input-group-text"><i class="fa fa-calendar"></i></span>
					</div>
				</div>
			</div>
		</div>

		<div class="modal-footer">
			<button type="submit" class="btn btn-sm btn-primary">@lang('messages.update')</button>
			<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
		</div>
	</form>


  </div>
</div>
