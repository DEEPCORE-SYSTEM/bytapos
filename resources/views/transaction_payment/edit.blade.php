<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('BrandController@update', [$brand->id]) }}" method="POST" id="brand_edit_form">
@csrf
@method('PUT')
<div class="modal-header">
<h4 class="modal-title fs-5">@lang( 'brand.edit_brand' )</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="mb-3">
<label for="name" class="form-label">{{ __( 'brand.brand_name' ) }}:*</label>
<input type="text" name="name" id="name" class="form-control form-control-sm" required placeholder="{{ __(
'brand.brand_name' ) }}" value="{{ $brand->name }}">
</div>
<div class="mb-3">
<label for="description" class="form-label">{{ __( 'brand.short_description' ) }}:</label>
<input type="text" name="description" id="description" class="form-control form-control-sm" placeholder="{{ __(
'brand.short_description' ) }}" value="{{ $brand->description }}">
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">@lang( 'messages.update' )</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang( 'messages.close' )</button>
</div>
</form>
</div>
</div>
