<div class="border-top mt-4 pt-4" style="border-color: #e2e8f0 !important;">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h3 class="h6 fw-bold text-dark mb-0 d-flex align-items-center gap-2" style="font-family: 'Outfit', sans-serif; color: #0f172a;">
            <i class="fas fa-sliders text-secondary"></i> Opciones
        </h3>
        <span class="badge border" style="background-color: #f1f5f9; color: #475569; border-color: #e2e8f0 !important;">{{ $product->variations->count() }} opciones</span>
    </div>

    <div class="row g-3">
        @foreach($product->variations as $variation)
            @php
                $var_discount = !empty($discounts[$variation->id]) ? $discounts[$variation->id] : null;
                $var_img = $variation->media->first()->display_url ?? $product->image_url;
                $var_full_name = $product->name . ' - ' . $variation->name;
            @endphp
            <div class="col-sm-6 col-md-4">
                <div class="card h-100 border rounded-4 overflow-hidden shadow-sm bg-white" style="border-color: #e2e8f0 !important;">
                    <div class="ratio ratio-16x9 position-relative border-bottom" style="background-color: #f8fafc; border-color: #f1f5f9 !important;">
                        <img src="{{ $var_img }}" class="w-100 h-100 object-fit-contain p-2" alt="{{ $variation->name }}">
                        @if($var_discount)
                            <span class="position-absolute top-0 end-0 badge rounded-pill m-2 shadow-sm" style="font-family: 'Outfit', sans-serif; background-color: #e11d48 !important; color: #ffffff;">
                                -{{ @num_format($var_discount->discount_amount) }}%
                            </span>
                        @endif
                    </div>
                    <div class="card-body p-3 d-flex flex-column justify-content-between">
                        <div>
                            <span class="badge border fw-semibold small mb-1" style="font-size: 0.72rem; background-color: #f1f5f9; color: #334155; border-color: #e2e8f0 !important;">
                                {{ $variation->product_variation->name }}
                            </span>
                            <h4 class="h6 fw-bold text-dark mb-1" style="font-family: 'Outfit', sans-serif; color: #0f172a;">{{ $variation->name }}</h4>
                            <small class="text-muted d-block mb-2 font-monospace" style="font-size: 0.74rem; color: #94a3b8 !important;">
                                SKU: {{ $variation->sub_sku }}
                            </small>
                        </div>
                        <div class="pt-2 border-top d-flex align-items-center justify-content-between" style="border-color: #f1f5f9 !important;">
                            <span class="display_currency fs-6 fw-bolder text-dark" data-currency_symbol="true" style="font-family: 'Outfit', sans-serif; color: #0f172a;">
                                {{ $variation->sell_price_inc_tax }}
                            </span>
                            <button type="button" class="btn btn-sm btn-dark rounded-pill px-3 add-to-order-btn"
                                data-id="{{ $product->id }}_{{ $variation->id }}"
                                data-name="{{ $var_full_name }}"
                                data-sku="{{ $variation->sub_sku }}"
                                data-price="{{ $variation->sell_price_inc_tax }}"
                                title="Añadir variante" style="background-color: #0f172a; border-color: #0f172a;">
                                <i class="fas fa-plus"></i> Añadir
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
