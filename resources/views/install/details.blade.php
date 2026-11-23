@extends('layouts.install', ['no_header' => 1])
@section('title', 'POS Installation - Check server')
@section('content')
<div class="container">
<div class="row">
<h3 class="text-center">{{ config('app.name', 'POS') }} Installation <small>Step 2 of 3</small></h3>
<div class="col-md-8 offset-md-2">
<hr/>
@include('install.partials.nav', ['active' => 'app_details'])
<div class="card card-primary card-outline active">
<div class="card-body">
@if(session('error'))
<div class="alert alert-danger">
{!! session('error') !!}
</div>
@endif
@if ($errors->any())
<div class="alert alert-danger">
<ul>
@foreach ($errors->all() as $error)
<li>{{ $error }}</li>
@endforeach
</ul>
</div>
@endif
<form class="form" id="details_form" method="post"
action="{{route('install.postDetails')}}">
{{ csrf_field() }}
<h4>Application Details</h4>
<hr/>
<div class="col-md-6">
<div class="mb-3">
<label for="app_name" class="form-label">Application Name:*</label>
<input type="text" class="form-control" name="APP_NAME" id="app_name" placeholder="Bytahex POS" required>
</div>
</div>
<div class="col-md-6">
<div class="mb-3">
<label for="app_title" class="form-label">Application Title:</label>
<input type="text" name="APP_TITLE" class="form-control" id="app_title">
</div>
</div>
<h4> License Details <small class="text-danger">Make sure to provide correct information from Envato/codecanyon</small></h4>
<hr/>
<div class="col-md-4">
<div class="mb-3">
<label for="envato_purchase_code" class="form-label">Envato Purchase Code:*</label>
<input type="password" name="ENVATO_PURCHASE_CODE" required class="form-control" value="NullJungle" id="envato_purchase_code">
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<label for="envato_username" class="form-label">Envato Username:*</label>
<input type="text" name="ENVATO_USERNAME" required class="form-control" value="NullJungle" id="envato_username">
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<label for="envato_email" class="form-label">Your Email:</label>
<input type="email" name="ENVATO_EMAIL" class="form-control" id="envato_email" value="NullJungle@gmail.com" placeholder="optional">
<p class="form-text">For Newsletter & support</p>
</div>
</div>
@if($activation_key)
<div class="col-md-6">
<div class="mb-3">
<label for="envato_purchase_code" class="form-label">Activation Licence Code:*</label>
<input type="password" name="MAC_LICENCE_CODE" required class="form-control" id="activation_licence_code">
</div>
</div>
@endif
<div class="clearfix"></div>
<h4> Database Details <small>Make sure to provide correct information</small></h4>
<hr/>
<div class="col-md-4">
<div class="mb-3">
<label for="db_host" class="form-label">Database Host:*</label>
<input type="text" class="form-control" id="db_host" name="DB_HOST" required placeholder="localhost / 127.0.0.1">
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<label for="db_port" class="form-label">Database Port:*</label>
<input type="text" class="form-control" id="db_port" name="DB_PORT" required value="3306">
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<label for="db_database" class="form-label">Database Name:*</label>
<input type="text" class="form-control" id="db_database" name="DB_DATABASE" required>
</div>
</div>
<div class="col-md-6">
<div class="mb-3">
<label for="db_username" class="form-label">Database Username:*</label>
<input type="text" class="form-control" id="db_username" name="DB_USERNAME" required>
</div>
</div>
<div class="col-md-6">
<div class="mb-3">
<label for="db_password" class="form-label">Database Password:*</label>
<input type="password" class="form-control" id="db_password" name="DB_PASSWORD" required>
</div>
</div>
<div class="clearfix"></div>
<h4>Email Configuration<small> Use for sending mails</small></h4>
<hr/>
<div class="col-md-6">
<div class="mb-3">
<label for="MAIL_DRIVER" class="form-label">Send mails using:*</label>
<select class="form-select" name="MAIL_DRIVER" id="MAIL_DRIVER">
<option value="sendmail">PHP Mail</option>
<option value="smtp">SMTP</option>
</select>
</div>
</div>
<div class="clearfix"></div>
<div class="col-md-6">
<div class="mb-3">
<label for="MAIL_FROM_ADDRESS" class="form-label">Default from address:*</label>
<input type="email" class="form-control" id="MAIL_FROM_ADDRESS" name="MAIL_FROM_ADDRESS" placeholder="hello@Bytahexpos.com" required>
</div>
</div>
<div class="col-md-6">
<div class="mb-3">
<label for="MAIL_FROM_NAME" class="form-label">Default from name:</label>
<input type="text" class="form-control" id="MAIL_FROM_NAME" name="MAIL_FROM_NAME" placeholder="Bytahex POS (Optional)">
</div>
</div>
<div class="col-md-4 smtp d-none">
<div class="mb-3">
<label for="MAIL_HOST" class="form-label">SMTP Host:*</label>
<input type="text" class="form-control smtp_input" id="MAIL_HOST" name="MAIL_HOST" required disabled>
</div>
</div>
<div class="col-md-4 smtp d-none">
<div class="mb-3">
<label for="MAIL_PORT" class="form-label">SMTP Mail Port:*</label>
<input type="text" class="form-control smtp_input" id="MAIL_PORT" name="MAIL_PORT" required disabled>
</div>
</div>
<div class="col-md-4 smtp d-none">
<div class="mb-3">
<label for="MAIL_ENCRYPTION" class="form-label">SMTP Mail Encryption:*</label>
<input type="text" class="form-control smtp_input" id="MAIL_ENCRYPTION" name="MAIL_ENCRYPTION" required disabled placeholder="tls or ssl">
</div>
</div>
<div class="col-md-6 smtp d-none">
<div class="mb-3">
<label for="MAIL_USERNAME" class="form-label">SMTP Username:*</label>
<input type="text" class="form-control smtp_input" id="MAIL_USERNAME" name="MAIL_USERNAME" required disabled>
</div>
</div>
<div class="col-md-6 smtp d-none">
<div class="mb-3">
<label for="MAIL_PASSWORD" class="form-label">SMTP Password:*</label>
<input type="password" class="form-control smtp_input" id="MAIL_PASSWORD" name="MAIL_PASSWORD" required disabled>
</div>
</div>
<hr/>
<div class="col-md-12">
<a href="{{route('install.index')}}" class="btn btn-outline-secondary float-start back_button" tabindex="-1">Back</a>
<button type="submit" id="install_button" class="btn btn-primary float-end">Install</button>
</div>
<div class="col-md-12 text-center text-danger install_msg d-none">
<strong>Installation in progress, Please do not refresh, go back or close the browser.</strong>
</div>
</form>
</div>
</div>
</div>
</div>
</div>
@endsection
@section('javascript')
<script type="text/javascript">
$(document).ready(function(){
$('select#MAIL_DRIVER').change(function(){
var driver = $(this).val();
if(driver == 'smtp'){
$('div.smtp').removeClass('d-none');
$('input.smtp_input').prop('disabled', false);
} else {
$('div.smtp').addClass('d-none');
$('input.smtp_input').attr('disabled', true);
}
})
$('form#details_form').submit(function(){
$('button#install_button').attr('disabled', true).text('Installing...');
$('div.install_msg').removeClass('d-none');
$('.back_button').hide();
});
})
</script>
@endsection
