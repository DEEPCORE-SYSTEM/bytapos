@php
    $thermal = isset($thermal_width) && in_array((int) $thermal_width, [58, 80], true);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $receipt_details->invoice_heading }} {{ $receipt_details->invoice_no }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; color: #111; background: #fff; font-family: Arial, sans-serif; font-size: 11px; }
        .cpe { width: 100%; max-width: 900px; margin: 0 auto; padding: 12px; }
        .header { border-collapse: collapse; width: 100%; border-bottom: 1px solid #222; padding-bottom: 10px; }
        .issuer, .document { vertical-align: middle; }
        .issuer { width: 62%; text-align: center; padding-right: 12px; }
        .document { width: 38%; border: 2px solid #222; padding: 10px; text-align: center; }
        .logo { display: block; max-height: 72px; max-width: 180px; margin: 0 auto 6px; }
        .issuer-name { margin: 2px 0; font-size: 17px; font-weight: 700; }
        .document h1 { margin: 6px 0; font-size: 16px; }
        .document-number { font-size: 16px; font-weight: 700; }
        .info { width: 100%; margin: 6px 0; border-collapse: collapse; }
        .info td { padding: 2px 5px; vertical-align: top; }
        .info .cpe-label { width: 135px; font-weight: 700; }
        .lines { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .lines th, .lines td { border: 1px solid #333; padding: 6px 5px; }
        .lines th { background: #eee; text-align: center; }
        .center, .text-center { text-align: center; }
        .right { text-align: right; }
        .totals { width: 310px; margin: 8px 0 0 auto; border-collapse: collapse; }
        .totals td { padding: 2px 6px; }
        .totals .amount { text-align: right; }
        .totals .grand td { border-top: 1px solid #222; font-size: 14px; font-weight: 700; }
        .words { margin: 10px 0; font-weight: 700; }
        .footer { margin-top: 6px; text-align: center; }
        .section-title { margin: 12px 0 4px; padding: 6px 8px; background: #eee; font-size: 12px; font-weight: bold; }
        .lines thead { display: table-header-group; }
        .lines tr, .totals, .document, .words { page-break-inside: avoid; }
        .issuer, .info td, .lines td, .footer { overflow-wrap: anywhere; }
        .footer { word-break: break-word; }
        @page { size: 210mm 297mm; margin: 10mm; }
        @media print { .cpe { max-width: none; padding: 0; } }
        @media screen and (max-width: 600px) {
            .issuer, .document { display: block; width: 100%; padding: 10px; }
            .lines th, .lines td { padding: 4px 2px; font-size: 10px; }
            .totals { width: 100%; }
        }
        @if($thermal)
        body { font-size: 12px; line-height: 1.35; color: #000; }
        .cpe { width: {{ $thermal_width - 6 }}mm; max-width: 100%; margin: 0 auto; padding: 0; }
        .header, .header tbody, .header tr, .issuer, .document { display: block; width: 100%; }
        .issuer { padding: 0 0 6px; }
        .issuer-name { font-size: 14px; }
        .document { border: 0; border-top: 1px dashed #000; padding: 6px 0; }
        .document h1 { font-size: 14px; font-weight: 700; }
        .document-number { font-size: 15px; }
        .info, .info tbody, .info tr, .info td { display: block; width: 100%; }
        .info tr { margin-bottom: 5px; }
        .info td { padding: 0; }
        .info .cpe-label { width: 100%; }
        .section-title { background: none; border-bottom: 1px dashed #000; padding: 4px 0; margin: 8px 0 5px; font-size: 12px; }
        .totals { width: 100%; table-layout: fixed; }
        .totals td { padding: 3px 0; overflow-wrap: anywhere; }
        .totals td:first-child { width: 60%; }
        .totals .grand td { font-size: 15px; }
        .ticket-item { border-bottom: 1px dashed #000; padding: 6px 0; break-inside: avoid; }
        .ticket-item-name { font-weight: bold; margin-bottom: 3px; overflow-wrap: anywhere; }
        .ticket-item table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .ticket-item td { width: 50%; vertical-align: top; overflow-wrap: anywhere; }
        .words, .footer { font-size: 12px; }
        .logo { max-width: 40mm; max-height: 18mm; }
        @page { size: auto; margin: 3mm; }
        @endif
    </style>
</head>
<body>
<div class="cpe" @if($thermal) data-thermal-width="{{ $thermal_width }}" @endif>
    <table class="header"><tr>
        <td class="issuer">
            @if(!empty($receipt_details->logo))
                <img src="{{ $receipt_details->logo }}" class="logo" alt="Logotipo">
            @endif
            @if(!empty($receipt_details->sunat_print_details['trade_name']))
                <div><strong>{{ $receipt_details->sunat_print_details['trade_name'] }}</strong></div>
            @endif
            <div class="issuer-name">{{ $receipt_details->business_name }}</div>
            @if(!empty($receipt_details->address))
                <div>{{ $receipt_details->address }}</div>
            @endif
        </td>
        <td class="document">
            <div><strong>RUC {{ $receipt_details->tax_info1 ?? '' }}</strong></div>
            <h1>{{ $receipt_details->invoice_heading }}</h1>
            <div class="document-number">{{ $receipt_details->invoice_no }}</div>
        </td>
    </tr></table>

    @php
        $print_details = $receipt_details->sunat_print_details ?? [];
        $currency_code = $receipt_details->sunat_currency_code ?? '';
        $currency_name = ['PEN' => 'SOLES (PEN)', 'USD' => 'DÓLARES AMERICANOS (USD)', 'EUR' => 'EUROS (EUR)'][$currency_code] ?? $currency_code;
        $currency_symbol = ['PEN' => 'S/', 'USD' => 'US$', 'EUR' => '€'][$currency_code] ?? $currency_code;
    @endphp
    <div class="section-title">DATOS DEL COMPROBANTE Y DEL CLIENTE</div>
    <table class="info">
        <tr><td class="cpe-label">Fecha de emisión:</td><td>{{ $receipt_details->invoice_date }}</td></tr>
        <tr><td class="cpe-label">Moneda:</td><td>{{ $currency_name }}</td></tr>
        @if(!empty($print_details['payment_condition']))
            <tr><td class="cpe-label">Condición de pago:</td><td>{{ $print_details['payment_condition'] === 'Credito' ? 'Crédito' : 'Contado' }}</td></tr>
        @endif
        <tr><td class="cpe-label">Vencimiento:</td><td>{{ ($print_details['due_date'] ?? '') ?: '—' }}</td></tr>
        <tr><td class="cpe-label">Cliente:</td><td>{{ $receipt_details->customer_name ?? '-' }}</td></tr>
        <tr><td class="cpe-label">{{ ($receipt_details->customer_tax_label ?? '') ?: 'Documento:' }}</td><td>{{ ($receipt_details->customer_tax_number ?? '') ?: 'No consignado' }}</td></tr>
        <tr><td class="cpe-label">Dirección del cliente:</td><td>{{ ($receipt_details->sunat_customer_address ?? '') ?: 'No consignada' }}</td></tr>
        <tr><td class="cpe-label">Observaciones:</td><td>{{ implode(' / ', $print_details['observations'] ?? []) ?: '—' }}</td></tr>
        @if(!empty($receipt_details->sunat_vehicle_plate))
            <tr><td class="cpe-label">Placa:</td><td>{{ $receipt_details->sunat_vehicle_plate }}</td></tr>
        @endif
    </table>

    <div class="section-title">DETALLE DE PRODUCTOS Y SERVICIOS</div>
    @if($thermal)
        @foreach($receipt_details->lines as $line)
            <div class="ticket-item">
                <div class="ticket-item-name">{{ $line['name'] }}</div>
                <div>Código: {{ $line['sub_sku'] ?: '—' }}</div>
                <div>Cantidad: {{ $line['quantity'] }} · {{ ['ZZ' => 'SERVICIO', 'NIU' => 'UNIDAD'][$line['units']] ?? $line['units'] }}</div>
                <table>
                    <tr><td>Valor unitario:</td><td class="right">{{ $currency_symbol }} {{ $line['unit_price'] }}</td></tr>
                    <tr><td>Precio unitario:</td><td class="right">{{ $currency_symbol }} {{ $line['unit_price_inc_tax'] }}</td></tr>
                    <tr><td><strong>Importe:</strong></td><td class="right"><strong>{{ $currency_symbol }} {{ $line['line_total'] }}</strong></td></tr>
                </table>
            </div>
        @endforeach
    @else
    <table class="lines">
        <thead>
            <tr>
                <th style="width: 48px;">Cant.</th>
                <th style="width: 58px;">Unidad</th>
                <th style="width: 70px;">Código</th>
                <th>Descripción</th>
                <th style="width: 75px;">Valor unit.</th>
                <th style="width: 95px;">Precio unit.</th>
                <th style="width: 95px;">Importe</th>
            </tr>
        </thead>
        <tbody>
            @foreach($receipt_details->lines as $line)
                <tr>
                    <td class="center">{{ $line['quantity'] }}</td>
                    <td class="center">{{ ['ZZ' => 'SERVICIO', 'NIU' => 'UNIDAD'][$line['units']] ?? $line['units'] }}</td>
                    <td>{{ $line['sub_sku'] ?: '—' }}</td>
                    <td>{{ $line['name'] }}</td>
                    <td class="right">{{ $line['unit_price'] }}</td>
                    <td class="right">{{ $line['unit_price_inc_tax'] }}</td>
                    <td class="right">{{ $line['line_total'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @endif

    <table class="totals">
        @foreach($print_details['tax_bases'] ?? [] as $tax_base)
            <tr><td>{{ $tax_base['label'] }}:</td><td class="amount">{{ $currency_symbol }} {{ $tax_base['amount'] }}</td></tr>
        @endforeach
        <tr>
            <td>Subtotal:</td>
            <td class="amount">{{ $currency_symbol }} {{ $receipt_details->sunat_subtotal }}</td>
        </tr>
        <tr>
            <td>Anticipos:</td><td class="amount">{{ $currency_symbol }} {{ $print_details['prepaid'] ?? '0.00' }}</td>
        </tr>
        <tr><td>Descuentos globales:</td><td class="amount">{{ $currency_symbol }} {{ $print_details['discount'] ?? '0.00' }}</td></tr>
        <tr><td>Valor de venta:</td><td class="amount">{{ $currency_symbol }} {{ $print_details['sale_value'] ?? $receipt_details->sunat_subtotal }}</td></tr>
        <tr><td>ISC:</td><td class="amount">{{ $currency_symbol }} {{ $print_details['isc'] ?? '0.00' }}</td></tr>
        <tr>
            <td>IGV:</td>
            <td class="amount">{{ $currency_symbol }} {{ $receipt_details->sunat_igv }}</td>
        </tr>
        <tr><td>Otros cargos:</td><td class="amount">{{ $currency_symbol }} {{ $print_details['charges'] ?? '0.00' }}</td></tr>
        <tr><td>Otros tributos:</td><td class="amount">{{ $currency_symbol }} {{ $print_details['other_taxes'] ?? '0.00' }}</td></tr>
        <tr><td>Operaciones gratuitas:</td><td class="amount">{{ $currency_symbol }} {{ $print_details['free_value'] ?? '0.00' }}</td></tr>
        <tr class="grand">
            <td>Total:</td>
            <td class="amount">{{ $currency_symbol }} {{ $receipt_details->sunat_total }}</td>
        </tr>
    </table>

    @if(!empty($receipt_details->total_in_words))
        <div class="words">{{ mb_strtoupper($receipt_details->total_in_words) }}</div>
    @endif

    @if(!empty($print_details['installments']))
        <div class="section-title">CUOTAS DEL CRÉDITO</div>
        <table class="lines">
            <thead><tr><th>Cuota</th><th>Vencimiento</th><th>Importe</th></tr></thead>
            <tbody>
            @foreach($print_details['installments'] as $installment)
                <tr><td>{{ $installment['name'] }}</td><td>{{ $installment['due_date'] }}</td><td class="right">{{ $currency_symbol }} {{ $installment['amount'] }}</td></tr>
            @endforeach
            </tbody>
        </table>
    @endif

    @if(!empty($receipt_details->payments))
        <table class="info">
            @foreach($receipt_details->payments as $payment)
                <tr>
                    <td class="cpe-label">Forma de pago:</td>
                    <td>{{ $payment['method'] }}</td>
                    <td class="right">{{ $payment['amount'] }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    <div style="page-break-inside: avoid;">
    @include('sale_pos.receipts.partial.sunat_printed_representation', ['sunat_hide_vehicle_plate' => true])

    @if(!empty($receipt_details->sunat_digest_value))
        <div class="footer"><small>Hash: {{ $receipt_details->sunat_digest_value }}</small></div>
    @endif
    </div>
    @if(!empty($receipt_details->footer_text))
        <div class="footer">{!! nl2br(e($receipt_details->footer_text)) !!}</div>
    @endif
</div>
</body>
</html>
