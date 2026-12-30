@forelse($products as $product)
    <div class="col-md-4 col-6 product_list d-print-none">
        <div class="product_box card h-100 shadow-sm rounded-3" data-variation_id="{{ $product->id }}"
            title="{{ $product->name }} @if ($product->type == 'variable') - {{ $product->variation }} @endif {{ '(' . $product->sub_sku . ')' }} @if (!empty($show_prices)) @lang('lang_v1.default') - @format_currency($product->selling_price) @foreach ($product->group_prices as $group_price) @if (array_key_exists($group_price->price_group_id, $allowed_group_prices)) {{ $allowed_group_prices[$group_price->price_group_id] }} - @format_currency($group_price->price_inc_tax) @endif @endforeach @endif">
            @php
                $imageUrl = asset('/img/default.png');
                if ($product->media->isNotEmpty()) {
                    $imageUrl = $product->media->first()->display_url;
                } elseif (!empty($product->product_image)) {
                    $imageUrl = asset('/uploads/img/' . rawurlencode($product->product_image));
                }
            @endphp
            <div class="image-container rounded-top-3 bg-white">
                <img class="pos-product-image" src="{{ $imageUrl }}" alt="{{ $product->name }}"
                    @if($products->currentPage() === 1 && $loop->index < 3)
                        loading="eager" fetchpriority="{{ $loop->first ? 'high' : 'auto' }}"
                    @else
                        loading="lazy"
                    @endif
                    decoding="async"
                    onerror="this.onerror=null;this.src='{{ asset('/img/default.png') }}';">
            </div>
            <div class="text_div text-start p-2">
                <small class="text d-block fw-semibold text-dark">{{ $product->name }}
                    @if ($product->type == 'variable')
                        - {{ $product->variation }}
                    @endif
                </small>
                <small class="text-muted d-block">{{ $product->sub_sku }}</small>
                <div class="d-flex align-items-center justify-content-between gap-2 mt-1">
                    <span class="text-primary fw-bold">@format_currency($product->selling_price)</span>
                    <button type="button" class="btn btn-sm bg-primary-subtle text-primary border-0 rounded-circle lh-1 px-2"
                        tabindex="-1" aria-label="@lang('messages.add')">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
@empty
    <input type="hidden" id="no_products_found">
    <div class="col-md-12">
        <h4 class="text-center fs-6 fw-semibold">
            @lang('lang_v1.no_products_to_display')
        </h4>
    </div>
@endforelse
