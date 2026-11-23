@extends('ecommerce::layouts.store')

@section('store-content')
@php
    $accountView = $frontendData['accountView'] ?? [];
    $customer = $frontendData['customer'] ?? [];
    $submitUrl = $accountView['submitUrl'] ?? '#';
    $loginUrl = $customer['loginUrl'] ?? '#';
@endphp

<section style="background: #f8f9fa; color: #1f2937; padding: 48px 16px 80px; min-height: 80vh;">
    <div style="max-width: 520px; margin: 0 auto;">

        {{-- Top Breadcrumb / Back Link --}}
        <div style="margin-bottom: 24px;">
            <a href="{{ $loginUrl }}" style="display: inline-flex; align-items: center; gap: 6px; color: #6b7280; font-size: 0.85rem; font-weight: 700; text-decoration: none; transition: color 0.2s;"
               onmouseover="this.style.color='#00843d'" onmouseout="this.style.color='#6b7280'">
                <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i>
                <span>Volver a Iniciar Sesión</span>
            </a>
        </div>

        {{-- Main Card --}}
        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 20px; padding: 36px 32px; box-shadow: 0 4px 25px rgba(0,0,0,0.05);">

            {{-- Icon & Header --}}
            <div style="text-align: center; margin-bottom: 28px;">
                <div style="width: 56px; height: 56px; border-radius: 50%; background: #e8f5e9; color: #00843d; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                    <i data-lucide="key-round" style="width: 28px; height: 28px;"></i>
                </div>
                <h1 style="font-size: 1.6rem; font-weight: 900; color: #111827; letter-spacing: -0.02em; margin: 0 0 8px;">
                    ¿Olvidaste tu contraseña?
                </h1>
                <p style="font-size: 0.875rem; color: #6b7280; line-height: 1.5; margin: 0;">
                    Ingresa tu correo y te enviaremos un enlace seguro, válido durante 60 minutos.
                </p>
            </div>

            {{-- Errors & Flash Alerts --}}
            @if ($errors->any())
                <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 12px; padding: 12px 16px; margin-bottom: 20px; color: #b91c1c; font-size: 0.85rem; font-weight: 600; display: flex; align-items: flex-start; gap: 10px;">
                    <i data-lucide="alert-circle" style="width: 18px; height: 18px; flex-shrink: 0; color: #dc2626; margin-top: 2px;"></i>
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            @if (session('status') && is_array(session('status')) && !empty(session('status')['msg']))
                <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px; padding: 12px 16px; margin-bottom: 20px; color: #166534; font-size: 0.85rem; font-weight: 600; display: flex; align-items: flex-start; gap: 10px;">
                    <i data-lucide="check-circle-2" style="width: 18px; height: 18px; flex-shrink: 0; color: #00843d; margin-top: 2px;"></i>
                    <div>{{ session('status')['msg'] }}</div>
                </div>
            @endif

            <form action="{{ $submitUrl }}" method="POST" id="forgot-password-form">
                @csrf

                <div style="margin-bottom: 24px;">
                    <label for="reset-email" style="display: block; font-size: 0.8rem; font-weight: 800; color: #374151; margin-bottom: 8px;">
                        Correo Electrónico Registrado
                    </label>
                    <div style="position: relative;">
                        <div style="position: absolute; top: 0; bottom: 0; left: 16px; display: flex; align-items: center; color: #9ca3af; pointer-events: none;">
                            <i data-lucide="mail" style="width: 18px; height: 18px;"></i>
                        </div>
                        <input type="email" id="reset-email" name="email" value="{{ old('email') }}" required autocomplete="email"
                               style="width: 100%; background: #f9fafb; border: 1.5px solid #d1d5db; border-radius: 99px; padding: 12px 16px 12px 46px; font-size: 0.875rem; color: #111827; outline: none; transition: border-color 0.2s, box-shadow 0.2s;"
                               placeholder="ejemplo@correo.com"
                               onfocus="this.style.borderColor='#00843d'; this.style.background='#ffffff'; this.style.boxShadow='0 0 0 3px rgba(0,132,61,0.1)';"
                               onblur="this.style.borderColor='#d1d5db'; this.style.background='#f9fafb'; this.style.boxShadow='none';" />
                    </div>
                </div>

                <button type="submit" id="btn-reset-submit"
                        style="width: 100%; background: #00843d; color: #ffffff; font-weight: 800; font-size: 0.9rem; padding: 14px 24px; border: none; border-radius: 99px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; transition: background 0.2s, transform 0.1s; box-shadow: 0 4px 14px rgba(0,132,61,0.25);"
                        onmouseover="this.style.background='#006d32'"
                        onmouseout="this.style.background='#00843d'">
                    <span>Enviar enlace seguro</span>
                    <i data-lucide="arrow-right" style="width: 18px; height: 18px;"></i>
                </button>
            </form>

            {{-- Trust signal footer --}}
            <div style="margin-top: 24px; padding-top: 20px; border-top: 1px solid #f3f4f6; text-align: center;">
                <p style="font-size: 0.75rem; color: #9ca3af; margin: 0; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    <i data-lucide="shield-check" style="width: 14px; height: 14px; color: #00843d;"></i>
                    <span>Tus datos y compras están 100% protegidos con cifrado de seguridad</span>
                </p>
            </div>

        </div>

    </div>
</section>

@section('store-scripts')
<script>
    document.getElementById('forgot-password-form')?.addEventListener('submit', function() {
        var btn = document.getElementById('btn-reset-submit');
        if (btn) {
            btn.style.opacity = '0.7';
            btn.innerHTML = '<span>Enviando instrucción...</span>';
        }
    });
</script>
@endsection
@endsection
