<div class="row">


    @if (!empty($receipt_details->logo))
        <img src="{{ $receipt_details->logo }}" class="img img-fluid d-block mx-auto">
    @endif


    @if (!empty($receipt_details->header_text))
        <div class="col-12">
            {!! $receipt_details->header_text !!}
        </div>
    @endif


    <div class="col-12 text-center">
        <h2 class="text-center">

            @if (!empty($receipt_details->display_name))
                {{ $receipt_details->display_name }}
            @endif
        </h2>


        <p>
            @if (!empty($receipt_details->address))
                <small class="text-center">
                    {!! $receipt_details->address !!}
                </small>
            @endif
            @if (!empty($receipt_details->contact))
                <br />{{ $receipt_details->contact }}
            @endif
            @if (!empty($receipt_details->contact) && !empty($receipt_details->website))
                ,
            @endif
            @if (!empty($receipt_details->website))
                {{ $receipt_details->website }}
            @endif
            @if (!empty($receipt_details->location_custom_fields))
                <br>{{ $receipt_details->location_custom_fields }}
            @endif
        </p>
        <p>
            @if (!empty($receipt_details->sub_heading_line1))
                {{ $receipt_details->sub_heading_line1 }}
            @endif
            @if (!empty($receipt_details->sub_heading_line2))
                <br>{{ $receipt_details->sub_heading_line2 }}
            @endif
            @if (!empty($receipt_details->sub_heading_line3))
                <br>{{ $receipt_details->sub_heading_line3 }}
            @endif
            @if (!empty($receipt_details->sub_heading_line4))
                <br>{{ $receipt_details->sub_heading_line4 }}
            @endif
            @if (!empty($receipt_details->sub_heading_line5))
                <br>{{ $receipt_details->sub_heading_line5 }}
            @endif
        </p>
        <p>
            @if (!empty($receipt_details->tax_info1))
                <b>{{ $receipt_details->tax_label1 }}</b> {{ $receipt_details->tax_info1 }}
            @endif

            @if (!empty($receipt_details->tax_info2))
                <b>{{ $receipt_details->tax_label2 }}</b> {{ $receipt_details->tax_info2 }}
            @endif
        </p>


        @if (!empty($receipt_details->invoice_heading))
            <h3 class="text-center">
                {!! $receipt_details->invoice_heading !!}
            </h3>
        @endif


        <p style="width: 100% !important" class="word-wrap">
            <span class="float-start text-start word-wrap">
                @if (!empty($receipt_details->invoice_no_prefix))
                    <b>{!! $receipt_details->invoice_no_prefix !!}</b>
                @endif
                {{ $receipt_details->invoice_no }}

                @if (!empty($receipt_details->types_of_service))
                    <br />
                    <span class="float-start text-start">
                        <strong>{!! $receipt_details->types_of_service_label !!}:</strong>
                        {{ $receipt_details->types_of_service }}

                        @if (!empty($receipt_details->types_of_service_custom_fields))
                            @foreach ($receipt_details->types_of_service_custom_fields as $key => $value)
                                <br><strong>{{ $key }}: </strong> {{ $value }}
                            @endforeach
                        @endif
                    </span>
                @endif


                @if (!empty($receipt_details->table_label) || !empty($receipt_details->table))
                    <br />
                    <span class="float-start text-start">
                        @if (!empty($receipt_details->table_label))
                            <b>{!! $receipt_details->table_label !!}</b>
                        @endif
                        {{ $receipt_details->table }}


                    </span>
                @endif


                @if (!empty($receipt_details->customer_name))
                    <br />
                    <b>{{ $receipt_details->customer_label }}</b> {{ $receipt_details->customer_name }} <br>
                @endif
                @if (!empty($receipt_details->customer_info))
                    {!! $receipt_details->customer_info !!}
                @endif
                @if (!empty($receipt_details->client_id_label))
                    <br />
                    <b>{{ $receipt_details->client_id_label }}</b> {{ $receipt_details->client_id }}
                @endif
                @if (!empty($receipt_details->customer_tax_label))
                    <br />
                    <b>{{ $receipt_details->customer_tax_label }}</b> {{ $receipt_details->customer_tax_number }}
                @endif
                @if (!empty($receipt_details->customer_custom_fields))
                    <br />{!! $receipt_details->customer_custom_fields !!}
                @endif
                @if (!empty($receipt_details->sales_person_label))
                    <br />
                    <b>{{ $receipt_details->sales_person_label }}</b> {{ $receipt_details->sales_person }}
                @endif
                @if (!empty($receipt_details->customer_rp_label))
                    <br />
                    <strong>{{ $receipt_details->customer_rp_label }}</strong>
                    {{ $receipt_details->customer_total_rp }}
                @endif
            </span>

            <span class="float-end text-start">
                <b>{{ $receipt_details->date_label }}</b> {{ $receipt_details->invoice_date }}

                @if (!empty($receipt_details->due_date_label))
                    <br><b>{{ $receipt_details->due_date_label }}</b> {{ $receipt_details->due_date ?? '' }}
                @endif

                @if (!empty($receipt_details->brand_label) || !empty($receipt_details->repair_brand))
                    <br>
                    @if (!empty($receipt_details->brand_label))
                        <b>{!! $receipt_details->brand_label !!}</b>
                    @endif
                    {{ $receipt_details->repair_brand }}
                @endif


                @if (!empty($receipt_details->device_label) || !empty($receipt_details->repair_device))
                    <br>
                    @if (!empty($receipt_details->device_label))
                        <b>{!! $receipt_details->device_label !!}</b>
                    @endif
                    {{ $receipt_details->repair_device }}
                @endif

                @if (!empty($receipt_details->model_no_label) || !empty($receipt_details->repair_model_no))
                    <br>
                    @if (!empty($receipt_details->model_no_label))
                        <b>{!! $receipt_details->model_no_label !!}</b>
                    @endif
                    {{ $receipt_details->repair_model_no }}
                @endif

                @if (!empty($receipt_details->serial_no_label) || !empty($receipt_details->repair_serial_no))
                    <br>
                    @if (!empty($receipt_details->serial_no_label))
                        <b>{!! $receipt_details->serial_no_label !!}</b>
                    @endif
                    {{ $receipt_details->repair_serial_no }}<br>
                @endif
                @if (!empty($receipt_details->repair_status_label) || !empty($receipt_details->repair_status))
                    @if (!empty($receipt_details->repair_status_label))
                        <b>{!! $receipt_details->repair_status_label !!}</b>
                    @endif
                    {{ $receipt_details->repair_status }}<br>
                @endif

                @if (!empty($receipt_details->repair_warranty_label) || !empty($receipt_details->repair_warranty))
                    @if (!empty($receipt_details->repair_warranty_label))
                        <b>{!! $receipt_details->repair_warranty_label !!}</b>
                    @endif
                    {{ $receipt_details->repair_warranty }}
                    <br>
                @endif


                @if (!empty($receipt_details->service_staff_label) || !empty($receipt_details->service_staff))
                    <br />
                    @if (!empty($receipt_details->service_staff_label))
                        <b>{!! $receipt_details->service_staff_label !!}</b>
                    @endif
                    {{ $receipt_details->service_staff }}
                @endif
            </span>
        </p>
    </div>
