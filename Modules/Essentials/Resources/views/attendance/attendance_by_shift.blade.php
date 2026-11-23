<div class="row">
	<div class="col-md-4">
			<div class="input-group input-group-sm date">
			<input type="text" name="attendance_by_shift_date_filter" id="attendance_by_shift_date_filter" 
				class="form-control form-control-sm" readonly 
				value="{{ @format_date('today') }}">
			<span class="input-group-text"><i class="fas fa-calendar"></i></span>
		</div>

	</div>
	<div class="col-md-12">
		<br>
		<table class="table table-sm align-middle" id="attendance_by_shift_table">
			<thead>
				<tr>
					<th>
						@lang('essentials::lang.shift')
					</th>
					<th>
						@lang('essentials::lang.present')
					</th>
					<th>
						@lang('essentials::lang.absent')
					</th>
				</tr>
			</thead>
			<tbody></tbody>
		</table>
	</div>
</div>
