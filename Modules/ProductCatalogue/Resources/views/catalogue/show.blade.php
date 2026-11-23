@php
    $custom_labels = json_decode(session('business.custom_labels'), true);
    $first_variation = $product->variations->first();
    $discount_obj = ($product->type == 'single' && $first_variation && !empty($discounts[$first_variation->id])) 
        ? $discounts[$first_variation->id] 
        : null;
    $unit_price = $first_variation ? $first_variation->sell_price_inc_tax : 0;
    $currency_symbol = session('currency')['symbol'] ?? '$';
@endphp

<div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
    <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden" style="font-family: 'Plus Jakarta Sans', sans-serif;">
        <!-- MODAL HEADER -->
        <div class="modal-header border-bottom bg-white px-4 py-3 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <span class="badge rounded-pill border fw-bold px-3 py-2" style="font-family: 'Outfit', sans-serif; background-color: #f1f5f9; color: #0f172a; border-color: #e2e8f0 !important;">
                    {{ $product->category->name ?? __('lang_v1.uncategorized') }}
                </span>
                @if(!empty($product->sub_category))
                    <span class="text-muted small">/</span>
                    <span class="badge rounded-pill border fw-normal px-2 py-1" style="background-color: #f8fafc; color: #64748b; border-color: #e2e8f0 !important;">
                        {{ $product->sub_category->name }}
                    </span>
                @endif
            </div>
            <button type="button" class="btn-close d-print-none shadow-none" data-bs-dismiss="modal" aria-label="@lang('messages.close')"></button>
        </div>

        <!-- MODAL BODY -->
        <div class="modal-body p-4 p-lg-5">
            <div class="row g-4 g-lg-5">
                <!-- PRODUCT IMAGE -->
                <div class="col-lg-5">
                    <div class="position-relative rounded-4 p-4 text-center border d-flex align-items-center justify-content-center overflow-hidden"
                        style="aspect-ratio: 1/1; min-height: 320px; background-color: #f8fafc; border-color: #e2e8f0 !important;">
                        
                        @if($discount_obj)
                            <span class="position-absolute top-0 start-0 m-3 badge rounded-pill shadow-sm px-3 py-2 fw-bold"
                                style="font-family: 'Outfit', sans-serif; background-color: #e11d48 !important; color: #ffffff;">
                                <i class="fas fa-tag me-1"></i> -{{ @num_format($discount_obj->discount_amount) }}%
                            </span>
                        @endif

                        @if(!empty($product->image_url))
                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}"
                                class="img-fluid w-100 h-100 object-fit-contain" style="max-height: 380px;">
                        @else
                            <div class="text-muted py-5 text-center">
                                <i class="fas fa-box-open fa-5x opacity-25 mb-2"></i>
                                <p class="small mb-0 text-muted">Sin imagen disponible</p>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- PRODUCT INFO -->
                <div class="col-lg-7 d-flex flex-column">
                    <div class="mb-3">
                        <h2 class="h3 fw-bold text-dark mb-2" id="modalTitle" style="font-family: 'Outfit', sans-serif; color: #0f172a;">{{ $product->name }}</h2>
                        <div class="d-flex align-items-center flex-wrap gap-2 text-muted small">
                            <span class="badge border" style="background-color: #f8fafc; color: #334155; border-color: #e2e8f0 !important;">
                                <i class="fas fa-barcode me-1 text-secondary"></i> SKU: <strong>{{ $product->sku }}</strong>
                            </span>
                            @if(!empty($product->brand))
                                <span class="badge border" style="background-color: #f8fafc; color: #334155; border-color: #e2e8f0 !important;">
                                    <i class="fas fa-award me-1 text-secondary"></i> Marca: <strong>{{ $product->brand->name }}</strong>
                                </span>
                            @endif
                            @if(!empty($product->unit))
                                <span class="badge border" style="background-color: #f8fafc; color: #334155; border-color: #e2e8f0 !important;">
                                    <i class="fas fa-box me-1 text-secondary"></i> Unidad: <strong>{{ $product->unit->actual_name }}</strong>
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- PRICE BOX -->
                    @if(($product->type == 'single' || $product->type == 'combo') && $first_variation)
                        <div class="rounded-4 border p-3 p-md-4 mb-4" style="background-color: #f8fafc; border-color: #e2e8f0 !important;">
                            <span class="display_currency fs-1 fw-bolder text-dark" data-currency_symbol="true" style="font-family: 'Outfit', sans-serif; color: #0f172a !important;">
                                {{ $first_variation->sell_price_inc_tax }}
                            </span>
                        </div>
                    @elseif($product->type == 'variable')
                        @php
                            $max_v_price = $product->variations->max('sell_price_inc_tax');
                            $min_v_price = $product->variations->min('sell_price_inc_tax');
                        @endphp
                        <div class="rounded-4 border p-3 p-md-4 mb-4" style="background-color: #f8fafc; border-color: #e2e8f0 !important;">
                            <div class="d-flex align-items-baseline gap-2">
                                <span class="display_currency fs-1 fw-bolder text-dark" data-currency_symbol="true" style="font-family: 'Outfit', sans-serif; color: #0f172a !important;">{{ $min_v_price }}</span>
                                @if($max_v_price != $min_v_price)
                                    <span class="text-muted fs-3">–</span>
                                    <span class="display_currency fs-1 fw-bolder text-dark" data-currency_symbol="true" style="font-family: 'Outfit', sans-serif; color: #0f172a !important;">{{ $max_v_price }}</span>
                                @endif
                            </div>
                        </div>
                    @endif

                    <!-- SPECS GRID -->
                    <div class="row g-2 mb-4">
                        @if(!empty($product->warranty))
                            <div class="col-sm-6">
                                <div class="rounded-3 p-3 h-100 border" style="background-color: #f8fafc; border-color: #e2e8f0 !important;">
                                    <small class="text-muted d-block">Garantía</small>
                                    <span class="fw-bold text-dark">{{ $product->warranty->name ?? '--' }}</span>
                                </div>
                            </div>
                        @endif

                        @foreach([1, 2, 3, 4] as $field_number)
                            @php
                                $field = 'product_custom_field' . $field_number;
                                $label = $custom_labels['product']['custom_field_' . $field_number] ?? __('lang_v1.product_custom_field' . $field_number);
                            @endphp
                            @if(!empty($product->{$field}))
                                <div class="col-sm-6">
                                    <div class="rounded-3 p-3 h-100 border" style="background-color: #f8fafc; border-color: #e2e8f0 !important;">
                                        <small class="text-muted d-block">{{ $label }}</small>
                                        <span class="fw-bold text-dark">{{ $product->{$field} }}</span>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>

                    <!-- DESCRIPTION -->
                    @if(!empty($product->product_description))
                        <div class="mb-4">
                            <h4 class="h6 fw-bold text-dark mb-2" style="font-family: 'Outfit', sans-serif;">Descripción</h4>
                            <div class="text-secondary small" style="line-height: 1.6; color: #475569;">
                                {!! $product->product_description !!}
                            </div>
                        </div>
                    @endif

                    <!-- ACTION BUTTONS -->
                    @php
                        $single_wa_text = urlencode("👋 ¡Hola! Me interesa este producto de su catálogo: " . $product->name . " (SKU: " . $product->sku . ")");
                        $contact_phone = !empty($business_location->mobile) ? preg_replace('/[^0-9]/', '', $business_location->mobile) : '';
                        $single_wa_url = !empty($contact_phone)
                            ? "https://api.whatsapp.com/send?phone=" . $contact_phone . "&text=" . $single_wa_text
                            : "https://api.whatsapp.com/send?text=" . $single_wa_text;
                    @endphp
                    <div class="mt-auto pt-3 border-top d-flex flex-wrap align-items-center gap-2">
                        @if($product->type == 'single' || $product->type == 'combo')
                            <div class="d-inline-flex align-items-center border rounded-pill bg-white p-1" style="border-color: #cbd5e1 !important;">
                                <button type="button" class="btn btn-sm btn-light rounded-circle btn-modal-qty-minus" style="width: 32px; height: 32px; font-weight: 700; line-height: 1;">-</button>
                                <input type="text" class="form-control form-control-sm text-center border-0 fw-bold modal-qty-input p-0" value="1" readonly style="width: 36px; box-shadow: none; background: transparent;">
                                <button type="button" class="btn btn-sm btn-light rounded-circle btn-modal-qty-plus" style="width: 32px; height: 32px; font-weight: 700; line-height: 1;">+</button>
                            </div>

                            <button type="button" class="btn btn-dark rounded-pill px-4 py-2 fw-bold add-to-order-btn"
                                data-id="{{ $product->id }}"
                                data-name="{{ $product->name }}"
                                data-sku="{{ $product->sku }}"
                                data-price="{{ $unit_price }}"
                                style="font-family: 'Outfit', sans-serif; background-color: #0f172a; border-color: #0f172a;">
                                <i class="fas fa-plus me-1"></i> Añadir
                            </button>
                        @endif
                        
                        <a href="{{ $single_wa_url }}" target="_blank" rel="noopener"
                            class="btn btn-success rounded-pill px-4 py-2 fw-bold d-inline-flex align-items-center gap-2"
                            style="font-family: 'Outfit', sans-serif; background-color: #10b981; border-color: #10b981;">
                            <i class="fab fa-whatsapp fs-5"></i> WhatsApp
                        </a>

                        <button type="button" class="btn btn-outline-secondary rounded-pill px-3 py-2" id="btn-copy-prod-modal"
                            data-prod-name="{{ $product->name }}" title="Copiar enlace">
                            <i class="fas fa-share-nodes"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- VARIATIONS OR COMBOS -->
            @if($product->type == 'variable')
                @include('productcatalogue::catalogue.partials.variable_product_details')
            @elseif($product->type == 'combo')
                @include('productcatalogue::catalogue.partials.combo_product_details')
            @endif
        </div>

        <!-- FOOTER -->
        <div class="modal-footer border-top bg-light px-4 py-3 d-flex justify-content-end">
            <button type="button" class="btn btn-outline-secondary rounded-pill px-4 d-print-none" data-bs-dismiss="modal">
                @lang('messages.close')
            </button>
        </div>
    </div>
</div>

<script>
    $('#btn-copy-prod-modal').on('click', function() {
        var name = $(this).data('prod-name');
        var full = name + ' - ' + window.location.href;
        if (navigator.clipboard) {
            navigator.clipboard.writeText(full).then(function() {
                toastr.success('Enlace del producto copiado');
            });
        }
    });
</script>
