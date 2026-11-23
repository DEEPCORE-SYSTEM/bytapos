@extends('layouts.app')
@section('title', __('lang_v1.manage_modules'))
@section('content')
    <section class="app-content-header">
        <h1 class="mb-0 fs-3">
            @lang('lang_v1.manage_modules')
            <small class="d-block fs-6 fw-normal text-body-secondary">Only superadmin can access manage modules</small>
        </h1>
        <button type="button" class="btn btn-sm btn-primary upload_module_btn mt-1">
            <i class="fas fa-upload"></i>
            @lang('lang_v1.upload_module')
        </button>
    </section>
    <section class="app-content">
        <div class="row">
            <div class="col-md-12 form_col" style="display: none;">
                @component('components.widget')
                    <form action="{{ action('\\App\\Http\\Controllers\\Install\\ModulesController@uploadModule') }}"
                        method="POST" id="upload_module_form" enctype="multipart/form-data" style="display:none">
                        @csrf
                        <div class="row">
                            <div class="col-md-5">
                                <div class="mb-3">
                                    <label for="module" class="form-label">{{ __('lang_v1.upload_module') }}:*</label>
                                    <input type="file" name="module" id="module" class="form-control form-control-sm" required accept="application/zip">
                                    <p class="form-text">
                                        {{ __('lang_v1.pls_upload_valid_zip_file') }}
                                    </p>
                                </div>
                            </div>
                            <div class="clearfix"></div>
                            <div class="col-sm-4">
                                <button type="submit" class="btn btn-primary btn-sm">
                                    {{ __('lang_v1.upload') }}
                                </button>
                                &nbsp;
                                <button type="button" class="btn btn-danger btn-sm cancel_upload_btn">
                                    {{ __('messages.cancel') }}
                                </button>
                            </div>
                        </div>
                    </form>
                @endcomponent()
            </div>
            <div class="col-md-12">
                @component('components.widget')
                    <table class="table align-middle">
                        <tr class="success">
                            <th class="col-md-1">#</th>
                            <th class="col-md-4">@lang('lang_v1.modules')</th>
                            <th class="col-md-7">@lang('lang_v1.description')</th>
                        </tr>
                        @foreach ($modules as $module)
                            <tr>
                                <td>
                                    {{ $loop->iteration }}
                                </td>
                                <td>
                                    <strong>{{ $module['name'] }}</strong> <br />
                                    @if (!$module['is_installed'])
                                        @if(in_array($module['name'], ['Facturacion', 'Essentials'], true))
                                            @if($module['install_link'] !== '#')
                                                <form action="{{ $module['install_link'] }}" method="post" style="display: inline;">
                                                    @csrf
                                                    <button type="submit" class="btn btn-success btn-sm" @if($is_demo) disabled title="@lang('lang_v1.disabled_in_demo')" @endif>
                                                        @lang('lang_v1.install')
                                                    </button>
                                                </form>
                                            @else
                                                <button type="button" class="btn btn-outline-secondary btn-sm" disabled
                                                    title="El módulo está deshabilitado y no registró su ruta de instalación.">
                                                    @lang('lang_v1.install')
                                                </button>
                                            @endif
                                        @else
                                            <a class="btn btn-success btn-sm"
                                                @if ($is_demo) href="#"
title="@lang('lang_v1.disabled_in_demo')" disabled @else
href="{{ $module['install_link'] }}" @endif>
                                                @lang('lang_v1.install')</a>
                                        @endif
                                    @else
                                        @if($module['uninstall_link'] !== '#')
                                            <form action="{{ $module['uninstall_link'] }}" method="post" style="display: inline;"
                                                onsubmit="return confirm('Do you really want to uninstall the module? Module will be uninstall but the data will not be deleted')">
                                                @csrf
                                                <button type="submit" class="btn btn-warning btn-sm" @if($is_demo) disabled title="@lang('lang_v1.disabled_in_demo')" @endif>
                                                    @lang('lang_v1.uninstall')
                                                </button>
                                            </form>
                                        @else
                                            <button type="button" class="btn btn-outline-secondary btn-sm" disabled
                                                title="El módulo está deshabilitado y no registró su ruta de desinstalación.">
                                                @lang('lang_v1.uninstall')
                                            </button>
                                        @endif
                                    @endif
                                    <form
                                        action="{{ action('Install\ModulesController@destroy', ['manage_module' => $module['name']]) }}"
                                        style="display: inline;" method="post"
                                        onsubmit="return confirm('Do you really want to delete the module? Module code will be deleted but the data will not be deleted')">
                                        @method('DELETE')
                                        @csrf
                                        <button type="submit" class="btn btn-danger btn-sm"
                                            @if ($is_demo) disabled="disabled"
title="@lang('lang_v1.disabled_in_demo')" @endif>
                                            @lang('messages.delete')
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    {{ $module['description'] }} <br />
                                    @if (!empty($module['version']) && is_array($module['version']))
                                        <small class="badge bg-body-secondary">@lang('lang_v1.version')
                                            {{ $module['version']['installed_version'] }}</small>
                                    @endif
                                    @if (!empty($module['version']) && is_array($module['version']) && $module['version']['is_update_available'])
                                        <div class="alert alert-warning mt-1">
                                            <i class="fas fa-sync"></i> {{ strip_tags(__('lang_v1.module_new_version', ['module' => $module['name'], 'link' => '#'])) }}
                                            @if($module['update_link'] !== '#')
                                                <form action="{{ $module['update_link'] }}" method="post" style="display: inline; margin-left: 8px;">
                                                    @csrf
                                                    <button type="submit" class="btn btn-warning btn-sm" @if($is_demo) disabled title="@lang('lang_v1.disabled_in_demo')" @endif>
                                                        @lang('messages.update')
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        <tr>
                            <td colspan="3">&nbsp;</td>
                        </tr>
                        @php
                            if (!is_array($mods)) {
                                $mods = [];
                            }
                        @endphp
                        @foreach ($mods as $mod)
                            @if (!isset($modules[$mod['n']]))
                                <tr>
                                    <td><i class="fas fa-hand-point-right fa-2x"></i></td>
                                    <td>
                                        <strong>{{ $mod['dn'] }}</strong> <br />
                                        <button type="button" onclick="window.open('{{ $mod['u'] }}', '_blank')"
                                            class="btn btn-sm btn-success"><i class="fas fa-money-bill"></i> Buy</button>
                                    </td>
                                    <td>
                                        {{ $mod['d'] }}
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </table>
                @endcomponent()
            </div>
        </div>
    </section>
@endsection
@section('javascript')
    <script type="text/javascript">
        $(document).on('click', '.upload_module_btn', function() {
            $(".form_col,form#upload_module_form").fadeToggle();
        });
        $(document).on('click', '.cancel_upload_btn', function() {
            $("form#upload_module_form")[0].reset();
            $(".form_col,form#upload_module_form").fadeOut();
        });
    </script>
@endsection
