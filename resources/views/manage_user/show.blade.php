@extends('layouts.app')
@section('title', __( 'lang_v1.view_user' ))
@section('content')
<section class="app-content">
<div class="row">
<div class="col-md-4">
<h3 class="fs-5 fw-semibold">@lang( 'lang_v1.view_user' )</h3>
</div>
<div class="col-md-4 col-12 mt-3 float-end">
<select name="user_id" id="user_id" class="form-select form-select-sm select2 w-100">
@foreach($users as $key => $value)
<option value="{{ $key }}" {{ $key == $user->id ? 'selected' : '' }}>{{ $value }}</option>
@endforeach
</select>
</div>
</div>
<br>
<div class="row">
<div class="col-md-3">
<div class="card card-primary card-outline">
<div class="card-body box-profile">
@php
if(isset($user->media->display_url)) {
$img_src = $user->media->display_url;
} else {
$img_src = 'https://ui-avatars.com/api/?name='.$user->first_name;
}
@endphp
<img class="profile-user-img img-fluid rounded-circle" src="{{$img_src}}"
alt="User profile picture">
<h3 class="profile-username text-center fs-5 fw-semibold">
{{$user->user_full_name}}
</h3>
<p class="text-muted text-center" title="@lang('user.role')">
{{$user->role_name}}
</p>
<ul class="list-group list-group-unbordered">
<li class="list-group-item">
<b>@lang( 'business.username' )</b>
<a class="float-end">{{$user->username}}</a>
</li>
<li class="list-group-item">
<b>@lang( 'business.email' )</b>
<a class="float-end">{{$user->email}}</a>
</li>
<li class="list-group-item">
<b>{{ __('lang_v1.status_for_user') }}</b>
@if($user->status == 'active')
<span class="badge text-bg-success float-end">
@lang('business.is_active')
</span>
@else
<span class="badge text-bg-danger float-end">
@lang('lang_v1.inactive')
</span>
@endif
</li>
</ul>
@can('user.update')
<a href="{{action('ManageUserController@edit', [$user->id])}}" class="btn btn-sm btn-primary w-100">
<i class="fas fa-edit"></i>
@lang("messages.edit")
</a>
@endcan
</div>
</div>
</div>
<div class="col-md-9">
<div class="border rounded bg-body mb-3 overflow-hidden">
<ul class="nav nav-tabs px-3 pt-2 bg-body-tertiary nav-justified">
<li class="nav-item">
<a href="#user_info_tab" data-bs-toggle="tab" aria-expanded="true" class="nav-link active"><i class="fas fa-user"
aria-hidden="true"></i> @lang( 'lang_v1.user_info')</a>
</li>
<li class="nav-item">
<a href="#documents_and_notes_tab" data-bs-toggle="tab" aria-expanded="true" class="nav-link"><i
class="fas fa-paperclip" aria-hidden="true"></i>
@lang('lang_v1.documents_and_notes')</a>
</li>
<li class="nav-item">
<a href="#activities_tab" data-bs-toggle="tab" aria-expanded="true" class="nav-link"><i class="fas fa-pen-square"
aria-hidden="true"></i> @lang('lang_v1.activities')</a>
</li>
</ul>
<div class="tab-content p-3">
<div class="tab-pane active" id="user_info_tab">
<div class="row">
<div class="col-md-12">
<div class="col-md-6">
<p><strong>@lang( 'lang_v1.cmmsn_percent' ): </strong> {{$user->cmmsn_percent}}%</p>
</div>
<div class="col-md-6">
@php
$selected_contacts = ''
@endphp
@if(count($user->contactAccess))
@php
$selected_contacts_array = [];
@endphp
@foreach($user->contactAccess as $contact)
@php
$selected_contacts_array[] = $contact->name;
@endphp
@endforeach
@php
$selected_contacts = implode(', ', $selected_contacts_array);
@endphp
@else
@php
$selected_contacts = __('lang_v1.all');
@endphp
@endif
<p>
<strong>@lang( 'lang_v1.allowed_contacts' ): </strong>
{{$selected_contacts}}
</p>
</div>
</div>
</div>
@include('user.show_details')
</div>
<div class="tab-pane" id="documents_and_notes_tab">
<input type="hidden" name="notable_id" id="notable_id" value="{{$user->id}}">
<input type="hidden" name="notable_type" id="notable_type" value="App\Models\User">
<div class="document_note_body">
</div>
</div>
<div class="tab-pane" id="activities_tab">
<div class="row">
<div class="col-md-12">
@include('activity_log.activities')
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</section>
@endsection
@section('javascript')
@include('documents_and_notes.document_and_note_js')
<script type="text/javascript">
$(document).ready(function() {
$('#user_id').change(function() {
if ($(this).val()) {
window.location = "{{url('/users')}}/" + $(this).val();
}
});
});
</script>
@endsection
