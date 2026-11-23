<div class="modal-dialog" role="document">
<div class="modal-content">
<div class="modal-header">
<h4 class="modal-title fs-5">@lang('lang_v1.view_invoice_url') - @lang('sale.invoice_no'): {{$transaction->invoice_no}}</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>

</div>
<div class="modal-body">
<div class="mb-3">
<input type="text" class="form-control form-control-sm" value="{{$url}}" id="invoice_url">
<p class="form-text">@lang('lang_v1.invoice_url_help')</p>
</div>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">
@lang('messages.close')
</button>
<a href="{{$url}}" id="view_invoice_url" target="_blank" rel="noopener" class="btn btn-sm btn-primary">
@lang('messages.view')
</a>
</div>
</div>
</div>
<script type="text/javascript">
$('input#invoice_url').click(function(){
$(this).select().focus();
});
</script>
