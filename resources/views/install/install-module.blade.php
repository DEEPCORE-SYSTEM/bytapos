@extends('layouts.install')
@section('title', 'Installation')
@section('content')
<div class="container">
<div class="row">
<div class="col-md-8 offset-md-2">
<br/><br/>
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
action="{{$action_url}}">
{{ csrf_field() }}
<h4> License Details <small class="text-danger">Make sure to provide correct licensing information</small></h4>
<hr/>
<div class="col-md-4">
<div class="mb-3">
<label for="license_code" class="form-label">License Code:*</label>
<input type="text" name="license_code" required class="form-control" id="license_code">
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<label for="login_username" class="form-label">Login Username:*</label>
<input type="text" name="login_username" required class="form-control" id="login_username">
</div>
</div>
<div class="col-md-4">
<div class="mb-3">
<label for="envato_email" class="form-label">Your Email:</label>
<input type="email" name="ENVATO_EMAIL" class="form-control" id="envato_email" placeholder="optional">
<p class="form-text">For Newsletter & support</p>
</div>
</div>
<div class="col-md-12">
<button type="submit" id="install_button" class="btn btn-primary float-end">I Agree, Install</button>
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
$('form#details_form').submit(function(){
$('button#install_button').attr('disabled', true).text('Installing...');
$('div.install_msg').removeClass('d-none');
$('.back_button').hide();
});
})
</script>
@endsection
