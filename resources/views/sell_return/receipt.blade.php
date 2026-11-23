<br/>
<table style="width:100%;">
<thead>
<tr>
<td>
@if(!empty($receipt_details->invoice_heading))
<p class="text-end text-muted-imp" style="font-weight: bold; font-size: 18px !important">{!! $receipt_details->invoice_heading !!}</p>
@endif
<p class="text-end">
@if(!empty($receipt_details->invoice_no_prefix))
{!! $receipt_details->invoice_no_prefix !!}
@endif
{{$receipt_details->invoice_no}}
</p>
</td>
</tr>
</thead>
<tbody>
<tr>
<td>
@if(!empty($receipt_details->header_text))
<div class="row invoice-info">
<div class="col-12">
{!! $receipt_details->header_text !!}
</div>
</div>
@endif
<div class="row invoice-info">
<div class="col-md-6 invoice-col width-50 color-555">
@if(!empty($receipt_details->logo))
<img src="{{$receipt_details->logo}}" class="img">
<br/>
@endif
@if(!empty($receipt_details->display_name))
<p>
{{$receipt_details->display_name}}<br/>
{!! $receipt_details->address !!}
@if(!empty($receipt_details->contact))
<br/>{{ $receipt_details->contact }}
@endif
@if(!empty($receipt_details->website))
<br/>{{ $receipt_details->website }}
@endif
@if(!empty($receipt_details->tax_info1))
<br/>{{ $receipt_details->tax_label1 }} {{ $receipt_details->tax_info1 }}
@endif
@if(!empty($receipt_details->tax_info2))
<br/>{{ $receipt_details->tax_label2 }} {{ $receipt_details->tax_info2 }}
@endif
@if(!empty($receipt_details->location_custom_fields))
<br/>{{ $receipt_details->location_custom_fields }}
@endif
</p>
@endif
@if(!empty($receipt_details->table_label) || !empty($receipt_details->table))
<p>
@if(!empty($receipt_details->table_label))
{!! $receipt_details->table_label !!}
@endif
{{$receipt_details->table}}
</p>
@endif
@if(!empty($receipt_details->waiter_label) || !empty($receipt_details->waiter))
<p>
@if(!empty($receipt_details->waiter_label))
{!! $receipt_details->waiter_label !!}
@endif
{{$receipt_details->waiter}}
</p>
@endif
</div>
<div class="col-md-6 invoice-col width-50">
<p class="text-end font-30">
@if(!empty($receipt_details->invoice_no_prefix))
<span class="float-start">{!! $receipt_details->invoice_no_prefix !!}</span>
@endif
{{$receipt_details->invoice_no}}
</p>
@if(!empty($receipt_details->total_due))
<p class="bg-info text-dark-active text-end font-23 padding-5">
<span class="float-start bg-info text-dark-active">
{!! $receipt_details->total_due_label !!}
</span>
{{$receipt_details->total_due}}
</p>
@endif
@if(!empty($receipt_details->total_paid))
<p class="text-end font-23 color-555">
<span class="float-start">{!! $receipt_details->total_paid_label !!}</span>
{{$receipt_details->total_paid}}
</p>
@endif
@if(!empty($receipt_details->date_label))
<p class="text-end font-23 color-555">
<span class="float-start">
{{$receipt_details->date_label}}
</span>
{{$receipt_details->invoice_date}}
</p>
@endif
</div>
</div>
<div class="row invoice-info color-555">
<br/>
<div class="col-md-6 invoice-col width-50 word-wrap">
<b>{{ $receipt_details->customer_label ?? '' }}</b><br/>
@if(!empty($receipt_details->customer_name))
{!! $receipt_details->customer_name !!}<br>
@endif
@if(!empty($receipt_details->customer_info))
{!! $receipt_details->customer_info !!}
@endif
@if(!empty($receipt_details->client_id_label))
<br/>
{{ $receipt_details->client_id_label }} {{ $receipt_details->client_id }}
@endif
@if(!empty($receipt_details->customer_tax_label))
<br/>
{{ $receipt_details->customer_tax_label }} {{ $receipt_details->customer_tax_number }}
@endif
@if(!empty($receipt_details->customer_custom_fields))
<br/>{!! $receipt_details->customer_custom_fields !!}
@endif
</div>
<div class="col-md-6 invoice-col width-50 word-wrap">
<p>
@if(!empty($receipt_details->sub_heading_line1))
{{ $receipt_details->sub_heading_line1 }}
@endif
@if(!empty($receipt_details->sub_heading_line2))
<br>{{ $receipt_details->sub_heading_line2 }}
@endif
@if(!empty($receipt_details->sub_heading_line3))
<br>{{ $receipt_details->sub_heading_line3 }}
@endif
@if(!empty($receipt_details->sub_heading_line4))
<br>{{ $receipt_details->sub_heading_line4 }}
@endif
@if(!empty($receipt_details->sub_heading_line5))
<br>{{ $receipt_details->sub_heading_line5 }}
@endif
</p>
</div>
</div>
<div class="row color-555">
<div class="col-12">
<br/>
<table class="table align-middle table-bordered table-no-top-cell-border">
<thead>
<tr style="background-color: #357ca5 !important; color: white !important; font-size: 20px !important" class="table-no-side-cell-border table-no-top-cell-border text-center">
<td style="background-color: #357ca5 !important; color: white !important; width: 5% !important">No</td>
@php
$p_width = 35;
@endphp
@if($receipt_details->show_cat_code != 1)
@php
$p_width = 45;
@endphp
@endif
<td style="background-color: #357ca5 !important; color: white !important; width: {{$p_width}}% !important">
{{$receipt_details->table_product_label}}
</td>
@if($receipt_details->show_cat_code == 1)
<td style="background-color: #357ca5 !important; color: white !important; width: 10% !important">{{$receipt_details->cat_code_label}}</td>
@endif
<td style="background-color: #357ca5 !important; color: white !important"; width: 15% !important>
{{$receipt_details->table_qty_label}}
</td>
<td style="background-color: #357ca5 !important; color: white !important; width: 15% !important">
{{$receipt_details->table_unit_price_label}}
</td>
<td style="background-color: #357ca5 !important; color: white !important; width: 20% !important">
{{$receipt_details->table_subtotal_label}}
</td>
</tr>
</thead>
<tbody>
@foreach($receipt_details->lines as $line)
<tr>
<td class="text-center">
{{$loop->iteration}}
</td>
<td>
{{$line['name']}} {{$line['variation']}}
@if(!empty($line['sub_sku'])), {{$line['sub_sku']}} @endif @if(!empty($line['brand'])), {{$line['brand']}} @endif
@if(!empty($line['sell_line_note']))({{$line['sell_line_note']}}) @endif
</td>
@if($receipt_details->show_cat_code == 1)
<td>
@if(!empty($line['cat_code']))
{{$line['cat_code']}}
@endif
</td>
@endif
<td class="text-end">
{{$line['quantity']}} {{$line['units']}}
</td>
<td class="text-end">
{{$line['unit_price_exc_tax']}}
</td>
<td class="text-end">
{{$line['line_total']}}
</td>
</tr>
@endforeach
@php
$lines = count($receipt_details->lines);
@endphp
@for ($i = $lines; $i < 7; $i++)
<tr>
<td>&nbsp;</td>
<td>&nbsp;</td>
<td>&nbsp;</td>
<td>&nbsp;</td>
<td>&nbsp;</td>
<td>&nbsp;</td>
</tr>
@endfor
</tbody>
</table>
</div>
</div>
<div class="row invoice-info color-555" style="page-break-inside: avoid !important">
<div class="col-md-6 invoice-col width-50">
<b class="float-start">Authorized Signatory</b>
</div>
<div class="col-md-6 invoice-col width-50">
<table class="table align-middle-no-side-cell-border table-no-top-cell-border width-100">
<tbody>
<tr class="color-555">
<td style="width:50%">
{!! $receipt_details->subtotal_label !!}
</td>
<td class="text-end">
{{$receipt_details->subtotal}}
</td>
</tr>
@if(!empty($receipt_details->taxes))
@foreach($receipt_details->taxes as $k => $v)
<tr class="color-555">
<td>{{$k}}</td>
<td class="text-end">{{$v}}</td>
</tr>
@endforeach
@endif
@if( !empty($receipt_details->discount) )
<tr class="color-555">
<td>
{!! $receipt_details->discount_label !!}
</td>
<td class="text-end">
(-) {{$receipt_details->discount}}
</td>
</tr>
@endif
@if(!empty($receipt_details->group_tax_details))
@foreach($receipt_details->group_tax_details as $key => $value)
<tr class="color-555">
<td>
{!! $key !!}
</td>
<td class="text-end">
(+) {{$value}}
</td>
</tr>
@endforeach
@else
@if( !empty($receipt_details->tax) )
<tr class="color-555">
<td>
{!! $receipt_details->tax_label !!}
</td>
<td class="text-end">
(+) {{$receipt_details->tax}}
</td>
</tr>
@endif
@endif
<tr>
<th style="background-color: #357ca5 !important; color: white !important" class="font-23 padding-10">
{!! $receipt_details->total_label !!}
</th>
<td class="text-end font-23 padding-10" style="background-color: #357ca5 !important; color: white !important">
{{$receipt_details->total}}
</td>
</tr>
</tbody>
</table>
</div>
</div>
<div class="row color-555">
<div class="col-6">
{{$receipt_details->additional_notes}}
</div>
@if($receipt_details->show_barcode)
<div class="col-6">
<img class="d-block mx-auto" src="data:image/png;base64,{{DNS1D::getBarcodePNG($receipt_details->invoice_no, 'C128', 2,30,array(39, 48, 54), true)}}">
</div>
@endif
</div>
@if(!empty($receipt_details->footer_text))
<div class="row color-555">
<div class="col-12">
{!! $receipt_details->footer_text !!}
</div>
</div>
@endif
</td>
</tr>
</tbody>
</table>
