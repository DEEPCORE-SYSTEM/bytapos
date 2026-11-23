@extends('layouts.app')
@section('title', __('lang_v1.my_profile'))

@section('content')


<section class="app-content-header">
    <h1 class="mb-0 fs-3">@lang('lang_v1.my_profile')</h1>
</section>


<section class="app-content">
    <form action="{{ action('UserController@updatePassword') }}" method="POST" id="edit_password_form">
        @csrf

        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title fs-6 fw-semibold mb-0">@lang('user.change_password')</h3>
                    </div>
                    <div class="card-body">
                        <div class="row g-2 align-items-center mb-3">
                            <label for="current_password" class="col-sm-3 col-form-label">@lang('user.current_password'):</label>
                            <div class="col-sm-9">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-lock"></i>
                                    </span>
                                    <input type="password" name="current_password" id="current_password" class="form-control form-control-sm" 
                                           placeholder="@lang('user.current_password')" required>
                                </div>
                            </div>
                        </div>
                        <div class="row g-2 align-items-center mb-3">
                            <label for="new_password" class="col-sm-3 col-form-label">@lang('user.new_password'):</label>
                            <div class="col-sm-9">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-lock"></i>
                                    </span>
                                    <input type="password" name="new_password" id="new_password" class="form-control form-control-sm" 
                                           placeholder="@lang('user.new_password')" required>
                                </div>
                            </div>
                        </div>
                        <div class="row g-2 align-items-center mb-3">
                            <label for="confirm_password" class="col-sm-3 col-form-label">@lang('user.confirm_new_password'):</label>
                            <div class="col-sm-9">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-lock"></i>
                                    </span>
                                    <input type="password" name="confirm_password" id="confirm_password" class="form-control form-control-sm" 
                                           placeholder="@lang('user.confirm_new_password')" required>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary float-end">@lang('messages.update')</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
<form action="{{ action('UserController@updateProfile') }}" method="POST" id="edit_user_profile_form" enctype="multipart/form-data">
    @csrf

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title fs-6 fw-semibold mb-0">@lang('user.edit_profile')</h3>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                    <div class="col-md-2">
                        <label for="surname" class="form-label">@lang('business.prefix'):</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">
                                <i class="fa fa-info"></i>
                            </span>
                            <input type="text" name="surname" id="surname" class="form-control form-control-sm" 
                                   placeholder="@lang('business.prefix_placeholder')" value="{{ $user->surname }}">
                        </div>
                    </div>
                    <div class="col-md-5">
                        <label for="first_name" class="form-label">@lang('business.first_name'):</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">
                                <i class="fa fa-info"></i>
                            </span>
                            <input type="text" name="first_name" id="first_name" class="form-control form-control-sm" 
                                   placeholder="@lang('business.first_name')" value="{{ $user->first_name }}" required>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <label for="last_name" class="form-label">@lang('business.last_name'):</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">
                                <i class="fa fa-info"></i>
                            </span>
                            <input type="text" name="last_name" id="last_name" class="form-control form-control-sm" 
                                   placeholder="@lang('business.last_name')" value="{{ $user->last_name }}">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">@lang('business.email'):</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">
                                <i class="fa fa-info"></i>
                            </span>
                            <input type="email" name="email" id="email" class="form-control form-control-sm" 
                                   placeholder="@lang('business.email')" value="{{ $user->email }}">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="language" class="form-label">@lang('business.language'):</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">
                                <i class="fa fa-info"></i>
                            </span>
                            <select name="language" id="language" class="form-select form-select-sm select2 w-100">
                                @foreach($languages as $key => $value)
                                    <option value="{{ $key }}" {{ $user->language == $key ? 'selected' : '' }}>
                                        {{ $value }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            @component('components.widget', ['title' => __('lang_v1.profile_photo')])
                @if(!empty($user->media))
                    <div class="col-md-12 text-center">
                        {!! $user->media->thumbnail([150, 150], 'rounded-circle') !!}
                    </div>
                @endif
                <div class="col-md-12">
                    <div class="mb-3">
                        <label for="profile_photo" class="form-label">@lang('lang_v1.upload_image'):</label>
                        <input type="file" name="profile_photo" id="profile_photo" class="form-control form-control-sm" accept="image/*">
                        <div class="form-text">
                            @lang('purchase.max_file_size', ['size' => (config('constants.document_size_limit') / 1000000)])
                        </div>
                    </div>
                </div>
            @endcomponent
        </div>
    </div>

    @include('user.edit_profile_form_part', ['bank_details' => !empty($user->bank_details) ? json_decode($user->bank_details, true) : null])

    <div class="row">
        <div class="col-md-12 text-center">
            <button type="submit" class="btn btn-sm btn-primary px-4">@lang('messages.update')</button>
        </div>
    </div>

</form>


</section>

@endsection
