@foreach($featured_products as $variation)
<div class="col-md-4 col-6 product_list d-print-none">
<div class="product_box card h-100 shadow-sm rounded-3" data-bs-toggle="tooltip" data-bs-placement="bottom" data-variation_id="{{$variation->id}}"
title="{{$variation->full_name}}">
@php
$imageUrl = asset('/img/default.png');
if (count($variation->media) > 0) {
$imageUrl = $variation->media->first()->display_url;
} elseif (!empty($variation->product->image_url)) {
$imageUrl = $variation->product->image_url;
}
@endphp
<div class="image-container rounded-top-3 bg-white">
<img class="pos-product-image" src="{{ $imageUrl }}" alt="{{ $variation->full_name }}"
loading="lazy" decoding="async"
onerror="this.onerror=null;this.src='{{ asset('/img/default.png') }}';">
</div>
<div class="text_div text-start p-2">
<small class="text d-block fw-semibold text-dark">{{$variation->product->name}}
@if($variation->product->type == 'variable')
- {{$variation->name}}
@endif
</small>
<small class="text-muted d-block">{{$variation->sub_sku}}</small>
<div class="d-flex align-items-center justify-content-between mt-1">
<span class="text-primary fw-bold">@format_currency($variation->sell_price_inc_tax)</span>
<button type="button" class="btn btn-sm bg-primary-subtle text-primary border-0 rounded-circle lh-1 px-2" tabindex="-1" aria-label="@lang('messages.add')">
<i class="fas fa-plus"></i>
</button>
</div>
</div>
</div>
</div>
@endforeach
