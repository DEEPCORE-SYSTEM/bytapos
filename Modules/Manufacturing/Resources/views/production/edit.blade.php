@extends('layouts.app')
@section('title', __('manufacturing::lang.production'))

@section('content')
@include('manufacturing::layouts.nav')

<section class="app-content-header">
    <h1 class="mb-0 fs-3">@lang('manufacturing::lang.production') </h1>
</section>


<section class="app-content">

    
    <form action="{{ action('\Modules\Manufacturing\Http\Controllers\ProductionController@update', [$production_purchase->id]) }}" method="POST" id="production_form" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        @component('components.widget', ['class' => ''])
            <div class="row">
                
                <div class="col-sm-3">
                    <div class="mb-3">
                        <label for="ref_no" class="form-label">{{ __('purchase.ref_no') }}:</label>
                        <input type="text" name="ref_no" id="ref_no" class="form-control form-control-sm" value="{{ $production_purchase->ref_no }}">
                    </div>
                </div>

                
                <div class="col-sm-3">
                    <div class="mb-3">
                        <label for="transaction_date" class="form-label">{{ __('manufacturing::lang.mfg_date') }}:*</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">
                                <i class="fa fa-calendar"></i>
                            </span>
                            <input type="text" name="transaction_date" id="transaction_date" class="form-control form-control-sm" value="{{ @format_datetime($production_purchase->transaction_date) }}" readonly required>
                        </div>
                    </div>
                </div>

                
                <div class="col-sm-3">
                    <div class="mb-3">
                        <label for="location_id" class="form-label">{{ __('purchase.business_location') }}:*</label>
                        <select name="location_id" id="location_id" class="form-select form-select-sm select2 w-100" required>
                            <option value="">{{ __('messages.please_select') }}</option>
                            @foreach($business_locations as $key => $value)
                                <option value="{{ $key }}" {{ $key == $production_purchase->location_id ? 'selected' : '' }}>{{ $value }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                
                @php
                    $purchase_line = $production_purchase->purchase_lines[0];
                @endphp
                <div class="col-sm-3">
                    <div class="mb-3">
                        <label for="production_product" class="form-label">{{ __('sale.product') }}:*</label>
                        <select id="production_product" class="form-select form-select-sm" disabled>
                            @foreach($recipe_dropdown as $key => $value)
                                <option value="{{ $key }}" {{ $key == $purchase_line->variation_id ? 'selected' : '' }}>{{ $value }}</option>
                            @endforeach
                        </select>
                        <input type="hidden" name="variation_id" value="{{ $purchase_line->variation_id }}">
                    </div>
                </div>

                
                <div class="col-sm-3">
                    <div class="mb-3">
                        <label for="recipe_quantity" class="form-label">{{ __('lang_v1.quantity') }}:*</label>
                        <div class="input-group input-group-sm">
                            <input type="text" name="quantity" id="recipe_quantity" class="form-control form-control-sm input_number" value="{{ @num_format($quantity) }}" required>
                            <span class="input-group-text">{{ $unit_name }}</span>
                        </div>
                    </div>
                </div>
            </div>
        @endcomponent

        @component('components.widget', ['class' => '', 'title' => __('manufacturing::lang.ingredients')])
            <div class="row">
                <div class="col-md-12">
                    <div id="enter_ingredients_table">
                        @include('manufacturing::recipe.ingredients_for_production')
                    </div>
                </div>
            </div>

            <div class="row">
                
                @if(request()->session()->get('business.enable_lot_number') == 1)
                    <div class="col-sm-3">
                        <div class="mb-3">
                            <label for="lot_number" class="form-label">{{ __('lang_v1.lot_number') }}:</label>
                            <input type="text" name="lot_number" id="lot_number" class="form-control form-control-sm" value="{{ $purchase_line->lot_number }}">
                        </div>
                    </div>
                @endif

                
                @if(session('business.enable_product_expiry'))
                    <div class="col-sm-3">
                        <div class="mb-3">
                            <label for="exp_date" class="form-label">{{ __('product.exp_date') }}:*</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">
                                    <i class="fa fa-calendar"></i>
                                </span>
                                <input type="text" name="exp_date" id="exp_date" class="form-control form-control-sm" value="{{ !empty($purchase_line->exp_date) ? @format_date($purchase_line->exp_date) : '' }}" readonly>
                            </div>
                        </div>
                    </div>
                @endif

                
                <div class="col-md-3">
                    <div class="mb-3">
                        <label for="mfg_wasted_units" class="form-label">{{ __('manufacturing::lang.waste_units') }}:</label>
                        <div class="input-group input-group-sm">
                            <input type="text" name="mfg_wasted_units" id="mfg_wasted_units" class="form-control form-control-sm input_number" value="{{ @num_format($production_purchase->mfg_wasted_units) }}">
                            <span class="input-group-text">{{ $unit_name }}</span>
                        </div>
                    </div>
                </div>

                
                <div class="col-md-3">
                    <div class="mb-3">
                        <label for="production_cost" class="form-label">{{ __('manufacturing::lang.production_cost') }}:</label>
                        <div class="input_inline">
                            <input type="text" name="production_cost" id="production_cost" class="form-control form-control-sm input_number" value="{{ @num_format($production_purchase->mfg_production_cost) }}">
                            <select name="mfg_production_cost_type" class="form-select form-select-sm">
                                <option value="fixed" {{ $production_purchase->mfg_production_cost_type == 'fixed' ? 'selected' : '' }}>{{ __('lang_v1.fixed') }}</option>
                                <option value="percentage" {{ $production_purchase->mfg_production_cost_type == 'percentage' ? 'selected' : '' }}>{{ __('lang_v1.percentage') }}</option>
                                <option value="per_unit" {{ $production_purchase->mfg_production_cost_type == 'per_unit' ? 'selected' : '' }}>{{ __('manufacturing::lang.per_unit') }}</option>
                            </select>
                        </div>
                        <p>
                            <strong>{{ __('manufacturing::lang.total_production_cost') }}:</strong>
                            <span id="total_production_cost" class="display_currency" data-currency_symbol="true">{{ $total_production_cost }}</span>
                        </p>
                    </div>
                </div>
            </div>

            
            <div class="row">
                <div class="col-md-3 offset-md-9">
                    <input type="hidden" name="final_total" id="final_total" value="{{ @num_format($production_purchase->final_total) }}">
                    <strong>{{ __('manufacturing::lang.total_cost') }}:</strong>
                    <span id="final_total_text" class="display_currency" data-currency_symbol="true">{{ $production_purchase->final_total }}</span>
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

	<script type="text/javascript">
		$(document).ready( function () {
			calculateRecipeTotal();
		});
	</script>
@endsection
