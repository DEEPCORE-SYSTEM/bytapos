<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('TransactionPaymentController@postPayContactDue') }}" method="POST"
id="pay_contact_due_form" enctype="multipart/form-data">
@csrf
<input type="hidden" name="contact_id" value="{{ $contact_details->contact_id }}">
<input type="hidden" name="due_payment_type" value="{{ $due_payment_type }}">
<div class="modal-header">
<h4 class="modal-title fs-5">@lang( 'purchase.add_payment' )</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="row">
@if($due_payment_type == 'purchase')
<div class="col-md-6">
<div class="border rounded bg-body-tertiary">
<strong>@lang('purchase.supplier'): </strong>{{ $contact_details->name }}<br>
<strong>@lang('business.business'):
</strong>{{ $contact_details->supplier_business_name }}<br><br>
</div>
</div>
<div class="col-md-6">
<div class="border rounded bg-body-tertiary">
<strong>@lang('report.total_purchase'): </strong><span class="display_currency"
data-currency_symbol="true">{{ $contact_details->total_purchase }}</span><br>
<strong>@lang('contact.total_paid'): </strong><span class="display_currency"
data-currency_symbol="true">{{ $contact_details->total_paid }}</span><br>
<strong>@lang('contact.total_purchase_due'): </strong><span class="display_currency"
data-currency_symbol="true">{{ $contact_details->total_purchase - $contact_details->total_paid }}</span><br>
@if(!empty($contact_details->opening_balance) || $contact_details->opening_balance !=
'0.00')
<strong>@lang('lang_v1.opening_balance'): </strong>
<span class="display_currency" data-currency_symbol="true">
{{ $contact_details->opening_balance }}</span><br>
<strong>@lang('lang_v1.opening_balance_due'): </strong>
<span class="display_currency" data-currency_symbol="true">
{{ $ob_due }}</span>
@endif
</div>
</div>
@elseif($due_payment_type == 'purchase_return')
<div class="col-md-6">
<div class="border rounded bg-body-tertiary">
<strong>@lang('purchase.supplier'): </strong>{{ $contact_details->name }}<br>
<strong>@lang('business.business'):
</strong>{{ $contact_details->supplier_business_name }}<br><br>
</div>
</div>
<div class="col-md-6">
<div class="border rounded bg-body-tertiary">
<strong>@lang('lang_v1.total_purchase_return'): </strong><span class="display_currency"
data-currency_symbol="true">{{ $contact_details->total_purchase_return }}</span><br>
<strong>@lang('lang_v1.total_purchase_return_paid'): </strong><span class="display_currency"
data-currency_symbol="true">{{ $contact_details->total_return_paid }}</span><br>
<strong>@lang('lang_v1.total_purchase_return_due'): </strong><span class="display_currency"
data-currency_symbol="true">{{ $contact_details->total_purchase_return - $contact_details->total_return_paid }}</span>
</div>
</div>
@elseif(in_array($due_payment_type, ['sell']))
<div class="col-md-6">
<div class="border rounded bg-body-tertiary">
<strong>@lang('sale.customer_name'): </strong>{{ $contact_details->name }}<br>
<br><br>
</div>
</div>
<div class="col-md-6">
<div class="border rounded bg-body-tertiary">
<strong>@lang('report.total_sell'): </strong><span class="display_currency"
data-currency_symbol="true">{{ $contact_details->total_invoice }}</span><br>
<strong>@lang('contact.total_paid'): </strong><span class="display_currency"
data-currency_symbol="true">{{ $contact_details->total_paid }}</span><br>
<strong>@lang('contact.total_sale_due'): </strong><span class="display_currency"
data-currency_symbol="true">{{ $contact_details->total_invoice - $contact_details->total_paid }}</span><br>
@if(!empty($contact_details->opening_balance) || $contact_details->opening_balance !=
'0.00')
<strong>@lang('lang_v1.opening_balance'): </strong>
<span class="display_currency" data-currency_symbol="true">
{{ $contact_details->opening_balance }}</span><br>
<strong>@lang('lang_v1.opening_balance_due'): </strong>
<span class="display_currency" data-currency_symbol="true">
{{ $ob_due }}</span>
@endif
</div>
</div>
@elseif(in_array($due_payment_type, ['sell_return']))
<div class="col-md-6">
<div class="border rounded bg-body-tertiary">
<strong>@lang('sale.customer_name'): </strong>{{ $contact_details->name }}<br>
<br><br>
</div>
</div>
<div class="col-md-6">
<div class="border rounded bg-body-tertiary">
<strong>@lang('lang_v1.total_sell_return'): </strong><span class="display_currency"
data-currency_symbol="true">{{ $contact_details->total_sell_return }}</span><br>
<strong>@lang('lang_v1.total_sell_return_paid'): </strong><span class="display_currency"
data-currency_symbol="true">{{ $contact_details->total_return_paid }}</span><br>
<strong>@lang('lang_v1.total_sell_return_due'): </strong><span class="display_currency"
data-currency_symbol="true">{{ $contact_details->total_sell_return - $contact_details->total_return_paid }}</span>
</div>
</div>
@endif
</div>
<div class="row payment_row">
<div class="col-md-4">
<div class="mb-3">
<label for="amount" class="form-label">{{ __('sale.amount') }}:*</label>
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fas fa-money-bill-alt"></i>
</span>
@if(in_array($due_payment_type, ['sell_return', 'purchase_return']))
<input type="text" name="amount" id="amount" class="form-control form-control-sm input_number" required
placeholder="{{ __('sale.amount') }}"
data-rule-max-value="{{ $payment_line->amount }}"
data-msg-max-value="{{ __('lang_v1.max_amount_to_be_paid_is', ['amount' => $amount_formated]) }}"
value="{{ @num_format($payment_line->amount) }}">
@else
<input type="text" name="amount" id="amount" class="form-control form-control-sm input_number" required
placeholder="{{ __('sale.amount') }}"
value="{{ @num_format($payment_line->amount) }}">
@endif
</div>
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<label for="paid_on" class="form-label">{{ __('lang_v1.paid_on') }}:*</label>
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-calendar"></i>
</span>
<input type="text" name="paid_on" id="paid_on" class="form-control form-control-sm" readonly required
value="{{ @format_datetime($payment_line->paid_on) }}">
</div>
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<label for="method" class="form-label">{{ __('purchase.payment_method') }}:*</label>
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fas fa-money-bill-alt"></i>
</span>
<select name="method" id="method" class="form-select form-select-sm select2 w-100 payment_types_dropdown"
required style="width:100%;">
@foreach($payment_types as $key => $value)
<option value="{{ $key }}" {{ $payment_line->method == $key ? 'selected' : '' }}>
{{ $value }}</option>
@endforeach
</select>
</div>
</div>
</div>
<div class="clearfix"></div>
<div class="col-md-4">
<div class="mb-3">
<label for="document" class="form-label">{{ __('purchase.attach_document') }}:</label>
<input type="file" class="form-control form-control-sm" name="document" id="document"
accept="{{ implode(',', array_keys(config('constants.document_upload_mimes_types'))) }}">
<p class="form-text">
@includeIf('components.document_help_text')</p>
</div>
</div>
@if(!empty($accounts))
<div class="col-md-6">
<div class="mb-3">
<label for="account_id" class="form-label">{{ __('lang_v1.payment_account') }}:</label>
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fas fa-money-bill-alt"></i>
</span>
<select name="account_id" id="account_id" class="form-select form-select-sm select2 w-100"
style="width:100%;">
<option value="">{{ __('messages.please_select') }}</option>
@foreach($accounts as $key => $value)
<option value="{{ $key }}"
{{ (!empty($payment_line->account_id) && $payment_line->account_id == $key) ? 'selected' : '' }}>
{{ $value }}</option>
@endforeach
</select>
</div>
</div>
</div>
@endif
<div class="clearfix"></div>
@include('transaction_payment.payment_type_details')
<div class="col-md-12">
<div class="mb-3">
<label for="note" class="form-label">{{ __('lang_v1.payment_note') }}:</label>
<textarea name="note" id="note" class="form-control form-control-sm"
rows="3">{{ $payment_line->note }}</textarea>
</div>
</div>
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">@lang( 'messages.save' )</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang( 'messages.close' )</button>
</div>
</form>
</div>
</div>
