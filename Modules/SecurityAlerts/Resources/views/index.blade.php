@extends('layouts.app')
@section('title', 'Alertas de seguridad')

@section('content')
<section class="app-content-header">
    <h1 class="mb-0 fs-3">Alertas de seguridad <small class="d-block fs-6 fw-normal text-body-secondary">Configuración e historial</small></h1>
</section>

<section class="app-content">
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    @if ($canConfigure)
        @php($selectedEvents = old('events', json_decode($settings->events ?? '[]', true) ?: []))
        <form method="POST" action="{{ route('securityalerts.save') }}">
            @csrf
            <div class="card card-primary card-outline mb-3">
                <div class="card-header"><h2 class="card-title fs-6 fw-semibold mb-0">Alertas y eventos</h2></div>
                <div class="card-body">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" id="alerts_enabled" type="checkbox" name="enabled" value="1" @checked(old('enabled', $settings->enabled ?? false))>
                        <label class="form-check-label fw-semibold" for="alerts_enabled">Activar alertas de seguridad</label>
                    </div>
                    <p class="text-body-secondary mb-2">Selecciona las acciones que deseas supervisar.</p>
                    <div class="row g-2">
                        @foreach (\Modules\SecurityAlerts\Services\EventCatalog::LABELS as $event => $label)
                            <div class="col-md-6"><div class="form-check"><input class="form-check-input" id="event_{{ $event }}" type="checkbox" name="events[]" value="{{ $event }}" @checked(in_array($event, $selectedEvents))><label class="form-check-label" for="event_{{ $event }}">{{ $label }}</label></div></div>
                        @endforeach
                    </div>
                    <div class="form-text mt-2">Los intentos bloqueados se identifican como tales; no indican que se haya anulado un comprobante.</div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-7">
                    <div class="card card-primary card-outline mb-3 h-100">
                        <div class="card-header"><h2 class="card-title fs-6 fw-semibold mb-0">WhatsApp Cloud API</h2></div>
                        <div class="card-body">
                            <div class="form-check form-switch mb-3"><input class="form-check-input" id="whatsapp_enabled" type="checkbox" name="whatsapp_enabled" value="1" @checked(old('whatsapp_enabled', $settings->whatsapp_enabled ?? false))><label class="form-check-label fw-semibold" for="whatsapp_enabled">Enviar alertas por WhatsApp</label></div>
                            <div class="row">
                                <div class="col-md-6 mb-3"><label class="form-label" for="whatsapp_recipient">Número del destinatario</label><input class="form-control form-control-sm" id="whatsapp_recipient" name="whatsapp_recipient" inputmode="numeric" placeholder="51999999999" value="{{ old('whatsapp_recipient', $settings->whatsapp_recipient ?? '') }}"><div class="form-text">Incluye el código de país, sin el signo +.</div></div>
                                <div class="col-md-6 mb-3"><label class="form-label" for="phone_number_id">Identificador del número de Meta</label><input class="form-control form-control-sm" id="phone_number_id" name="phone_number_id" value="{{ old('phone_number_id', $settings->phone_number_id ?? '') }}"></div>
                                <div class="col-12 mb-3"><label class="form-label" for="access_token">Token de acceso</label><input class="form-control form-control-sm" id="access_token" type="password" name="access_token" autocomplete="new-password"><div class="form-text">Deja este campo vacío para conservar el token guardado.</div></div>
                                <div class="col-md-6 mb-3"><label class="form-label" for="template_name">Nombre de la plantilla aprobada</label><input class="form-control form-control-sm" id="template_name" name="template_name" value="{{ old('template_name', $settings->template_name ?? '') }}"><div class="form-text">El cuerpo debe incluir un parámetro de texto: @{{1}}.</div></div>
                                <div class="col-md-3 mb-3"><label class="form-label" for="template_language">Idioma</label><input class="form-control form-control-sm" id="template_language" name="template_language" value="{{ old('template_language', $settings->template_language ?? 'es') }}"></div>
                                <div class="col-md-3 mb-3"><label class="form-label" for="api_version">Versión API</label><input class="form-control form-control-sm" id="api_version" name="api_version" value="{{ old('api_version', $settings->api_version ?? 'v24.0') }}"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5 mt-3 mt-lg-0">
                    <div class="card card-primary card-outline mb-3 h-100">
                        <div class="card-header"><h2 class="card-title fs-6 fw-semibold mb-0">Correo electrónico</h2></div>
                        <div class="card-body">
                            <div class="form-check form-switch mb-3"><input class="form-check-input" id="email_enabled" type="checkbox" name="email_enabled" value="1" @checked(old('email_enabled', $settings->email_enabled ?? false))><label class="form-check-label fw-semibold" for="email_enabled">Enviar alertas por correo</label></div>
                            <div class="mb-3"><label class="form-label" for="email_recipient">Correo del destinatario</label><input class="form-control form-control-sm" id="email_recipient" type="email" name="email_recipient" value="{{ old('email_recipient', $settings->email_recipient ?? '') }}"><div class="form-text">Se utiliza el servicio de correo configurado en el sistema.</div></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="mt-3 mb-4"><button type="submit" class="btn btn-primary btn-sm">Guardar configuración</button></div>
        </form>
    @endif

    <div class="card card-primary card-outline mb-3">
        <div class="card-header"><h2 class="card-title fs-6 fw-semibold mb-0">Historial de envíos</h2></div>
        <div class="card-body">
            <div class="table-responsive"><table class="table table-striped table-hover align-middle"><thead><tr><th>Fecha</th><th>Evento</th><th>Canal</th><th>Estado</th><th>Detalle</th></tr></thead><tbody>
                @forelse ($deliveries as $delivery)
                    @php($eventLabels = \Modules\SecurityAlerts\Services\EventCatalog::LABELS)
                    @php($statusLabels = ['pending' => 'Pendiente', 'sending' => 'Enviando', 'sent' => 'Enviado', 'delivered' => 'Entregado', 'read' => 'Leído', 'failed' => 'Fallido', 'unknown' => 'Sin confirmar', 'cancelled' => 'Cancelado'])
                    <tr><td>{{ $delivery->occurred_at }}</td><td>{{ $eventLabels[$delivery->type] ?? $delivery->type }}</td><td>{{ $delivery->channel === 'email' ? 'Correo' : 'WhatsApp' }}</td><td>{{ $statusLabels[$delivery->status] ?? $delivery->status }}</td><td>{{ $delivery->last_error }}</td></tr>
                @empty <tr><td colspan="5" class="text-center text-body-secondary">Sin envíos para mostrar.</td></tr> @endforelse
            </tbody></table></div>
            {{ $deliveries->links() }}
        </div>
    </div>
</section>
@endsection
