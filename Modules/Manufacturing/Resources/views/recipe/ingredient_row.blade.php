<tr>
    <td>

        <i class="fas fa-sort float-start handle cursor-pointer" title="@lang('lang_v1.sort_order')"></i>&nbsp;


        {{ $ingredient->full_name }}


        <input type="hidden" class="ingredient_price" value="{{ $ingredient->dpp_inc_tax }}">


        <input type="hidden" name="ingredients[{{ $row_index }}][ingredient_id]" class="ingredient_id"
            value="{{ $ingredient->id }}">


        <input type="hidden" name="ingredients[{{ $row_index }}][sort_order]" class="sort_order"
            value="{{ $ingredient->sort_order ?? ($sort_order ?? '') }}">


        @if (!empty($ingredient->ingredient_line_id))
            <input type="hidden" name="ingredients[{{ $row_index }}][ingredient_line_id]"
                value="{{ $ingredient->ingredient_line_id }}">
        @endif


        @if (!empty($ingredient->mfg_ingredient_group_id))
            <input type="hidden" name="ingredients[{{ $row_index }}][mfg_ingredient_group_id]"
                value="{{ $ingredient->mfg_ingredient_group_id }}">
        @endif


        @if (isset($ig_index))
            <input type="hidden" name="ingredients[{{ $row_index }}][ig_index]" value="{{ $ig_index }}">
        @endif
    </td>


    <td>
        <div class="input-group input-group-sm">
            <input type="text" name="ingredients[{{ $row_index }}][waste_percent]"
                class="form-control input_number waste_percent form-control-sm" placeholder="@lang('lang_v1.waste_percent')"
                value="{{ isset($ingredient->waste_percent) ? number_format($ingredient->waste_percent, 2) : 0 }}">
            <span class="input-group-text"><i class="fa fa-percent"></i></span>
        </div>
    </td>


    <td>
        <div class="{{ empty($ingredient->sub_units) ? 'input-group' : 'input_inline' }}">
            <input type="text" name="ingredients[{{ $row_index }}][quantity]"
                class="form-control input_number quantity form-control-sm" placeholder="@lang('lang_v1.quantity')" required
                value="{{ isset($ingredient->quantity) ? number_format($ingredient->quantity, 2) : 1 }}">

            <span class="{{ empty($ingredient->sub_units) ? 'input-group-text' : '' }}">
                @if (!empty($ingredient->sub_units))
                    <select name="ingredients[{{ $row_index }}][sub_unit_id]"
                        class="form-select form-select-sm form-control-sm row_sub_unit_id">
                        @foreach ($ingredient->sub_units as $key => $value)
                            <option value="{{ $key }}" data-multiplier="{{ $value['multiplier'] }}"
                                {{ !empty($ingredient->sub_unit_id) && $key == $ingredient->sub_unit_id ? 'selected' : '' }}>
                                {{ $value['name'] }}
                            </option>
                        @endforeach
                    </select>
                @else
                    {{ $ingredient->unit }}
                @endif
            </span>
        </div>
    </td>


    @php
        $price =
            (!empty($ingredient->quantity)
                ? $ingredient->quantity * $ingredient->dpp_inc_tax
                : $ingredient->dpp_inc_tax) * $ingredient->multiplier;
    @endphp
    <td>
        <span class="ingredient_price">{{ number_format($price, 2) }}</span>
    </td>


    <td>
        <button type="button" class="btn btn-danger btn-sm remove_ingredient">
            <i class="fas fa-times"></i>
        </button>
    </td>
</tr>
