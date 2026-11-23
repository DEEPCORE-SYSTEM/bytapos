<div class="modal fade register_details_modal" tabindex="-1" role="dialog" 
  aria-labelledby="gridSystemModalLabel" id="checklist_modal">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title fs-5">
                    @lang('repair::lang.pre_repair_checklist')
                </h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                <p class="form-text">
                    @lang('repair::lang.not_applicable_key') = @lang('repair::lang.not_applicable')
                </p>
            </div>
            <div class="modal-body">
                <div class="row append_repair_checklists">
                    <div class="col-4">
                        @lang('repair::lang.no_repair_check_list')
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-primary" data-bs-dismiss="modal">
                    @lang( 'messages.save' )
                </button>
            </div>
        </div>
    </div>
</div>
