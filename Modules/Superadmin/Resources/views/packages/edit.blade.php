@extends('layouts.app')
@section('title', __('superadmin::lang.superadmin') . ' | ' . __('superadmin::lang.packages'))

@section('content')
    @include('superadmin::layouts.nav')


    <section class="app-content-header">
        <h1 class="mb-0 fs-3">@lang('superadmin::lang.packages') <small class="d-block fs-6 fw-normal text-body-secondary">@lang('superadmin::lang.edit_package')</small></h1>

    </section>



    <section class="app-content">
        <form action="{{ route('packages.update', $packages->id) }}" method="POST" id="edit_package_form">
            @csrf
            @method('PUT')

            <div class="card">
                <div class="card-body">
                    <div class="row">


                        <div class="col-sm-6">
                            <div class="mb-3">
                                <label for="name" class="form-label">{{ __('lang_v1.name') }}:</label>
                                <input type="text" name="name" id="name" class="form-control form-control-sm"
                                    value="{{ $packages->name }}" required>
                            </div>
                        </div>


                        <div class="col-sm-6">
                            <div class="mb-3">
                                <label for="description" class="form-label">{{ __('superadmin::lang.description') }}:</label>
                                <input type="text" name="description" id="description" class="form-control form-control-sm"
                                    value="{{ $packages->description }}" required>
                            </div>
                        </div>


                        <div class="col-sm-6">
                            <div class="mb-3">
                                <label for="location_count" class="form-label">{{ __('superadmin::lang.location_count') }}:</label>
                                <input type="number" name="location_count" id="location_count" class="form-control form-control-sm"
                                    value="{{ $packages->location_count }}" required min="0">
                                <span class="form-text">@lang('superadmin::lang.infinite_help')</span>
                            </div>
                        </div>


                        <div class="col-sm-6">
                            <div class="mb-3">
                                <label for="user_count" class="form-label">{{ __('superadmin::lang.user_count') }}:</label>
                                <input type="number" name="user_count" id="user_count" class="form-control form-control-sm"
                                    value="{{ $packages->user_count }}" required min="0">
                                <span class="form-text">@lang('superadmin::lang.infinite_help')</span>
                            </div>
                        </div>


                        <div class="col-sm-6">
                            <div class="mb-3">
                                <label for="interval" class="form-label">{{ __('superadmin::lang.interval') }}:</label>
                                <select name="interval" id="interval" class="form-select form-select-sm select2 w-100" required>
                                    <option value="" disabled selected>{{ __('messages.please_select') }}</option>
                                    @foreach ($intervals as $key => $value)
                                        <option value="{{ $key }}"
                                            {{ $packages->interval == $key ? 'selected' : '' }}>{{ $value }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>


                        <div class="col-sm-6">
                            <div class="mb-3">
                                <label for="price" class="form-label">{{ __('superadmin::lang.price') }}:</label>
                                <input type="text" name="price" id="price" class="form-control form-control-sm input_number"
                                    value="{{ $packages->price }}" required>
                            </div>
                        </div>


                        <div class="col-sm-6">
                            <div class="mb-3">
                                <label for="sort_order" class="form-label">{{ __('superadmin::lang.sort_order') }}:</label>
                                <input type="number" name="sort_order" id="sort_order" class="form-control form-control-sm"
                                    value="{{ $packages->sort_order }}" required>
                            </div>
                        </div>

                        <div class="clearfix"></div>


                        <div class="col-sm-6">
                            <div class="form-check">
                                <input type="checkbox" name="is_private" id="is_private" value="1" class="form-check-input input-icheck"
                                    {{ $packages->is_private ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_private">{{ __('superadmin::lang.private_superadmin_only') }}</label>
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="form-check">
                                <input type="checkbox" name="is_one_time" id="is_one_time" value="1" class="form-check-input input-icheck"
                                    {{ $packages->is_one_time ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_one_time">{{ __('superadmin::lang.one_time_only_subscription') }}</label>
                            </div>
                        </div>

                        <div class="clearfix"></div>


                        <div class="col-sm-4">
                            <div class="form-check">
                                <input type="checkbox" name="enable_custom_link" id="enable_custom_link" value="1"
                                    class="form-check-input input-icheck" {{ $packages->enable_custom_link ? 'checked' : '' }}>
                                <label class="form-check-label" for="enable_custom_link">{{ __('superadmin::lang.enable_custom_subscription_link') }}</label>
                            </div>
                        </div>

                        <div id="custom_link_div" class="{{ empty($packages->enable_custom_link) ? 'd-none' : '' }}">
                            <div class="col-sm-4">
                                <div class="mb-3">
                                    <label for="custom_link" class="form-label">{{ __('superadmin::lang.custom_link') }}:</label>
                                    <input type="text" name="custom_link" id="custom_link" class="form-control form-control-sm"
                                        value="{{ $packages->custom_link }}">
                                </div>
                            </div>

                            <div class="col-sm-4">
                                <div class="mb-3">
                                    <label for="custom_link_text" class="form-label">{{ __('superadmin::lang.custom_link_text') }}:</label>
                                    <input type="text" name="custom_link_text" id="custom_link_text"
                                        class="form-control form-control-sm" value="{{ $packages->custom_link_text }}">
                                </div>
                            </div>
                        </div>

                        <div class="clearfix"></div>


                        @foreach ($permissions as $module => $module_permissions)
                            @foreach ($module_permissions as $permission)
                                @php
                                    $value = isset($packages->custom_permissions[$permission['name']])
                                        ? $packages->custom_permissions[$permission['name']]
                                        : false;
                                @endphp
                                <div class="col-sm-3">
                                    <div class="form-check">
                                        <input type="checkbox" name="custom_permissions[{{ $permission['name'] }}]"
                                            id="permission_{{ $permission['name'] }}" value="1" class="form-check-input input-icheck" {{ $value ? 'checked' : '' }}>
                                        <label class="form-check-label" for="permission_{{ $permission['name'] }}">{{ $permission['label'] }}</label>
                                    </div>
                                </div>
                            @endforeach
                        @endforeach


                        <div class="col-sm-3">
                            <div class="form-check">
                                <input type="checkbox" name="is_active" id="is_active" value="1" class="form-check-input input-icheck"
                                    {{ $packages->is_active ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_active">{{ __('superadmin::lang.is_active') }}</label>
                            </div>
                        </div>

                        <div class="clearfix"></div>


                        <div class="col-sm-4">
                            <div class="form-check">
                                <input type="checkbox" name="update_subscriptions" id="update_subscriptions" value="1"
                                    class="form-check-input input-icheck">
                                <label class="form-check-label" for="update_subscriptions">{{ __('superadmin::lang.update_existing_subscriptions') }}</label>
                                @show_tooltip(__('superadmin::lang.update_existing_subscriptions_tooltip'))
                            </div>
                        </div>

                    </div>


                    <div class="row">
                        <div class="col-sm-12">
                            <button type="submit" class="btn btn-sm btn-primary float-end">
                                @lang('messages.save')
                            </button>
                        </div>
                    </div>

                </div>
            </div>
        </form>
    </section>


@endsection

@section('javascript')
    <script type="text/javascript">
        $(document).ready(function() {
            $('form#edit_package_form').validate();
        });
        $('#enable_custom_link').on('ifChecked', function(event) {
            $("div#custom_link_div").removeClass('d-none');
        });
        $('#enable_custom_link').on('ifUnchecked', function(event) {
            $("div#custom_link_div").addClass('d-none');
        });
    </script>
@endsection
