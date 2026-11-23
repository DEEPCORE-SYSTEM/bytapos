@php
$transaction_types = [];
if(in_array($contact->type, ['both', 'supplier'])){
$transaction_types['purchase'] = __('lang_v1.purchase');
$transaction_types['purchase_return'] = __('lang_v1.purchase_return');
}
if(in_array($contact->type, ['both', 'customer'])){
$transaction_types['sell'] = __('sale.sale');
$transaction_types['sell_return'] = __('lang_v1.sell_return');
}
$transaction_types['opening_balance'] = __('lang_v1.opening_balance');
@endphp
<div class="row">
<div class="col-md-12">
<div class="col-md-3">
<div class="mb-3">
<label for="ledger_date_range" class="form-label">{{ __('report.date_range') }}:</label>
<input type="text" name="ledger_date_range" id="ledger_date_range"
class="form-control form-control-sm" placeholder="{{ __('lang_v1.select_a_date_range') }}" readonly>
</div>
</div>
<div class="col-md-9 text-end">
<button type="button" data-href="{{action('ContactController@getLedger')}}?contact_id={{$contact->id}}&action=pdf" class="btn btn-outline-secondary btn-sm" id="print_ledger_pdf" title="Descargar PDF" aria-label="Descargar PDF"><i class="fas fa-file-pdf"></i></button>
@can('send_notification')
<button type="button" class="btn btn-outline-secondary btn-sm" id="send_ledger" title="Enviar estado de cuenta" aria-label="Enviar estado de cuenta"><i class="fas fa-envelope"></i></button>
@endcan
</div>
</div>
<div id="contact_ledger_div"></div>
</div>
