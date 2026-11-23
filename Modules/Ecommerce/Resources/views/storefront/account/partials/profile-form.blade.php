@php
    $biz = $frontendData['business'] ?? [];
@endphp

<section style="display: flex; flex-direction: column; gap: 16px;">
    
    {{-- Card Container --}}
    <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 18px; padding: 24px 28px; box-shadow: 0 4px 16px rgba(0,0,0,0.02);">
        
        <div style="margin-bottom: 22px; padding-bottom: 16px; border-bottom: 1px solid #f1f5f9;">
            <h2 style="font-size: 1.35rem; font-weight: 900; color: #1a1a1a; margin: 0; letter-spacing: -0.01em;">
                Datos de Contacto & Dirección de Envío
            </h2>
            <p style="font-size: 0.82rem; color: #6c757d; margin: 4px 0 0;">
                Esta información se utilizará de forma predeterminada al confirmar tus pedidos y cotizaciones.
            </p>
        </div>

        <form action="{{ $profileUpdateUrl }}" method="POST">
            @csrf

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; margin-bottom: 20px;">
                
                {{-- Nombre --}}
                <div>
                    <label for="profile_name" style="display: block; font-size: 0.8rem; font-weight: 800; color: #1e293b; margin-bottom: 6px;">
                        Nombre Completo *
                    </label>
                    <input type="text" id="profile_name" name="name" value="{{ old('name', $customer['name'] ?? '') }}" required
                           style="width: 100%; padding: 11px 16px; border-radius: 12px; border: 1.5px solid #dee2e6; font-size: 0.88rem; outline: none; transition: border-color 0.2s; box-sizing: border-box;"
                           onfocus="this.style.borderColor='#00843d'; this.style.boxShadow='0 0 0 3px rgba(0,132,61,0.15)';"
                           onblur="this.style.borderColor='#dee2e6'; this.style.boxShadow='none';">
                </div>

                {{-- Teléfono --}}
                <div>
                    <label for="profile_phone" style="display: block; font-size: 0.8rem; font-weight: 800; color: #1e293b; margin-bottom: 6px;">
                        Teléfono / WhatsApp *
                    </label>
                    <input type="text" id="profile_phone" name="phone" value="{{ old('phone', $customer['phone'] ?? '') }}" required
                           placeholder="Ej. +51 999 999 999"
                           style="width: 100%; padding: 11px 16px; border-radius: 12px; border: 1.5px solid #dee2e6; font-size: 0.88rem; outline: none; transition: border-color 0.2s; box-sizing: border-box;"
                           onfocus="this.style.borderColor='#00843d'; this.style.boxShadow='0 0 0 3px rgba(0,132,61,0.15)';"
                           onblur="this.style.borderColor='#dee2e6'; this.style.boxShadow='none';">
                </div>

                {{-- Dirección --}}
                <div style="grid-column: 1 / -1;">
                    <label for="profile_address" style="display: block; font-size: 0.8rem; font-weight: 800; color: #1e293b; margin-bottom: 6px;">
                        Dirección Habitual de Entrega o Domicilio
                    </label>
                    <textarea id="profile_address" name="address" rows="2"
                              placeholder="Calle, número, urbanización, distrito o referencias para el repartidor"
                              style="width: 100%; padding: 11px 16px; border-radius: 12px; border: 1.5px solid #dee2e6; font-size: 0.88rem; outline: none; transition: border-color 0.2s; box-sizing: border-box; resize: vertical;"
                              onfocus="this.style.borderColor='#00843d'; this.style.boxShadow='0 0 0 3px rgba(0,132,61,0.15)';"
                              onblur="this.style.borderColor='#dee2e6'; this.style.boxShadow='none';">{{ old('address', $customer['address'] ?? '') }}</textarea>
                </div>

            </div>

            {{-- Security & Password Section --}}
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px; margin-bottom: 24px;">
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                    <i data-lucide="lock" style="width: 16px; height: 16px; color: #00843d;"></i>
                    <strong style="font-size: 0.92rem; color: #1e293b;">Cambiar Contraseña de Acceso</strong>
                </div>
                <p style="font-size: 0.78rem; color: #64748b; margin: 0 0 16px;">
                    Si solo deseas actualizar tus datos personales o dirección, puedes dejar estos campos en blanco.
                </p>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px;">
                    <div>
                        <label for="current_password" style="display: block; font-size: 0.75rem; font-weight: 700; color: #475569; margin-bottom: 4px;">Contraseña Actual</label>
                        <input type="password" id="current_password" name="current_password" placeholder="••••••••"
                               style="width: 100%; padding: 10px 14px; border-radius: 10px; border: 1.5px solid #cbd5e1; font-size: 0.85rem; outline: none; background: #ffffff; box-sizing: border-box;">
                    </div>
                    <div>
                        <label for="new_password" style="display: block; font-size: 0.75rem; font-weight: 700; color: #475569; margin-bottom: 4px;">Nueva Contraseña</label>
                        <input type="password" id="new_password" name="new_password" placeholder="Mínimo 8 caracteres"
                               style="width: 100%; padding: 10px 14px; border-radius: 10px; border: 1.5px solid #cbd5e1; font-size: 0.85rem; outline: none; background: #ffffff; box-sizing: border-box;">
                    </div>
                    <div>
                        <label for="new_password_confirmation" style="display: block; font-size: 0.75rem; font-weight: 700; color: #475569; margin-bottom: 4px;">Confirmar Nueva Contraseña</label>
                        <input type="password" id="new_password_confirmation" name="new_password_confirmation" placeholder="Repite la contraseña"
                               style="width: 100%; padding: 10px 14px; border-radius: 10px; border: 1.5px solid #cbd5e1; font-size: 0.85rem; outline: none; background: #ffffff; box-sizing: border-box;">
                    </div>
                </div>
            </div>

            {{-- Submit Action --}}
            <div style="display: flex; justify-content: flex-end;">
                <button type="submit" 
                        style="background: #00843d; color: #ffffff; border: none; padding: 12px 28px; border-radius: 99px; font-weight: 900; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.04em; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 14px rgba(0,132,61,0.22); transition: background 0.2s;"
                        onmouseover="this.style.background='#006d32'" onmouseout="this.style.background='#00843d'">
                    <i data-lucide="save" style="width: 16px; height: 16px;"></i>
                    <span>Guardar Cambios</span>
                </button>
            </div>

        </form>

    </div>

</section>
