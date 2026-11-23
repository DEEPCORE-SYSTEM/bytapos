@extends('layouts.app')
@section('title', __('manufacturing::lang.add_ingredients'))

@section('content')
    @include('manufacturing::layouts.nav')

    <section class="app-content-header">
        <h1 class="mb-0 fs-3">@lang('manufacturing::lang.add_ingredients')</h1>
    </section>

    <section class="app-content">
        @php
            $ingredient_groups = [];
            $ungrouped_ingredients = [];
            $ingredient_total = 0;

            foreach ($ingredients as $ingredient) {
                $price = ($ingredient['quantity'] ?? 0) * ($ingredient['dpp_inc_tax'] ?? 0) * ($ingredient['multiplier'] ?? 1);
                $ingredient_total += $price;

                if (empty($ingredient['mfg_ingredient_group_id'])) {
                    $ungrouped_ingredients[] = $ingredient;
                } else {
                    $ingredient_groups[$ingredient['mfg_ingredient_group_id']][] = $ingredient;
                }
            }

            $row_index = 0;
            $next_ig_index = count($ingredient_groups);
            $selected_production_cost_type = $recipe->production_cost_type ?? 'fixed';
            $has_sub_units = is_array($unit_html);
        @endphp

        <form action="{{ action('\Modules\Manufacturing\Http\Controllers\RecipeController@store') }}" method="POST"
            id="recipe_form">
            @csrf
            <input type="hidden" id="row_index" value="{{ count($ingredients) }}">
            <input type="hidden" id="ig_index" value="{{ $next_ig_index }}">

            <div id="box_group">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title fs-6 fw-semibold">
                            <strong>@lang('sale.product'): </strong>
                            {{ $variation->product_name }}
                            @if ($variation->product_type == 'variable')
                                - {{ $variation->product_variation_name }} - {{ $variation->name }}
                            @endif
                        </h4>
                    </div>

                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-12">
                                <button type="button" class="btn btn-sm btn-success float-end" id="add_ingredient_group">
                                    @lang('manufacturing::lang.add_ingredient_group')
                                </button>
                            </div>

                            <div class="col-md-10 offset-md-1">
                                <div class="mb-3">
                                    <label for="search_product" class="form-label">@lang('manufacturing::lang.select_ingredient'):</label>

                                    <input type="text" name="search_product" id="search_product" class="form-control form-control-sm"
                                        placeholder="@lang('manufacturing::lang.select_ingredient')" autofocus>
                                    <input type="hidden" name="variation_id" value="{{ $variation->id }}">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <table class="table align-middle table-striped text-center ingredients_table">
                                    <thead>
                                        <tr>
                                            <th>@lang('manufacturing::lang.ingredient')</th>
                                            <th>@lang('manufacturing::lang.waste_percent')</th>
                                            <th>@lang('manufacturing::lang.final_quantity')</th>
                                            <th>@lang('lang_v1.price')</th>
                                            <th>&nbsp;</th>
                                        </tr>
                                    </thead>
                                    <tbody class="ingredient-row-sortable">
                                        @foreach ($ungrouped_ingredients as $ingredient)
                                            @include('manufacturing::recipe.ingredient_row', [
                                                'ingredient' => (object) $ingredient,
                                                'row_index' => $row_index,
                                            ])
                                            @php
                                                $row_index++;
                                            @endphp
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                @foreach ($ingredient_groups as $ingredient_group)
                    @php
                        $group_row_index = $row_index;
                        $row_index += count($ingredient_group);
                    @endphp
                    @include('manufacturing::recipe.ingredient_group', [
                        'ig_index' => $loop->index,
                        'ingredients' => $ingredient_group,
                        'ig_name' => $ingredient_group[0]['ingredient_group_name'] ?? '',
                        'ig_description' => $ingredient_group[0]['ig_description'] ?? '',
                        'row_index' => $group_row_index,
                    ])
                @endforeach
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12 text-end">
                            <strong>@lang('manufacturing::lang.ingredients_cost'): </strong>
                            <span id="ingredients_cost_text">{{ number_format($ingredient_total, 2) }}</span>
                            <input type="hidden" name="ingredients_cost" id="ingredients_cost"
                                value="{{ $ingredient_total }}">
                        </div>

                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="waste_percent" class="form-label">@lang('manufacturing::lang.wastage'):</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" name="waste_percent" id="waste_percent" class="form-control form-control-sm"
                                        value="{{ $recipe->waste_percent ?? 0 }}">
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="total_quantity" class="form-label">@lang('manufacturing::lang.total_output_quantity'):</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" name="total_quantity" id="total_quantity" class="form-control form-control-sm"
                                        value="{{ $recipe->total_quantity ?? 1 }}">
                                    <span class="{{ $has_sub_units ? '' : 'input-group-text' }}" id="unit_html">
                                        @if ($has_sub_units)
                                            <select name="sub_unit_id" class="form-select form-select-sm" id="sub_unit_id">
                                                @foreach ($unit_html as $key => $value)
                                                    <option value="{{ $key }}"
                                                        data-multiplier="{{ $value['multiplier'] }}"
                                                        data-unit_name="{{ $value['name'] }}"
                                                        {{ !empty($recipe->sub_unit_id) && $recipe->sub_unit_id == $key ? 'selected' : '' }}>
                                                        {{ $value['name'] }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        @else
                                            {{ $unit_html }}
                                        @endif
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="extra_cost" class="form-label">@lang('manufacturing::lang.production_cost'):</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" name="extra_cost" id="extra_cost" class="form-control form-control-sm"
                                        value="{{ $recipe->extra_cost ?? 0 }}">
                                    <select name="production_cost_type" id="production_cost_type" class="form-select form-select-sm">
                                        <option value="fixed"
                                            {{ $selected_production_cost_type == 'fixed' ? 'selected' : '' }}>
                                            @lang('lang_v1.fixed')
                                        </option>
                                        <option value="percentage"
                                            {{ $selected_production_cost_type == 'percentage' ? 'selected' : '' }}>
                                            @lang('lang_v1.percentage')
                                        </option>
                                        <option value="per_unit"
                                            {{ $selected_production_cost_type == 'per_unit' ? 'selected' : '' }}>
                                            @lang('manufacturing::lang.per_unit')
                                        </option>
                                    </select>
                                </div>
                                <span class="form-text">
                                    @lang('manufacturing::lang.production_cost'):
                                    <span id="total_production_cost">{{ number_format($total_production_cost, 2) }}</span>
                                </span>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="total" class="form-label">@lang('sale.total'):</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" name="total" id="total" class="form-control form-control-sm"
                                        value="{{ number_format($ingredient_total + $total_production_cost, 2) }}"
                                        readonly>
                                    <span class="input-group-text">{{ $currency_details->symbol }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label for="instructions" class="form-label">@lang('manufacturing::lang.recipe_instructions'):</label>
                                <textarea name="instructions" id="instructions" class="form-control form-control-sm">{{ $recipe->instructions ?? '' }}</textarea>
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

@stop
@section('javascript')
    @include('manufacturing::layouts.partials.common_script')
    <script type="text/javascript">
        window.initializeIngredientSortable = function(element) {
            element.sortable({
                cursor: "move",
                handle: ".handle",
                update: function(event, ui) {
                    $(this).children().each(function(index) {
                        $(this).find('input.sort_order').val(++index)
                    });
                }
            });
        };

        $(document).ready(function() {
            window.initializeIngredientSortable($('.ingredient-row-sortable'));
            calculateRecipeTotal();
        });
    </script>
@endsection
