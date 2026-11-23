<div class="modal-dialog modal-lg" role="document">
    <form action="{{ action('\Modules\Project\Http\Controllers\ProjectController@update', $project->id) }}" id="project_form" method="POST">
        @csrf 
        @method('PUT') 

        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title fs-5">
                    @lang('project::lang.edit_project')
                </h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                
                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label for="name" class="form-label">@lang('messages.name'):</label>
                            <input type="text" name="name" id="name" class="form-control form-control-sm" value="{{ $project->name }}" required>
                        </div>
                    </div>
                </div>

                
                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label for="description" class="form-label">@lang('lang_v1.description'):</label>
                            <textarea name="description" id="description" class="form-control form-control-sm">{{ $project->description }}</textarea>
                        </div>
                    </div>
                </div>

                
                <div class="row">
                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="contact_id" class="form-label">@lang('role.customer'):</label>
                            <select name="contact_id" id="contact_id" class="form-select form-select-sm select2 w-100" style="width: 100%;">
                                <option value="">{{ __('messages.please_select') }}</option>
                                @foreach($customers as $id => $customer)
                                    <option value="{{ $id }}" {{ $id == $project->contact_id ? 'selected' : '' }}>{{ $customer }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="status" class="form-label">@lang('sale.status'):</label>
                            <select name="status" id="status" class="form-select form-select-sm select2 w-100" required style="width: 100%;">
                                <option value="">{{ __('messages.please_select') }}</option>
                                @foreach($statuses as $id => $status)
                                    <option value="{{ $id }}" {{ $id == $project->status ? 'selected' : '' }}>{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="lead_id" class="form-label">@lang('project::lang.lead'):</label>
                            <select name="lead_id" id="lead_id" class="form-select form-select-sm select2 w-100" required style="width: 100%;">
                                <option value="">{{ __('messages.please_select') }}</option>
                                @foreach($users as $id => $user)
                                    <option value="{{ $id }}" {{ $id == $project->lead_id ? 'selected' : '' }}>{{ $user }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="start_date" class="form-label">@lang('business.start_date'):</label>
                            <input type="text" name="start_date" id="start_date" class="form-control form-control-sm datepicker" value="{{ !empty($project->start_date) ? format_date($project->start_date) : '' }}" readonly>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="end_date" class="form-label">@lang('project::lang.end_date'):</label>
                            <input type="text" name="end_date" id="end_date" class="form-control form-control-sm datepicker" value="{{ !empty($project->end_date) ? format_date($project->end_date) : '' }}" readonly>
                        </div>
                    </div>
                </div>

                
                <div class="row">
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="user_id" class="form-label">@lang('project::lang.members'):</label>
                            <select name="user_id[]" id="user_id" class="form-select form-select-sm select2 w-100" multiple required style="width: 100%;">
                                @foreach($users as $id => $user)
                                    <option value="{{ $id }}" {{ in_array($id, $project->members->pluck('id')->toArray()) ? 'selected' : '' }}>{{ $user }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="category_id" class="form-label">@lang('project::lang.category'):</label>
                            <select name="category_id[]" id="category_id" class="form-select form-select-sm select2 w-100" multiple style="width: 100%;">
                                @foreach($categories as $id => $category)
                                    <option value="{{ $id }}" {{ in_array($id, $project->categories->pluck('id')->toArray()) ? 'selected' : '' }}>{{ $category }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm ladda-button" data-style="expand-right">
                    <span class="ladda-label">@lang('messages.update')</span>
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">
                    @lang('messages.close')
                </button>
            </div>
        </div>
    </form>
</div>
