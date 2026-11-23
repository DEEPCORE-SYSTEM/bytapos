<div class="row">
<div class="col-12 col-sm-10 offset-sm-1">
<div class="table-responsive">
<table class="table align-middle table-sm bg-body-secondary">
<tr>
<th>@lang('sale.product')</th>
<th>@lang('sale.qty')</th>
<th>@lang('sale.unit_price')</th>
<th>@lang('sale.subtotal')</th>
</tr>
@foreach( $stock_adjustment_details as $details )
<tr>
<td>
{{ $details->product }}
@if( $details->type == 'variable')
{{ '-' . $details->product_variation . '-' . $details->variation }}
@endif
( {{ $details->sub_sku }} )
</td>
<td>
{{@num_format($details->quantity)}}
</td>
<td>
{{@num_format($details->unit_price)}}
</td>
<td>
{{@num_format($details->unit_price * $details->quantity)}}
</td>
</tr>
@endforeach
</table>
</div>
</div>
</div>
