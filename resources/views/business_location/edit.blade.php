<div class="modal-dialog modal-lg" role="document">
<div class="modal-content">
<form action="{{ action('BusinessLocationController@update', [$location->id]) }}" method="POST" id="business_location_add_form" data-skip-choices data-settings-form>
@csrf
@method('PUT')
<input type="hidden" name="hidden_id" id="hidden_id" value="{{ $location->id }}">
<div class="modal-header">
<h5 class="modal-title">@lang('business.edit_business_location')</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
@php
$textFields = [
    'name' => ['label' => __('invoice.name'), 'required' => true, 'type' => 'text', 'column' => 'col-12'],
    'location_id' => ['label' => __('lang_v1.location_id'), 'required' => false, 'type' => 'text'],
    'landmark' => ['label' => 'Dirección y distrito', 'required' => false, 'type' => 'text'],
    'city' => ['label' => __('business.province'), 'required' => true, 'type' => 'text'],
    'zip_code' => ['label' => __('business.zip_code'), 'required' => true, 'type' => 'text'],
    'state' => ['label' => __('business.region'), 'required' => true, 'type' => 'text'],
    'country' => ['label' => __('business.country'), 'required' => true, 'type' => 'text'],
    'mobile' => ['label' => __('business.mobile'), 'required' => false, 'type' => 'text'],
    'alternate_number' => ['label' => __('business.alternate_number'), 'required' => false, 'type' => 'text'],
    'email' => ['label' => __('business.email'), 'required' => false, 'type' => 'email'],
    'website' => ['label' => __('lang_v1.website'), 'required' => false, 'type' => 'text'],
];
$selectFields = [
    'invoice_scheme_id' => ['options' => $invoice_schemes, 'label' => __('invoice.invoice_scheme'), 'tooltip' => __('tooltip.invoice_scheme'), 'required' => true],
    'invoice_layout_id' => ['options' => $invoice_layouts, 'label' => __('lang_v1.invoice_layout_for_pos'), 'tooltip' => __('tooltip.invoice_layout'), 'required' => true],
    'sale_invoice_layout_id' => ['options' => $invoice_layouts, 'label' => __('lang_v1.invoice_layout_for_sale'), 'tooltip' => __('tooltip.invoice_layout'), 'required' => true],
    'selling_price_group_id' => ['options' => $price_groups, 'label' => __('lang_v1.default_selling_price_group'), 'tooltip' => __('lang_v1.location_price_group_help'), 'required' => false],
];
$customLabels = json_decode(session('business.custom_labels'), true);
$customFields = [
    'custom_field1' => $customLabels['location']['custom_field_1'] ?? __('lang_v1.location_custom_field1'),
    'custom_field2' => $customLabels['location']['custom_field_2'] ?? __('lang_v1.location_custom_field2'),
    'custom_field3' => $customLabels['location']['custom_field_3'] ?? __('lang_v1.location_custom_field3'),
    'custom_field4' => $customLabels['location']['custom_field_4'] ?? __('lang_v1.location_custom_field4'),
];
$defaultPaymentAccounts = json_decode($location->default_payment_accounts ?? '{}', true);
@endphp
<div class="row g-3">
@foreach ($textFields as $field => $config)
<div class="{{ $config['column'] ?? 'col-sm-6' }}">
<label for="{{ $field }}" class="form-label">{{ $config['label'] }}:@if($config['required'])*@endif</label>
<input type="{{ $config['type'] }}" name="{{ $field }}" id="{{ $field }}" value="{{ $location->$field }}"
class="form-control form-control-sm" placeholder="{{ $config['label'] }}" @if($config['required']) required @endif>
</div>
@endforeach
@foreach ($selectFields as $field => $config)
<div class="col-sm-6">
<label for="{{ $field }}" class="form-label">{{ $config['label'] }}:@if($config['required'])*@endif</label>
@show_tooltip($config['tooltip'])
<select name="{{ $field }}" id="{{ $field }}" class="form-select form-select-sm" @if($config['required']) required @endif>
<option value="">{{ __('messages.please_select') }}</option>
@foreach ($config['options'] as $key => $value)
<option value="{{ $key }}" {{ $location->$field == $key ? 'selected' : '' }}>{{ $value }}</option>
@endforeach
</select>
</div>
@endforeach
@foreach ($customFields as $field => $label)
<div class="col-sm-6 col-lg-3">
<label for="{{ $field }}" class="form-label">{{ $label }}:</label>
<input type="text" name="{{ $field }}" id="{{ $field }}" value="{{ $location->$field }}" class="form-control form-control-sm" placeholder="{{ $label }}">
</div>
@endforeach
<div class="col-12"><hr class="my-0"></div>
<div class="col-12">
<label for="featured_products" class="form-label">@lang('lang_v1.pos_screen_featured_products'):</label>
@show_tooltip(__('lang_v1.featured_products_help'))
<select name="featured_products[]" id="featured_products" class="form-select form-select-sm" multiple>
@foreach ($featured_products as $key => $value)
<option value="{{ $key }}" {{ in_array($key, $location->featured_products ?? []) ? 'selected' : '' }}>{{ $value }}</option>
@endforeach
</select>
</div>
<div class="col-12"><hr class="my-0"></div>
<div class="col-12">
<h6>@lang('lang_v1.payment_options'): @show_tooltip(__('lang_v1.payment_option_help'))</h6>
<div class="table-responsive">
<table class="table table-sm table-striped align-middle mb-0">
<thead>
<tr>
<th>@lang('lang_v1.payment_method')</th>
<th class="text-center">@lang('lang_v1.enable')</th>
<th class="@if(empty($accounts)) d-none @endif">@lang('lang_v1.default_accounts') @show_tooltip(__('lang_v1.default_account_help'))</th>
</tr>
</thead>
<tbody>
@foreach($payment_types as $key => $value)
<tr>
<td>{{ $value }}</td>
<td class="text-center">
<input type="checkbox" name="default_payment_accounts[{{ $key }}][is_enabled]" value="1" class="form-check-input"
{{ (($key === 'yape_plin' && !isset($defaultPaymentAccounts[$key])) || !empty($defaultPaymentAccounts[$key]['is_enabled'])) ? 'checked' : '' }}>
</td>
<td class="@if(empty($accounts)) d-none @endif">
<select name="default_payment_accounts[{{ $key }}][account]" class="form-select form-select-sm">
<option value="">{{ __('messages.please_select') }}</option>
@foreach ($accounts as $accountKey => $accountValue)
<option value="{{ $accountKey }}" {{ ($defaultPaymentAccounts[$key]['account'] ?? '') == $accountKey ? 'selected' : '' }}>{{ $accountValue }}</option>
@endforeach
</select>
</td>
</tr>
@endforeach
</tbody>
</table>
</div>
</div>
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">@lang('messages.save')</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
</div>
</form>
</div>
</div>
