@php
    $stockViewService = app(\App\Services\OtherLocationStockService::class);
    $stockViewGrants = isset($user) ? $stockViewService->directGrants($user) : ['all' => false, 'locations' => []];
@endphp
@if($stockViewService->enabled((int) session('user.business_id')))
<div class="col-md-12"><hr class="my-2"></div>
<div class="col-md-3">
    <h4 class="fs-6 fw-semibold">Ver stock de sucursales</h4>
</div>
<div class="col-md-9" id="stock-view-permissions">
    <input type="hidden" name="stock_view_submitted" value="1">
    <div class="col-md-12">
        <div class="form-check">
            <input type="checkbox" name="stock_view_all" id="stock_view_all" value="1" class="form-check-input"
                {{ $stockViewGrants['all'] ? 'checked' : '' }}>
            <label class="form-check-label" for="stock_view_all">Todas las sucursales</label>
        </div>
    </div>
    @foreach ($locations as $location)
        <div class="col-md-12">
            <div class="form-check">
                <input type="checkbox" name="stock_view_locations[]" id="stock_view_{{ $location->id }}"
                    value="{{ $location->id }}" class="form-check-input stock-view-location"
                    {{ in_array((int) $location->id, $stockViewGrants['locations'], true) ? 'checked' : '' }}>
                <label class="form-check-label" for="stock_view_{{ $location->id }}">{{ $location->name }}
                    @if (!empty($location->location_id))
                        ({{ $location->location_id }})
                    @endif
                </label>
            </div>
        </div>
    @endforeach
</div>
@endif
