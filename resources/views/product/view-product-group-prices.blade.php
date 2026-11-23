<div class="modal-dialog" role="document">
<div class="modal-content">
<div class="modal-header">
<h4 class="modal-title fs-5" id="modalTitle">{{$product->name}}</h4>
<button type="button" class="d-print-none btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="row">
<div class="col-md-12">
<div class="table-responsive">
<table class="table table-sm align-middle mb-0 bg-body-secondary">
<tr class="bg-success text-white">
@if($product->type == 'variable')
<th>@lang('product.variations')</th>
@endif
@can('access_default_selling_price')
<th>@lang('product.default_selling_price') (@lang('product.inc_of_tax'))</th>
@endcan
@if(!empty($allowed_group_prices))
<th>@lang('lang_v1.group_prices')</th>
@endif
</tr>
@foreach($product->variations as $variation)
<tr>
@if($product->type == 'variable')
<td>
{{$variation->product_variation->name}} - {{ $variation->name }}
</td>
@endif
@can('access_default_selling_price')
<td>
<span class="display_currency" data-currency_symbol="true">{{ $variation->sell_price_inc_tax }}</span>
</td>
@endcan
@if(!empty($allowed_group_prices))
<td class="td-full-width">
@foreach($allowed_group_prices as $key => $value)
<strong>{{$value}}</strong> - @if(!empty($group_price_details[$variation->id][$key]))
<span class="display_currency" data-currency_symbol="true">{{ $group_price_details[$variation->id][$key] }}</span>
@else
0
@endif
<br>
@endforeach
</td>
@endif
</tr>
@endforeach
</table>
</div>
</div>
</div>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-sm btn-outline-secondary d-print-none" data-bs-dismiss="modal">@lang( 'messages.close' )</button>
</div>
</div>
</div>
<script type="text/javascript">
$(document).ready(function(){
var element = $('div.view_modal');
__currency_convert_recursively(element);
});
</script>
