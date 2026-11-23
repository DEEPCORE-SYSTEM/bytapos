@extends('ecommerce::layouts.store')

@section('store-content')
@php $submitUrl = $frontendData['accountView']['submitUrl'] ?? '#'; @endphp
<section style="background:#f8f9fa;padding:48px 16px 80px;min-height:80vh">
    <div style="max-width:520px;margin:0 auto;background:#fff;border:1px solid #e5e7eb;border-radius:20px;padding:36px 32px;box-shadow:0 4px 25px rgba(0,0,0,.05)">
        <h1 style="font-size:1.6rem;font-weight:900;color:#111827;margin:0 0 8px">Crea una nueva contraseña</h1>
        <p style="font-size:.875rem;color:#6b7280;line-height:1.5;margin:0 0 24px">Elige una contraseña segura que no uses en otros servicios.</p>

        @if ($errors->any())
            <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:12px;padding:12px 16px;margin-bottom:20px;color:#b91c1c;font-size:.85rem;font-weight:600">{{ $errors->first() }}</div>
        @endif

        <form action="{{ $submitUrl }}" method="POST">
            @csrf
            <input type="hidden" name="email" value="{{ $email }}">
            <input type="hidden" name="token" value="{{ $token }}">
            <label for="new-password" style="display:block;font-size:.8rem;font-weight:800;color:#374151;margin-bottom:8px">Nueva contraseña</label>
            <input id="new-password" type="password" name="password" required autocomplete="new-password" style="width:100%;border:1.5px solid #d1d5db;border-radius:12px;padding:12px 14px;margin-bottom:18px">
            <label for="new-password-confirmation" style="display:block;font-size:.8rem;font-weight:800;color:#374151;margin-bottom:8px">Confirmar contraseña</label>
            <input id="new-password-confirmation" type="password" name="password_confirmation" required autocomplete="new-password" style="width:100%;border:1.5px solid #d1d5db;border-radius:12px;padding:12px 14px;margin-bottom:24px">
            <button type="submit" style="width:100%;background:#00843d;color:#fff;font-weight:800;padding:14px 24px;border:0;border-radius:99px;cursor:pointer">Actualizar contraseña</button>
        </form>
    </div>
</section>
@endsection
