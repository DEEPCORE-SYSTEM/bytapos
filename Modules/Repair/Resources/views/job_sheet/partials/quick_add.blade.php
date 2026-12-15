<div class="modal fade" id="repair_quick_add" tabindex="-1" aria-labelledby="repair_quick_add_title" aria-hidden="true">
    <div class="modal-dialog"><div class="modal-content">
        <form id="repair_quick_add_form">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="repair_quick_add_title"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('messages.close') }}"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger d-none" role="alert"></div>
                <label for="repair_quick_name" class="form-label">@lang('lang_v1.name') *</label>
                <input id="repair_quick_name" name="name" class="form-control" required maxlength="255">
                <div class="repair-quick-model-fields mt-3">
                    <label for="repair_quick_brand" class="form-label">@lang('product.brand')</label>
                    <select id="repair_quick_brand" name="brand_id" class="form-select select2"></select>
                    <label for="repair_quick_device" class="form-label mt-3">@lang('repair::lang.device')</label>
                    <select id="repair_quick_device" name="device_id" class="form-select select2"></select>
                    <label for="repair_quick_checklist" class="form-label mt-3">@lang('repair::lang.repair_checklist')</label>
                    <textarea id="repair_quick_checklist" name="repair_checklist" class="form-control" rows="3"></textarea>
                    <div class="form-text">@lang('repair::lang.repair_checklist_tooltip')</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
                <button type="submit" class="btn btn-primary">@lang('messages.save')</button>
            </div>
        </form>
    </div></div>
</div>
