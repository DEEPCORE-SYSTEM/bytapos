@php
    // Aviso visible cuando la licencia bloquea (o está por bloquear) las escrituras.
    $__license = null;
    $__offlineDaysLeft = null;
    try {
        $__license = app(\App\Services\Licensing\LicenseManager::class)->status();
        $__payload = $__license->payload();
        if ($__license->state === \App\Services\Licensing\LicenseStatus::ACTIVE && $__payload) {
            $__secondsLeft = $__payload->offlineUntil->getTimestamp() - time();
            if ($__secondsLeft <= 3 * 86400) {
                $__offlineDaysLeft = max(0, (int) ceil($__secondsLeft / 86400));
            }
        }
    } catch (\Throwable $e) {
        $__license = null;
    }
@endphp

@if ($__license && $__license->state === \App\Services\Licensing\LicenseStatus::RESTRICTED)
    <div class="alert alert-danger d-flex align-items-center gap-2 m-2 mb-0" role="alert">
        <i class="fas fa-lock"></i>
        <div class="flex-grow-1">
            <strong>{{ __('Modo solo lectura:') }}</strong>
            {{ \App\Http\Middleware\EnsureValidLicense::restrictedMessage($__license->reason) }}
        </div>
        <a href="{{ route('license.show') }}" class="btn btn-sm btn-light">{{ __('Ver licencia') }}</a>
    </div>
@elseif ($__offlineDaysLeft !== null)
    <div class="alert alert-warning d-flex align-items-center gap-2 m-2 mb-0" role="alert">
        <i class="fas fa-exclamation-triangle"></i>
        <div class="flex-grow-1">
            @if ($__offlineDaysLeft === 0)
                {{ __('La licencia no se ha podido renovar y hoy pasará a modo solo lectura.') }}
            @else
                {{ __('La licencia no se ha podido renovar. En :days día(s) el sistema pasará a modo solo lectura.', ['days' => $__offlineDaysLeft]) }}
            @endif
            {{ __('Verifique la conexión con el servidor de licencias.') }}
        </div>
        <a href="{{ route('license.show') }}" class="btn btn-sm btn-light">{{ __('Ver licencia') }}</a>
    </div>
@endif
