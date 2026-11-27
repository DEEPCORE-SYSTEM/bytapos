@extends('layouts.app')

@section('title', 'Instalar Security Alerts')

@section('content')

<section class="content-header">
    <h1>Instalación de Security Alerts</h1>
</section>

<section class="content">
    <div class="box box-primary">
        <div class="box-body">

            <h3>Módulo de alertas de seguridad</h3>

            <p>
                Se instalarán las tablas y configuraciones
                necesarias para el funcionamiento del módulo.
            </p>

            <form method="POST"
                  action="{{ route('securityalerts.install') }}">

                @csrf

                <button type="submit" class="btn btn-primary">
                    Instalar módulo
                </button>

            </form>
        </div>
    </div>
</section>

@endsection
