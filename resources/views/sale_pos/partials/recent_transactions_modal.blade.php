<div class="modal fade d-print-none" id="recent_transactions_modal" tabindex="-1" role="dialog" aria-labelledby="modalTitle">
<div class="modal-dialog" role="document">
<div class="modal-content">
<div class="modal-header">
<h4 class="modal-title fs-5">@lang('lang_v1.recent_transactions')</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>

</div>
<div class="modal-body">
<div class="border rounded bg-body mb-3 overflow-hidden">
<ul class="nav nav-tabs px-3 pt-2 bg-body-tertiary">
<li class="nav-item"><a href="#tab_final" data-bs-toggle="tab" aria-expanded="true" class="nav-link active"><b><i class="fa fa-check"></i> @lang('sale.final')</b></a></li>
<li class="nav-item"><a href="#tab_quotation" data-bs-toggle="tab" aria-expanded="false" class="nav-link"><b><i class="fa fa-terminal"></i> @lang('lang_v1.quotation')</b></a></li>
<li class="nav-item"><a href="#tab_draft" data-bs-toggle="tab" aria-expanded="false" class="nav-link"><b><i class="fa fa-terminal"></i> @lang('sale.draft')</b></a></li>
</ul>
<div class="tab-content p-3">
<div class="tab-pane active" id="tab_final">
</div>
<div class="tab-pane" id="tab_quotation">
</div>
<div class="tab-pane" id="tab_draft">
</div>
</div>
</div>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
</div>
</div>
</div>
</div>
