<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('AccountTypeController@store') }}" method="POST" id="account_type_form">
@csrf
<div class="modal-header">
<h4 class="modal-title fs-5">{{ __('lang_v1.add_account_type') }}</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="mb-3">
<label for="name" class="form-label">{{ __('lang_v1.name') }}:*</label>
<input type="text" name="name" id="name" class="form-control form-control-sm" required placeholder="{{ __('lang_v1.name') }}">
</div>
<div class="mb-3">
<label for="parent_account_type_id" class="form-label">{{ __('lang_v1.parent_account_type') }}:</label>
<select name="parent_account_type_id" id="parent_account_type_id" class="form-select form-select-sm">
<option value="">{{ __('messages.please_select') }}</option>
@foreach($account_types as $account_type)
<option value="{{ $account_type->id }}">{{ $account_type->name }}</option>
@endforeach
</select>
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">{{ __('messages.save') }}</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.close') }}</button>
</div>
</form>
</div>
</div>
