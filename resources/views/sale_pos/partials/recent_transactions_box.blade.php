<div class="card @if($pos_settings['hide_product_suggestion'] == 0) collapsed-card @endif">
<div class="card-header d-flex align-items-center">
<h3 class="card-title mb-0 fs-6 fw-semibold">@lang('sale.recent_transactions')</h3>
<div class="card-tools ms-auto">
<button type="button" class="btn btn-tool" data-lte-toggle="card-collapse">
@if($pos_settings['hide_product_suggestion'] == 0)
<i class="fa fa-plus"></i>
@else
<i class="fa fa-minus"></i>
@endif
</button>
</div>
</div>
<div class="card-body">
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
</div>
