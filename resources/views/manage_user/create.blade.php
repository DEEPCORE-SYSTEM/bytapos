@extends('layouts.app')
@section('title', __( 'user.add_user' ))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">@lang( 'user.add_user' )</h1>
</section>
<section class="app-content">
<form action="{{ action('ManageUserController@store') }}" method="POST" id="user_add_form">
@csrf
<div class="row">
<div class="col-md-12">
@component('components.widget', ['body_class' => 'row gx-3 gy-2'])
<div class="col-md-2">
<div class="mb-3">
<label for="surname" class="form-label">{{ __('business.prefix') }}:</label>
<input type="text" id="surname" name="surname" class="form-control form-control-sm"
placeholder="{{ __('business.prefix_placeholder') }}">
</div>
</div>
<div class="col-md-5">
<div class="mb-3">
<label for="first_name" class="form-label">{{ __('business.first_name') }}:*</label>
<input type="text" id="first_name" name="first_name" class="form-control form-control-sm" required
placeholder="{{ __('business.first_name') }}" autocomplete="given-name">
</div>
</div>
<div class="col-md-5">
<div class="mb-3">
<label for="last_name" class="form-label">{{ __('business.last_name') }}:</label>
<input type="text" id="last_name" name="last_name" class="form-control form-control-sm"
placeholder="{{ __('business.last_name') }}">
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<label for="email" class="form-label">{{ __('business.email') }}:*</label>
<input type="email" id="email" name="email" class="form-control form-control-sm" required
placeholder="{{ __('business.email') }}" autocomplete="email">
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<div class="form-check">
<br />
<input type="checkbox" name="is_active" id="is_active" value="active" class="input-icheck form-check-input status" checked>
<label class="form-check-label" for="is_active">{{ __('lang_v1.status_for_user') }}</label>
@show_tooltip(__('lang_v1.tooltip_enable_user_active'))
</div>
</div>
</div>
@endcomponent
</div>
<div class="col-md-12">
@component('components.widget', ['title' => __('lang_v1.roles_and_permissions'), 'body_class' => 'row gx-3 gy-2'])
<div class="col-md-4">
<div class="mb-3">
<div class="form-check">
<input type="checkbox" name="allow_login" value="1" class="input-icheck form-check-input"
id="allow_login" checked>
<label class="form-check-label" for="allow_login">{{ __( 'lang_v1.allow_login' ) }}</label>
</div>
</div>
</div>
<div class="col-12 user_auth_fields">
<div class="row gx-3 gy-2">
<div class="col-md-4">
<div class="mb-3">
<label for="username" class="form-label">{{ __('business.username') }}:</label>
@if(!empty($username_ext))
<div class="input-group input-group-sm">
<input type="text" id="username" name="username" class="form-control form-control-sm"
placeholder="{{ __('business.username') }}" autocomplete="username">
<span class="input-group-text">{{$username_ext}}</span>
</div>
<p class="form-text" id="show_username"></p>
@else
<input type="text" id="username" name="username" class="form-control form-control-sm"
placeholder="{{ __('business.username') }}" autocomplete="username">
@endif
<p class="form-text">@lang('lang_v1.username_help')</p>
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<label for="password" class="form-label">{{ __('business.password') }}:*</label>
<input type="password" id="password" name="password" class="form-control form-control-sm" required
placeholder="{{ __('business.password') }}" autocomplete="new-password">
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<label for="confirm_password" class="form-label">{{ __('business.confirm_password') }}:*</label>
<input type="password" id="confirm_password" name="confirm_password" class="form-control form-control-sm"
required placeholder="{{ __('business.confirm_password') }}" autocomplete="new-password">
</div>
</div>
</div>
</div>
<div class="col-md-6">
<div class="mb-3">
<label for="role" class="form-label">{{ __('user.role') }}:*</label>
@show_tooltip(__('lang_v1.admin_role_location_permission_help'))
<select name="role" id="role" class="form-select form-select-sm select2 w-100" required>
@foreach ($roles as $key => $value)
<option value="{{ $key }}">{{ $value }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-3">
<h4 class="fs-6 fw-semibold">@lang( 'role.access_locations' ) @show_tooltip(__('tooltip.access_locations_permission'))</h4>
</div>
<div class="col-md-9">
<div class="col-md-12">
<div class="form-check">
<input type="checkbox" name="access_all_locations" value="access_all_locations"
class="input-icheck form-check-input" id="access_all_locations" checked>
<label class="form-check-label" for="access_all_locations">{{ __( 'role.all_locations' ) }}</label>
@show_tooltip(__('tooltip.all_location_permission'))
</div>
</div>
@foreach($locations as $location)
<div class="col-md-12">
<div class="form-check">
<input type="checkbox" name="location_permissions[]" id="location_{{ $location->id }}"
value="location.{{ $location->id }}" class="input-icheck form-check-input">
<label class="form-check-label" for="location_{{ $location->id }}">{{ $location->name }} @if(!empty($location->location_id))({{ $location->location_id}}) @endif</label>
</div>
</div>
@endforeach
</div>
@include('manage_user.partials.stock_view_permissions')
@endcomponent
</div>
<div class="col-md-12">
@component('components.widget', ['title' => __('sale.sells'), 'body_class' => 'row gx-3 gy-2'])
<div class="col-md-4">
<div class="mb-3">
<label for="cmmsn_percent" class="form-label">{{ __('lang_v1.cmmsn_percent') }}:</label>
@show_tooltip(__('lang_v1.commsn_percent_help'))
<input type="text" id="cmmsn_percent" name="cmmsn_percent" class="form-control form-control-sm input_number"
placeholder="{{ __('lang_v1.cmmsn_percent') }}">
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<label for="max_sales_discount_percent" class="form-label">{{ __('lang_v1.max_sales_discount_percent') }}:</label>
@show_tooltip(__('lang_v1.max_sales_discount_percent_help'))
<input type="text" id="max_sales_discount_percent" name="max_sales_discount_percent"
class="form-control form-control-sm input_number"
placeholder="{{ __('lang_v1.max_sales_discount_percent') }}">
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<div class="form-check">
<br />
<label class="form-check-label">
<input type="checkbox" name="selected_contacts" value="1" class="input-icheck form-check-input"
id="selected_contacts">
{{ __( 'lang_v1.allow_selected_contacts' ) }}
</label>
@show_tooltip(__('lang_v1.allow_selected_contacts_tooltip'))
</div>
</div>
</div>
<div class="col-sm-4 d-none selected_contacts_div">
<div class="mb-3">
<label for="user_allowed_contacts" class="form-label">{{ __('lang_v1.selected_contacts') }}:</label>
<div class="mb-3">
<select name="selected_contact_ids[]" class="form-select form-select-sm select2 w-100" multiple
style="width: 100%;" id="user_allowed_contacts">
</select>
</div>
</div>
</div>
@endcomponent
</div>
</div>
@include('user.edit_profile_form_part')
@if(!empty($form_partials))
@foreach($form_partials as $partial)
{!! $partial !!}
@endforeach
@endif
<div class="row">
<div class="col-md-12 text-center">
<button type="submit" class="btn btn-primary btn-sm" id="submit_user_button">@lang( 'messages.save'
)</button>
</div>
</div>
</form>
</section>
@stop
@section('javascript')
<script type="text/javascript">
$(document).ready(function() {
$('#selected_contacts').on('change', function() {
$('div.selected_contacts_div').toggleClass('d-none', !this.checked);
});
$('#allow_login').on('change', function() {
$('div.user_auth_fields').toggleClass('d-none', !this.checked);
});
$('#user_allowed_contacts').select2({
ajax: {
url: '/contacts/customers',
dataType: 'json',
delay: 250,
data: function(params) {
return {
q: params.term,
page: params.page,
all_contact: true
};
},
processResults: function(data) {
return {
results: data,
};
},
},
templateResult: function(data) {
var template = '';
if (data.supplier_business_name) {
template += data.supplier_business_name + "<br>";
}
template += data.text + "<br>" + LANG.mobile + ": " + data.mobile;
return template;
},
minimumInputLength: 1,
escapeMarkup: function(markup) {
return markup;
},
});
});
$('form#user_add_form').validate({
rules: {
first_name: {
required: true,
},
role: {
required: true,
},
email: {
email: true,
remote: {
url: "{{ action('BusinessController@postCheckEmail') }}",
type: "post",
data: {
email: function() {
return $("#email").val();
}
}
}
},
password: {
required: true,
minlength: 8,
strongPassword: true
},
confirm_password: {
equalTo: "#password"
},
username: {
minlength: 5,
remote: {
url: "{{ action('BusinessController@postCheckUsername') }}",
type: "post",
data: {
username: function() {
return $("#username").val();
},
username_ext: "{{ $username_ext ?? '' }}"
}
}
}
},
messages: {
password: {
minlength: 'Usa al menos 8 caracteres, una mayuscula, una minuscula, un numero y un simbolo.',
},
confirm_password: {
equalTo: 'Las contrasenas no coinciden.'
},
username: {
remote: 'Este nombre de usuario no es valido o ya esta registrado.'
},
email: {
remote: '{{ __("validation.unique", ["attribute" => __("business.email")]) }}'
}
}
});
$('#username').change(function() {
if ($('#show_username').length > 0) {
if ($(this).val().trim() != '') {
$('#show_username').html("{{__('lang_v1.your_username_will_be')}}: <b>" + $(this).val() +
"{{$username_ext}}</b>");
} else {
$('#show_username').html('');
}
}
});
</script>
@endsection
