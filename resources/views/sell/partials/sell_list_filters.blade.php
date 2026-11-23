@if(empty($only) || in_array('sell_list_filter_location_id', $only))
<div class="col-md-3">
<div class="mb-3">
<label for="sell_list_filter_location_id" class="form-label">{{ __('purchase.business_location') }}:</label>
<select name="sell_list_filter_location_id" id="sell_list_filter_location_id" class="form-select form-select-sm select2 w-100"
style="width:100%">
<option value="">{{ __('lang_v1.all') }}</option>
@foreach($business_locations as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
@endif
@if(empty($only) || in_array('sell_list_filter_customer_id', $only))
<div class="col-md-3">
<div class="mb-3">
<label for="sell_list_filter_customer_id" class="form-label">{{ __('contact.customer') }}:</label>
<select name="sell_list_filter_customer_id" id="sell_list_filter_customer_id" class="form-select form-select-sm select2 w-100"
style="width:100%">
<option value="">{{ __('lang_v1.all') }}</option>
@foreach($customers as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
@endif
@if(empty($only) || in_array('sell_list_filter_payment_status', $only))
<div class="col-md-3">
<div class="mb-3">
<label for="sell_list_filter_payment_status" class="form-label">{{ __('purchase.payment_status') }}:</label>
<select name="sell_list_filter_payment_status" id="sell_list_filter_payment_status" class="form-select form-select-sm select2 w-100"
style="width:100%">
<option value="">{{ __('lang_v1.all') }}</option>
<option value="paid">{{ __('lang_v1.paid') }}</option>
<option value="due">{{ __('lang_v1.due') }}</option>
<option value="partial">{{ __('lang_v1.partial') }}</option>
<option value="overdue">{{ __('lang_v1.overdue') }}</option>
</select>
</div>
</div>
@endif
@if(empty($only) || in_array('sell_list_filter_date_range', $only))
<div class="col-md-3">
<div class="mb-3">
<label for="sell_list_filter_date_range" class="form-label">{{ __('report.date_range') }}:</label>
<input type="text" name="sell_list_filter_date_range" id="sell_list_filter_date_range" class="form-control form-control-sm"
placeholder="{{ __('lang_v1.select_a_date_range') }}" readonly>
</div>
</div>
@endif
@if((empty($only) || in_array('created_by', $only)) && !empty($sales_representative))
<div class="col-md-3">
<div class="mb-3">
<label for="created_by" class="form-label">{{ __('report.user') }}:</label>
<select name="created_by" id="created_by" class="form-select form-select-sm select2 w-100" style="width:100%">
@foreach($sales_representative as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
@endif
@if(empty($only) || in_array('sales_cmsn_agnt', $only))
@if(!empty($is_cmsn_agent_enabled))
<div class="col-md-3">
<div class="mb-3">
<label for="sales_cmsn_agnt" class="form-label">{{ __('lang_v1.sales_commission_agent') }}:</label>
<select name="sales_cmsn_agnt" id="sales_cmsn_agnt" class="form-select form-select-sm select2 w-100" style="width:100%">
@foreach($commission_agents as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
@endif
@endif
@if(empty($only) || in_array('service_staffs', $only))
@if(!empty($service_staffs))
<div class="col-md-3">
<div class="mb-3">
<label for="service_staffs" class="form-label">{{ __('restaurant.service_staff') }}:</label>
<select name="service_staffs" id="service_staffs" class="form-select form-select-sm select2 w-100" style="width:100%">
<option value="">{{ __('lang_v1.all') }}</option>
@foreach($service_staffs as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
@endif
@endif
@if(!empty($shipping_statuses))
<div class="col-md-3">
<div class="mb-3">
<label for="shipping_status" class="form-label">{{ __('lang_v1.shipping_status') }}:</label>
<select name="shipping_status" id="shipping_status" class="form-select form-select-sm select2 w-100" style="width:100%">
<option value="">{{ __('lang_v1.all') }}</option>
@foreach($shipping_statuses as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
@endif
@if(empty($only) || in_array('only_subscriptions', $only))
<div class="col-md-3">
<div class="mb-3 pt-md-4">
<div class="form-check mt-2">
<input type="checkbox" name="only_subscriptions" value="1" id="only_subscriptions" class="form-check-input input-icheck">
<label class="form-check-label" for="only_subscriptions">{{ __('lang_v1.subscriptions') }}</label>
</div>
</div>
</div>
@endif
