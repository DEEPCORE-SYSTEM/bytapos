<div class="col-sm-12">
<h4 class="fs-6 fw-semibold">@lang('product.add_variation'):* <button type="button" class="btn btn-sm btn-primary" id="add_variation" data-action="add">+</button></h4>
</div>
<div class="col-sm-12">
<div class="table-responsive">
<table class="table align-middle add-product-price-table table-sm" id="product_variation_form_part">
<thead>
<tr>
<th class="col-sm-2">@lang('lang_v1.variation')</th>
<th class="col-sm-10">@lang('product.variation_values')</th>
</tr>
</thead>
<tbody>
@if($action == 'add')
@include('product.partials.product_variation_row', ['row_index' => 0])
@else
@forelse ($product_variations as $product_variation)
@include('product.partials.edit_product_variation_row', ['row_index' => $action == 'edit' ? $product_variation->id : $loop->index])
@empty
@include('product.partials.product_variation_row', ['row_index' => 0])
@endforelse
@endif
</tbody>
</table>
</div>
</div>
