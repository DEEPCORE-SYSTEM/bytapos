@extends('layouts.install', ['no_header' => 1])
@section('title', 'Welcome - POS Installation')
@section('content')
<div class="container">
<div class="row">
<h3 class="text-center">{{ config('app.name', 'POS') }} Installation <small>Step 1 of 3</small></h3>
<div class="col-md-8 offset-md-2">
<hr/>
@include('install.partials.nav', ['active' => 'install'])
<div class="card card-primary card-outline active">
<div class="card-body">
<h3 class="text-success">
Welcome to POS Installation!
</h3>
<p><strong class="text-danger">[IMPORTANT]</strong> Before you start installing make sure you have following information ready with you:</p>
<ol>
<li>
<b>Application Name</b> - Something short & Meaningful.
</li>
<li>
<b>Database informations:</b>
<ul>
<li>Username</li>
<li>Password</li>
<li>Database Name</li>
<li>Database Host</li>
</ul>
</li>
<li>
<b>Mail Configuration</b> - SMTP details (optional)
</li>
<li>
<b>Clave de licencia Bytahex</b> (<code>BYTA-XXXXX-…</code>) - se solicita después de instalar, al iniciar sesión como administrador.
</li>
</ol>
<a href="{{route('install.details')}}" class="btn btn-primary float-end">I Agree, Let's Go!</a>
</div>
</div>
</div>
</div>
</div>
@endsection