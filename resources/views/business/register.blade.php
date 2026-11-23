@extends('layouts.auth2')
@section('title', __('lang_v1.register'))

@section('content')
<div class="auth-modern-card auth-registration-card">
    <div class="auth-card-header">
        <span class="auth-card-kicker">{{ config('app.name', 'POS') }}</span>
        <h2 class="auth-card-title">@lang('business.register_and_get_started_in_minutes')</h2>
    </div>
    <form action="{{ route('business.postRegister') }}" method="POST" id="business_register_form"
        class="auth-register-form" enctype="multipart/form-data">
        @csrf
        @include('business.partials.register_form')
        <input type="hidden" name="package_id" value="{{ $package_id }}">
    </form>
</div>
@stop
