<div class="modal fade" tabindex="-1" role="dialog" id="recurringInvoiceModal">
<div class="modal-dialog" role="document">
<div class="modal-content">
<div class="modal-header">
<h4 class="modal-title fs-5">
@lang('lang_v1.subscribe')
@if(!empty($transaction->subscription_no)) - {{ $transaction->subscription_no }} @endif
</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>

</div>
<div class="modal-body">
<div class="row">
<div class="col-md-6">
<div class="mb-3">
<label for="recur_interval" class="form-label">@lang('lang_v1.subscription_interval') :*</label>
<div class="input-group input-group-sm">
<input type="number" name="recur_interval" id="recur_interval"
class="form-control form-control-sm"
required
value="{{ $transaction->recur_interval ?? '' }}">
<select name="recur_interval_type" id="recur_interval_type" class="form-select form-select-sm" required>
<option value="days" {{ !empty($transaction->recur_interval_type) && $transaction->recur_interval_type == 'days' ? 'selected' : '' }}>
@lang('lang_v1.days')
</option>
<option value="months" {{ !empty($transaction->recur_interval_type) && $transaction->recur_interval_type == 'months' ? 'selected' : '' }}>
@lang('lang_v1.months')
</option>
<option value="years" {{ !empty($transaction->recur_interval_type) && $transaction->recur_interval_type == 'years' ? 'selected' : '' }}>
@lang('lang_v1.years')
</option>
</select>
</div>
</div>
</div>
<div class="col-md-6">
<div class="mb-3">
<label for="recur_repetitions" class="form-label">@lang('lang_v1.no_of_repetitions') :</label>
<input type="number" name="recur_repetitions" id="recur_repetitions"
class="form-control form-control-sm"
value="{{ $transaction->recur_repetitions ?? '' }}">
<p class="form-text">@lang('lang_v1.recur_repetition_help')</p>
</div>
</div>
@php
$repetitions = [];
for ($i = 1; $i <= 30; $i++) {
$repetitions[$i] = str_ordinal($i);
}
@endphp
<div class="subscription_repeat_on_div col-md-6
@if(empty($transaction->recur_interval_type) || $transaction->recur_interval_type != 'months') hide @endif">
<div class="mb-3">
<label for="subscription_repeat_on" class="form-label">@lang('lang_v1.repeat_on') :</label>
<select name="subscription_repeat_on" id="subscription_repeat_on" class="form-select form-select-sm">
<option value="">@lang('messages.please_select')</option>
@foreach ($repetitions as $key => $value)
<option value="{{ $key }}" {{ (!empty($transaction->subscription_repeat_on) && $transaction->subscription_repeat_on == $key) ? 'selected' : '' }}>
{{ $value }}
</option>
@endforeach
</select>
</div>
</div>
</div>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
</div>
</div>
</div>
</div>
