@extends('layouts.app')
@section('title', __('lang_v1.product_stock_history'))

@section('content')
<section class="app-content-header">
    <h1 class="mb-0 fs-3">@lang('lang_v1.product_stock_history')</h1>
</section>

<section class="app-content">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title fs-6 fw-semibold mb-0">{{ $product->name }}</h3>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="variation_id" class="form-label">@lang('product.variations')</label>
                        <select id="variation_id" class="form-select form-select-sm">
                            @foreach($product->variations as $variation)
                                <option value="{{ $variation->id }}">
                                    {{ $variation->product_variation->name ?? '' }}
                                    {{ $variation->name != 'DUMMY' ? ' - ' . $variation->name : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="location_id" class="form-label">@lang('business.business_location')</label>
                        <select id="location_id" class="form-select form-select-sm">
                            <option value="">@lang('messages.all')</option>
                            @foreach($business_locations as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div id="product_stock_history" class="row">
                <div class="col-md-12 text-center">
                    <i class="fa fa-spinner fa-spin fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script>
$(document).ready(function() {
    load_stock_history($('#variation_id').val(), $('#location_id').val());
});

function load_stock_history(variation_id, location_id) {
    if (!variation_id) return;
    $('#product_stock_history').fadeOut();
    $.ajax({
        url: '/products/stock-history/' + variation_id + '?location_id=' + location_id,
        dataType: 'html',
        success: function(result) {
            $('#product_stock_history').html(result).fadeIn();
            __currency_convert_recursively($('#product_stock_history'));
            if ($('#stock_history_table tbody td[colspan]').length === 0) {
                $('#stock_history_table').DataTable({
                    searching: false,
                    ordering: false
                });
            }
        },
    });
}

$(document).on('change', '#variation_id, #location_id', function() {
    load_stock_history($('#variation_id').val(), $('#location_id').val());
});
</script>
@endsection
