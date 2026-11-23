<div class="row">
	<div class="col-md-4">
			<div class="input-group input-group-sm date">
			<input type="text" name="attendance_by_date_filter" id="attendance_by_date_filter" 
				class="form-control form-control-sm" readonly 
				placeholder="@lang('lang_v1.select_a_date_range')">
			<span class="input-group-text"><i class="fas fa-calendar"></i></span>
		</div>

	</div>
	<div class="col-md-12">
		<br>
		<table class="table table-sm align-middle" id="attendance_by_date_table">
			<thead>
				<tr>
					<th>
						@lang('lang_v1.date')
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
