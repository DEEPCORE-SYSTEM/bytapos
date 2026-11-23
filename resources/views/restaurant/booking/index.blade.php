@extends('layouts.app')
@section('title', __('restaurant.bookings'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">@lang('restaurant.bookings')</h1>
</section>
<section class="app-content">
<div class="row">
@if (count($business_locations) > 1)
<div class="col-12 col-md-6 col-lg-4 mb-3">
<select id="business_location_id" class="form-select form-select-sm select2 w-100">
<option value="">@lang('purchase.business_location')</option>
@foreach ($business_locations as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
@endif
</div>
<br>
<div class="row">
<div class="col-sm-12">
<div class="card card-primary card-outline">
<div class="card-header">
<h3 class="card-title fs-6 fw-semibold mb-0">@lang('restaurant.todays_bookings')</h3>
</div>
<div class="card-body">
<table class="table table-sm table-striped table-hover align-middle" id="todays_bookings_table">
<thead>
<tr>
<th>@lang('contact.customer')</th>
<th>@lang('restaurant.booking_starts')</th>
<th>@lang('restaurant.booking_ends')</th>
<th>@lang('restaurant.table')</th>
<th>@lang('messages.location')</th>
<th>@lang('restaurant.service_staff')</th>
</tr>
</thead>
</table>
</div>
</div>
</div>
</div>
<div class="row">
<div class="col-sm-10">
<div class="card">
<div class="card-body">
<div class="row">
<div class="col-sm-12 text-end">
<button type="button" class="btn btn-primary btn-sm" id="add_new_booking_btn"><i
class="fa fa-plus"></i> @lang('restaurant.add_booking')</button>
</div>
</div>
<div class="row">
<div class="col-sm-12">
<div id="calendar"></div>
</div>
</div>
</div>
</div>
</div>
<div class="col-sm-2">
<div class="card">
<div class="card-body">
<div class="external-event bg-warning text-dark text-center" style="position: relative;">
<small class="d-block fs-6 fw-normal text-body-secondary">@lang('lang_v1.waiting')</small>
</div>
<div class="external-event bg-info text-white text-center" style="position: relative;">
<small class="d-block fs-6 fw-normal text-body-secondary">@lang('restaurant.booked')</small>
</div>
<div class="external-event bg-success text-white text-center" style="position: relative;">
<small class="d-block fs-6 fw-normal text-body-secondary">@lang('restaurant.completed')</small>
</div>
<div class="external-event bg-danger text-white text-center" style="position: relative;">
<small class="d-block fs-6 fw-normal text-body-secondary">@lang('restaurant.cancelled')</small>
</div>
<small class="d-block fs-6 fw-normal text-body-secondary">
<p class="form-text">
<i>@lang('restaurant.click_on_any_booking_to_view_or_change_status')<br><br>
@lang('restaurant.double_click_on_any_day_to_add_new_booking')
</i>
</p>
</small>
</div>
</div>
</div>
</div>
@include('restaurant.booking.create')
</section>
<div class="modal fade contact_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
@include('contact.create', ['quick_add' => true])
</div>
@endsection
@section('javascript')
<script type="text/javascript">
$(document).ready(function() {
clickCount = 0;
$('#calendar').fullCalendar({
header: {
left: 'prev,next today',
center: 'title',
right: 'month,agendaWeek,agendaDay,listWeek'
},
eventLimit: 2,
events: '/bookings',
eventRender: function(event, element) {
var title_html = event.customer_name;
if (event.table) {
title_html += '<br>' + event.table;
}
element.find('.fc-title').html(title_html);
element.attr('data-href', event.url);
element.attr('data-container', '.view_modal');
element.addClass('btn-modal');
},
dayClick: function(date, jsEvent, view) {
clickCount++;
if (clickCount == 2) {
window.showBootstrapModal($('#add_booking_modal'));
$('form#add_booking_form #start_time').data("DateTimePicker").date(date)
.ignoreReadonly(true);
$('form#add_booking_form #end_time').data("DateTimePicker").date(date)
.ignoreReadonly(true);
}
var clickTimer = setInterval(function() {
clickCount = 0;
clearInterval(clickTimer);
}, 500);
}
});
$('#add_booking_modal').on('shown.bs.modal', function(e) {
getLocationTables($('select#booking_location_id').val());
$(this).find('select').each(function() {
if (!($(this).hasClass('select2'))) {
$(this).select2({
dropdownParent: $('#add_booking_modal')
});
}
});
booking_form_validator = $('form#add_booking_form').validate({
submitHandler: function(form) {
var data = $(form).serialize();
$.ajax({
method: "POST",
url: $(form).attr("action"),
dataType: "json",
data: data,
beforeSend: function(xhr) {
__disable_submit_button($(form).find(
'button[type="submit"]'));
},
success: function(result) {
if (result.success == true) {
if (result.send_notification) {
$("div.view_modal").load(result
.notification_url,
function() {
window.showBootstrapModal($(this));
});
}
window.hideBootstrapModal($('div#add_booking_modal'));
toastr.success(result.msg);
reload_calendar();
todays_bookings_table.ajax.reload();
} else {
toastr.error(result.msg);
}
$(form).find('button[type="submit"]').attr(
'disabled', false);
}
});
}
});
});
$('#add_booking_modal').on('hidden.bs.modal', function(e) {
booking_form_validator.destroy();
reset_booking_form();
});
$('form#add_booking_form #start_time').datetimepicker({
format: moment_date_format + ' ' + moment_time_format,
minDate: moment(),
ignoreReadonly: true
});
$('form#add_booking_form #end_time').datetimepicker({
format: moment_date_format + ' ' + moment_time_format,
minDate: moment(),
ignoreReadonly: true,
});
$('.view_modal').on('shown.bs.modal', function(e) {
$('form#edit_booking_form').validate({
submitHandler: function(form) {
var data = $(form).serialize();
$.ajax({
method: "PUT",
url: $(form).attr("action"),
dataType: "json",
data: data,
beforeSend: function(xhr) {
__disable_submit_button($(form).find(
'button[type="submit"]'));
},
success: function(result) {
if (result.success == true) {
window.hideBootstrapModal($('div.view_modal'));
toastr.success(result.msg);
reload_calendar();
todays_bookings_table.ajax.reload();
$(form).find('button[type="submit"]').attr(
'disabled', false);
} else {
toastr.error(result.msg);
}
}
});
}
});
});
todays_bookings_table = $('#todays_bookings_table').DataTable({
processing: true,
serverSide: true,
"ordering": false,
'searching': false,
"pageLength": 10,
dom: 'frtip',
"ajax": {
"url": "/bookings/get-todays-bookings",
"data": function(d) {
d.location_id = $('#business_location_id').val();
}
},
columns: [{
data: 'customer'
},
{
data: 'booking_start',
name: 'booking_start'
},
{
data: 'booking_end',
name: 'booking_end'
},
{
data: 'table'
},
{
data: 'location'
},
{
data: 'waiter'
},
]
});
$('button#add_new_booking_btn').click(function() {
window.showBootstrapModal($('div#add_booking_modal'));
});
});
$(document).on('change', 'select#booking_location_id', function() {
getLocationTables($(this).val());
});
$(document).on('change', 'select#business_location_id', function() {
reload_calendar();
todays_bookings_table.ajax.reload();
});
$(document).on('click', 'button#delete_booking', function() {
swal({
title: LANG.sure,
icon: "warning",
buttons: true,
dangerMode: true,
}).then((willDelete) => {
if (willDelete) {
var href = $(this).data('href');
$.ajax({
method: "DELETE",
url: href,
dataType: "json",
success: function(result) {
if (result.success == true) {
window.hideBootstrapModal($('div.view_modal'));
toastr.success(result.msg);
reload_calendar();
todays_bookings_table.ajax.reload();
} else {
toastr.error(result.msg);
}
}
});
}
});
});
function getLocationTables(location_id) {
$.ajax({
method: "GET",
url: '/modules/data/get-pos-details',
data: {
'location_id': location_id
},
dataType: "html",
success: function(result) {
$('div#restaurant_module_span').html(result);
}
});
}
function reset_booking_form() {
$('select#booking_location_id').val('').change();
$('select#correspondent').val('').change();
$('#booking_note, #start_time, #end_time').val('');
}
function reload_calendar() {
var location_id = '';
if ($('select#business_location_id').val()) {
location_id = $('select#business_location_id').val();
}
var events_source = {
url: '/bookings',
type: 'get',
data: {
'location_id': location_id
}
}
$('#calendar').fullCalendar('removeEventSource', events_source);
$('#calendar').fullCalendar('addEventSource', events_source);
$('#calendar').fullCalendar('refetchEvents');
}
$(document).on('click', '.add_new_customer', function() {
$('.contact_modal')
.find('select#contact_type')
.val('customer')
.closest('div.contact_type_div')
.addClass('d-none');
window.showBootstrapModal($('.contact_modal'));
});
$('form#quick_add_contact')
.submit(function(e) {
e.preventDefault();
})
.validate({
rules: {
contact_id: {
remote: {
url: '/contacts/check-contacts-id',
type: 'post',
data: {
contact_id: function() {
return $('#contact_id').val();
},
hidden_id: function() {
if ($('#hidden_id').length) {
return $('#hidden_id').val();
} else {
return '';
}
},
},
},
},
},
messages: {
contact_id: {
remote: LANG.contact_id_already_exists,
},
},
submitHandler: function(form) {
var data = $(form).serialize();
$.ajax({
method: 'POST',
url: $(form).attr('action'),
dataType: 'json',
data: data,
beforeSend: function(xhr) {
__disable_submit_button($(form).find('button[type="submit"]'));
},
success: function(result) {
if (result.success == true) {
$('select#booking_customer_id').append(
$('<option>', {
value: result.data.id,
text: result.data.name
})
);
$('select#booking_customer_id')
.val(result.data.id)
.trigger('change');
window.hideBootstrapModal($('div.contact_modal'));
toastr.success(result.msg);
} else {
toastr.error(result.msg);
}
},
});
},
});
$('.contact_modal').on('hidden.bs.modal', function() {
$('form#quick_add_contact')
.find('button[type="submit"]')
.removeAttr('disabled');
$('form#quick_add_contact')[0].reset();
});
</script>
@endsection
