<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('AccountController@postDeposit') }}" method="post" id="deposit_form">
@csrf
<div class="modal-header">
<h4 class="modal-title fs-5">@lang('account.deposit')</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="mb-3">
<strong>@lang('account.selected_account')</strong>:
{{ $account->name }}
<input type="hidden" name="account_id" value="{{ $account->id }}">
</div>
<div class="mb-3">
<label for="amount" class="form-label">@lang('sale.amount')*</label>
<input type="text" name="amount" id="amount" class="form-control form-control-sm input_number" required
placeholder="@lang('sale.amount')" value="0">
</div>
<div class="mb-3">
<label for="from_account" class="form-label">@lang('account.deposit_from')</label>
<select name="from_account" id="from_account" class="form-select form-select-sm">
<option value="">@lang('messages.please_select')</option>
@foreach($from_accounts as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
<div class="mb-3">
<label for="operation_date" class="form-label">@lang('messages.date')*</label>
<div class="input-group input-group-sm date" id='od_datetimepicker'>
<input type="text" name="operation_date" id="operation_date" class="form-control form-control-sm" required
placeholder="@lang('messages.date')" value="0">
<span class="input-group-text">
<span class="fas fa-calendar-alt"></span>
</span>
</div>
</div>
<div class="mb-3">
<label for="note" class="form-label">@lang('brand.note')</label>
<textarea name="note" id="note" class="form-control form-control-sm" placeholder="@lang('brand.note')" rows="4"></textarea>
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">@lang('messages.submit')</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
</div>
</form>
</div>
</div>
<script type="text/javascript">
$(document).ready( function(){
$('#od_datetimepicker').datetimepicker({
format: moment_date_format + ' ' + moment_time_format
});
});
</script>
