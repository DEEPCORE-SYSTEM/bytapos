@extends('layouts.app')
@section('title', __('manufacturing::lang.production'))

@section('content')
    @include('manufacturing::layouts.nav')

    <section class="app-content-header">
        <h1 class="mb-0 fs-3">@lang('manufacturing::lang.production')</h1>
    </section>

    <section class="app-content">
        <form action="{{ action('\Modules\Manufacturing\Http\Controllers\ProductionController@store') }}" method="POST"
            id="production_form" enctype="multipart/form-data">
            @csrf

            @component('components.widget', ['class' => ''])
                <div class="row">
                    <div class="col-sm-3">
                        <div class="mb-3">
                            <label for="ref_no" class="form-label">{{ __('purchase.ref_no') }}:</label>
                            <input type="text" name="ref_no" id="ref_no" class="form-control form-control-sm">
                        </div>
                    </div>

                    <div class="col-sm-3">
                        <div class="mb-3">
                            <label for="transaction_date" class="form-label">{{ __('manufacturing::lang.mfg_date') }}:</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">
                                    <i class="fa fa-calendar"></i>
                                </span>
                                <input type="text" name="transaction_date" id="transaction_date" class="form-control form-control-sm"
                                    value="{{ now() }}" readonly required>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-3">
                        <div class="mb-3">
                            <label for="location_id" class="form-label">{{ __('purchase.business_location') }}:</label>
                            <select name="location_id" id="location_id" class="form-select form-select-sm select2 w-100" required>
                                <option value="">{{ __('messages.please_select') }}</option>
                                @foreach ($business_locations as $key => $location)
                                    <option value="{{ $key }}" {{ count($business_locations) == 1 ? 'selected' : '' }}>
                                        {{ $location }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-sm-3">
                        <div class="mb-3">
                            <label for="variation_id" class="form-label">{{ __('sale.product') }}:</label>
                            <select name="variation_id" id="variation_id" class="form-select form-select-sm select2 w-100" required>
                                <option value="">{{ __('messages.please_select') }}</option>
                                @foreach ($recipe_dropdown as $key => $recipe)
                                    <option value="{{ $key }}">{{ $recipe }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-sm-3">
                        <div class="mb-3">
                            <label for="recipe_quantity" class="form-label">{{ __('lang_v1.quantity') }}:</label>
                            <div class="input-group input-group-sm" id="recipe_quantity_input">
                                <input type="text" name="quantity" id="recipe_quantity"
                                    class="form-control form-control-sm input_number" value="1" required>
                                <span class="input-group-text" id="unit_html"></span>
                            </div>
                        </div>
                    </div>
                </div>
            @endcomponent

            @component('components.widget', ['class' => '', 'title' => __('manufacturing::lang.ingredients')])
                <div class="row">
                    <div class="col-md-12">
                        <div id="enter_ingredients_table" class="text-center">
                            <i>@lang('manufacturing::lang.add_ingredients_tooltip')</i>
                        </div>
                    </div>
                </div>

                <br>

                <div class="row">
                    @if (session('business.enable_lot_number'))
                        <div class="col-sm-3">
                            <div class="mb-3">
                                <label for="lot_number" class="form-label">{{ __('lang_v1.lot_number') }}:</label>
                                <input type="text" name="lot_number" id="lot_number" class="form-control form-control-sm">
                            </div>
                        </div>
                    @endif

                    @if (session('business.enable_product_expiry'))
                        <div class="col-sm-3">
                            <div class="mb-3">
                                <label for="exp_date" class="form-label">{{ __('product.exp_date') }}:</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-calendar"></i>
                                    </span>
                                    <input type="text" name="exp_date" id="exp_date" class="form-control form-control-sm" readonly>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="mfg_wasted_units" class="form-label">{{ __('manufacturing::lang.waste_units') }}:</label>
                            <div class="input-group input-group-sm">
                                <input type="text" name="mfg_wasted_units" id="mfg_wasted_units"
                                    class="form-control form-control-sm input_number" value="0">
                                <span class="input-group-text" id="wasted_units_text"></span>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="production_cost" class="form-label">{{ __('manufacturing::lang.production_cost') }}:</label>
                            <div class="input_inline">
                                <input type="text" name="production_cost" id="production_cost"
                                    class="form-control form-control-sm input_number" value="0">
                                <select name="mfg_production_cost_type" id="mfg_production_cost_type"
                                    class="form-select form-select-sm">
                                    <option value="fixed">{{ __('lang_v1.fixed') }}</option>
                                    <option value="percentage">{{ __('lang_v1.percentage') }}</option>
                                    <option value="per_unit">{{ __('manufacturing::lang.per_unit') }}</option>
                                </select>
                            </div>
                            <p>
                                <strong>{{ __('manufacturing::lang.total_production_cost') }}:</strong>
                                <span id="total_production_cost" class="display_currency"
                                    data-currency_symbol="true">0</span>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3 offset-md-9">
                        <input type="hidden" name="final_total" id="final_total" value="0">
                        <strong>{{ __('manufacturing::lang.total_cost') }}:</strong>
                        <span id="final_total_text" class="display_currency" data-currency_symbol="true">0</span>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3 offset-md-9">
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="finalize" id="finalize" value="1">
                                <label class="form-check-label" for="finalize">{{ __('manufacturing::lang.finalize') }}</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <button type="submit" class="btn btn-sm btn-primary float-end">{{ __('messages.submit') }}</button>
                    </div>
                </div>
            @endcomponent
        </form>
    </section>
@endsection

@section('javascript')
    @include('manufacturing::production.production_script')
@endsection
