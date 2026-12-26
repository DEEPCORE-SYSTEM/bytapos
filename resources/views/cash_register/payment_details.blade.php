@php
$method_labels = ['cash' => 'Efectivo', 'yape_plin' => 'Yape / Plin', 'card' => 'Tarjeta', 'cheque' => 'Cheque', 'bank_transfer' => 'Transferencia', 'other' => 'Otros pagos'];
for ($i = 1; $i <= 7; $i++) {
    $method_labels['custom_pay_'.$i] = $payment_types['custom_pay_'.$i] ?? 'Pago personalizado '.$i;
}
$method_labels['advance'] = 'Anticipado';

$cards = [];
$method_rows = [];
$refunds = [];
$expected_total = 0;
foreach ($method_labels as $method => $label) {
    $income = $register_details->{'total_'.$method};
    $expense = $register_details->{'total_'.$method.'_expense'};
    $refund = $register_details->{'total_'.$method.'_refund'};
    $has_movement = $income != 0 || $expense != 0;

    // Un método desactivado solo aparece si tiene dinero registrado.
    if (in_array($method, ['cash', 'advance']) || array_key_exists($method, $payment_types) || $has_movement) {
        $method_rows[$label] = [$income, $expense];
    }
    if ($refund != 0) {
        $refunds[$label] = $refund;
    }
    // El anticipo usado no es dinero nuevo en la caja.
    if ($method === 'advance') {
        continue;
    }

    $expected = $income - $refund - $expense;
    if ($method === 'cash') {
        $expected += $register_details->cash_in_hand;
    } else {
        // Lo gastado de más salió del saldo anterior de esa cuenta, no del dinero de este turno.
        $expected = max(0, $expected);
    }
    $expected_total += $expected;
    if ($method === 'cash' || $has_movement || ($method === 'yape_plin' && array_key_exists($method, $payment_types))) {
        $cards[$method === 'cash' ? 'Efectivo esperado' : $label] = $expected;
    }
}
$cards['Total en caja'] = $expected_total;
@endphp
<div class="row g-2 mb-3">
@foreach($cards as $label => $amount)
<div class="col-6 col-md">
<div class="border rounded p-2 h-100 text-center {{ $loop->last ? 'bg-success-subtle' : '' }}">
<div class="small text-uppercase">{{ $label }}</div>
<div class="fs-5 fw-bold text-nowrap"><span class="display_currency" data-currency_symbol="true">{{ $amount }}</span></div>
</div>
</div>
@endforeach
</div>
<div class="row">
<div class="col-md-7">
<h3 class="fs-6 fw-semibold text-uppercase">Desglose por método</h3>
<table class="table align-middle table-sm">
<thead>
<tr>
<th>Método</th>
<th class="text-end">Ingresos</th>
<th class="text-end">Gastos</th>
</tr>
</thead>
<tbody>
@if($register_details->cash_in_hand != 0)
<tr>
<td>Apertura de caja</td>
<td class="text-end"><span class="display_currency" data-currency_symbol="true">{{ $register_details->cash_in_hand }}</span></td>
<td class="text-end">--</td>
</tr>
@endif
@foreach($method_rows as $label => [$income, $expense])
<tr>
<td>{{ $label }}</td>
<td class="text-end"><span class="display_currency" data-currency_symbol="true">{{ $income }}</span></td>
<td class="text-end"><span class="display_currency" data-currency_symbol="true">{{ $expense }}</span></td>
</tr>
@endforeach
</tbody>
</table>
</div>
<div class="col-md-5">
<h3 class="fs-6 fw-semibold text-uppercase">Resumen de operaciones</h3>
<table class="table align-middle table-sm">
<tr>
<td>Ventas POS:</td>
<td class="text-end"><span class="display_currency" data-currency_symbol="true">{{ $details['transaction_details']->total_sales - $details['transaction_details']->total_repair_sales }}</span></td>
</tr>
<tr>
<td>Reparaciones:</td>
<td class="text-end"><span class="display_currency" data-currency_symbol="true">{{ $details['transaction_details']->total_repair_sales }}</span></td>
</tr>
<tr>
<th>Ventas totales:</th>
<th class="text-end"><span class="display_currency" data-currency_symbol="true">{{ $details['transaction_details']->total_sales }}</span></th>
</tr>
<tr>
<td>Crédito:</td>
<td class="text-end"><span class="display_currency" data-currency_symbol="true">{{ $details['transaction_details']->total_sales - $register_details->total_sale }}</span></td>
</tr>
<tr>
<td>Reembolsos:
@foreach($refunds as $label => $refund)
<br><small>{{ $label }}: <span class="display_currency" data-currency_symbol="true">{{ $refund }}</span></small>
@endforeach
</td>
<td class="text-end"><span class="display_currency" data-currency_symbol="true">{{ $register_details->total_refund }}</span></td>
</tr>
<tr>
<td>Gastos totales:</td>
<td class="text-end text-nowrap">{{ $register_details->total_expense != 0 ? '-' : '' }}<span class="display_currency" data-currency_symbol="true">{{ $register_details->total_expense }}</span></td>
</tr>
</table>
</div>
</div>
