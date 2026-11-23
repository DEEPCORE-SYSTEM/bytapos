<div class="col-sm-12">
<h4 class="fs-6 fw-semibold">Add Variation:*
<button type="button" class="btn btn-sm btn-primary" id="add_variation" data-action="edit">+</button>
</h4>
</div>
<div class="col-sm-12">
<div class="table-responsive">
<table class="table align-middle add-product-price-table table-sm" id="product_variation_form_part">
<thead>
<tr>
<th class="col-sm-2">@lang('product.variation_name')</th>
<th class="col-sm-9">@lang('product.variation_values')</th>
</tr>
</thead>
<tbody>
@foreach( $product_variations as $product_variation)
<?php $count = $loop->index; ?>
<tr class="variation_row">
<td>
<input type="text" name="product_variation[{{ $loop->index }}][name]"
value="{{ $product_variation->name }}" class="form-control form-control-sm variation_name"
required>
<input type="hidden" class="row_index" value="{{ $loop->index }}">
<input type="hidden" name="product_variation[{{ $loop->index }}][product_variation_id]"
value="{{ $product_variation->id }}">
</td>
<td>
<table class="table align-middle table-sm blue-header variation_value_table">
<tr>
<th>@lang('product.value')</th>
<th>@lang('product.default_purchase_price') &nbsp;&nbsp;<b><i class="fa fa-info-circle"
aria-hidden="true" data-bs-toggle="popover" data-bs-html="true"
data-bs-trigger="hover"
data-bs-content="<p class='text-primary'>Drag the mouse over the table cells to copy input values</p>"
data-bs-placement="top"></i></b></th>
<th>@lang('product.default_selling_price') &nbsp;&nbsp;<b><i class="fa fa-info-circle"
aria-hidden="true" data-bs-toggle="popover" data-bs-html="true"
data-bs-trigger="hover"
data-bs-content="<p class='text-primary'>Drag the mouse over the table cells to copy input values</p>"
data-bs-placement="top"></i></b></th>
<th><button type="button"
class="btn btn-success btn-sm add_variation_value_row">+</button></th>
</tr>
@foreach($product_variation->variations as $variation)
<tr>
<td>
<input type="text"
name="product_variation[{{ $loop->parent->index }}][variations][{{ $loop->index }}][value]"
value="{{ $variation->name }}"
class="form-control form-control-sm variation_value_name" required>
<input type="hidden"
name="product_variation[{{ $loop->parent->index }}][variations][{{ $loop->index }}][variation_id]"
value="{{ $variation->id }}">
</td>
<td class="drag-select">
<input type="number"
name="product_variation[{{ $loop->parent->index }}][variations][{{ $loop->index }}][default_purchase_price]"
value="{{ $variation->default_purchase_price }}"
class="form-control form-control-sm dpp" min="0">
</td>
<td class="drag-select">
<input type="number"
name="product_variation[{{ $loop->parent->index }}][variations][{{ $loop->index }}][default_sell_price]"
value="{{ $variation->default_sell_price }}"
class="form-control form-control-sm variable_dsp" min="0"
placeholder="{{ __('product.exc_of_tax') }}">
<input type="number"
name="product_variation[{{ $loop->parent->index }}][variations][{{ $loop->index }}][sell_price_inc_tax]"
value="{{ $variation->sell_price_inc_tax }}"
class="form-control form-control-sm variable_dsp_inc_tax" min="0"
placeholder="{{ __('product.inc_of_tax') }}">
</td>
<td>
<button type="button"
class="btn btn-danger btn-sm remove_variation_value_row">-</button>
<input type="hidden" class="variation_row_index" value="{{ $loop->index }}">
</td>
</tr>
@endforeach
</table>
</td>
</tr>
@endforeach
</tbody>
</table>
</div>
</div>
<input type="hidden" id="variation_counter" value="{{ $count + 1 }}">
