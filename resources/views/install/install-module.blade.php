@extends('layouts.install')
@section('title', 'Instalación de módulo')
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
<div class="alert alert-info">
El módulo se habilita según la <strong>licencia Bytahex</strong> de esta instalación.
Si no está incluido en su plan, contacte a Bytahex. Puede revisar su licencia en <a href="{{ route('license.show') }}">Licencia</a>.
</div>
<div class="col-md-12">
<button type="submit" id="install_button" class="btn btn-primary float-end">Acepto, instalar</button>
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
$('button#install_button').attr('disabled', true).text('Instalando...');
$('div.install_msg').removeClass('d-none');
$('.back_button').hide();
});
})
</script>
@endsection
