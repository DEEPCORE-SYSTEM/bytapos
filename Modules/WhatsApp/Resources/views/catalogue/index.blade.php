@extends('layouts.app')
@section('title', __('whatsapp::lang.module_name').' — '.__('whatsapp::lang.catalogue'))

@section('content')
<section class="app-content-header">
    <h1 class="mb-0 fs-3">@lang('whatsapp::lang.catalogue') <small class="d-block fs-6 fw-normal text-body-secondary">@lang('whatsapp::lang.catalogue_subtitle') — {{ $connection->location?->name }}</small></h1>
</section>

<section class="app-content">
    <div class="alert alert-light border py-2 small">@lang('whatsapp::lang.internal_only')</div>

    <form method="GET" action="{{ route('whatsapp.catalogue') }}" class="d-flex gap-2 mb-3">
        <input class="form-control form-control-sm" name="q" value="{{ $q }}" placeholder="@lang('whatsapp::lang.search_placeholder')" maxlength="120" autofocus>
        <button class="btn btn-primary btn-sm" type="submit">@lang('whatsapp::lang.search')</button>
    </form>

    @php($composer = app(\Modules\WhatsApp\Services\ReplyComposer::class))
    @if ($q !== '')
        @if ($result['status'] === 'too_many')
            <div class="alert alert-warning py-2">@lang('whatsapp::lang.too_many_results')</div>
        @elseif ($result['status'] === 'none')
            <div class="alert alert-secondary py-2">@lang('whatsapp::lang.no_results')</div>
        @elseif ($result['status'] === 'partial')
            <div class="alert alert-warning py-2">@lang('whatsapp::lang.partial_results')</div>
        @endif

        <div class="row g-3">
            @foreach (collect($result['options'])->groupBy('product_id') as $productId => $options)
                @php($product = $products->get($productId))
                <div class="col-md-6 col-xl-4">
                    <div class="card h-100">
                        @if ($product && $product->image_url)
                            <img src="{{ $product->image_url }}" class="card-img-top" alt="{{ $product->name }}" style="max-height: 200px; object-fit: contain;" loading="lazy">
                        @endif
                        <div class="card-body">
                            <h2 class="fs-6 fw-semibold">{{ $product->name ?? $options->first()['label'] }}</h2>
                            @if ($product && $product->product_description)
                                <p class="small text-body-secondary">{{ \Illuminate\Support\Str::limit(trim(strip_tags($product->product_description)), 300) }}</p>
                            @endif
                            <ul class="list-unstyled small mb-0">
                                @foreach ($options as $option)
                                    <li class="mb-2">
                                        <span class="fw-semibold">{{ $option['label'] }}</span>@if ($option['sku']) <span class="text-body-secondary">({{ $option['sku'] }})</span>@endif
                                        @forelse ($option['prices'] as $price)
                                            <div>{{ $price['label'] }}: {{ $composer->money($price['amount'], $currency) }}@if ($price['conditions']) <span class="text-body-secondary">— {{ $price['conditions'] }}</span>@endif
                                                @if ($price['discount'])
                                                    <span class="badge text-bg-info">-{{ $price['discount']['type'] === 'percentage' ? rtrim(rtrim(number_format($price['discount']['value'], 2, '.', ''), '0'), '.').'%' : $composer->money($price['discount']['value'], $currency) }}</span>
                                                @endif
                                            </div>
                                        @empty
                                            <div class="text-body-secondary">@lang('whatsapp::lang.no_public_price')</div>
                                        @endforelse
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        @if ($catalogueAvailable)
                            <div class="card-footer bg-transparent">
                                <a class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener"
                                   href="{{ action('\Modules\ProductCatalogue\Http\Controllers\ProductCatalogueController@show', ['business_id' => $connection->business_id, 'product_id' => $productId]) }}?location_id={{ $connection->location_id }}">@lang('whatsapp::lang.view_card')</a>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</section>
@endsection
