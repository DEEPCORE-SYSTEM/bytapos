<div class="modal fade" id="add_booking_modal" tabindex="-1" role="dialog"
aria-labelledby="gridSystemModalLabel">
<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('Restaurant\\BookingController@store') }}" method="POST" id="add_booking_form">
@csrf
<div class="modal-header">
<h4 class="modal-title fs-5">@lang( 'restaurant.add_booking' )</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
@if(count($business_locations) == 1)
@php
$default_location = current(array_keys($business_locations->toArray()))
@endphp
@else
@php $default_location = null; @endphp
@endif
<div class="row">
<div class="col-sm-12">
<div class="mb-3">
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-map-marker"></i>
</span>
</span>
<select name="location_id" class="form-select form-select-sm" id="booking_location_id" required>
<option value="" disabled selected>{{ __('purchase.business_location') }}</option>
@foreach($business_locations as $id => $location)
<option value="{{ $id }}" {{ $default_location == $id ? 'selected' : '' }}>{{ $location }}</option>
@endforeach
</select>
</div>
</div>
</div>
<div class="clearfix"></div>
<div class="col-sm-6">
<div class="mb-3">
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-user"></i>
</span>
<select name="contact_id" class="form-select form-select-sm" id="booking_customer_id" required>
<option value="" disabled selected>{{ __('contact.customer') }}</option>
@foreach($customers as $id => $customer)
<option value="{{ $id }}">{{ $customer }}</option>
@endforeach
</select>
<button type="button" class="btn btn-sm btn-outline-secondary bg-white add_new_customer" data-name="" @if(!auth()->user()->can('customer.create')) disabled @endif><i class="fa fa-plus-circle text-primary fa-lg"></i></button>
</div>
</div>
</div>
<div class="col-sm-6">
<div class="mb-3">
<div class="input-group input-group-sm">
<span class="input-group-text">
<i class="fa fa-user"></i>
</span>
<select name="correspondent" class="form-select form-select-sm" id="correspondent">
<option value="" disabled selected>{{ __('restaurant.select_correspondent') }}</option>
@foreach($correspondents as $id => $correspondent)
<option value="{{ $id }}">{{ $correspondent }}</option>
@endforeach
</select>
</div>
</div>
</div>
<div class="clearfix"></div>
<div id="restaurant_module_span"></div>
<div class="clearfix"></div>
<div class="col-sm-6">
<div class="mb-3">
<label for="start_time" class="form-label">@lang('restaurant.start_time') *</label>
<div class="input-group input-group-sm date">
<span class="input-group-text">
<span class="fas fa-calendar-alt"></span>
</span>
<input type="text" name="booking_start" id="start_time" class="form-control form-control-sm" placeholder="@lang('restaurant.start_time')" required readonly>
</div>
</div>
</div>
<div class="col-sm-6">
<div class="mb-3">
<label for="status" class="form-label">@lang('restaurant.end_time') *</label>
<div class="input-group input-group-sm date">
<span class="input-group-text">
<span class="fas fa-calendar-alt"></span>
</span>
<input type="text" name="booking_end" value="{{ old('booking_end') }}" class="form-control form-control-sm" placeholder="@lang('restaurant.end_time')" required id="end_time" readonly>
</div>
</div>
</div>
<div class="clearfix"></div>
<div class="col-sm-12">
<div class="mb-3">
<label for="booking_note" class="form-label">@lang('restaurant.customer_note')</label>
<textarea name="booking_note" id="booking_note" class="form-control form-control-sm" placeholder="@lang('restaurant.customer_note')" rows="3">{{ old('booking_note') }}</textarea>
</div>
</div>
@can('send_notification')
<div class="col-sm-12">
<div class="mb-3">
<div class="form-check">
<input type="checkbox" name="send_notification" value="1" id="send_notification" class="form-check-input input-icheck" checked>
<label for="send_notification" class="form-check-label">@lang('restaurant.send_notification_to_customer')</label>
</div>
</div>
</div>
@endcan
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">@lang( 'messages.save' )</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang( 'messages.close' )</button>
</div>
</form>
</div>
</div>
</div>
