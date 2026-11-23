@extends('layouts.app')
@section('title', __('superadmin::lang.superadmin') . ' | ' . __('superadmin::lang.communicator'))

@section('content')
@include('superadmin::layouts.nav')

<section class="app-content-header">
    <h1 class="mb-0 fs-3">@lang('superadmin::lang.communicator')</h1>
</section>


<section class="app-content">
	<div class="row">
		<div class="col-sm-12">
			<div class="card">
				<div class="card-header">
					<i class="fa fa-edit"></i>
					<h3 class="card-title fs-6 fw-semibold mb-0">@lang('superadmin::lang.compose_message')</h3>
				</div>
				<div class="card-body">
					<form action="{{ action('\Modules\Superadmin\Http\Controllers\CommunicatorController@send') }}" method="post" id="communication_form">
						@csrf

						<div class="col-md-12 mb-3">
							<label for="recipients" class="form-label">{{ __('superadmin::lang.recipients') }}:*</label>
							<button type="button" class="btn btn-primary btn-sm select-all">@lang('lang_v1.select_all')</button>
							<button type="button" class="btn btn-primary btn-sm deselect-all">@lang('lang_v1.deselect_all')</button>
							
							<select name="recipients[]" id="recipients" class="form-select form-select-sm select2 w-100" required multiple>
								@foreach($businesses as $key => $value)
									<option value="{{ $key }}">{{ $value }}</option>
								@endforeach
							</select>
						</div>

						<div class="col-md-12 mb-3">
							<label for="subject" class="form-label">{{ __('superadmin::lang.subject') }}:*</label>
							<input type="text" id="subject" name="subject" class="form-control form-control-sm" required>
						</div>

						<div class="col-md-12 mb-3">
							<label for="message" class="form-label">{{ __('superadmin::lang.message') }}:*</label>
							<textarea id="message" name="message" class="form-control form-control-sm" required rows="6"></textarea>
						</div>

						<div class="col-md-12 mb-3">
							<button type="submit" class="btn btn-sm btn-danger float-end" id="send_message">@lang('superadmin::lang.send')</button>
						</div>
					</form>
				</div>

		    </div>
		</div>
		<div class="col-sm-12">
			<div class="card">
				<div class="card-header">
					<i class="fa fa-history"></i>
					<h3 class="card-title fs-6 fw-semibold mb-0">@lang('superadmin::lang.message_history')</h3>
				</div>
		        <div class="card-body">
		        	<table class="table align-middle" id="message-history">
		        		<thead>
		        			<tr>
		        				<th>@lang('superadmin::lang.subject')</th>
		        				<th>@lang('superadmin::lang.message')</th>
		        				<th>@lang('lang_v1.date')</th>
		        			</tr>
		        		</thead>
		        	</table>
		        </div>
		     </div>
		</div>

	</div>
</section>

@stop
@section('javascript')

<script type="text/javascript">
	$(document).ready( function() {
		$('#send_message').click(function(e){
			e.preventDefault();
			if($('form#communication_form').valid()){
				swal({
	              title: LANG.sure,
	              icon: "warning",
	              buttons: true,
	              dangerMode: false,
	            }).then((sure) => {
	            	if(sure){
	            		$('form#communication_form').submit();
	            	} else {
	            		return false;
	            	}
	            });
	        }
		});

		$('#message-history').DataTable({
			dom:'lfrtip',
			processing: true,
			serverSide: true,
			ajax: '{{action("\Modules\Superadmin\Http\Controllers\CommunicatorController@getHistory")}}'
	    });

	    init_tinymce('message');
	});
</script>
@endsection
