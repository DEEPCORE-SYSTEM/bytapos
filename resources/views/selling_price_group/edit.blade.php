<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('SellingPriceGroupController@update', [$spg->id]) }}" method="POST" id="selling_price_group_form">
@csrf
@method('PUT')
<div class="modal-header">
<h5 class="modal-title">@lang('lang_v1.edit_selling_price_group')</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="mb-3">
<label for="name" class="form-label">@lang('lang_v1.name'):*</label>
<input type="text" name="name" id="name" class="form-control form-control-sm" value="{{ $spg->name }}" required placeholder="@lang('lang_v1.name')">
</div>
<div class="mb-3">
<label for="description" class="form-label">@lang('lang_v1.description'):</label>
<textarea name="description" id="description" class="form-control form-control-sm" rows="3" placeholder="@lang('lang_v1.description')">{{ $spg->description }}</textarea>
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">@lang('messages.update')</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
</div>
</form>
</div>
</div>
