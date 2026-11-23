<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('AccountController@store') }}" method="POST" id="payment_account_form">
@csrf
<div class="modal-header">
<h4 class="modal-title fs-5">@lang( 'account.add_account' )</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="mb-3">
<label for="name" class="form-label">@lang('lang_v1.name'):</label>
<input type="text" name="name" id="name" class="form-control form-control-sm" required placeholder="@lang('lang_v1.name')">
</div>
<div class="mb-3">
<label for="account_number" class="form-label">@lang('account.account_number'):</label>
<input type="text" name="account_number" id="account_number" class="form-control form-control-sm" required placeholder="@lang('account.account_number')">
</div>
<div class="mb-3">
<label for="account_type_id" class="form-label">@lang('account.account_type'):</label>
<select name="account_type_id" id="account_type_id" class="form-select form-select-sm select2 w-100">
<option value="">@lang('messages.please_select')</option>
@foreach($account_types as $account_type)
<optgroup label="{{ $account_type->name }}">
<option value="{{ $account_type->id }}">{{ $account_type->name }}</option>
@foreach($account_type->sub_types as $sub_type)
<option value="{{ $sub_type->id }}">{{ $sub_type->name }}</option>
@endforeach
</optgroup>
@endforeach
</select>
</div>
<div class="mb-3">
<label for="opening_balance" class="form-label">@lang('account.opening_balance'):</label>
<input type="text" name="opening_balance" id="opening_balance" class="form-control form-control-sm input_number" value="0" placeholder="@lang('account.opening_balance')">
</div>
<h6 class="fw-semibold">@lang('lang_v1.account_details'):</h6>
<div class="table-responsive">
<table class="table table-sm align-middle table-striped mb-0">
<tr>
<th>
@lang('lang_v1.label')
</th>
<th>
@lang('product.value')
</th>
</tr>
@for ($i = 0; $i < 6; $i++)
<tr>
<td>
<input type="text" name="account_details[{{ $i }}][label]" class="form-control form-control-sm">
</td>
<td>
<input type="text" name="account_details[{{ $i }}][value]" class="form-control form-control-sm">
</td>
</tr>
@endfor
</table>
</div>
<div class="mb-3">
<label for="note" class="form-label">@lang('brand.note')</label>
<textarea name="note" id="note" class="form-control form-control-sm" rows="4" placeholder="@lang('brand.note')"></textarea>
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">@lang( 'messages.save' )</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang( 'messages.close' )</button>
</div>
</form>
</div>
</div>
