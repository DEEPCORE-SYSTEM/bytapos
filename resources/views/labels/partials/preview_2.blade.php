@php
    $columns = max(1, (int) $barcode_details->stickers_in_one_row);
    $labelWidth = (float) $barcode_details->width;
    $labelHeight = (float) $barcode_details->height;
    $columnGap = (float) $barcode_details->col_distance;
    $rowGap = (float) $barcode_details->row_distance;
    $compact = $labelWidth < 1.7;
@endphp
<section class="label-sheet{{ $is_last ? ' label-sheet-last' : '' }}" aria-label="Hoja de etiquetas">
    <div class="label-grid" style="grid-template-columns: repeat({{ $columns }}, {{ $labelWidth }}in); grid-auto-rows: {{ $labelHeight }}in; column-gap: {{ $columnGap }}in; row-gap: {{ $rowGap }}in;">
        @foreach($page_products as $page_product)
            <div class="product-label{{ $compact ? ' product-label-compact' : '' }}">
                @if(!empty($print['business_name']))
                    <div class="label-business">{{ $business_name }}</div>
                @endif
                @if(!empty($print['name']))
                    <div class="label-name">{{ $page_product->product_actual_name }}</div>
                @endif
                @if(!empty($print['variations']) && $page_product->is_dummy != 1)
                    <div class="label-extra">{{ $page_product->product_variation_name }}: {{ $page_product->variation_name }}</div>
                @endif
                @if(!empty($print['lot_number']) && !empty($page_product->lot_number))
                    <div class="label-extra">Lote: {{ $page_product->lot_number }}</div>
                @endif
                @if(!empty($print['price']))
                    <div class="label-price">PRECIO
                        @if(($print['price_type'] ?? '') === 'inclusive')
                            {{ @num_format($page_product->sell_price_inc_tax) }}
                        @else
                            {{ @num_format($page_product->default_sell_price) }}
                        @endif
                    </div>
                @endif
                @if(!empty($print['exp_date']) && !empty($page_product->exp_date))
                    <div class="label-extra">EXP: {{ $page_product->exp_date }}</div>
                @endif
                @if(!empty($print['packing_date']) && !empty($page_product->packing_date))
                    <div class="label-extra">EMPAQUE: {{ $page_product->packing_date }}</div>
                @endif
                <div class="label-code">
                    <img alt="Código de barras {{ $page_product->sub_sku }}" src="data:image/png;base64,{{ DNS1D::getBarcodePNG($page_product->sub_sku, $page_product->barcode_type, 2, 30, [0, 0, 0], false) }}">
                    <div class="label-sku">{{ $page_product->sub_sku }}</div>
                </div>
            </div>
        @endforeach
    </div>
</section>
<style>
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; background: white; }
    .label-sheet { width: {{ (float) $paper_width }}in; height: {{ max(0.1, (float) $paper_height - 0.02) }}in; padding: {{ (float) $margin_top }}in {{ (float) $margin_left }}in 0; overflow: hidden; break-inside: avoid; page-break-inside: avoid; }
    .label-grid { display: grid; width: max-content; align-content: start; }
    .product-label { width: {{ $labelWidth }}in; height: {{ $labelHeight }}in; padding: .04in .07in; display: flex; flex-direction: column; align-items: center; overflow: hidden; text-align: center; text-transform: uppercase; font-family: Arial, Helvetica, sans-serif; line-height: 1.08; color: #111; break-inside: avoid; page-break-inside: avoid; }
    .label-business { width: 100%; font-size: 7pt; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .label-name { width: 100%; max-height: .33in; overflow: hidden; overflow-wrap: anywhere; font-size: 8pt; font-weight: 700; line-height: 1.1; }
    .label-extra { width: 100%; font-size: 6.5pt; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .label-price { font-size: 9pt; font-weight: 700; white-space: nowrap; }
    .label-code { width: 100%; margin-top: .02in; flex-shrink: 0; }
    .label-code img { display: block; width: auto; max-width: 94%; height: {{ min(0.3, $labelHeight * 0.26) }}in; margin: 0 auto; }
    .label-sku { margin-top: .02in; font-size: 9pt; font-weight: 600; white-space: nowrap; overflow: hidden; }
    .product-label-compact .label-business { font-size: 6pt; }
    .product-label-compact .label-name { font-size: 7pt; }
    .product-label-compact .label-price { font-size: 8pt; }
    @media print {
        @page { size: {{ (float) $paper_width }}in {{ (float) $paper_height }}in; margin: 0; }
        .label-sheet { break-after: page; page-break-after: always; }
        .label-sheet-last { break-after: auto; page-break-after: auto; }
    }
</style>
