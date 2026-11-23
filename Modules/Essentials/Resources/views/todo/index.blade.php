@extends('layouts.app')

@section('title', __('essentials::lang.todo'))

@section('content')
@include('essentials::layouts.nav_essentials')
<section class="app-content">
    
    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3">
            <h3 class="card-title fs-6 fw-semibold mb-0">@lang('report.filters')</h3>
        </div>
        <div class="card-body">
            <div class="row">
                @can('essentials.assign_todos')
                    
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="user_id_filter" class="form-label">@lang('essentials::lang.assigned_to'):</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="fa fa-user"></i></span>
                                <select name="user_id_filter" id="user_id_filter" class="form-select form-select-sm select2 w-100">
                                    <option value="">@lang('messages.all')</option>
                                    @foreach($users as $id => $user)
                                        <option value="{{ $id }}">{{ $user }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                @endcan

                
                <div class="col-md-3">
                    <div class="mb-3">
                        <label for="priority_filter" class="form-label">@lang('essentials::lang.priority'):</label>
                        <select name="priority_filter" id="priority_filter" class="form-select form-select-sm select2 w-100">
                            <option value="">@lang('messages.all')</option>
                            @foreach($priorities as $key => $priority)
                                <option value="{{ $key }}">{{ $priority }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                
                <div class="col-md-3">
                    <div class="mb-3">
                        <label for="status_filter" class="form-label">@lang('sale.status'):</label>
                        <select name="status_filter" id="status_filter" class="form-select form-select-sm select2 w-100">
                            <option value="">@lang('messages.all')</option>
                            @foreach($task_statuses as $key => $status)
                                <option value="{{ $key }}">{{ $status }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                
                <div class="col-md-3">
                    <div class="mb-3">
                        <label for="date_range_filter" class="form-label">@lang('report.date_range'):</label>
                        <input type="text" name="date_range_filter" id="date_range_filter" 
                               class="form-control form-control-sm" placeholder="@lang('lang_v1.select_a_date_range')" readonly>
                    </div>
                </div>
            </div>
        </div>
    </div>

    
    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3">
            <h3 class="card-title fs-6 fw-semibold mb-0">
                <i class="ion ion-clipboard"></i> @lang('essentials::lang.todo_list')
            </h3>
            <div class="card-tools">
                <button type="button" class="btn btn-sm btn-primary btn-modal" 
                        data-href="{{ action('\Modules\Essentials\Http\Controllers\ToDoController@create') }}" 
                        data-container="#task_modal">
                    <i class="fa fa-plus"></i> @lang('messages.add')
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-striped table-hover align-middle" id="task_table">
                    <thead>
                        <tr>
                            <th>@lang('lang_v1.added_on')</th>
                            <th>@lang('essentials::lang.task_id')</th>
                            <th class="col-md-2">@lang('essentials::lang.task')</th>
                            <th>@lang('sale.status')</th>
                            <th>@lang('business.start_date')</th>
                            <th>@lang('essentials::lang.end_date')</th>
                            <th>@lang('essentials::lang.estimated_hours')</th>
                            <th>@lang('essentials::lang.assigned_by')</th>
                            <th>@lang('essentials::lang.assigned_to')</th>
                            <th>@lang('essentials::lang.action')</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</section>

@include('essentials::todo.update_task_status_modal')
@endsection

@section('javascript')
<script type="text/javascript">
	$(document).ready(function(){
		task_table = $('#task_table').DataTable({
	        processing: true,
	        serverSide: true,
	        ajax: {
	        	url: '/essentials/todo',
	        	data: function(d) {
	        		d.user_id = $('#user_id_filter').length ? $('#user_id_filter').val() : '';
	        		d.priority = $('#priority_filter').val();
	        		d.status = $('#status_filter').val();
	        		var start = '';
	                var end = '';
	                if ($('#date_range_filter').val()) {
	                    start = $('input#date_range_filter')
	                        .data('daterangepicker')
	                        .startDate.format('YYYY-MM-DD');
	                    end = $('input#date_range_filter')
	                        .data('daterangepicker')
	                        .endDate.format('YYYY-MM-DD');
	                }
	                d.start_date = start;
	                d.end_date = end;
	        	}
	        },
	        columnDefs: [
	            {
	                targets: [7, 8, 9],
	                orderable: false,
	                searchable: false,
	            },
	        ],
	        aaSorting: [[0, 'desc']],
	        columns: [
	        	{ data: 'created_at', name: 'created_at' },
	        	{ data: 'task_id', name: 'task_id' },
	            { data: 'task', name: 'task' },
	            { data: 'status', name: 'status' },
	            { data: 'date', name: 'date' },
	            { data: 'end_date', name: 'end_date' },
	            { data: 'estimated_hours', name: 'estimated_hours' },
	            { data: 'assigned_by'},
	            { data: 'users'},
	            { data: 'action', name: 'action' },
	        ],
	    });

	    $('#date_range_filter').daterangepicker(
        dateRangeSettings,
	        function (start, end) {
	            $('#date_range_filter').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
	           task_table.ajax.reload();
	        }
	    );
	    $('#date_range_filter').on('cancel.daterangepicker', function(ev, picker) {
	        $('#date_range_filter').val('');
	        task_table.ajax.reload();
	    });

		//delete a task
		$(document).on('click', '.delete_task', function(e){
			e.preventDefault();
			var url = $(this).data('href');
			swal({
		      title: LANG.sure,
		      icon: "warning",
		      buttons: true,
		      dangerMode: true,
		    }).then((confirmed) => {
		        if (confirmed) {
					$.ajax({
						method: "DELETE",
						url: url,
						dataType: "json",
						success: function(result){
							if(result.success == true){
								toastr.success(result.msg);
								task_table.ajax.reload();
							} else {
								toastr.error(result.msg);
							}
						}
					});
				   }	
			  });
		});

	    //event on date chnage
		$(document).on('change', "#priority_filter, #user_id_filter, #status_filter", function(){
			task_table.ajax.reload();
		});
	});

$(document).on('click', '.change_status', function(e){
	e.preventDefault();
	var task_id = $(this).data('task_id');
	var status = $(this).data('status');

	window.showBootstrapModal($('#update_task_status_modal'));
	$('#update_task_status_modal').find('#updated_status').val(status);
	$('#update_task_status_modal').find('#task_id').val(task_id);
});

$(document).on('click', '#update_status_btn', function(){
	var task_id = $('#update_task_status_modal').find('#task_id').val();
	var status = $('#update_task_status_modal').find('#updated_status').val();

	var url = "/essentials/todo/" + task_id;
	$.ajax({
		method: "PUT",
		url: url,
		data: {status: status, only_status: true},
		dataType: "json",
		success: function(result){
			if(result.success == true){
				toastr.success(result.msg);
				window.hideBootstrapModal($('#update_task_status_modal'));
				task_table.ajax.reload();
			} else {
				toastr.error(result.msg);
			}
		}
	});

});

$(document).on('click', '.view-shared-docs', function () {
	var url = $(this).data('href');
	$.ajax({
		method: "get",
		url: url,
		dataType: "html",
		success: function(result){
			window.showBootstrapModal($('.view_modal').html(result));
		}
	});
});
</script>
@endsection
