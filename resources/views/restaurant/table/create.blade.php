<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('Restaurant\TableController@store') }}" method="POST" id="table_add_form" data-skip-choices data-settings-form>
@csrf
<div class="modal-header">
<h4 class="modal-title fs-5">{{ __('restaurant.add_table') }}</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
@if(count($business_locations) == 1)
@php
$default_location = current(array_keys($business_locations->toArray()))
@endphp
@else
@php $default_location = null; @endphp
@endif
<div class="mb-3">
<label for="location_id" class="form-label">{{ __('purchase.business_location') }}:*</label>
<select name="location_id" id="location_id" class="form-select form-select-sm select2 w-100" required>
<option value="">{{ __('messages.please_select') }}</option>
@foreach($business_locations as $key => $value)
<option value="{{ $key }}" {{ $default_location == $key ? 'selected' : '' }}>{{ $value }}</option>
@endforeach
</select>
</div>
<div class="mb-3">
<label for="name" class="form-label">{{ __('restaurant.table_name') }}:*</label>
<input type="text" name="name" id="name" class="form-control form-control-sm" required placeholder="{{ __('restaurant.table_name') }}">
</div>
<div class="mb-3">
<label for="description" class="form-label">{{ __('restaurant.short_description') }}:</label>
<input type="text" name="description" id="description" class="form-control form-control-sm" placeholder="{{ __('restaurant.short_description') }}">
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">{{ __('messages.save') }}</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.close') }}</button>
</div>
</form>
</div>
</div>
