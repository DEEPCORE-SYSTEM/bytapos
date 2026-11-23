<div class="modal-dialog modal-xl" role="document">
<div class="modal-content">
<form action="{{ action('OpeningStockController@save') }}" method="POST" id="add_opening_stock_form">
@csrf
<input type="hidden" name="product_id" value="{{ $product->id }}">
<div class="modal-header">
<h4 class="modal-title fs-5" id="modalTitle">@lang('lang_v1.add_opening_stock')</h4>
<button type="button" class="d-print-none btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
@include('opening_stock.form-part')
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary" id="add_opening_stock_btn">@lang('messages.save')</button>
<button type="button" class="btn btn-sm btn-outline-secondary d-print-none" data-bs-dismiss="modal">@lang('messages.close')</button>
</div>
</form>
</div>
</div>
