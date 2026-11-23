@extends('layouts.app')
@section('title', __('superadmin::lang.superadmin') . ' | ' . __('superadmin::lang.packages'))

@section('content')
    @include('superadmin::layouts.nav')


    <section class="app-content-header">
        <h1 class="mb-0 fs-3">@lang('superadmin::lang.packages') <small class="d-block fs-6 fw-normal text-body-secondary">@lang('superadmin::lang.add_package')</small></h1>

    </section>


    <section class="app-content">


        <input type="hidden" id="p_code" value="{{ $currency->code }}">
        <input type="hidden" id="p_symbol" value="{{ $currency->symbol }}">
        <input type="hidden" id="p_thousand" value="{{ $currency->thousand_separator }}">
        <input type="hidden" id="p_decimal" value="{{ $currency->decimal_separator }}">

        <form action="{{ action('\Modules\Superadmin\Http\Controllers\PackagesController@store') }}" method="POST"
            id="add_package_form">
            @csrf



            <div class="card">
                <div class="card-body">
                    <div class="row">

                        <div class="col-sm-6">
                            <div class="mb-3">

                                <label for="name" class="form-label">{{ __('lang_v1.name') }}:</label>
                                <input type="text" name="name" id="name" class="form-control form-control-sm" required>
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="mb-3">

                                <label for="description" class="form-label">{{ __('superadmin::lang.description') }}:</label>
                                <input type="text" name="description" id="description" class="form-control form-control-sm" required>
                            </div>
                        </div>

                        <div class="clearfix"></div>

                        <div class="col-sm-6">
                            <div class="mb-3">

                                <label for="location_count" class="form-label">{{ __('superadmin::lang.location_count') }}:</label>
                                <input type="number" name="location_count" id="location_count" class="form-control form-control-sm"
                                    required min="0">
                                <span class="form-text">@lang('superadmin::lang.infinite_help')</span>
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="mb-3">

                                <label for="user_count" class="form-label">{{ __('superadmin::lang.user_count') }}:</label>
                                <input type="number" name="user_count" id="user_count" class="form-control form-control-sm" required
                                    min="0">
                                <span class="form-text">@lang('superadmin::lang.infinite_help')</span>
                            </div>
                        </div>

                        <div class="clearfix"></div>

                        <div class="col-sm-6">
                            <div class="mb-3">

                                <label for="product_count" class="form-label">{{ __('superadmin::lang.product_count') }}:</label>
                                <input type="number" name="product_count" id="product_count" class="form-control form-control-sm" required
                                    min="0">
                                <span class="form-text">@lang('superadmin::lang.infinite_help')</span>
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="mb-3">

                                <label for="invoice_count" class="form-label">{{ __('superadmin::lang.invoice_count') }}:</label>
                                <input type="number" name="invoice_count" id="invoice_count" class="form-control form-control-sm" required
                                    min="0">
                                <span class="form-text">@lang('superadmin::lang.infinite_help')</span>
                            </div>
                        </div>

                        <div class="clearfix"></div>

                        <div class="col-sm-6">
                            <div class="mb-3">

                                <label for="interval" class="form-label">{{ __('superadmin::lang.interval') }}:</label>
                                <select name="interval" id="interval" class="form-select form-select-sm select2 w-100" required>
                                    <option value="">{{ __('messages.please_select') }}</option>
                                    @foreach ($intervals as $key => $value)
                                        <option value="{{ $key }}">{{ $value }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>


                        <div class="col-sm-6">
                            <div class="mb-3">

                                <label for="interval_count" class="form-label">{{ __('superadmin::lang.interval_count') }}:</label>
                                <input type="number" name="interval_count" id="interval_count" class="form-control form-control-sm"
                                    required min="1">
                            </div>
                        </div>

                        <div class="clearfix"></div>

                        <div class="col-sm-6">
                            <div class="mb-3">

                                <label for="trial_days" class="form-label">{{ __('superadmin::lang.trial_days') }}:</label>
                                <input type="number" name="trial_days" id="trial_days" class="form-control form-control-sm" required
                                    min="0">
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="mb-3">

                                <label for="price" class="form-label">{{ __('superadmin::lang.price') }}:</label>
                                @show_tooltip(__('superadmin::lang.tooltip_pkg_price'))

                                <div class="input-group input-group-sm">
                                    <span class="input-group-text" id="basic-addon3"><b>{{ $currency->code }}
                                            {{ $currency->symbol }}</b></span>
                                    <input type="text" name="price" id="price"
                                        class="form-control form-control-sm input_number" required>
                                </div>
                                <span class="form-text">
                                    0 = @lang('superadmin::lang.free_package')
                                </span>
                            </div>
                        </div>

                        <div class="clearfix"></div>

                        <div class="col-sm-6">
                            <div class="mb-3">

                                <label for="sort_order" class="form-label">{{ __('superadmin::lang.sort_order') }}:</label>
                                <input type="number" name="sort_order" id="sort_order" class="form-control form-control-sm" required
                                    value="1">
                            </div>
                        </div>

                        <div class="clearfix"></div>

                        <div class="col-sm-6">
                            <div class="form-check">
                                <input type="checkbox" name="is_private" id="is_private" class="form-check-input input-icheck" value="1">
                                <label class="form-check-label" for="is_private">{{ __('superadmin::lang.private_superadmin_only') }}</label>
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="form-check">
                                <input type="checkbox" name="is_one_time" id="is_one_time" class="form-check-input input-icheck" value="1">
                                <label class="form-check-label" for="is_one_time">{{ __('superadmin::lang.one_time_only_subscription') }}</label>
                            </div>
                        </div>

                        <div class="clearfix"></div>

                        <div class="col-sm-4">
                            <div class="form-check">
                                <input type="checkbox" name="enable_custom_link" id="enable_custom_link"
                                    class="form-check-input input-icheck" value="1">
                                <label class="form-check-label" for="enable_custom_link">{{ __('superadmin::lang.enable_custom_subscription_link') }}</label>
                            </div>
                        </div>


                        <div id="custom_link_div" class="d-none">
                            <div class="col-sm-4">
                                <div class="mb-3">
                                    <label for="custom_link" class="form-label">{{ __('superadmin::lang.custom_link') }}:</label>
                                    <input type="text" name="custom_link" id="custom_link" class="form-control form-control-sm">
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="mb-3">
                                    <label for="custom_link_text" class="form-label">{{ __('superadmin::lang.custom_link_text') }}:</label>
                                    <input type="text" name="custom_link_text" id="custom_link_text"
                                        class="form-control form-control-sm">
                                </div>
                            </div>
                        </div>

                        <div class="clearfix"></div>


                        @foreach ($permissions as $module => $module_permissions)
                            @foreach ($module_permissions as $permission)
                                <div class="col-sm-3">
                                    <div class="form-check">
                                        <input type="checkbox" name="custom_permissions[{{ $permission['name'] }}]"
                                            id="permission_{{ $permission['name'] }}" class="form-check-input input-icheck" value="1"
                                            @if ($permission['default']) checked @endif>
                                        <label class="form-check-label" for="permission_{{ $permission['name'] }}">{{ $permission['label'] }}</label>
                                    </div>
                                </div>
                            @endforeach
                        @endforeach

                        <div class="col-sm-3">
                            <div class="form-check">
                                <input type="checkbox" name="is_active" id="is_active" class="form-check-input input-icheck" value="1" checked>
                                <label class="form-check-label" for="is_active">{{ __('superadmin::lang.is_active') }}</label>
                            </div>
                        </div>



                    </div>

                    <div class="row">
                        <div class="col-sm-12">
                            <button type="submit" class="btn btn-sm btn-primary float-end">@lang('messages.save')</button>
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
            $('form#add_package_form').validate();
        });
        $('#enable_custom_link').on('ifChecked', function(event) {
            $("div#custom_link_div").removeClass('d-none');
        });
        $('#enable_custom_link').on('ifUnchecked', function(event) {
            $("div#custom_link_div").addClass('d-none');
        });
    </script>
@endsection
