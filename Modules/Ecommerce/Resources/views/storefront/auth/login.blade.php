@extends('ecommerce::layouts.store')

@section('store-content')
@php
    $accountView = $frontendData['accountView'] ?? [];
    $customer = $frontendData['customer'] ?? [];
    $submitUrl = $accountView['submitUrl'] ?? '#';
    $redirectTo = $accountView['redirectTo'] ?? 'account';
    $registerUrl = $customer['registerUrl'] ?? '#';
    $businessId = request()->route('business_id');
    $locationId = request()->route('location_id');
    $forgotPasswordUrl = ($businessId && $locationId) ? route('ecommerce.storefront.password.request', [$businessId, $locationId]) : '#';
@endphp

<section style="background: #f8f9fa; color: #1a1a1a; padding: 48px 16px; min-height: 80vh; border-bottom: 1px solid #e5e7eb;">
    <div style="max-width: 1040px; margin: 0 auto;">

        {{-- Section Header --}}
        <div style="text-align: center; max-width: 640px; margin: 0 auto 36px;">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: #e8f5e9; border: 1px solid #c8e6c9; padding: 5px 16px; border-radius: 99px; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #00843d; margin-bottom: 12px;">
                <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: #00843d;"></span>
                <i data-lucide="shield-check" style="width: 14px; height: 14px; color: #00843d;"></i>
                <span>Portal Clientes</span>
            </div>
            <h1 style="font-size: 2.2rem; line-height: 1.15; font-weight: 900; color: #1a1a1a; letter-spacing: -0.02em;">
                Inicia Sesión en tu Cuenta
            </h1>
            <p style="color: #6c757d; font-size: 0.95rem; line-height: 1.5; margin-top: 8px;">
                Accede a tu historial de pedidos, gestiona tus direcciones de entrega y realiza tus compras con mayor rapidez.
            </p>
        </div>

        {{-- Grid Layout: Login Form + Benefits Card --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 28px; align-items: stretch; max-width: 960px; margin: 0 auto;">

            <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 18px; padding: 32px; box-shadow: 0 4px 16px rgba(0,0,0,0.04);">

                {{-- Dual Pill Tab Switcher --}}
                <div style="display: flex; background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 99px; padding: 4px; margin-bottom: 24px;">
                    <a href="#" style="flex: 1; text-align: center; background: #00843d; color: #ffffff; font-weight: 800; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; padding: 10px; border-radius: 99px; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 2px 6px rgba(0,132,61,0.25);">
                        <i data-lucide="log-in" style="width: 16px; height: 16px;"></i> Iniciar Sesión
                    </a>
                    <a href="{{ $registerUrl }}" style="flex: 1; text-align: center; color: #495057; font-weight: 700; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; padding: 10px; border-radius: 99px; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 8px;">
                        <i data-lucide="user-plus" style="width: 16px; height: 16px;"></i> Crear Cuenta
                    </a>
                </div>

                {{-- Alert Notification --}}
                @if ($errors->any())
                    <div style="background: #ffebee; border: 1px solid #ffcdd2; border-radius: 10px; padding: 12px 16px; margin-bottom: 20px; color: #c62828; font-size: 0.85rem; font-weight: 600; display: flex; align-items: flex-start; gap: 10px;">
                        <i data-lucide="alert-circle" style="width: 18px; height: 18px; flex-shrink: 0; color: #c62828;"></i>
                        <div>{{ $errors->first() }}</div>
                    </div>
                @endif

                <form action="{{ $submitUrl }}" method="POST" id="customer-login-form">
                    @csrf
                    <input type="hidden" name="redirect_to" value="{{ $redirectTo }}">

                    {{-- Email Input --}}
                    <div style="margin-bottom: 18px;">
                        <label for="login-email" style="display: block; font-size: 0.8rem; font-weight: 800; color: #212529; margin-bottom: 6px;">
                            Correo Electrónico
                        </label>
                        <div style="position: relative;">
                            <div style="position: absolute; top: 0; bottom: 0; left: 14px; display: flex; align-items: center; color: #6c757d; pointer-events: none;">
                                <i data-lucide="mail" style="width: 18px; height: 18px;"></i>
                            </div>
                            <input type="email" id="login-email" name="email" value="{{ old('email') }}" required autocomplete="email"
                                style="width: 100%; background: #ffffff; border: 1px solid #ced4da; border-radius: 10px; padding: 12px 14px 12px 42px; color: #1a1a1a; font-weight: 600; font-size: 0.9rem; outline: none; transition: all 0.2s;"
                                placeholder="tu-correo@ejemplo.com"
                                onfocus="this.style.borderColor='#00843d'; this.style.boxShadow='0 0 0 3px rgba(0,132,61,0.15)';"
                                onblur="this.style.borderColor='#ced4da'; this.style.boxShadow='none';" />
                        </div>
                    </div>

                    {{-- Password Input --}}
                    <div style="margin-bottom: 18px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px;">
                            <label for="login-password" style="font-size: 0.8rem; font-weight: 800; color: #212529;">
                                Contraseña
                            </label>
                            @if(!empty($forgotPasswordUrl) && $forgotPasswordUrl !== '#')
                                <a href="{{ $forgotPasswordUrl }}" style="font-size: 0.75rem; color: #00843d; font-weight: 700; text-decoration: none;">
                                    ¿Olvidaste tu contraseña?
                                </a>
                            @endif
                        </div>
                        <div style="position: relative;">
                            <div style="position: absolute; top: 0; bottom: 0; left: 14px; display: flex; align-items: center; color: #6c757d; pointer-events: none;">
                                <i data-lucide="lock" style="width: 18px; height: 18px;"></i>
                            </div>
                            <input type="password" id="login-password" name="password" required autocomplete="current-password"
                                style="width: 100%; background: #ffffff; border: 1px solid #ced4da; border-radius: 10px; padding: 12px 42px 12px 42px; color: #1a1a1a; font-weight: 600; font-size: 0.9rem; outline: none; transition: all 0.2s;"
                                placeholder="••••••••"
                                onfocus="this.style.borderColor='#00843d'; this.style.boxShadow='0 0 0 3px rgba(0,132,61,0.15)';"
                                onblur="this.style.borderColor='#ced4da'; this.style.boxShadow='none';" />
                            <button type="button" onclick="togglePasswordVisibility('login-password', this)"
                                style="position: absolute; top: 0; bottom: 0; right: 14px; background: transparent; border: none; color: #6c757d; cursor: pointer; display: flex; align-items: center;">
                                <i data-lucide="eye" style="width: 18px; height: 18px;"></i>
                            </button>
                        </div>
                    </div>

                    {{-- Remember Me --}}
                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 22px;">
                        <input class="form-check-input" type="checkbox" id="remember" name="remember" style="width: 16px; height: 16px; border-radius: 4px; accent-color: #00843d; cursor: pointer;" />
                        <label for="remember" style="font-size: 0.82rem; color: #495057; font-weight: 600; cursor: pointer;">
                            Recordar mi sesión en este dispositivo
                        </label>
                    </div>

                    {{-- Submit CTA Button --}}
                    <button type="submit" id="btn-login-submit" style="width: 100%; background: #00843d; color: #ffffff; font-weight: 900; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em; padding: 14px 24px; border: none; border-radius: 99px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 10px; box-shadow: 0 4px 14px rgba(0,132,61,0.25); transition: background 0.2s;" onmouseover="this.style.background='#006d32'" onmouseout="this.style.background='#00843d'">
                        <span>Ingresar y Continuar</span>
                        <i data-lucide="arrow-right" style="width: 18px; height: 18px;"></i>
                    </button>
                </form>

                {{-- Bottom Link to Register --}}
                <div style="margin-top: 24px; padding-top: 18px; border-top: 1px solid #e9ecef; text-align: center;">
                    <span style="font-size: 0.82rem; color: #6c757d;">¿Aún no tienes una cuenta?</span>
                    <br />
                    <a href="{{ $registerUrl }}" style="color: #00843d; font-weight: 800; font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.04em; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; margin-top: 6px;">
                        <span>Crear cuenta de cliente gratis</span>
                        <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                    </a>
                </div>
            </div>

            <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 18px; padding: 32px; display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <span style="font-size: 0.72rem; font-weight: 800; color: #00843d; text-transform: uppercase; letter-spacing: 0.05em;">Beneficios Exclusivos</span>
                    <h3 style="font-size: 1.35rem; font-weight: 900; color: #1a1a1a; margin-top: 4px; margin-bottom: 20px;">
                        ¿Por qué comprar con tu cuenta?
                    </h3>

                    <div style="display: flex; flex-direction: column; gap: 18px;">
                        <div style="display: flex; gap: 14px; align-items: flex-start;">
                            <div style="width: 40px; height: 40px; border-radius: 50%; background: #e8f5e9; color: #00843d; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i data-lucide="truck" style="width: 20px; height: 20px;"></i>
                            </div>
                            <div>
                                <h4 style="font-size: 0.9rem; font-weight: 800; color: #1a1a1a; margin: 0;">Compra Rápida</h4>
                                <p style="font-size: 0.8rem; color: #6c757d; margin: 2px 0 0; line-height: 1.4;">Guarda tus datos de entrega para confirmar pedidos en 1 clic.</p>
                            </div>
                        </div>

                        <div style="display: flex; gap: 14px; align-items: flex-start;">
                            <div style="width: 40px; height: 40px; border-radius: 50%; background: #e8f5e9; color: #00843d; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i data-lucide="clock" style="width: 20px; height: 20px;"></i>
                            </div>
                            <div>
                                <h4 style="font-size: 0.9rem; font-weight: 800; color: #1a1a1a; margin: 0;">Seguimiento en Vivo</h4>
                                <p style="font-size: 0.8rem; color: #6c757d; margin: 2px 0 0; line-height: 1.4;">Revisa el estado de tus compras y pedidos en tiempo real.</p>
                            </div>
                        </div>

                        <div style="display: flex; gap: 14px; align-items: flex-start;">
                            <div style="width: 40px; height: 40px; border-radius: 50%; background: #e8f5e9; color: #00843d; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i data-lucide="receipt" style="width: 20px; height: 20px;"></i>
                            </div>
                            <div>
                                <h4 style="font-size: 0.9rem; font-weight: 800; color: #1a1a1a; margin: 0;">Historial y Comprobantes</h4>
                                <p style="font-size: 0.8rem; color: #6c757d; margin: 2px 0 0; line-height: 1.4;">Descarga tus órdenes de compra y notas de venta cuando desees.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="margin-top: 28px; padding: 14px; background: #f8f9fa; border-radius: 12px; border: 1px solid #e9ecef; display: flex; align-items: center; gap: 10px;">
                    <i data-lucide="shield-check" style="width: 20px; height: 20px; color: #00843d; flex-shrink: 0;"></i>
                    <span style="font-size: 0.78rem; color: #495057; font-weight: 600;">Tus datos viajan 100% seguros y protegidos.</span>
                </div>
            </div>

        </div>
    </div>
</section>

@section('store-scripts')
<script>
    function togglePasswordVisibility(inputId, btn) {
        var input = document.getElementById(inputId);
        if (input) {
            input.type = input.type === 'password' ? 'text' : 'password';
        }
    }

    document.getElementById('customer-login-form')?.addEventListener('submit', function() {
        var btn = document.getElementById('btn-login-submit');
        if (btn) {
            btn.style.opacity = '0.7';
            btn.innerHTML = '<span>Ingresando...</span>';
        }
    });
</script>
@endsection
@endsection
