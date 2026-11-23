@extends('layouts.app')
@section('title', __('Usuarios eliminados'))
@section('content')
<section class="app-content">
<div class="row">
<div class="col-md-12">
<h3 class="fs-5 fw-semibold"><i class="fas fa-trash"></i> Usuarios eliminados</h3>
<a href="{{ action('ManageUserController@index') }}" class="btn btn-sm btn-primary mb-3">
<i class="fas fa-arrow-left"></i> Volver al listado
</a>
@if(session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif
@if($users->count() > 0)
<div class="card card-primary card-outline">
<div class="card-body">
<div class="table-responsive">
<table class="table table-sm align-middle table-striped table-hover">
<thead>
<tr>
<th>ID</th>
<th>Nombre completo</th>
<th>Email</th>
<th>Usuario</th>
<th>Eliminado en</th>
<th>Acciones</th>
</tr>
</thead>
<tbody>
@foreach($users as $user)
<tr>
<td>{{ $user->id }}</td>
<td>{{ $user->surname }} {{ $user->first_name }} {{ $user->last_name }}</td>
<td>{{ $user->email }}</td>
<td>{{ $user->username }}</td>
<td>{{ $user->deleted_at }}</td>
<td>
<form action="{{ route('manage_user.restore', $user->id) }}" method="POST" style="display:inline-block;">
@csrf
<button type="submit" class="btn btn-success btn-sm" title="Restaurar">
<i class="fas fa-undo"></i> Restaurar
</button>
</form>
<form action="{{ route('manage_user.forceDelete', $user->id) }}" method="POST" style="display:inline-block;" onsubmit="return confirm('¿Seguro que deseas eliminarlo definitivamente? Esta acción no se puede deshacer.')">
@csrf
@method('DELETE')
<button type="submit" class="btn btn-danger btn-sm" title="Eliminar definitivamente">
<i class="fas fa-trash-alt"></i> Borrar
</button>
</form>
</td>
</tr>
@endforeach
</tbody>
</table>
</div>
</div>
</div>
@else
<div class="alert alert-info">No hay usuarios eliminados.</div>
@endif
</div>
</div>
</section>
@endsection
