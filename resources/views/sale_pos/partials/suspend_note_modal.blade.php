<div class="modal fade" tabindex="-1" role="dialog" id="confirmSuspendModal">
<div class="modal-dialog" role="document">
<div class="modal-content">
<div class="modal-header">
<h4 class="modal-title fs-5">@lang('lang_v1.suspend_sale')</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>

</div>
<div class="modal-body">
<div class="row">
<div class="col-12">
<div class="mb-3">
<label for="additional_notes" class="form-label">@lang('lang_v1.suspend_note'):</label>
<textarea id="additional_notes" name="additional_notes" class="form-control form-control-sm" rows="4">
{{ !empty($transaction->additional_notes) ? $transaction->additional_notes : '' }}
</textarea>
</div>
</div>
</div>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-sm btn-primary" id="pos-suspend">@lang('messages.save')</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
</div>
</div>
</div>
</div>