</div>

<div class="row">
    @includeIf('sale_pos.receipts.partial.common_repair_invoice')
</div>

<div class="row">
    <div class="col-12">
        <br />
        <table class="table align-middle table-responsive table-slim">
            <thead>
                <tr>
                    <th width="40%">{{ $receipt_details->table_product_label }}</th>
                    <th class="text-end" width="20%">{{ $receipt_details->table_qty_label }}</th>

                    <th colspan="2" class="text-end" width="20%">{{ $receipt_details->table_subtotal_label }}
                    </th>
                </tr>
            </thead>
            <tbody>
                @php
                    $total_line_total = 0;
                    foreach ($receipt_details->lines as $line) {
                        $total_line_total += $line['line_total_uf'];
                    }
                @endphp
                @if (count($receipt_details->lines) > 0)
                    <tr>
                        <th>
                            @lang('repair::lang.repair_charges')
                        </th>
                        <td class="text-end">
                            {{ @format_quantity('1') }}
                        </td>
                        <td class="text-end" colspan="2">
                            @if (session('business.currency_symbol_placement') == 'before')
                                {{ session('currency')['symbol'] }}
                            @endif
                            {{ @num_format($total_line_total) }}
                            @if (session('business.currency_symbol_placement') == 'after')
                                {{ session('currency')['symbol'] }}
                            @endif
                        </td>
                    </tr>
                @endif
                @forelse($receipt_details->lines as $line)
                    <tr>
                        <td style="word-break: break-all;">
                            @if (!empty($line['image']))
                                <img src="{{ $line['image'] }}" alt="Image" width="50"
                                    style="float: left; margin-right: 8px;">
                            @endif
                            {{ $line['name'] }} {{ $line['product_variation'] }} {{ $line['variation'] }}
                            @if (!empty($line['sub_sku']))
                                , {{ $line['sub_sku'] }}
                                @endif @if (!empty($line['brand']))
                                    , {{ $line['brand'] }}
                                    @endif @if (!empty($line['cat_code']))
                                        , {{ $line['cat_code'] }}
                                    @endif
                                    @if (!empty($line['product_custom_fields']))
                                        , {{ $line['product_custom_fields'] }}
                                    @endif
                                    @if (!empty($line['sell_line_note']))
                                        <br>
                                        <small>
                                            {{ $line['sell_line_note'] }}
                                        </small>
                                    @endif
                                    @if (!empty($line['lot_number']))
                                        <br> {{ $line['lot_number_label'] }}: {{ $line['lot_number'] }}
                                    @endif
                                    @if (!empty($line['product_expiry']))
                                        , {{ $line['product_expiry_label'] }}: {{ $line['product_expiry'] }}
                                    @endif

                                    @if (!empty($line['warranty_name']))
                                        <br><small>{{ $line['warranty_name'] }} </small>
                                        @endif @if (!empty($line['warranty_exp_date']))
                                            <small>- {{ @format_date($line['warranty_exp_date']) }} </small>
                                        @endif
                                        @if (!empty($line['warranty_description']))
                                            <small> {{ $line['warranty_description'] ?? '' }}</small>
                                        @endif
                        </td>
                        <td class="text-end">

                        </td>
                        <td class="text-end">

                        </td>
                        <td class="text-end">

                        </td>
                    </tr>
                    @if (!empty($line['modifiers']))
                        @foreach ($line['modifiers'] as $modifier)
                            <tr>
                                <td>
                                    {{ $modifier['name'] }} {{ $modifier['variation'] }}
                                    @if (!empty($modifier['sub_sku']))
                                        , {{ $modifier['sub_sku'] }}
                                        @endif @if (!empty($modifier['cat_code']))
                                            , {{ $modifier['cat_code'] }}
                                        @endif
                                        @if (!empty($modifier['sell_line_note']))
                                            ({{ $modifier['sell_line_note'] }})
                                        @endif
                                </td>
                                <td class="text-end">{{ $modifier['quantity'] }} {{ $modifier['units'] }} </td>
                                <td class="text-end">{{ $modifier['unit_price_inc_tax'] }}</td>
                                <td class="text-end">{{ $modifier['line_total'] }}</td>
                            </tr>
                        @endforeach
                    @endif
                @empty
                    <tr>
                        <td colspan="4">&nbsp;</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <hr />
    </div>
    <div class="col-6">

        <table class="table align-middle table-slim">

            @if (!empty($receipt_details->payments))
                @foreach ($receipt_details->payments as $payment)
                    <tr>
                        <td>{{ $payment['method'] }}</td>
                        <td class="text-end">{{ $payment['amount'] }}</td>
                        <td class="text-end">{{ $payment['date'] }}</td>
                    </tr>
                @endforeach
            @endif


            @if (!empty($receipt_details->total_paid))
                <tr>
                    <th>
                        {!! $receipt_details->total_paid_label !!}
                    </th>
                    <td class="text-end">
                        {{ $receipt_details->total_paid }}
                    </td>
                </tr>
            @endif


            @if (!empty($receipt_details->total_due))
                <tr>
                    <th>
                        {!! $receipt_details->total_due_label !!}
                    </th>
                    <td class="text-end">
                        {{ $receipt_details->total_due }}
                    </td>
                </tr>
            @endif

            @if (!empty($receipt_details->all_due))
                <tr>
                    <th>
                        {!! $receipt_details->all_bal_label !!}
                    </th>
                    <td class="text-end">
                        {{ $receipt_details->all_due }}
                    </td>
                </tr>
            @endif
        </table>
    </div>

    <div class="col-6">
        <div class="table-responsive">
            <table class="table align-middle table-slim">
                <tbody>
                    @if (!empty($receipt_details->total_quantity_label))
                        <tr class="color-555">
                            <th style="width:70%">
                                {!! $receipt_details->total_quantity_label !!}
                            </th>
                            <td class="text-end">
                                {{ $receipt_details->total_quantity }}
                            </td>
                        </tr>
                    @endif
                    <tr>
                        <th style="width:70%">
                            {!! $receipt_details->subtotal_label !!}
                        </th>
                        <td class="text-end">
                            {{ $receipt_details->subtotal }}
                        </td>
                    </tr>
                    @if (!empty($receipt_details->total_exempt_uf))
                        <tr>
                            <th style="width:70%">
                                @lang('lang_v1.exempt')
                            </th>
                            <td class="text-end">
                                {{ $receipt_details->total_exempt }}
                            </td>
                        </tr>
                    @endif

                    @if (!empty($receipt_details->shipping_charges))
                        <tr>
                            <th style="width:70%">
                                {!! $receipt_details->shipping_charges_label !!}
                            </th>
                            <td class="text-end">
                                {{ $receipt_details->shipping_charges }}
                            </td>
                        </tr>
                    @endif

                    @if (!empty($receipt_details->packing_charge))
                        <tr>
                            <th style="width:70%">
                                {!! $receipt_details->packing_charge_label !!}
                            </th>
                            <td class="text-end">
                                {{ $receipt_details->packing_charge }}
                            </td>
                        </tr>
                    @endif


                    @if (!empty($receipt_details->discount))
                        <tr>
                            <th>
                                {!! $receipt_details->discount_label !!}
                            </th>

                            <td class="text-end">
                                (-) {{ $receipt_details->discount }}
                            </td>
                        </tr>
                    @endif

                    @if (!empty($receipt_details->reward_point_label))
                        <tr>
                            <th>
                                {!! $receipt_details->reward_point_label !!}
                            </th>

                            <td class="text-end">
                                (-) {{ $receipt_details->reward_point_amount }}
                            </td>
                        </tr>
                    @endif


                    @if (!empty($receipt_details->tax))
                        <tr>
                            <th>
                                {!! $receipt_details->tax_label !!}
                            </th>
                            <td class="text-end">
                                (+) {{ $receipt_details->tax }}
                            </td>
                        </tr>
                    @endif

                    @if ($receipt_details->round_off_amount > 0)
                        <tr>
                            <th>
                                {!! $receipt_details->round_off_label !!}
                            </th>
                            <td class="text-end">
                                {{ $receipt_details->round_off }}
                            </td>
                        </tr>
                    @endif


                    <tr>
                        <th>
                            {!! $receipt_details->total_label !!}
                        </th>
                        <td class="text-end">
                            {{ $receipt_details->total }}
                            @if (!empty($receipt_details->total_in_words))
                                <br>
                                <small>({{ $receipt_details->total_in_words }})</small>
                            @endif
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-12">
        <p>{!! nl2br(e($receipt_details->additional_notes)) !!}</p>
    </div>
</div>

@if ($receipt_details->show_barcode)
    <div class="row">
        <div class="col-12">

            <img class="d-block mx-auto"
                src="data:image/png;base64,{{ DNS1D::getBarcodePNG($receipt_details->invoice_no, 'C128', 2, 30, [39, 48, 54], true) }}">
        </div>
    </div>
@endif

@if (!empty($receipt_details->sunat_qr_payload))
    @include('sale_pos.receipts.partial.sunat_printed_representation')
@endif

@if (!empty($receipt_details->footer_text))
    <div class="row">
        <div class="col-12">
            {!! $receipt_details->footer_text !!}
        </div>
    </div>
@endif
