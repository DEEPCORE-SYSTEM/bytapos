<style>
#cookie-consent-dialog{box-sizing:border-box;width:min(540px,calc(100% - 32px));max-height:85vh;overflow:auto;border:1px solid #d5ded9;border-radius:16px;padding:24px;background:#fff;color:#243343;font:15px/1.6 system-ui,sans-serif;box-shadow:0 12px 48px #0003}
#cookie-consent-dialog::backdrop{background:#0007}
#cookie-consent-dialog h2{font-size:22px;margin:0 0 12px;color:#172c24}
#cookie-consent-dialog .cookie-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:18px}
#cookie-consent-dialog button{border:1px solid #23744d;border-radius:7px;padding:9px 12px;background:white;color:#155c3a;cursor:pointer;font:inherit}
#cookie-consent-dialog a{color:#155c3a;text-decoration:underline}
#cookie-consent-dialog button:focus-visible{outline:3px solid #23744d;outline-offset:3px}
#cookie-consent-dialog [data-cookie-details]{margin-top:16px}
</style>
<dialog id="cookie-consent-dialog" aria-labelledby="cookie-consent-title" aria-describedby="cookie-consent-description">
    <h2 id="cookie-consent-title">Tu privacidad y tus preferencias</h2>
    <p id="cookie-consent-description">Utilizamos cookies necesarias para iniciar sesión y proteger el sistema. Tú decides si podemos guardar preferencias opcionales en este navegador: tamaño de letra, menú lateral y recorrido de ayuda.</p>
    <p>Rechazar las opcionales permite seguir utilizando el sistema. Esta elección no autoriza publicidad ni el envío de datos a IA.</p>
    <p><a href="{{ route('legal.cookies') }}">Cookies</a> · <a href="{{ route('legal.privacy') }}">Privacidad</a> · <a href="{{ route('legal.ai') }}">Uso de IA</a></p>
    <div class="cookie-actions">
        <button type="button" data-cookie-accept>Aceptar opcionales</button>
        <button type="button" data-cookie-reject>Rechazar opcionales</button>
        <button type="button" data-cookie-configure>Configurar</button>
    </div>
    <div data-cookie-details hidden>
        <p><strong>Necesarias: siempre activas.</strong> Sesión, seguridad y almacenamiento de esta elección durante 180 días.</p>
        <label><input type="checkbox" data-cookie-preferences> Guardar preferencias opcionales</label>
        <div class="cookie-actions"><button type="button" data-cookie-save>Guardar elección</button></div>
    </div>
</dialog>
@if($showCookiePreferenceLink ?? true)
    <div class="d-print-none" style="text-align:center;padding:4px;font-size:13px">
        <button type="button" data-cookie-open hidden style="font:inherit;border:0;background:transparent;color:inherit;text-decoration:underline;cursor:pointer">Preferencias de cookies</button>
        <noscript>Las preferencias opcionales permanecen desactivadas sin JavaScript.</noscript>
    </div>
@endif
