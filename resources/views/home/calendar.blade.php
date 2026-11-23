@extends('layouts.app')
@section('title', __('lang_v1.calendar'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">@lang( 'lang_v1.calendar' )</h1>
</section>
<section class="app-content">
<div class="row">
<div class="col-sm-3">
<div class="card">
<div class="card-body">
<div class="row">
@if(!empty($users))
<div class="col-md-12">
<div class="mb-3">
<label for="user_id" class="form-label">{{ __('role.user') }}:</label>
<select name="user_id" id="user_id" class="form-select form-select-sm select2 w-100">
<option value="">{{ __('messages.please_select') }}</option>
@foreach($users as $id => $name)
<option value="{{ $id }}" {{ auth()->user()->id == $id ? 'selected' : '' }}>
{{ $name }}</option>
@endforeach
</select>
</div>
</div>
@endif
<div class="col-md-12">
<div class="mb-3">
<label for="location_id" class="form-label">{{ __('sale.location') }}:</label>
<select name="location_id" id="location_id" class="form-select form-select-sm select2 w-100">
<option value="">{{ __('messages.please_select') }}</option>
@foreach($all_locations as $id => $name)
<option value="{{ $id }}">{{ $name }}</option>
@endforeach
</select>
</div>
</div>
<div class="clearfix"></div>
@foreach($event_types as $key => $value)
<div class="col-md-12">
<div class="mb-3 form-check">
<input type="checkbox" name="events[]" id="calendar_event_{{ $key }}" value="{{ $key }}"
class="form-check-input input-icheck event_check" checked>
<label class="form-check-label" for="calendar_event_{{ $key }}">
<span style="color: {{ $value['color'] }}">{{ $value['label'] }}</span>
</label>
</div>
</div>
@endforeach
@if(Module::has('Essentials'))
<div class="col-md-12">
<button type="button" class="btn btn-sm btn-success btn-modal"
data-href="{{action('\Modules\Essentials\Http\Controllers\ToDoController@create')}}?from_calendar=true"
data-container="#task_modal">
<i class="fa fa-plus"></i> @lang( 'essentials::lang.add_to_do' )
</button>
</div>
@endif
</div>
</div>
</div>
</div>
<div class="col-sm-9">
<div class="card">
<div class="card-body">
<div class="row">
<div class="col-sm-12">
<div id="calendar"></div>
</div>
</div>
</div>
</div>
</div>
</div>
</section>
@endsection
@section('javascript')
<script type="text/javascript">
$(document).ready(function(){
var events = [];
$.each($("input[name='events']:checked"), function(){
events.push($(this).val());
});
$('#calendar').fullCalendar({
header: {
left: 'prev,next,today',
center: 'title',
right: 'month,agendaWeek,agendaDay,listWeek'
},
contentHeight: 'auto',
eventLimit: 2,
eventSources: [
{
url: '/calendar',
type: 'get',
data: {
events: events
}
}
] ,
eventRender: function (event, element) {
if (event.title_html) {
element.find('.fc-title').html(event.title_html);
}
if (event.event_url) {
element.attr('href', event.event_url);
}
}
});
});
$(document).on('change', '#user_id, #location_id', function(){
reload_calendar();
});
$(document).on('change', '.event_check', function(){
reload_calendar();
})
function reload_calendar(){
data = [];
if($('select#location_id').length) {
data.location_id = $('select#location_id').val();
}
if($('select#user_id').length) {
data.user_id = $('select#user_id').val();
}
var events = [];
$.each($("input[name='events']:checked"), function(){
events.push($(this).val());
});
data.events = events;
var events_source = {
url: '/calendar',
type: 'get',
data: data
}
$('#calendar').fullCalendar( 'removeEventSource', events_source);
$('#calendar').fullCalendar( 'addEventSource', events_source);
}
</script>
@endsection
