<div class="modal fade" tabindex="-1" role="dialog" id="weighing_scale_modal">
<div class="modal-dialog" role="document">
<div class="modal-content">
<div class="modal-header">
<h4 class="modal-title fs-5">@lang('lang_v1.weighing_scale')</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>

</div>
<div class="modal-body">
<div class="row">
<div class="col-12">
<div class="mb-3">
<label for="weighing_scale_barcode" class="form-label">
{{ __('lang_v1.weighing_scale_barcode') }}:
</label>
@show_tooltip(__('lang_v1.weighing_scale_barcode_help'))
<input type="text" name="weighing_scale_barcode" id="weighing_scale_barcode"
class="form-control form-control-sm">
</div>
</div>
</div>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-sm btn-primary"
id="weighing_scale_submit">@lang('messages.submit')</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
</div>
</div>
</div>
</div>
