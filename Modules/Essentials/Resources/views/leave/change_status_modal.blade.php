<div class="modal fade" id="change_status_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">

            <form action="{{ action('\Modules\Essentials\Http\Controllers\EssentialsLeaveController@changeStatus') }}" 
                  method="POST" id="change_status_form">
                @csrf

                <div class="modal-header">
                    <h4 class="modal-title fs-5">@lang('essentials::lang.change_status')</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                    <div class="col-12">
                        <input type="hidden" name="leave_id" id="leave_id">
                        <label for="status" class="form-label">@lang('sale.status')*</label>
                        <select class="form-select form-select-sm select2 w-100" name="status" required id="status_dropdown" style="width: 100%;">
                            @foreach($leave_statuses as $key => $value)
                                <option value="{{ $key }}">{{ $value['name'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12">
                        <label for="status_note" class="form-label">@lang('brand.note')</label>
                        <textarea class="form-control form-control-sm" name="status_note" rows="3" id="status_note"></textarea>
                    </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-sm btn-primary ladda-button update-leave-status" data-style="expand-right">
                        <span class="ladda-label">@lang('messages.update')</span>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
                </div>
            </form>

        </div>
    </div>
</div>
