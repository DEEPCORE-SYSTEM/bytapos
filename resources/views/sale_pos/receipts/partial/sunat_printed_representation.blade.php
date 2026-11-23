@if(!empty($receipt_details->sunat_print_error))
    <div class="sunat-print-error text-center" style="clear: both; margin-top: 12px; padding: 8px; border: 2px solid #000; color: #000; font-weight: bold;">
        {{ $receipt_details->sunat_print_error }}
    </div>
@elseif(!empty($receipt_details->sunat_qr_payload))
    <div class="sunat-printed-representation text-center" style="clear: both; margin-top: 12px; color: #000;">
        <img
            class="d-block mx-auto"
            style="display: block; width: 4cm; height: 4cm; max-width: 6cm; max-height: 6cm; box-sizing: border-box; padding: 1mm; margin: 0 auto; background: #fff;"
            src="data:image/png;base64,{{ DNS2D::getBarcodePNG($receipt_details->sunat_qr_payload, 'QRCODE,Q', 3, 3, [0, 0, 0]) }}"
            alt="Código QR SUNAT"
        >

        @if(empty($sunat_hide_vehicle_plate) && !empty($receipt_details->sunat_vehicle_plate))
            <p style="margin: 4px 0 0;"><strong>Placa:</strong> {{ $receipt_details->sunat_vehicle_plate }}</p>
        @endif

        @if(!empty($receipt_details->sunat_printed_legend))
            <p style="margin: 4px 0 0; font-size: 11px;">{{ $receipt_details->sunat_printed_legend }}</p>
        @endif
    </div>
@endif
