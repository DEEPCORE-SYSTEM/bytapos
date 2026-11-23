<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('CustomerGroupController@update', [$customer_group->id]) }}" method="POST"
id="customer_group_edit_form">
@csrf
@method('PUT')
<div class="modal-header">
<h5 class="modal-title">@lang('lang_v1.edit_customer_group')</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="mb-3">
<label for="name" class="form-label">@lang('lang_v1.customer_group_name'):</label>
<input type="text" name="name" id="name" class="form-control form-control-sm" required
placeholder="@lang('lang_v1.customer_group_name')" value="{{ $customer_group->name }}">
</div>
<div class="mb-3">
<label for="price_calculation_type" class="form-label">@lang('lang_v1.price_calculation_type'):</label>
<select name="price_calculation_type" id="price_calculation_type" class="form-select form-select-sm">
<option value="percentage"
{{ $customer_group->price_calculation_type == 'percentage' ? 'selected' : '' }}>
@lang('lang_v1.percentage')
</option>
<option value="selling_price_group"
{{ $customer_group->price_calculation_type == 'selling_price_group' ? 'selected' : '' }}>
@lang('lang_v1.selling_price_group')
</option>
</select>
</div>
<div
class="mb-3 percentage-field {{ $customer_group->price_calculation_type != 'percentage' ? 'd-none' : '' }}">
<label for="amount" class="form-label">@lang('lang_v1.calculation_percentage'):</label>
@show_tooltip(__('lang_v1.tooltip_calculation_percentage'))
<input type="text" name="amount" id="amount" class="form-control form-control-sm input_number"
placeholder="@lang('lang_v1.calculation_percentage')"
value="{{ num_format($customer_group->amount) }}">
</div>
<div
class="mb-3 selling_price_group-field {{ $customer_group->price_calculation_type != 'selling_price_group' ? 'd-none' : '' }}">
<label for="selling_price_group_id" class="form-label">@lang('lang_v1.selling_price_group'):</label>
<select name="selling_price_group_id" id="selling_price_group_id" class="form-select form-select-sm">
@foreach ($price_groups as $id => $group)
<option value="{{ $id }}"
{{ $customer_group->selling_price_group_id == $id ? 'selected' : '' }}>
{{ $group }}
</option>
@endforeach
</select>
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">@lang('messages.update')</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
</div>
</form>
</div>
</div>
