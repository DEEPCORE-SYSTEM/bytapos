<div class="modal-dialog" role="document">
  	<div class="modal-content">
	  	<form action="{{ action('\Modules\Essentials\Http\Controllers\ShiftController@postAssignUsers') }}" 
			method="POST" id="add_user_shift_form">
				@csrf

					<div class="modal-header">
						<h4 class="modal-title fs-5">
						@lang('essentials::lang.assign_users')
						({{ $shift->name }}
						@if($shift->type == 'fixed_shift')
							: {{ format_time($shift->start_time) }} - {{ format_time($shift->end_time) }}
						@endif)
						</h4>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
				</div>

				<div class="modal-body">
					<input type="hidden" name="shift_id" value="{{ $shift->id }}">

						<div class="table-responsive">
						<table class="table table-sm align-middle mb-0">
						<thead>
							<tr>
								<th>&nbsp;</th>
								<th>@lang('report.user')</th>
								<th>@lang('business.start_date')</th>
								<th>@lang('essentials::lang.end_date')</th>
							</tr>
						</thead>
						<tbody>
							@foreach($users as $key => $value)
								<tr>
									<td>
											<input type="checkbox" name="user_shift[{{ $key }}][is_added]" class="form-check-input" value="1"
											id="user_check_{{ $key }}" 
											{{ array_key_exists($key, $user_shifts) ? 'checked' : '' }}>
									</td>
									<td>{{ $value }}</td>
									<td>
											<div class="input-group input-group-sm date">
											<input type="text" name="user_shift[{{ $key }}][start_date]" 
												class="form-control form-control-sm date_picker" 
												placeholder="@lang('business.start_date')" readonly 
												id="user_shift[{{ $key }}][start_date]"
												value="{{ $user_shifts[$key]['start_date'] ?? '' }}">
											<span class="input-group-text"><i class="fas fa-clock"></i></span>
										</div>
									</td>
									<td>
											<div class="input-group input-group-sm date">
											<input type="text" name="user_shift[{{ $key }}][end_date]" 
												class="form-control form-control-sm date_picker" 
												placeholder="@lang('essentials::lang.end_date')" readonly 
												value="{{ $user_shifts[$key]['end_date'] ?? '' }}">
											<span class="input-group-text"><i class="fas fa-clock"></i></span>
										</div>
									</td>
								</tr>
							@endforeach
						</tbody>
						</table>
						</div>
				</div>

				<div class="modal-footer">
					<button type="submit" class="btn btn-sm btn-primary">@lang('messages.submit')</button>
					<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
				</div>
			</form>

			</div>
		</div>


<script type="text/javascript">
	$(document).ready(function(){
		$('#add_user_shift_form').validate({
			rules: {
				@foreach($users as $key => $value)
				'user_shift[{{$key}}][start_date]': {
					required: function(element){
		            	return $('#user_check_{{$key}}').is(":checked");
		        	}
		    	},
				@endforeach
			}
		});
	});
</script>
