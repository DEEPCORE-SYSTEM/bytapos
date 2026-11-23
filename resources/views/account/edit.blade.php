<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('AccountController@update', $account->id) }}" method="POST" id="edit_payment_account_form">
@csrf
@method('PUT')
<div class="modal-header">
<h4 class="modal-title fs-5">@lang('account.edit_account')</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="mb-3">
<label for="name" class="form-label">@lang('lang_v1.name')*</label>
<input type="text" name="name" id="name" class="form-control form-control-sm" required
placeholder="@lang('lang_v1.name')" value="{{ $account->name }}">
</div>
<div class="mb-3">
<label for="account_number" class="form-label">@lang('account.account_number')*</label>
<input type="text" name="account_number" id="account_number" class="form-control form-control-sm" required
placeholder="@lang('account.account_number')" value="{{ $account->account_number }}">
</div>
<div class="mb-3">
<label for="account_type_id" class="form-label">@lang('account.account_type')</label>
<select name="account_type_id" id="account_type_id" class="form-select form-select-sm select2 w-100">
<option>@lang('messages.please_select')</option>
@foreach($account_types as $account_type)
<optgroup label="{{ $account_type->name }}">
<option value="{{ $account_type->id }}"
{{ $account->account_type_id == $account_type->id ? 'selected' : '' }}>
{{ $account_type->name }}
</option>
@foreach($account_type->sub_types as $sub_type)
<option value="{{ $sub_type->id }}"
{{ $account->account_type_id == $sub_type->id ? 'selected' : '' }}>
{{ $sub_type->name }}
</option>
@endforeach
</optgroup>
@endforeach
</select>
</div>
<h6 class="fw-semibold">@lang('lang_v1.account_details'):</h6>
<div class="table-responsive">
<table class="table table-sm align-middle table-striped mb-0">
<tr>
<th>@lang('lang_v1.label')</th>
<th>@lang('product.value')</th>
</tr>
@if(!empty($account->account_details))
@foreach($account->account_details as $key => $account_detail)
<tr>
<td>
<input type="text" name="account_details[{{ $key }}][label]"
class="form-control form-control-sm"
value="{{ $account_detail['label'] ?? '' }}">
</td>
<td>
<input type="text" name="account_details[{{ $key }}][value]"
class="form-control form-control-sm"
value="{{ $account_detail['value'] ?? '' }}">
</td>
</tr>
@endforeach
@else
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
@endif
</table>
</div>
<div class="mb-3">
<label for="note" class="form-label">@lang('brand.note')</label>
<textarea name="note" id="note" class="form-control form-control-sm" placeholder="@lang('brand.note')" rows="4">{{ $account->note }}</textarea>
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">@lang('messages.update')</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
</div>
</form>
</div>
</div>
