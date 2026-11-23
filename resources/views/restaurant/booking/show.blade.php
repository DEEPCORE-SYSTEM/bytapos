<div class="modal-dialog" role="document">
<div class="modal-content">
<div class="modal-header">
<h4 class="modal-title fs-5">@lang( 'restaurant.booking_details' )</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="row">
<div class="col-sm-6">
<strong>@lang('contact.customer'):</strong> {{ $booking->customer->name }}<br>
<strong>@lang('restaurant.service_staff'):</strong> {{ $booking->waiter->user_full_name ?? '--' }}<br>
<strong>@lang('restaurant.correspondent'):</strong> {{ $booking->correspondent->user_full_name ?? '--' }}<br>
@if(!empty($booking->booking_note))
<strong>@lang('restaurant.customer_note'):</strong> {{ $booking->booking_note }}
@endif
</div>
<div class="col-sm-6">
<strong>@lang('messages.location'):</strong> {{ $booking->location->name }}<br>
<strong>@lang('restaurant.table'):</strong> {{ $booking->table->name ?? '--' }}<br>
<strong>@lang('restaurant.booking_starts'):</strong> {{ $booking_start }}<br>
<strong>@lang('restaurant.booking_ends'):</strong> {{ $booking_end }}
</div>
</div>
<br>
<hr>
@can('send_notification')
<div class="row">
<div class="col-sm-12">
<button type="button" class="btn btn-sm btn-info btn-modal float-end" data-href="{{action('NotificationController@getTemplate', ['transaction_id' => $booking->id,'template_for' => 'new_booking'])}}" data-container=".view_modal">@lang('restaurant.send_notification_to_customer')</button>
</div>
</div>
<br>
@endcan
<div class="row">
<div class="col-sm-9">
<form action="{{ action('Restaurant\BookingController@update', [$booking->id]) }}" method="POST" id="edit_booking_form">
@method('PUT')
@csrf
<div class="input-group input-group-sm">
<select name="booking_status" class="form-select form-select-sm" required>
<option value="" disabled>{{ __('restaurant.change_booking_status') }}</option>
@foreach($booking_statuses as $key => $status)
<option value="{{ $key }}" {{ $booking->booking_status == $key ? 'selected' : '' }}>{{ $status }}</option>
@endforeach
</select>
<button type="submit" class="btn btn-sm btn-primary">{{ __('messages.update') }}</button>
</div>
</form>
</div>
<div class="col-sm-3 text-center">
<button type="button" class="btn btn-sm btn-danger" id="delete_booking" data-href="{{action('Restaurant\BookingController@destroy', [$booking->id])}}">@lang('restaurant.delete_booking')</button>
</div>
</div>
<br>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang( 'messages.close' )</button>
</div>
</div>
</div>
