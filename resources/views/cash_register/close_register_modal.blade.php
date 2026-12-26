<div class="modal-dialog modal-lg" role="document">
<div class="modal-content">
<form action="{{ action('CashRegisterController@postCloseRegister') }}" method="POST">
@csrf
<input type="hidden" name="register_id" value="{{ $register_details->id }}">
<div class="modal-header">
<div>
<h3 class="modal-title fs-5 fw-semibold">Arqueo y Cierre de Caja{{ $register_details->location_name ? ' – '.$register_details->location_name : '' }}</h3>
<small>{{ format_date($register_details->open_time, true) }} – {{ format_date(now(), true) }}</small>
</div>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>

</div>
<div class="modal-body">
@include('cash_register.payment_details')
<hr>
@php
$expected_cash = round($register_details->cash_in_hand + $register_details->total_cash - $register_details->total_cash_refund - $register_details->total_cash_expense, 2);
$denominations = array_filter(array_map('trim', explode(',', $pos_settings['cash_denominations'] ?? '')), 'is_numeric');
rsort($denominations, SORT_NUMERIC);
$denomination_groups = array_filter([
    'Billetes' => array_filter($denominations, fn ($dnm) => $dnm >= 10),
    'Monedas' => array_filter($denominations, fn ($dnm) => $dnm < 10),
]);
$count_fields = ['total_card_slips' => 'card', 'total_cheques' => 'cheque'];
@endphp
<h3 class="fs-6 fw-semibold text-uppercase">Conteo de efectivo en caja</h3>
<style>
.cash_count td { border: 0; padding: 2px 4px; white-space: nowrap; }
.cash_count input { width: 64px; }
</style>
<div class="row">
@forelse($denomination_groups as $group => $values)
<div class="col-sm-6">
<div class="fw-semibold">{{ $group }}</div>
<table class="cash_count mb-2">
<tbody>
@foreach($values as $dnm)
<tr>
<td class="text-end">{{ session('currency')['symbol'] ?? '' }} {{ $dnm >= 10 ? $dnm : number_format($dnm, 2) }}</td>
<td>×</td>
<td>
<input type="number" name="denominations[{{ $dnm }}]" class="form-control cash_denomination form-control-sm" min="0" step="1" placeholder="0" data-denomination="{{ $dnm }}" aria-label="{{ $group }} {{ $dnm }}">
</td>
<td>=</td>
<td><span class="denomination_subtotal">{{ session('currency')['symbol'] ?? '' }} 0.00</span></td>
</tr>
@endforeach
</tbody>
</table>
</div>
@empty
<div class="col-sm-6 mb-3">
<label for="closing_amount" class="form-label">@lang('cash_register.total_cash'):</label>
<input type="text" name="closing_amount" id="closing_amount" class="form-control form-control-sm input_number" required>
<p class="form-text">@lang('lang_v1.denomination_add_help_text')</p>
</div>
@endforelse
@if($denomination_groups)
<input type="hidden" name="closing_amount" id="closing_amount">
@endif
@foreach($count_fields as $field => $method)
@if(array_key_exists($method, $payment_types) || $register_details->$field > 0)
<div class="col-sm-6 mb-3">
<label for="{{ $field }}" class="form-label">@lang('cash_register.'.$field):</label>
<input type="number" name="{{ $field }}" id="{{ $field }}" class="form-control form-control-sm" required min="0" value="{{ $register_details->$field }}">
</div>
@else
<input type="hidden" name="{{ $field }}" value="0">
@endif
@endforeach
</div>
<div class="row g-0 border rounded text-center align-items-center mb-3" id="cash_result" data-expected="{{ $expected_cash }}">
<div class="col-sm p-2">Esperado: <b><span class="display_currency" data-currency_symbol="true">{{ $expected_cash }}</span></b></div>
<div class="col-sm p-2">Contado: <b class="cash_counted"></b></div>
<div class="col-sm p-2 fw-bold cash_result_text" aria-live="polite">Cuenta el dinero</div>
</div>
@include('cash_register.register_product_details')
<hr>
<div class="col-sm-12">
<div class="mb-3">
<label for="closing_note" class="form-label">@lang('cash_register.closing_note'):</label>
<textarea name="closing_note" id="closing_note" class="form-control form-control-sm" placeholder="@lang('cash_register.closing_note')" rows="3"></textarea>
</div>
</div>
</div>
<div class="row">
<div class="col-6">
<b>@lang('report.user'):</b> {{ $register_details->user_name }}<br>
<b>@lang('business.email'):</b> {{ $register_details->email }}<br>
<b>@lang('business.business_location'):</b> {{ $register_details->location_name }}<br>
</div>
@if(!empty($register_details->closing_note))
<div class="col-6">
<strong>@lang('cash_register.closing_note'):</strong><br>
{{ $register_details->closing_note }}
</div>
@endif
</div>
<div class="modal-footer">
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.cancel')</button>
<button type="submit" class="btn btn-sm btn-primary">@lang('cash_register.close_register')</button>
</div>
</form>
</div>
</div>
<script>
(function () {
    var box = $('#cash_result');
    var form = box.closest('form');
    var closing = form.find('#closing_amount');
    var notes = form.find('.cash_denomination');
    var expected = parseFloat(box.data('expected')) || 0;

    function update() {
        if (notes.length) {
            var counted = false;
            var total = 0;
            notes.each(function () {
                counted = counted || $(this).val() !== '';
                total += parseFloat($(this).data('denomination')) * (parseInt($(this).val(), 10) || 0);
            });
            // Sin efectivo esperado no hay nada que contar.
            closing.val(counted || expected === 0 ? __number_f(Math.round(total * 100) / 100) : '');
            notes[0].setCustomValidity(closing.val() === '' ? 'Cuenta el dinero de la caja antes de cerrar' : '');
        }
        var text = box.find('.cash_result_text').removeClass('text-bg-success text-bg-danger text-bg-warning');
        box.find('.cash_counted').text(__currency_trans_from_en(closing.val() === '' ? 0 : __read_number(closing), true));
        if (closing.val() === '') {
            text.text('Cuenta el dinero');
            return;
        }
        var diff = Math.round((__read_number(closing) - expected) * 100) / 100;
        text.addClass(diff === 0 ? 'text-bg-success' : diff < 0 ? 'text-bg-danger' : 'text-bg-warning');
        text.text(diff === 0 ? 'Cuadra' : (diff < 0 ? 'Falta ' : 'Sobra ') + __currency_trans_from_en(Math.abs(diff), true));
    }

    notes.add(closing).on('input change', update);
    update();
})();
</script>
