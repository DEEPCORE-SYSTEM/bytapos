<tbody class="product_rows" id="product_{{$product->id}}">
<tr class="bg-success text-white">
<td>{{$product->name}} ({{$product->sku}})</td>
<td>
<select name="products[{{ $product->id }}][category_id]" class="form-select form-select-sm select2 w-100 category_id"
style="width: 100%;">
<option value="">{{ __('messages.please_select') }}</option>
@foreach($categories as $key => $value)
<option value="{{ $key }}" {{ $product->category_id == $key ? 'selected' : '' }}>{{ $value }}</option>
@endforeach
</select>
</td>
<td>
<select name="products[{{ $product->id }}][sub_category_id]"
class="form-select form-select-sm select2 w-100 sub_category_id" style="width: 100%;">
<option value="">{{ __('messages.please_select') }}</option>
@foreach($sub_categories[$product->category_id] ?? [] as $key => $value)
<option value="{{ $key }}" {{ $product->sub_category_id == $key ? 'selected' : '' }}>{{ $value }}
</option>
@endforeach
</select>
</td>
<td>
<select name="products[{{ $product->id }}][brand_id]" class="form-select form-select-sm select2 w-100"
style="width: 100%;">
<option value="">{{ __('messages.please_select') }}</option>
@foreach($brands as $key => $value)
<option value="{{ $key }}" {{ $product->brand_id == $key ? 'selected' : '' }}>{{ $value }}</option>
@endforeach
</select>
</td>
<td>
<select name="products[{{ $product->id }}][tax]" class="form-select form-select-sm select2 w-100 row_tax"
style="width: 100%;">
<option value="">{{ __('messages.please_select') }}</option>
@foreach($taxes as $key => $value)
<option value="{{ $key }}" data-rate="{{ $tax_attributes[$key]['data-rate'] ?? 0 }}" {{ $product->tax == $key ? 'selected' : '' }}>{{ $value }}</option>
@endforeach
</select>
</td>
<td>
<select name="products[{{ $product->id }}][product_locations][]" class="form-select form-select-sm select2 w-100" multiple>
@foreach($business_locations as $key => $value)
<option value="{{ $key }}"
{{ in_array($key, $product->product_locations->pluck('id')->toArray()) ? 'selected' : '' }}>
{{ $value }}
</option>
@endforeach
</select>
</td>
</tr>
<tr>
<td colspan="6">
<table class="table align-middle table-sm mb-0">
<thead>
<tr>
<th>@lang('lang_v1.variation')</th>
<th>@lang('product.default_purchase_price')</th>
<th>@lang('product.profit_percent') @show_tooltip(__('tooltip.profit_percent'))</th>
<th>@lang('product.default_selling_price')</th>
<th>@lang('lang_v1.group_price')</th>
</tr>
</thead>
<tbody>
@foreach($product->variations as $variation)
<tr class="variation_row">
@include('product.partials.bulk_edit_variation_row')
</tr>
@endforeach
</tbody>
</table>
</td>
</tr>
</tbody>
