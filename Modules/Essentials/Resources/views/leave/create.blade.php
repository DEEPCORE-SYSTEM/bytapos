<div class="modal-dialog" role="document">
  <div class="modal-content">

    <form action="{{ action('\Modules\Essentials\Http\Controllers\EssentialsLeaveController@store') }}" 
          method="POST" id="add_leave_form">
        @csrf

        <div class="modal-header">
            <h4 class="modal-title fs-5">@lang('essentials::lang.add_leave')</h4>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body">
            <div class="row g-3">
                @can('essentials.crud_all_leave')
                    <div class="col-12">
                        <label for="employees" class="form-label">@lang('essentials::lang.select_employee'):</label>
                        <select name="employees[]" id="employees" class="form-select form-select-sm select2 w-100" style="width: 100%;" multiple required>
                            @foreach($employees as $key => $value)
                                <option value="{{ $key }}">{{ $value }}</option>
                            @endforeach
                        </select>
                    </div>
                @endcan

                <div class="col-12">
                    <label for="essentials_leave_type_id" class="form-label">@lang('essentials::lang.leave_type')*</label>
                    <select name="essentials_leave_type_id" id="essentials_leave_type_id" class="form-select form-select-sm select2 w-100" required>
                        <option value="">@lang('messages.please_select')</option>
                        @foreach($leave_types as $key => $value)
                            <option value="{{ $key }}">{{ $value }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="start_date" class="form-label">@lang('essentials::lang.start_date')*</label>
                    <div class="input-group input-group-sm data">
                        <input type="text" name="start_date" id="start_date" class="form-control form-control-sm" readonly 
                               placeholder="@lang('essentials::lang.start_date')">
                        <span class="input-group-text"><i class="fa fa-calendar"></i></span>
                    </div>
                </div>

                <div class="col-md-6">
                    <label for="end_date" class="form-label">@lang('essentials::lang.end_date')*</label>
                    <div class="input-group input-group-sm data">
                        <input type="text" name="end_date" id="end_date" class="form-control form-control-sm" required readonly 
                               placeholder="@lang('essentials::lang.end_date')">
                        <span class="input-group-text"><i class="fa fa-calendar"></i></span>
                    </div>
                </div>

                <div class="col-12">
                    <label for="reason" class="form-label">@lang('essentials::lang.reason')</label>
                    <textarea name="reason" id="reason" class="form-control form-control-sm" rows="4" required
                              placeholder="@lang('essentials::lang.reason')"></textarea>
                </div>

                <div class="col-md-12">
                    <hr class="my-0">
                    {!! $instructions !!}
                </div>
            </div>
        </div>

        <div class="modal-footer">
            <button type="submit" class="btn btn-sm btn-primary ladda-button add-leave-btn" data-style="expand-right">
                <span class="ladda-label">@lang('messages.save')</span>
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
        </div>
    </form>

  </div>
</div>
