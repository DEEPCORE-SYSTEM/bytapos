<!DOCTYPE html>
<html lang="es">
<head>
    <script src="{{ asset('js/cookie-consent.js') }}?v=1"></script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — {{ config('app.name') }}</title>
    <style>body{font:16px/1.7 system-ui,sans-serif;color:#243343;background:#f5f7fa;margin:0}main{max-width:820px;margin:32px auto;padding:28px;background:white;border-radius:12px}nav{display:flex;gap:16px;flex-wrap:wrap}a{color:#176a49}h1{line-height:1.2}h2{font-size:1.2rem;margin-top:28px}@media(max-width:600px){main{margin:12px;padding:20px}}</style>
</head>
<body>
<main>
    <nav aria-label="Información del sistema">
        <a href="{{ url('/') }}">Inicio</a>
        <a href="{{ route('legal.terms') }}">Términos</a>
        <a href="{{ route('legal.privacy') }}">Privacidad</a>
        <a href="{{ route('legal.cookies') }}">Cookies</a>
        <a href="{{ route('legal.ai') }}">Inteligencia artificial</a>
    </nav>
    <h1>{{ $title }}</h1>
    <p>Versión del documento: {{ config('legal.version') }}.</p>
    @if(config('legal.provider') && config('legal.ruc') && config('legal.privacy_email'))
        <p>Proveedor: {{ config('legal.provider') }}. RUC: {{ config('legal.ruc') }}.
            Contacto de privacidad: <a href="mailto:{{ config('legal.privacy_email') }}">{{ config('legal.privacy_email') }}</a>.</p>
    @else
        <p role="note"><strong>Aviso pendiente de completar:</strong> el operador debe publicar su identificación y contacto de privacidad antes de utilizar este servicio con datos reales.</p>
    @endif
    @include('legal.'.$document)
    @include('legal.consent')
</main>
</body>
</html>
