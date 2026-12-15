@extends('layouts.app')

@section('title', __('user.edit_user'))

@section('content')
    <section class="app-content-header">
        <h1 class="mb-0 fs-3">@lang('user.edit_user')</h1>
    </section>

    <section class="app-content">
        <form action="{{ action('ManageUserController@update', [$user->id]) }}" method="POST" id="user_edit_form">
            @csrf
            @method('PUT')

            <div class="row">
                <div class="col-md-12">
                    {{-- WIDGET 1: INFORMACIÓN BÁSICA --}}
                    @component('components.widget', ['class' => 'card-primary card-outline', 'body_class' => 'row gx-3 gy-2'])
                        <div class="col-md-2">
                            <div class="mb-3">
                                <label for="surname" class="form-label">{{ __('business.prefix') }}:</label>
                                <input type="text" name="surname" id="surname" 
                                    value="{{ old('surname', $user->surname) }}"
                                    class="form-control form-control-sm" 
                                    placeholder="{{ __('business.prefix_placeholder') }}"
                                    autocomplete="honorific-prefix">
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="mb-3">
                                <label for="first_name" class="form-label">{{ __('business.first_name') }}:*</label>
                                <input type="text" name="first_name" id="first_name"
                                    value="{{ old('first_name', $user->first_name) }}" 
                                    class="form-control form-control-sm" required
                                    placeholder="{{ __('business.first_name') }}"
                                    autocomplete="given-name">
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="mb-3">
                                <label for="last_name" class="form-label">{{ __('business.last_name') }}:</label>
                                <input type="text" name="last_name" id="last_name"
                                    value="{{ old('last_name', $user->last_name) }}" 
                                    class="form-control form-control-sm"
                                    placeholder="{{ __('business.last_name') }}"
                                    autocomplete="family-name">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="email" class="form-label">{{ __('business.email') }}:*</label>
                                <input type="email" name="email" id="email" 
                                    value="{{ old('email', $user->email) }}"
                                    class="form-control form-control-sm" required 
                                    placeholder="{{ __('business.email') }}"
                                    autocomplete="email">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <div class="form-check mt-md-4">
                                    <input type="checkbox" name="is_active" id="is_active" value="1"
                                        {{ $is_checked_checkbox ? 'checked' : '' }} class="input-icheck form-check-input status">
                                    <label class="form-check-label" for="is_active">{{ __('lang_v1.status_for_user') }}</label>
                                    @show_tooltip(__('lang_v1.tooltip_enable_user_active'))
                                </div>
                            </div>
                        </div>
                    @endcomponent
                </div>

                <div class="col-md-12">
                    {{-- WIDGET 2: ROLES Y PERMISOS --}}
                    @component('components.widget', ['title' => __('lang_v1.roles_and_permissions'), 'body_class' => 'row gx-3 gy-2'])
                        <div class="col-md-4">
                            <div class="mb-3">
                                <div class="form-check">
                                    <input type="checkbox" name="allow_login" value="1"
                                        {{ !empty($user->allow_login) ? 'checked' : '' }}
                                        class="input-icheck form-check-input" id="allow_login">
                                    <label class="form-check-label" for="allow_login">{{ __('lang_v1.allow_login') }}</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 user_auth_fields {{ empty($user->allow_login) ? 'd-none' : '' }}">
                            <div class="row gx-3 gy-2">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="username" class="form-label">{{ __('business.username') }}:</label>
                                    <input type="text" name="username" id="username" 
                                        value="{{ old('username', $user->username) }}"
                                        class="form-control form-control-sm"
                                        placeholder="{{ __('business.username') }}"
                                        autocomplete="username">
                                    <p class="form-text">@lang('lang_v1.username_help')</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="password" class="form-label">{{ __('business.password') }}:</label>
                                    <input type="password" id="password" name="password" 
                                        class="form-control form-control-sm"
                                        placeholder="{{ __('business.password') }}"
                                        {{ empty($user->allow_login) ? 'required' : '' }}
                                        autocomplete="new-password"> {{-- Importante para UX --}}
                                    <p class="form-text">@lang('user.leave_password_blank')</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">{{ __('business.confirm_password') }}:</label>
                                    <input type="password" name="confirm_password" id="confirm_password" 
                                        class="form-control form-control-sm"
                                        placeholder="{{ __('business.confirm_password') }}"
                                        {{ empty($user->allow_login) ? 'required' : '' }}
                                        autocomplete="new-password">
                                </div>
                            </div>
                        </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="role" class="form-label">{{ __('user.role') }}:*</label>
                                @show_tooltip(__('lang_v1.admin_role_location_permission_help'))
                                <select name="role" id="role" class="form-select form-select-sm select2 w-100" style="width: 100%;" required>
                                    @foreach ($roles as $id => $role)
                                        {{-- Mejora: Uso de optional() para evitar crash si user->roles está vacío --}}
                                        <option value="{{ $id }}"
                                            {{ optional($user->roles->first())->id == $id ? 'selected' : '' }}>
                                            {{ $role }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <h4 class="fs-6 fw-semibold">
                                @lang('role.access_locations')
                                @show_tooltip(__('tooltip.access_locations_permission'))
                            </h4>
                        </div>
                        <div class="col-md-9">
                            <div class="col-md-12">
                                <div class="form-check">
                                    <input type="checkbox" name="access_all_locations" id="access_all_locations"
                                        value="access_all_locations" class="input-icheck form-check-input"
                                        {{ !is_array($permitted_locations) && $permitted_locations === 'all' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="access_all_locations">{{ __('role.all_locations') }}</label>
                                    @show_tooltip(__('tooltip.all_location_permission'))
                                </div>
                            </div>
                            @foreach ($locations as $location)
                                <div class="col-md-12">
                                    <div class="form-check">
                                        <input type="checkbox" name="location_permissions[]" id="location_{{ $location->id }}"
                                            value="location.{{ $location->id }}" class="input-icheck form-check-input"
                                            {{ is_array($permitted_locations) && in_array($location->id, $permitted_locations) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="location_{{ $location->id }}">{{ $location->name }}
                                            @if (!empty($location->location_id))
                                                ({{ $location->location_id }})
                                            @endif
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
@include('manage_user.partials.stock_view_permissions')
                    @endcomponent
                </div>

                <div class="col-md-12">
                    {{-- WIDGET 3: VENTAS Y COMISIONES --}}
                    @component('components.widget', ['title' => __('sale.sells'), 'body_class' => 'row gx-3 gy-2'])
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="cmmsn_percent" class="form-label">{{ __('lang_v1.cmmsn_percent') }}:</label>
                                <input type="text" name="cmmsn_percent" id="cmmsn_percent"
                                    value="{{ old('cmmsn_percent', $user->cmmsn_percent) }}"
                                    class="form-control form-control-sm input_number" 
                                    placeholder="{{ __('lang_v1.cmmsn_percent') }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="max_sales_discount_percent" class="form-label">{{ __('lang_v1.max_sales_discount_percent') }}:</label>
                                <input type="text" name="max_sales_discount_percent" id="max_sales_discount_percent"
                                    value="{{ old('max_sales_discount_percent', $user->max_sales_discount_percent) }}"
                                    class="form-control form-control-sm input_number"
                                    placeholder="{{ __('lang_v1.max_sales_discount_percent') }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <div class="form-check">
                                    <input type="checkbox" name="selected_contacts" value="1"
                                        {{ $user->selected_contacts ? 'checked' : '' }}
                                        class="input-icheck form-check-input" id="selected_contacts">
                                    <label class="form-check-label" for="selected_contacts">{{ __('lang_v1.allow_selected_contacts') }}</label>
                                    @show_tooltip(__('lang_v1.allow_selected_contacts_tooltip'))
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4 selected_contacts_div {{ !$user->selected_contacts ? 'd-none' : '' }}">
                            <div class="mb-3">
                                <label for="user_allowed_contacts" class="form-label">{{ __('lang_v1.selected_contacts') }}:</label>
                                <select name="selected_contact_ids[]" class="form-select form-select-sm select2 w-100" multiple
                                    style="width: 100%;" id="user_allowed_contacts">
                                    @foreach ($contact_access as $key => $contact)
                                        <option value="{{ $key }}" selected>{{ $contact }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @endcomponent
                </div>
            </div>

            @include('user.edit_profile_form_part', [
                'bank_details' => !empty($user->bank_details) ? json_decode($user->bank_details, true) : null,
            ])

            @if (!empty($form_partials))
                @foreach ($form_partials as $partial)
                    {!! $partial !!}
                @endforeach
            @endif

            <div class="row">
                <div class="col-md-12 text-center">
                    <button type="submit" class="btn btn-primary btn-sm" id="submit_user_button">
                        {{ __('messages.update') }}
                    </button>
                </div>
            </div>
        </form>
    </section>
@endsection

@section('javascript')
        <script type="text/javascript">
        $(document).ready(function() {
            function toggleVisibility(selector, isChecked) {
                if (isChecked) {
                    $(selector).removeClass('d-none');
                } else {
                    $(selector).addClass('d-none');
                }
            }

            $('#selected_contacts').on('change', function() {
                toggleVisibility('div.selected_contacts_div', this.checked);
            });

            $('#allow_login').on('change', function() {
                toggleVisibility('div.user_auth_fields', this.checked);
            });

            // Inicialización de Select2 con AJAX
            $('#user_allowed_contacts').select2({
                ajax: {
                    url: '/contacts/customers',
                    dataType: 'json',
                    delay: 250,
                    data: function(params) {
                        return {
                            q: params.term,
                            page: params.page,
                            all_contact: true
                        };
                    },
                    processResults: function(data) {
                        return { results: data };
                    },
                },
                templateResult: function(data) {
                    if (data.loading) return data.text;
                    
                    var template = '';
                    if (data.supplier_business_name) {
                        template += data.supplier_business_name + "<br>";
                    }
                    template += data.text + "<br>" + LANG.mobile + ": " + (data.mobile || '');
                    return template;
                },
                minimumInputLength: 1,
                escapeMarkup: function(markup) {
                    return markup; // Nota: Asegurar que el backend sanea estos datos
                },
            });

            // Validación del formulario
            $('form#user_edit_form').validate({
                onkeyup: false,
                rules: {
                    first_name: { required: true },
                    role: { required: true },
                    email: {
                        email: true,
                        remote: {
                            url: "/business/register/check-email",
                            type: "post",
                            data: {
                                email: function() { return $("#email").val(); },
                                user_id: {{ $user->id }}
                            }
                        }
                    },
                    password: { minlength: 8, strongPassword: true },
                    confirm_password: { equalTo: "#password" },
                    username: {
                        minlength: 5,
                        remote: {
                            url: "/business/register/check-username",
                            type: "post",
                            data: {
                                username: function() { return $("#username").val(); },
                                user_id: {{ $user->id }},
                                @if (!empty($username_ext))
                                    username_ext: "{{ $username_ext }}"
                                @endif
                            }
                        }
                    }
                },
                messages: {
                    password: { minlength: 'Usa al menos 8 caracteres, una mayuscula, una minuscula, un numero y un simbolo.' },
                    confirm_password: { equalTo: 'Las contrasenas no coinciden.' },
                    username: { remote: 'Invalid username or User already exist' },
                    email: { 
                        remote: '{{ __('validation.unique', ['attribute' => __('business.email')]) }}' 
                    }
                }
            });
        });
    </script>
@endsection
