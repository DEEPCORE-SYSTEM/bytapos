<div class="modal-dialog" role="document">
<form action="{{ action('PurchaseOrderController@postEditPurchaseOrderStatus', ['id' => $id]) }}" method="POST" id="update_po_status_form">
@method('PUT')
@csrf
<div class="modal-content">
<div class="modal-header">
<h4 class="modal-title fs-5">@lang('lang_v1.edit_status')</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="row">
<div class="col-sm-12">
<div class="mb-3">
<label for="po_status" class="form-label">{{ __('sale.status') }}:</label>
<select name="status" id="po_status" class="form-select form-select-sm" style="width: 100%;">
@foreach($statuses as $key => $po_status)
<option value="{{ $key }}" @if($key == $status) selected @endif>
{{ $po_status['label'] }}
</option>
@endforeach
</select>
</div>
</div>
</div>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">
@lang('messages.close')
</button>
<button type="submit" class="btn btn-sm btn-primary ladda-button">
@lang('messages.update')
</button>
</div>
</div>
</form>
</div>
