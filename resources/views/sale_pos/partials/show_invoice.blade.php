@extends('layouts.guest')
@section('title', $title)
@section('content')
<div class="container">
<div class="spacer"></div>
<div class="row">
<div class="col-md-12 text-end mb-3" >
@if(!empty($payment_link))
<a href="{{$payment_link}}" class="btn btn-sm btn-info d-print-none" style="margin-right: 20px;"><i class="fas fa-money-check-alt" title="@lang('lang_v1.pay')"></i> @lang('lang_v1.pay')
</a>
@endif
@if(!empty($cpe_downloads['xml']))
<a href="{{$cpe_downloads['xml']}}" class="btn btn-outline-secondary d-print-none btn-sm"><i class="fas fa-file-code"></i> XML</a>
@endif
@if(!empty($cpe_downloads['cdr']))
<a href="{{$cpe_downloads['cdr']}}" class="btn btn-outline-secondary d-print-none btn-sm"><i class="fas fa-file-archive"></i> CDR</a>
@endif
<button type="button" class="btn btn-primary d-print-none btn-sm" id="print_invoice"
aria-label="Print"><i class="fas fa-print"></i> @lang( 'messages.print' )
</button>
</div>
</div>
<div class="row">
<div class="col-md-8 offset-md-2 col-sm-12" style="border: 1px solid #ccc;">
<div class="spacer"></div>
<div id="invoice_content">
{!! $receipt['html_content'] !!}
</div>
<div class="spacer"></div>
</div>
</div>
<div class="spacer"></div>
</div>
@stop
@section('javascript')
<script type="text/javascript">
$(document).ready(function(){
$(document).on('click', '#print_invoice', function(){
$('#invoice_content').printThis();
});
});
@if(!empty(request()->input('print_on_load')))
$(window).on('load', function(){
$('#invoice_content').printThis();
});
@endif
</script>
@endsection
