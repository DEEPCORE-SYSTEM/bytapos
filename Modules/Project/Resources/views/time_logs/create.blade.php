<div class="modal-dialog" role="document">

    <form action="{{ url('project/time-log/store') }}" id="time_log_form" method="POST">
        @csrf

        <div class="modal-content">
            <div class="modal-header">

                <h4 class="modal-title fs-5">
                    @lang('project::lang.add_time_log')
                </h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="row">

                    <input type="hidden" name="added_from" value="{{ $added_from }}">
                    <input type="hidden" name="project_id" value="{{ $project_id }}">

                    @if ($added_from == 'task')

                        <input type="hidden" name="project_task_id" value="{{ $task_id }}">
                    @else
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="project_task_id" class="form-label">@lang('project::lang.task'):</label>
                                <select name="project_task_id" id="project_task_id" class="form-select form-select-sm select2 w-100" style="width: 100%;">
                                    <option value="">{{ __('messages.please_select') }}</option>
                                    @foreach ($project_tasks as $key => $task)
                                        <option value="{{ $key }}">{{ $task }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @endif


                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="start_datetime" class="form-label">@lang('project::lang.start_date_time'):* </label>
                            <input type="text" name="start_datetime" class="form-control form-control-sm datetimepicker" readonly
                                required>
                        </div>
                    </div>


                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="end_datetime" class="form-label">@lang('project::lang.end_date_time'):* </label>
                            <input type="text" name="end_datetime" class="form-control form-control-sm datetimepicker" readonly
                                required>
                        </div>
                    </div>

                    @if ($is_lead_or_admin)

                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="user_id" class="form-label">@lang('role.user'):* </label>
                                <select name="user_id" id="user_id" class="form-select form-select-sm select2 w-100" required style="width: 100%;">
                                    <option value="">{{ __('messages.please_select') }}</option>
                                    @foreach ($project_members as $key => $member)
                                        <option value="{{ $key }}">{{ $member }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @endif
                </div>


                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label for="note" class="form-label">@lang('brand.note'):</label>
                            <textarea name="note" class="form-control form-control-sm" rows="4"></textarea>
                        </div>
                    </div>
                </div>
            </div>


            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">
                    @lang('messages.save')
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">
                    @lang('messages.close')
                </button>
            </div>
        </div>
    </form>
</div>
