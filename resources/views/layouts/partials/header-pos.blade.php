@php
    $businessLogo = session('business.logo');
    $go_back_url = action('SellPosController@index');
    $transaction_sub_type = '';
    $view_suspended_sell_url = action('SellController@index') . '?suspended=1';
    $pos_redirect_url = action('SellPosController@create');
    $register_location = ['location_id' => $transaction->location_id ?? $default_location->id ?? null];
@endphp
@if (!empty($pos_module_data))
    @foreach ($pos_module_data as $value)
        @php
            if (!empty($value['go_back_url'])) $go_back_url = $value['go_back_url'];
            if (!empty($value['transaction_sub_type'])) {
                $transaction_sub_type = $value['transaction_sub_type'];
                $view_suspended_sell_url .= '&transaction_sub_type=' . $transaction_sub_type;
                $pos_redirect_url .= '?sub_type=' . $transaction_sub_type;
            }
        @endphp
    @endforeach
@endif
<input type="hidden" name="transaction_sub_type" id="transaction_sub_type" value="{{ $transaction_sub_type }}">
<nav class="navbar navbar-expand bg-white border-bottom shadow-sm py-2 d-print-none pos-header" aria-label="POS toolbar">
    <div class="container-fluid d-flex align-items-center justify-content-between flex-wrap gap-2">
        <input type="hidden" id="pos_redirect_url" value="{{ $pos_redirect_url }}">
        
        {{-- Brand / POS Home Link --}}
        <a href="{{ $pos_redirect_url }}" aria-label="{{ __('sale.pos_sale') }}"
            class="pos-home d-flex align-items-center gap-2 text-decoration-none text-dark pe-2 pe-md-3 border-end">
            @if (!empty($businessLogo) && is_file(public_path('uploads/business_logos/'.$businessLogo)))
                <img src="{{ asset('uploads/business_logos/'.$businessLogo) }}"
                    alt="{{ session('business.name') }}"
                    style="height: clamp(28px, 6vw, 38px); max-width: clamp(90px, 28vw, 150px); width: auto; object-fit: contain;">
            @else
                <span class="btn btn-primary rounded-2 px-2 py-1 d-md-none">
                    <i class="fas fa-cash-register" aria-hidden="true"></i>
                </span>
                <span class="d-none d-md-block fw-bold text-truncate" style="max-width: 150px;">
                    {{ session('business.name') ?: 'POS' }}
                </span>
            @endif
        </a>

        {{-- Location & Meta (Responsive) --}}
        <div class="pos-location d-flex align-items-center gap-2 small text-nowrap flex-wrap flex-sm-nowrap">
            <span class="text-primary" title="{{ $transaction->location->name ?? $default_location->name ?? __('business.location') }}">
                <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
            </span>
            @if (empty($transaction->location_id))
                @if (count($business_locations) > 1)
                    @php $selected_location = old('select_location_id', $default_location->id ?? null); @endphp
                    <select name="select_location_id" class="form-select form-select-sm w-auto bg-light border-0 fw-semibold" id="select_location_id" aria-label="{{ __('business.location') }}" autocomplete="off"
                        style="max-width: 170px;" required autofocus>
                        @foreach ($business_locations as $location_id => $location_name)
                            <option value="{{ $location_id }}" {{ $selected_location == $location_id ? 'selected' : '' }}
                                @if (!empty($bl_attributes[$location_id]))
                                    @foreach ($bl_attributes[$location_id] as $attr_name => $attr_value)
                                        {{ $attr_name }}="{{ is_array($attr_value) ? implode(',', $attr_value) : e($attr_value ?? '') }}"
                                    @endforeach
                                @endif>{{ $location_name }}</option>
                        @endforeach
                    </select>
                @else
                    <span class="bg-light rounded-2 px-2 px-md-3 py-1.5 fw-semibold text-truncate" style="max-width: 160px;">{{ $default_location->name }}</span>
                @endif
            @endif
            @if (!empty($transaction->location_id))
                <span class="bg-light rounded-2 px-2 px-md-3 py-1.5 fw-semibold text-truncate" style="max-width: 160px;">{{ $transaction->location->name }}</span>
            @endif
            
            <span class="vr mx-1 d-none d-lg-inline-block"></span>
            <span class="text-body-secondary d-none d-lg-inline-flex align-items-center">
                <i class="far fa-calendar-alt me-1"></i>{{ @format_datetime('now') }}
            </span>
            <i class="fa fa-keyboard hover-q text-body-secondary d-none d-md-inline-block" aria-hidden="true" data-bs-container="body"
                data-bs-toggle="popover" data-bs-placement="bottom"
                data-bs-content="@include('sale_pos.partials.keyboard_shortcuts_details')" data-bs-html="true"
                data-bs-trigger="hover"></i>
        </div>

        {{-- Toolbar Action Buttons (Compact & Responsive) --}}
        <div class="pos-actions d-flex align-items-center gap-1 ms-auto flex-wrap justify-content-end">
            <a href="{{ $go_back_url }}" title="{{ __('lang_v1.go_back') }}" class="btn btn-sm btn-info rounded-2 px-2">
                <i class="fa fa-backward" aria-hidden="true"></i>
            </a>

            @can('close_cash_register')
                <button type="button" id="close_register" title="{{ __('cash_register.close_register') }}"
                    class="btn btn-sm btn-danger rounded-2 btn-modal px-2" data-container=".close_register_modal"
                    data-href="{{ action('CashRegisterController@getCloseRegister', $register_location) }}">
                    <i class="fa fa-window-close" aria-hidden="true"></i>
                </button>
            @endcan

            @can('view_cash_register')
                <button type="button" id="register_details" title="{{ __('cash_register.register_details') }}"
                    class="btn btn-sm btn-success rounded-2 btn-modal px-2" data-container=".register_details_modal"
                    data-href="{{ action('CashRegisterController@getRegisterDetails', $register_location) }}">
                    <i class="fa fa-briefcase" aria-hidden="true"></i>
                </button>
            @endcan

            <button title="@lang('lang_v1.calculator')" id="btnCalculator" type="button"
                class="btn btn-sm btn-success rounded-2 popover-default px-2" data-bs-toggle="popover" data-bs-trigger="click"
                data-bs-content='@include("layouts.partials.calculator")' data-bs-html="true" data-bs-placement="bottom">
                <i class="fa fa-calculator" aria-hidden="true"></i>
            </button>

            <button type="button" title="{{ __('lang_v1.full_screen') }}"
                class="btn btn-sm btn-primary rounded-2 d-none d-sm-inline-block px-2" id="full_screen">
                <i class="fa fa-window-maximize" aria-hidden="true"></i>
            </button>

            <button type="button" id="view_suspended_sales" title="{{ __('lang_v1.view_suspended_sales') }}"
                class="btn btn-sm btn-warning rounded-2 btn-modal px-2" data-container=".view_modal"
                data-href="{{ $view_suspended_sell_url }}">
                <i class="fa fa-pause-circle" aria-hidden="true"></i>
            </button>

            @if (Module::has('Repair') && $transaction_sub_type != 'repair')
                @include('repair::layouts.partials.pos_header')
            @endif

            @if (in_array('pos_sale', $enabled_modules) && !empty($transaction_sub_type))
                @can('sell.create')
                    <a href="{{ action('SellPosController@create') }}" title="@lang('sale.pos_sale')"
                        class="btn btn-sm btn-success px-2">
                        <i class="fa fa-th-large" aria-hidden="true"></i>
                        <span class="d-none d-md-inline ms-1">@lang('sale.pos_sale')</span>
                    </a>
                @endcan
            @endif

            @can('expense.add')
                <button type="button" title="{{ __('expense.add_expense') }}" class="btn btn-sm bg-primary text-white rounded-2 px-2"
                    id="add_expense">
                    <i class="fas fa-minus-circle" aria-hidden="true"></i>
                    <span class="d-none d-md-inline ms-1">@lang('expense.add_expense')</span>
                </button>
            @endcan
        </div>
    </div>
</nav>
