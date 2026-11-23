<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('VariationTemplateController@update', [$variation->id]) }}"
method="POST" id="variation_edit_form">
@csrf
@method('PUT')
<div class="modal-header">
<h5 class="modal-title">@lang('lang_v1.edit_variation')</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="row g-2 align-items-center mb-3">
<label for="name" class="col-sm-3 col-form-label">@lang('lang_v1.variation_name'):* </label>
<div class="col-sm-9">
<input type="text" name="name" id="name" class="form-control form-control-sm"
required placeholder="@lang('lang_v1.variation_name')" value="{{ $variation->name }}">
</div>
</div>
<div class="row g-2 align-items-center mb-3">
<span class="col-sm-3 col-form-label">@lang('lang_v1.add_variation_values'):*</span>
@foreach($variation->values as $attr)
@if($loop->first)
<div class="col-sm-7">
<input type="text" name="edit_variation_values[{{ $attr->id }}]"
class="form-control form-control-sm" required value="{{ $attr->name }}">
</div>
@endif
@endforeach
<div class="col-sm-2 d-grid">
<button type="button" class="btn btn-sm btn-primary" id="add_variation_values" title="@lang('lang_v1.add_variation_values')">
<i class="fas fa-plus" aria-hidden="true"></i>
<span class="visually-hidden">@lang('lang_v1.add_variation_values')</span>
</button>
</div>
</div>
<div id="variation_values">
@foreach($variation->values as $attr)
@if(!$loop->first)
<div class="row g-2 align-items-center mb-3 variation-value-row">
<div class="col-sm-7 offset-sm-3">
<input type="text" name="edit_variation_values[{{ $attr->id }}]"
class="form-control form-control-sm" required value="{{ $attr->name }}">
</div>
</div>
@endif
@endforeach
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">@lang('messages.update')</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
</div>
</form>
</div>
</div>
