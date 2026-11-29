@extends('layouts.install', ['no_header' => 1])
@section('title', 'POS Installation - Update')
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
action="{{route('install.update')}}">
{{ csrf_field() }}
<p>Se actualizará la base de datos a la nueva versión de BytaPOS. Haga un respaldo antes de continuar.</p>
<div class="col-md-12">
<button type="submit" id="install_button" class="btn btn-primary float-end">I Agree, Update</button>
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
