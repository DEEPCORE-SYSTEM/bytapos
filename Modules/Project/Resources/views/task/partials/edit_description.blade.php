<div class="task_description toggle_description_fields">
    {!! $project_task->description !!}
</div>


<form
    action="{{ url('project/task/update-description', ['id' => $project_task->id, 'project_id' => $project_task->project_id]) }}"
    id="update_task_description" method="POST">
    @csrf
    @method('PUT')

    <div class="mb-3">
        <textarea name="description" class="form-control form-control-sm" id="edit_description_of_task">{{ $project_task->description }}</textarea>
    </div>


    <button type="submit" class="btn btn-primary btn-sm save-description-btn">
        <span>@lang('messages.update')</span>
    </button>


    <button type="button" class="btn btn-outline-secondary btn-sm close_update_task_description_form">
        @lang('messages.close')
    </button>
</form>
