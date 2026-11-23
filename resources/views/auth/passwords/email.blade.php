@extends('layouts.auth2')
@section('title', __('lang_v1.forgot_your_password'))
@section('content')
    <div class="auth-modern-card auth-modern-card-compact">
        <div class="auth-card-header">
            <span class="auth-card-kicker">{{ config('app.name', 'POS') }}</span>
            <h2 class="auth-card-title">@lang('lang_v1.forgot_your_password')</h2>
            <p class="auth-card-subtitle">@lang('lang_v1.send_password_reset_link')</p>
        </div>

        <form method="POST" action="{{ route('password.email') }}" class="auth-form-stack">
            {{ csrf_field() }}

            <div class="mb-3 auth-form-group {{ $errors->has('email') ? ' has-error' : '' }}">
                <label for="email" class="auth-label">@lang('lang_v1.email_address')</label>
                <div class="auth-input-shell">
                    <span class="auth-input-icon"><i class="fa fa-envelope"></i></span>
                    <input id="email" type="email" class="form-control auth-input" name="email"
                        value="{{ old('email') }}" required autofocus placeholder="@lang('lang_v1.email_address')">
                </div>
                @if ($errors->has('email'))
                    <span class="form-text auth-help-block">
                        <strong>{{ $errors->first('email') }}</strong>
                    </span>
                @endif
            </div>

            <button type="submit" class="btn auth-submit-btn auth-submit-btn-block">
                @lang('lang_v1.send_password_reset_link')
            </button>

            <div class="auth-form-row auth-form-row-end">
                <a href="{{ route('login') }}" class="auth-inline-link">{{ __('business.sign_in') }}</a>
            </div>
        </form>
    </div>
@endsection
