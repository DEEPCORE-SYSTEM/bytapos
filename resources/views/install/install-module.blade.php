@extends('layouts.app')
@section('title', 'Instalar ' . $module_title)

@section('content')
<section class="content-header">
    <h1>Instalar {{ $module_title }}</h1>
</section>

<section class="content">
    <div class="row">
        <div class="col-md-8">
            <div class="card card-primary card-outline">
                <div class="card-body">
                    <h2 class="h5">Confirmar instalación</h2>
                    <p>Se instalarán las tablas y configuraciones necesarias para habilitar el módulo <strong>{{ $module_title }}</strong>.</p>

                    @if(session('error'))
                        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
                    @endif
                    @if(session('status') && !session('status.success'))
                        <div class="alert alert-danger" role="alert">{{ session('status.msg') }}</div>
                    @endif
                    @if($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="alert alert-info">
                        La disponibilidad del módulo depende de los permisos y del plan de esta instalación.
                        Puede revisar su licencia en <a href="{{ route('license.show') }}">Licencia</a>.
                    </div>

                    <form id="module-install-form" method="post" action="{{ $action_url }}">
                        @csrf
                        <a id="module-install-back" class="btn btn-outline-secondary" href="{{ action('\App\Http\Controllers\Install\ModulesController@index') }}">Volver a módulos</a>
                        <button type="submit" id="module-install-button" class="btn btn-primary">Instalar módulo</button>
                        <p id="module-install-progress" class="mt-3 d-none" role="status" aria-live="polite">Instalando el módulo. Espere a que termine el proceso.</p>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script>
document.getElementById('module-install-form').addEventListener('submit', function (event) {
    const button = document.getElementById('module-install-button');
    if (button.disabled) {
        event.preventDefault();
        return;
    }
    button.disabled = true;
    button.textContent = 'Instalando...';
    document.getElementById('module-install-progress').classList.remove('d-none');
    document.getElementById('module-install-back').classList.add('d-none');
});
</script>
@endsection
