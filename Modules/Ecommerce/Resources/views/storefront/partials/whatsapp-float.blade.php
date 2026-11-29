{{-- Botón flotante de WhatsApp (todas las páginas de la tienda). Usa el número de Configuración del e-commerce. --}}
@php
    $waFloatUrl = $frontendData['business']['whatsAppUrl'] ?? null;
    $waFloatName = $frontendData['business']['name'] ?? 'la tienda';
    $waFloatText = rawurlencode('Hola '.$waFloatName.', vengo de su tienda online y quisiera hacer una consulta.');
@endphp
@if (!empty($waFloatUrl))
    <style>
        #wa-float {
            position: fixed;
            right: 16px;
            bottom: calc({{ !empty($waFloatRaised) ? '96px' : '20px' }} + env(safe-area-inset-bottom, 0px));
            z-index: 60;
            width: 56px;
            height: 56px;
            border-radius: 9999px;
            background: #25D366;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 6px 18px rgba(37, 211, 102, 0.45);
            transition: transform .15s ease, box-shadow .15s ease;
            text-decoration: none;
        }
        #wa-float:hover { transform: scale(1.07); box-shadow: 0 8px 24px rgba(37, 211, 102, 0.55); }
        #wa-float svg { width: 30px; height: 30px; }
        @media (min-width: 768px) {
            #wa-float { right: 24px; bottom: 24px; width: 60px; height: 60px; }
        }
    </style>
    <a id="wa-float" href="{{ $waFloatUrl }}?text={{ $waFloatText }}" target="_blank" rel="noopener noreferrer"
       aria-label="Escríbenos por WhatsApp" title="Escríbenos por WhatsApp">
        <svg viewBox="0 0 32 32" fill="currentColor" aria-hidden="true">
            <path d="M16.004 3C9.374 3 3.99 8.383 3.99 15.012c0 2.117.553 4.186 1.604 6.006L3.9 27.1l6.24-1.637a12 12 0 0 0 5.86 1.52h.005c6.628 0 12.012-5.383 12.012-12.012C28.017 8.383 22.633 3 16.004 3Zm0 21.97h-.004a9.96 9.96 0 0 1-5.08-1.39l-.364-.217-3.703.972.99-3.61-.237-.37a9.94 9.94 0 0 1-1.526-5.343c0-5.51 4.484-9.995 9.928-9.995 5.508 0 9.993 4.485 9.993 9.995 0 5.51-4.485 9.958-9.997 9.958Zm5.47-7.473c-.3-.15-1.774-.875-2.05-.975-.274-.1-.474-.15-.674.15-.2.3-.774.975-.949 1.175-.175.2-.35.225-.65.075-.3-.15-1.266-.467-2.41-1.488-.892-.795-1.494-1.776-1.669-2.076-.175-.3-.019-.462.131-.611.135-.134.3-.35.45-.525.15-.175.2-.3.3-.5.1-.2.05-.375-.025-.525-.075-.15-.674-1.625-.924-2.225-.243-.584-.49-.505-.674-.514l-.574-.01a1.1 1.1 0 0 0-.8.375c-.274.3-1.049 1.025-1.049 2.5s1.074 2.9 1.224 3.1c.15.2 2.114 3.228 5.122 4.527.716.309 1.274.493 1.71.632.718.228 1.372.196 1.889.119.576-.086 1.774-.725 2.024-1.425.25-.7.25-1.3.175-1.425-.075-.125-.274-.2-.574-.35Z"/>
        </svg>
    </a>
@endif
