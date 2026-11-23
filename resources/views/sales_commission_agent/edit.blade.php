<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('SalesCommissionAgentController@update', [$user->id]) }}" method="POST" id="sale_commission_agent_form">
@csrf
@method('PUT')
<div class="modal-header">
<h5 class="modal-title">@lang('lang_v1.edit_sales_commission_agent')</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="row g-3">
<div class="col-md-2">
<div>
<label for="surname" class="form-label">@lang('business.prefix'):</label>
<input type="text" name="surname" id="surname" class="form-control form-control-sm" placeholder="@lang('business.prefix_placeholder')" value="{{ $user->surname }}">
</div>
</div>
<div class="col-md-5">
<div>
<label for="first_name" class="form-label">@lang('business.first_name'):</label>
<input type="text" name="first_name" id="first_name" class="form-control form-control-sm" required placeholder="@lang('business.first_name')" value="{{ $user->first_name }}">
</div>
</div>
<div class="col-md-5">
<div>
<label for="last_name" class="form-label">@lang('business.last_name'):</label>
<input type="text" name="last_name" id="last_name" class="form-control form-control-sm" placeholder="@lang('business.last_name')" value="{{ $user->last_name }}">
</div>
</div>
<div class="col-md-6">
<div>
<label for="email" class="form-label">@lang('business.email'):</label>
<input type="email" name="email" id="email" class="form-control form-control-sm" placeholder="@lang('business.email')" value="{{ $user->email }}">
</div>
</div>
<div class="col-md-6">
<div>
<label for="contact_no" class="form-label">@lang('lang_v1.contact_no'):</label>
<input type="text" name="contact_no" id="contact_no" class="form-control form-control-sm" placeholder="@lang('lang_v1.contact_no')" value="{{ $user->contact_no }}">
</div>
</div>
<div class="col-md-12">
<div>
<label for="address" class="form-label">@lang('business.address'):</label>
<textarea name="address" id="address" class="form-control form-control-sm" placeholder="@lang('business.address')" rows="3">{{ $user->address }}</textarea>
</div>
</div>
<div class="col-md-6">
<div>
<label for="cmmsn_percent" class="form-label">@lang('lang_v1.cmmsn_percent'):</label>
<input type="text" name="cmmsn_percent" id="cmmsn_percent" class="form-control form-control-sm input_number" placeholder="@lang('lang_v1.cmmsn_percent')" required value="{{ num_format($user->cmmsn_percent) }}">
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
