<div class="modal-dialog" role="document">
    <div class="modal-content">
        <form action="{{ action('\Modules\Repair\Http\Controllers\JobSheetController@updateStatus', [$job_sheet->id]) }}" 
              method="POST" 
              id="update_status_form">
            
            @csrf 
            @method('PUT') 

            <div class="modal-header">
                <h4 class="modal-title fs-5">@lang('repair::lang.edit_status')</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <strong>@lang('repair::lang.job_sheet_no'):</strong>
                        <span id="job_sheet_no">{{ $job_sheet->job_sheet_no }}</span>
                    </div>
                </div>
                @include('repair::job_sheet.partials.edit_status_form')
            </div>

            <div class="modal-footer">
                <input type="hidden" id="status_form_redirect">
                
                @if($job_sheet->status->is_completed_status != 1)
                    <button type="submit" class="btn btn-sm btn-danger ladda-button update_status_button d-none mark-as-complete-btn" 
                            data-href="{{ action('\Modules\Repair\Http\Controllers\JobSheetController@addParts', [$job_sheet->id]) }}">
                        @lang('repair::lang.add_parts_and_mark_complete')
                    </button>
                @endif

                <button type="submit" class="btn btn-sm btn-success ladda-button update_status_button mark-as-incomplete-btn" 
                        data-href="{{ action('\Modules\Repair\Http\Controllers\JobSheetController@addParts', [$job_sheet->id]) }}">
                    @lang('repair::lang.save_and_add_parts')
                </button>

                <button type="submit" class="btn btn-sm btn-primary ladda-button update_status_button mark-as-incomplete-btn">
                    @lang('messages.update')
                </button>

                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">
                    @lang('messages.close')
                </button>
            </div>
        </form>
    </div>
</div>
