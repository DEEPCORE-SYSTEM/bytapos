<div class="modal-dialog" role="document">
    <div class="modal-content">
        <form action="{{ action('WarrantyController@store') }}" method="POST" id="warranty_form">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">@lang('lang_v1.add_warranty')</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="name" class="form-label">@lang('lang_v1.name'):</label>
                    <input type="text" name="name" id="name" class="form-control form-control-sm" required
                        placeholder="@lang('lang_v1.name')">
                </div>
                <div class="mb-3">
                    <label for="description" class="form-label">@lang('lang_v1.description'):</label>
                    <textarea name="description" id="description" class="form-control form-control-sm" placeholder="@lang('lang_v1.description')" rows="3"></textarea>
                </div>
                <div class="mb-3">
                    <label for="duration" class="form-label">@lang('lang_v1.duration'):*</label>
                    <div class="input-group input-group-sm">
                    <input type="number" name="duration" id="duration" class="form-control form-control-sm"
                        placeholder="@lang('lang_v1.duration')" required>
                    <select name="duration_type" class="form-select form-select-sm" required>
                        <option value="">@lang('messages.please_select')</option>
                        <option value="days">@lang('lang_v1.days')</option>
                        <option value="months">@lang('lang_v1.months')</option>
                        <option value="years">@lang('lang_v1.years')</option>
                    </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-sm btn-primary">@lang('messages.save')</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
            </div>
        </form>
    </div>
</div>
