<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Licencia Bytahex</title>
<style>
body{margin:0;font:14px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#f5f6f8;color:#1d2330}
main{max-width:760px;margin:40px auto;padding:0 20px}.card{background:#fff;border:1px solid #e4e7ec;border-radius:10px;padding:22px;margin-bottom:18px}
h1{font-size:22px;margin:0 0 4px}h2{font-size:16px;margin:0 0 12px}.muted{color:#667085}
dl{display:grid;grid-template-columns:190px 1fr;gap:6px 14px;margin:0}dt{color:#667085}dd{margin:0;word-break:break-all}
.badge{display:inline-block;padding:2px 10px;border-radius:999px;font-weight:600;font-size:13px}
.s-active,.s-saas{background:#dcfae6;color:#067647}.s-restricted{background:#fef0c7;color:#b54708}.s-missing,.s-invalid{background:#fee4e2;color:#d92d20}
input[type=text]{width:100%;box-sizing:border-box;padding:10px;border:1px solid #d0d5dd;border-radius:6px;font:16px ui-monospace,Menlo,Consolas,monospace;text-transform:uppercase}
.btn{background:#2f54eb;color:#fff;border:0;border-radius:6px;padding:9px 16px;font-size:14px;cursor:pointer}.btn.sec{background:#fff;color:#1d2330;border:1px solid #d0d5dd}.btn.danger{background:#d92d20}
.alert{padding:12px 14px;border-radius:8px;margin-bottom:16px}.ok{background:#dcfae6;color:#067647}.err{background:#fee4e2;color:#d92d20}
.row{display:flex;gap:10px;align-items:center;flex-wrap:wrap}a{color:#2f54eb}
</style>
</head>
<body>
<main>
  @php
    $labels = ['saas' => 'SaaS (gestionado por Bytahex)', 'active' => 'Activa', 'restricted' => 'Restringida', 'missing' => 'Sin activar', 'invalid' => 'Inválida'];
    $reasons = [
      'expired' => 'La licencia venció.', 'license_expired' => 'La licencia venció.',
      'offline_grace_expired' => 'No se pudo renovar a tiempo (sin conexión).',
      'clock_invalid' => 'El reloj del servidor es inconsistente.',
      'license_revoked' => 'Revocada por Bytahex.', 'license_suspended' => 'Suspendida por Bytahex.',
      'activation_inactive' => 'Esta instalación fue liberada.', 'invalid_credentials' => 'La activación ya no es válida; vuelva a activar.',
      'domain_mismatch' => 'El dominio (APP_URL) no coincide con el de la licencia.', 'installation_mismatch' => 'La instalación no coincide.',
      'bad_signature' => 'La licencia guardada fue alterada.', 'unknown_key' => 'La licencia fue firmada con una clave no reconocida.',
    ];
  @endphp

  <h1>Licencia Bytahex</h1>
  <p class="muted">BytaPOS · <a href="{{ url('/home') }}">Volver al sistema</a></p>

  @if (session('license_ok'))<div class="alert ok">{{ session('license_ok') }}</div>@endif
  @if ($errors->any())<div class="alert err">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

  <div class="card">
    <div class="row" style="margin-bottom:12px">
      <span class="badge s-{{ $info['state'] }}">{{ $labels[$info['state']] ?? $info['state'] }}</span>
      @if ($info['reason'])<span class="muted">{{ $reasons[$info['reason']] ?? $info['reason'] }}</span>@endif
    </div>
    <dl>
      <dt>Dominio (APP_URL)</dt><dd>{{ $info['domain'] ?? '—' }}</dd>
      <dt>ID de instalación</dt><dd>{{ $info['installation_id'] ?? '—' }}</dd>
      @if ($info['license_id'])
        <dt>Licencia</dt><dd>{{ $info['license_id'] }}</dd>
        <dt>Plan</dt><dd>{{ $info['plan'] }}</dd>
        <dt>Módulos</dt><dd>{{ $info['modules'] }}</dd>
        <dt>Vence</dt><dd>{{ $info['expires_at'] }}</dd>
        <dt>Funciona sin conexión hasta</dt><dd>{{ $info['offline_until'] }}</dd>
      @endif
      <dt>Última renovación</dt><dd>{{ $info['last_refresh_at'] ?? '—' }}@if ($info['last_refresh_error']) <span class="muted">(último error: {{ $info['last_refresh_error'] }})</span>@endif</dd>
    </dl>
  </div>

  @if ($info['state'] !== 'saas')
    <div class="card">
      <h2>{{ $info['license_id'] ? 'Reactivar o cambiar de licencia' : 'Activar licencia' }}</h2>
      <form method="POST" action="{{ route('license.activate') }}">
        @csrf
        <input type="text" name="license_key" placeholder="BYTA-XXXXX-XXXXX-XXXXX-XXXXX-XXXXX" autocomplete="off" spellcheck="false" required maxlength="64">
        <p><button class="btn" type="submit">Activar</button></p>
      </form>
      <p class="muted">La clave la entrega Bytahex. Se envía solo al servidor de licencias por HTTPS y no se guarda en este sistema.</p>
    </div>

    @if ($info['license_id'])
      <div class="card">
        <h2>Mantenimiento</h2>
        <div class="row">
          <form method="POST" action="{{ route('license.refresh') }}">@csrf<button class="btn sec" type="submit">Renovar ahora</button></form>
          <form method="POST" action="{{ route('license.deactivate') }}" class="row">
            @csrf
            <label class="muted"><input type="checkbox" name="confirm" value="1" required> Entiendo que este sistema quedará sin licencia</label>
            <button class="btn danger" type="submit">Liberar instalación</button>
          </form>
        </div>
        <p class="muted">Libere la instalación antes de migrar a otro servidor o dominio. El cupo queda disponible cuando vence la vigencia sin conexión del token actual.</p>
      </div>
    @endif
  @endif
</main>
</body>
</html>
