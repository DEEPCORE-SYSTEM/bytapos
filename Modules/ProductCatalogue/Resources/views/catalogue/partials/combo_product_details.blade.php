<div class="border-top mt-4 pt-4" style="border-color: #e2e8f0 !important;">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h3 class="h6 fw-bold text-dark mb-0 d-flex align-items-center gap-2" style="font-family: 'Outfit', sans-serif; color: #0f172a;">
            <i class="fas fa-boxes-stacked text-primary"></i> Artículos incluidos
        </h3>
        <span class="badge border" style="background-color: #f1f5f9; color: #475569; border-color: #e2e8f0 !important;">{{ count($combo_variations) }} artículos</span>
    </div>

    <div class="row g-3">
        @foreach($combo_variations as $variation)
            @php
                $combo_img = $variation['variation']->media->first()->display_url ?? $product->image_url;
            @endphp
            <div class="col-sm-6 col-md-4">
                <div class="card h-100 border rounded-4 overflow-hidden shadow-sm bg-white" style="border-color: #e2e8f0 !important;">
                    <div class="ratio ratio-16x9 position-relative border-bottom" style="background-color: #f8fafc; border-color: #f1f5f9 !important;">
                        <img src="{{ $combo_img }}" class="w-100 h-100 object-fit-contain p-2"
                            alt="{{ $variation['variation']['product']->name }}">
                    </div>
                    <div class="card-body p-3 d-flex flex-column justify-content-between">
                        <div>
                            <h4 class="h6 fw-bold text-dark mb-1" style="font-family: 'Outfit', sans-serif; color: #0f172a;">
                                {{ $variation['variation']['product']->name }}
                                @if($variation['variation']['product']->type == 'variable')
                                    <span class="text-primary">- {{ $variation['variation']->name }}</span>
                                @endif
                            </h4>
                            <small class="text-muted d-block font-monospace mb-2" style="font-size: 0.74rem; color: #94a3b8 !important;">
                                SKU: {{ $variation['variation']->sub_sku }}
                            </small>
                            <span class="badge border fw-semibold" style="background-color: #f8fafc; color: #334155; border-color: #e2e8f0 !important;">
                                Cantidad: <span class="display_currency" data-currency_symbol="false" data-is_quantity="true">{{ $variation['quantity'] }}</span> {{ $variation['unit_name'] }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
