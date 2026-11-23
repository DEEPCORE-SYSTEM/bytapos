@extends('layouts.auth2')
@section('title', __('superadmin::lang.pricing'))
@section('auth_full_width', 'true')

@section('content')
    <div class="auth-modern-card auth-pricing-card">
        <div class="auth-card-header text-center">
            <span class="auth-card-kicker">{{ config('app.name', 'POS') }}</span>
            <h1 class="auth-card-title">@lang('superadmin::lang.packages')</h1>
        </div>

        <div class="row g-3 justify-content-center">
            @include('superadmin::subscription.partials.packages', ['action_type' => 'register'])
        </div>
    </div>
@stop

@section('javascript')
<script type="text/javascript">
    $(document).ready(function(){
        $('#change_lang').change( function(){
            window.location = "{{ route('pricing') }}?lang=" + $(this).val();
        });
    })
</script>
@endsection
