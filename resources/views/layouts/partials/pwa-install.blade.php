<div id="bytapos-install-banner" class="d-print-none" hidden style="position:fixed;right:1rem;bottom:1rem;z-index:1050;border-radius:.75rem;background:#25143d;color:#fff;box-shadow:0 4px 18px #0003;font:600 14px system-ui;align-items:center;gap:.25rem">
    <button id="bytapos-install" type="button" title="Instalar BytaPOS" aria-label="Instalar BytaPOS" style="border:0;background:transparent;color:inherit;padding:.6rem .5rem .6rem .75rem;line-height:0;cursor:pointer">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
    </button>
    <button id="bytapos-install-dismiss" type="button" aria-label="Cerrar aviso de instalación" style="border:0;background:transparent;color:inherit;padding:.6rem .75rem .6rem .25rem;font:inherit;line-height:1;cursor:pointer;opacity:.7">×</button>
</div>
<dialog id="bytapos-ios-install" aria-labelledby="bytapos-ios-install-title" style="width:calc(100% - 2rem);max-width:26rem;max-height:85vh;overflow:auto;border:0;border-radius:1rem;padding:1.5rem;background:#fff;color:#25143d;box-shadow:0 10px 40px #0004">
    <h2 id="bytapos-ios-install-title" style="font:700 1.25rem system-ui;margin:0 0 1rem">Instalar BytaPOS en iPhone o iPad</h2>
    <ol style="padding-left:1.25rem;line-height:1.6">
        <li>Abre <a href="{{ url('/home') }}">el sistema</a> en <strong>Safari</strong>. Si estás en otra aplicación, copia el enlace y ábrelo en Safari.</li>
        <li>Pulsa <strong>Compartir</strong> (el cuadrado con una flecha hacia arriba).</li>
        <li>Selecciona <strong>Añadir a pantalla de inicio</strong>. Si no aparece, revisa «Editar acciones».</li>
        <li>Si aparece <strong>Abrir como app web</strong>, actívalo y pulsa <strong>Añadir</strong>.</li>
    </ol>
    <p style="font-size:.9rem">Luego abre BytaPOS desde su icono. Necesitas conexión a internet para usar el sistema.</p>
    <form method="dialog" style="text-align:right"><button type="submit" autofocus style="border:0;border-radius:.5rem;background:#25143d;color:#fff;padding:.65rem 1rem;cursor:pointer">Entendido</button></form>
</dialog>
<script defer @if(!empty($nativeInstall)) data-native-install @endif src="{{ asset('js/pwa-install.js') }}?v=4"></script>
@php
    $releaseFile = public_path('build/pwa-version.json');
    $release = is_file($releaseFile) ? (json_decode(file_get_contents($releaseFile), true)['version'] ?? null) : null;
@endphp
@if($release)
    <aside id="bytapos-update" hidden role="status" aria-live="polite"
        data-version="{{ $release }}" data-url="{{ url('/build/pwa-version.json') }}"
        class="d-print-none rounded-3 shadow text-white p-3"
        style="position:fixed;top:calc(.75rem + env(safe-area-inset-top, 0px));right:.75rem;z-index:1035;background:#25143d;width:min(20rem, 94vw)">
        <strong>Nueva versión de BytaPOS</strong>
        <p class="small mb-2">Actualiza para cargar los últimos cambios. La pantalla se volverá a abrir.</p>
        <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-sm btn-outline-light" data-later>Más tarde</button>
            <button type="button" class="btn btn-sm btn-light" data-update>Actualizar</button>
        </div>
    </aside>
    <script defer src="{{ asset('js/pwa-update.js') }}?v={{ rawurlencode($release) }}"></script>
@endif
