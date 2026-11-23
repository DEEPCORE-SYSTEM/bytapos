@extends('layouts.app')
@section('title', __('repair::lang.upload_job_sheet_docs'))

@section('content')
@include('repair::layouts.nav')

<section class="app-content-header">
    <h1 class="mb-0 fs-3">@lang('repair::lang.upload_job_sheet_docs')</h1>
</section>

<section class="app-content">
	@component('components.widget', ['class' => ''])
		<div class="row">
			<div class="@if($job_sheet->media->count() > 0) col-md-6 @else col-md-12 @endif">
				<table class="table align-middle">
					<tr>
						<th>@lang('repair::lang.job_sheet_no'):</th>
						<td>{{$job_sheet->job_sheet_no}}</td>
					</tr>
					<tr>
						<th>@lang('receipt.date'):</th>
						<td>{{@format_datetime($job_sheet->created_at)}}</td>
					</tr>
					<tr>
						<th>
							@lang('role.customer'):
						</th>
						<td>{{$job_sheet->customer->name}}</td>
					</tr>
					<tr>
						<th>@lang('business.location'):</th>
						<td>
							{{optional($job_sheet->businessLocation)->name}}
						</td>
					</tr>
				</table>
			</div>
			@if($job_sheet->media->count() > 0)
				<div class="col-md-6">
					<div class="row">
						<div class="col-md-12">
							<h4 class="fs-6 fw-semibold">
							@lang('repair::lang.uploaded_image_for', ['job_sheet_no' => $job_sheet->job_sheet_no])
							</h4>
						</div>
						<div class="col-md-12">
							@includeIf('repair::job_sheet.partials.document_table_view', ['medias' => $job_sheet->media])
						</div>
					</div>
				</div>
			@endif
		</div>
	@endcomponent

	@component('components.widget', ['class' => ''])
    <form action="{{ action('\Modules\Repair\Http\Controllers\JobSheetController@postUploadDocs') }}" 
          method="POST" 
          id="job_sheet_doc_upload">
        
        @csrf 
        
        <input type="hidden" name="job_sheet_id" value="{{ $job_sheet->id }}">

        <div class="row">
            <div class="col-md-12">
                <div class="mb-3">
                    <label for="fileupload" class="form-label">@lang('repair::lang.document'):</label>
                    <div class="dropzone" id="imageUpload"></div>
                    <small class="d-block fs-6 fw-normal text-body-secondary">
                        <p class="form-text">
                            @lang('purchase.max_file_size', ['size' => (config('constants.document_size_limit') / 1000000)])
                            @includeIf('components.document_help_text')
                        </p>
                    </small>
                </div>
                <input type="hidden" id="images" name="images" value="">
            </div>
        </div>

        <button type="submit" class="btn btn-sm w-100 btn-primary float-end">
            @lang('messages.save')
        </button>
    </form>
@endcomponent



   	@php
   		$accepted_files = implode(',', array_keys(config('constants.document_upload_mimes_types')));
   	@endphp
</section>
@stop
@section('javascript')
<script type="text/javascript">
	$(function () {
		var file_names = [];
	    window.ensureDropzoneAssets().then(function() {
            Dropzone.autoDiscover = false;
            $("div#imageUpload").dropzone({
                url: base_path+'/post-document-upload',
                paramName: 'file',
                uploadMultiple: true,
                autoProcessQueue: true,
                timeout:600000, //10 min
                acceptedFiles: '{{$accepted_files}}',
                maxFiles: 4,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(file, response) {
                    if (response.success) {
                        toastr.success(response.msg);
                        file_names.push(response.file_name);
                        $('input#images').val(JSON.stringify(file_names));
                    } else {
                        toastr.error(response.msg);
                    }
                },
            });
        }).catch(function(error) {
            console.error('Unable to initialize repair dropzone', error);
        });

	    $(document).on('click', '.delete_media', function (e) {
            e.preventDefault();
            var url = $(this).data('href');
            var this_btn = $(this);
            swal({
                title: LANG.sure,
                icon: "warning",
                buttons: true,
                dangerMode: true,
            }).then((confirmed) => {
                if (confirmed) {
                    $.ajax({
                        method: 'DELETE',
                        url: url,
                        dataType: 'json',
                        success: function(result) {
                            if(result.success == true){
			                    this_btn.closest('tr').remove();
			                    toastr.success(result.msg);
			                } else {
			                    toastr.error(result.msg);
			                }
                        }
                    });
                }
            });
        });
	});
</script>
@endsection
