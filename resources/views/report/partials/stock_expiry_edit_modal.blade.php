<div class="modal-dialog" role="document">
<div class="modal-content">
<div class="modal-header">
<h4 class="modal-title fs-5"><b>@lang('product.product_name'):</b> {{$purchase_line->name}}, <b>@lang('purchase.ref_no'):</b> {{$purchase_line->ref_no}}</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form id="stock_exp_modal_form" method="post" action="{{route('updateStockExpiryReport')}}">
<input type="hidden" value="{{$purchase_line->id}}" name="purchase_line_id">
<div class="modal-body">
<div class="row">
<div class="col-md-6">
<div class="mb-3">
<label for="exp_date" class="form-label">{{ __('product.exp_date') }}:*</label>
<input type="text" name="exp_date" id="exp_date" value="{{ \Carbon\Carbon::parse($purchase_line->exp_date)->format('Y-m-d') }}" class="form-control form-control-sm" required id="exp_date_expiry_modal" readonly>
<i>
<p class="form-text">@lang('lang_v1.expiry_date_will_be_changed_in_pl')</p>
</i>
</div>
</div>
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">@lang('messages.update')</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.cancel')</button>
</div>
</form>
</div>
</div>
