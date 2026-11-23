<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('Restaurant\TableController@update', [$table->id]) }}" method="POST" id="table_edit_form" data-skip-choices data-settings-form>
@csrf
@method('PUT')
<div class="modal-header">
<h4 class="modal-title fs-5">{{ __('restaurant.edit_table') }}</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="mb-3">
<label for="name" class="form-label">{{ __('restaurant.table_name') }}:*</label>
<input type="text" name="name" id="name" class="form-control form-control-sm" value="{{ $table->name }}" required placeholder="{{ __('brand.brand_name') }}">
</div>
<div class="mb-3">
<label for="description" class="form-label">{{ __('restaurant.short_description') }}:</label>
<input type="text" name="description" id="description" class="form-control form-control-sm" value="{{ $table->description }}" placeholder="{{ __('brand.short_description') }}">
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">{{ __('messages.update') }}</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.close') }}</button>
</div>
</form>
</div>
</div>
