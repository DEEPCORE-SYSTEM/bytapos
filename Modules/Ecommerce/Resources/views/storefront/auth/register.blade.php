@extends('ecommerce::layouts.store')

@section('store-content')
@php
    $accountView = $frontendData['accountView'] ?? [];
    $customer = $frontendData['customer'] ?? [];
    $submitUrl = $accountView['submitUrl'] ?? '#';
    $redirectTo = $accountView['redirectTo'] ?? 'account';
    $loginUrl = $customer['loginUrl'] ?? '#';
@endphp

<section style="background: #f8f9fa; color: #1a1a1a; padding: 48px 16px; min-height: 80vh; border-bottom: 1px solid #e5e7eb;">
    <div style="max-width: 1040px; margin: 0 auto;">

        {{-- Section Header --}}
        <div style="text-align: center; max-width: 640px; margin: 0 auto 36px;">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: #e8f5e9; border: 1px solid #c8e6c9; padding: 5px 16px; border-radius: 99px; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #00843d; margin-bottom: 12px;">
                <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: #00843d;"></span>
                <i data-lucide="user-plus" style="width: 14px; height: 14px; color: #00843d;"></i>
                <span>Nuevo Cliente</span>
            </div>
            <h1 style="font-size: 2.2rem; line-height: 1.15; font-weight: 900; color: #1a1a1a; letter-spacing: -0.02em;">
                Crea tu Cuenta de Cliente
            </h1>
            <p style="color: #6c757d; font-size: 0.95rem; line-height: 1.5; margin-top: 8px;">
                Registra tus datos principales para agilizar tus compras, hacer seguimiento a tus envíos y tener acceso a tu historial completo.
            </p>
        </div>

        {{-- Grid Layout: Register Form + Benefits Card --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 28px; align-items: stretch; max-width: 960px; margin: 0 auto;">


            <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 18px; padding: 32px; box-shadow: 0 4px 16px rgba(0,0,0,0.04);">

                {{-- Dual Pill Tab Switcher --}}
                <div style="display: flex; background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 99px; padding: 4px; margin-bottom: 24px;">
                    <a href="{{ $loginUrl }}" style="flex: 1; text-align: center; color: #495057; font-weight: 700; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; padding: 10px; border-radius: 99px; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 8px;">
                        <i data-lucide="log-in" style="width: 16px; height: 16px;"></i> Iniciar Sesión
                    </a>
                    <a href="#" style="flex: 1; text-align: center; background: #00843d; color: #ffffff; font-weight: 800; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; padding: 10px; border-radius: 99px; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 2px 6px rgba(0,132,61,0.25);">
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

                <form action="{{ $submitUrl }}" method="POST" id="customer-register-form">
                    @csrf
                    <input type="hidden" name="redirect_to" value="{{ $redirectTo }}">

                    {{-- Full Name --}}
                    <div style="margin-bottom: 16px;">
                        <label for="reg-name" style="display: block; font-size: 0.8rem; font-weight: 800; color: #212529; margin-bottom: 6px;">
                            Nombre Completo
                        </label>
                        <div style="position: relative;">
                            <div style="position: absolute; top: 0; bottom: 0; left: 14px; display: flex; align-items: center; color: #6c757d; pointer-events: none;">
                                <i data-lucide="user" style="width: 18px; height: 18px;"></i>
                            </div>
                            <input type="text" id="reg-name" name="customer_name" value="{{ old('customer_name') }}" required autocomplete="name"
                                style="width: 100%; background: #ffffff; border: 1px solid #ced4da; border-radius: 10px; padding: 12px 14px 12px 42px; color: #1a1a1a; font-weight: 600; font-size: 0.9rem; outline: none; transition: all 0.2s;"
                                placeholder="Ej. Juan Pérez"
                                onfocus="this.style.borderColor='#00843d'; this.style.boxShadow='0 0 0 3px rgba(0,132,61,0.15)';"
                                onblur="this.style.borderColor='#ced4da'; this.style.boxShadow='none';" />
                        </div>
                    </div>

                    {{-- Two-Column Row: Email & Phone --}}
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; margin-bottom: 16px;">
                        <div>
                            <label for="reg-email" style="display: block; font-size: 0.8rem; font-weight: 800; color: #212529; margin-bottom: 6px;">
                                Correo Electrónico
                            </label>
                            <div style="position: relative;">
                                <div style="position: absolute; top: 0; bottom: 0; left: 14px; display: flex; align-items: center; color: #6c757d; pointer-events: none;">
                                    <i data-lucide="mail" style="width: 18px; height: 18px;"></i>
                                </div>
                                <input type="email" id="reg-email" name="customer_email" value="{{ old('customer_email') }}" required autocomplete="email"
                                    style="width: 100%; background: #ffffff; border: 1px solid #ced4da; border-radius: 10px; padding: 12px 14px 12px 42px; color: #1a1a1a; font-weight: 600; font-size: 0.9rem; outline: none; transition: all 0.2s;"
                                    placeholder="correo@ejemplo.com"
                                    onfocus="this.style.borderColor='#00843d'; this.style.boxShadow='0 0 0 3px rgba(0,132,61,0.15)';"
                                    onblur="this.style.borderColor='#ced4da'; this.style.boxShadow='none';" />
                            </div>
                        </div>

                        <div>
                            <label for="reg-phone" style="display: block; font-size: 0.8rem; font-weight: 800; color: #212529; margin-bottom: 6px;">
                                Teléfono / Celular
                            </label>
                            <div style="position: relative;">
                                <div style="position: absolute; top: 0; bottom: 0; left: 14px; display: flex; align-items: center; color: #6c757d; pointer-events: none;">
                                    <i data-lucide="phone" style="width: 18px; height: 18px;"></i>
                                </div>
                                <input type="tel" id="reg-phone" name="customer_phone" value="{{ old('customer_phone') }}" required autocomplete="tel"
                                    style="width: 100%; background: #ffffff; border: 1px solid #ced4da; border-radius: 10px; padding: 12px 14px 12px 42px; color: #1a1a1a; font-weight: 600; font-size: 0.9rem; outline: none; transition: all 0.2s;"
                                    placeholder="999 888 777"
                                    onfocus="this.style.borderColor='#00843d'; this.style.boxShadow='0 0 0 3px rgba(0,132,61,0.15)';"
                                    onblur="this.style.borderColor='#ced4da'; this.style.boxShadow='none';" />
                            </div>
                        </div>
                    </div>

                    {{-- Delivery Address --}}
                    <div style="margin-bottom: 16px;">
                        <label for="reg-address" style="display: block; font-size: 0.8rem; font-weight: 800; color: #212529; margin-bottom: 6px;">
                            Dirección de Entrega
                        </label>
                        <div style="position: relative;">
                            <div style="position: absolute; top: 14px; left: 14px; color: #6c757d; pointer-events: none;">
                                <i data-lucide="map-pin" style="width: 18px; height: 18px;"></i>
                            </div>
                            <textarea id="reg-address" name="customer_address" rows="2" required autocomplete="street-address"
                                style="width: 100%; resize: none; background: #ffffff; border: 1px solid #ced4da; border-radius: 10px; padding: 12px 14px 12px 42px; color: #1a1a1a; font-weight: 600; font-size: 0.9rem; outline: none; transition: all 0.2s;"
                                placeholder="Calle, número, urbanización y distrito"
                                onfocus="this.style.borderColor='#00843d'; this.style.boxShadow='0 0 0 3px rgba(0,132,61,0.15)';"
                                onblur="this.style.borderColor='#ced4da'; this.style.boxShadow='none';">{{ old('customer_address') }}</textarea>
                        </div>
                    </div>

                    {{-- Two-Column Row: Password & Confirm --}}
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; margin-bottom: 22px;">
                        <div>
                            <label for="reg-password" style="display: block; font-size: 0.8rem; font-weight: 800; color: #212529; margin-bottom: 6px;">
                                Contraseña
                            </label>
                            <div style="position: relative;">
                                <div style="position: absolute; top: 0; bottom: 0; left: 14px; display: flex; align-items: center; color: #6c757d; pointer-events: none;">
                                    <i data-lucide="lock" style="width: 18px; height: 18px;"></i>
                                </div>
                                <input type="password" id="reg-password" name="password" required autocomplete="new-password"
                                    style="width: 100%; background: #ffffff; border: 1px solid #ced4da; border-radius: 10px; padding: 12px 38px 12px 42px; color: #1a1a1a; font-weight: 600; font-size: 0.9rem; outline: none; transition: all 0.2s;"
                                    placeholder="••••••••"
                                    onfocus="this.style.borderColor='#00843d'; this.style.boxShadow='0 0 0 3px rgba(0,132,61,0.15)';"
                                    onblur="this.style.borderColor='#ced4da'; this.style.boxShadow='none';" />
                                <button type="button" onclick="togglePasswordVisibility('reg-password', this)"
                                    style="position: absolute; top: 0; bottom: 0; right: 12px; background: transparent; border: none; color: #6c757d; cursor: pointer; display: flex; align-items: center;">
                                    <i data-lucide="eye" style="width: 16px; height: 16px;"></i>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label for="reg-password-confirm" style="display: block; font-size: 0.8rem; font-weight: 800; color: #212529; margin-bottom: 6px;">
                                Confirmar Contraseña
                            </label>
                            <div style="position: relative;">
                                <div style="position: absolute; top: 0; bottom: 0; left: 14px; display: flex; align-items: center; color: #6c757d; pointer-events: none;">
                                    <i data-lucide="shield" style="width: 18px; height: 18px;"></i>
                                </div>
                                <input type="password" id="reg-password-confirm" name="password_confirmation" required autocomplete="new-password"
                                    style="width: 100%; background: #ffffff; border: 1px solid #ced4da; border-radius: 10px; padding: 12px 38px 12px 42px; color: #1a1a1a; font-weight: 600; font-size: 0.9rem; outline: none; transition: all 0.2s;"
                                    placeholder="••••••••"
                                    onfocus="this.style.borderColor='#00843d'; this.style.boxShadow='0 0 0 3px rgba(0,132,61,0.15)';"
                                    onblur="this.style.borderColor='#ced4da'; this.style.boxShadow='none';" />
                                <button type="button" onclick="togglePasswordVisibility('reg-password-confirm', this)"
                                    style="position: absolute; top: 0; bottom: 0; right: 12px; background: transparent; border: none; color: #6c757d; cursor: pointer; display: flex; align-items: center;">
                                    <i data-lucide="eye" style="width: 16px; height: 16px;"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Submit CTA Button --}}
                    <button type="submit" id="btn-register-submit" style="width: 100%; background: #00843d; color: #ffffff; font-weight: 900; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em; padding: 14px 24px; border: none; border-radius: 99px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 10px; box-shadow: 0 4px 14px rgba(0,132,61,0.25); transition: background 0.2s;" onmouseover="this.style.background='#006d32'" onmouseout="this.style.background='#00843d'">
                        <span>Crear Cuenta y Continuar</span>
                        <i data-lucide="arrow-right" style="width: 18px; height: 18px;"></i>
                    </button>
                </form>

                {{-- Bottom Link to Login --}}
                <div style="margin-top: 24px; padding-top: 18px; border-top: 1px solid #e9ecef; text-align: center;">
                    <span style="font-size: 0.82rem; color: #6c757d;">¿Ya tienes una cuenta registrada?</span>
                    <br />
                    <a href="{{ $loginUrl }}" style="color: #00843d; font-weight: 800; font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.04em; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; margin-top: 6px;">
                        <span>Iniciar sesión con mi cuenta</span>
                        <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                    </a>
                </div>
            </div>

            {{-- Right Benefits Card --}}
            <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 18px; padding: 32px; display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <span style="font-size: 0.72rem; font-weight: 800; color: #00843d; text-transform: uppercase; letter-spacing: 0.05em;">Registro de Clientes</span>
                    <h3 style="font-size: 1.35rem; font-weight: 900; color: #1a1a1a; margin-top: 4px; margin-bottom: 20px;">
                        Beneficios de tu nueva cuenta
                    </h3>

                    <div style="display: flex; flex-direction: column; gap: 18px;">
                        <div style="display: flex; gap: 14px; align-items: flex-start;">
                            <div style="width: 40px; height: 40px; border-radius: 50%; background: #e8f5e9; color: #00843d; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i data-lucide="zap" style="width: 20px; height: 20px;"></i>
                            </div>
                            <div>
                                <h4 style="font-size: 0.9rem; font-weight: 800; color: #1a1a1a; margin: 0;">Compras en 1 Clic</h4>
                                <p style="font-size: 0.8rem; color: #6c757d; margin: 2px 0 0; line-height: 1.4;">Sin necesidad de volver a ingresar tus datos en cada compra.</p>
                            </div>
                        </div>

                        <div style="display: flex; gap: 14px; align-items: flex-start;">
                            <div style="width: 40px; height: 40px; border-radius: 50%; background: #e8f5e9; color: #00843d; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i data-lucide="package" style="width: 20px; height: 20px;"></i>
                            </div>
                            <div>
                                <h4 style="font-size: 0.9rem; font-weight: 800; color: #1a1a1a; margin: 0;">Historial Completo</h4>
                                <p style="font-size: 0.8rem; color: #6c757d; margin: 2px 0 0; line-height: 1.4;">Accede a todas tus compras, facturas y comprobantes en un solo lugar.</p>
                            </div>
                        </div>

                        <div style="display: flex; gap: 14px; align-items: flex-start;">
                            <div style="width: 40px; height: 40px; border-radius: 50%; background: #e8f5e9; color: #00843d; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i data-lucide="tag" style="width: 20px; height: 20px;"></i>
                            </div>
                            <div>
                                <h4 style="font-size: 0.9rem; font-weight: 800; color: #1a1a1a; margin: 0;">Ofertas y Descuentos</h4>
                                <p style="font-size: 0.8rem; color: #6c757d; margin: 2px 0 0; line-height: 1.4;">Precios preferenciales y promociones exclusivas para clientes registrados.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="margin-top: 28px; padding: 14px; background: #f8f9fa; border-radius: 12px; border: 1px solid #e9ecef; display: flex; align-items: center; gap: 10px;">
                    <i data-lucide="shield-check" style="width: 20px; height: 20px; color: #00843d; flex-shrink: 0;"></i>
                    <span style="font-size: 0.78rem; color: #495057; font-weight: 600;">Privacidad garantizada según la ley de protección de datos personales.</span>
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

    document.getElementById('customer-register-form')?.addEventListener('submit', function() {
        var btn = document.getElementById('btn-register-submit');
        if (btn) {
            btn.style.opacity = '0.7';
            btn.innerHTML = '<span>Creando cuenta...</span>';
        }
    });
</script>
@endsection
@endsection
