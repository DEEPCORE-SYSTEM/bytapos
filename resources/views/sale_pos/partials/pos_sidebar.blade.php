<div class="card border-0 shadow-sm rounded-3 h-100">
<div class="card-body p-2">
@if(empty($withoutSearch))
<div class="input-group mb-2" style="flex-wrap:nowrap; min-width:0">
    <button type="button" class="btn btn-outline-primary bg-white" data-bs-toggle="modal"
        data-bs-target="#configure_search_modal" title="{{ __('lang_v1.configure_product_search') }}">
        <i class="fas fa-search"></i>
    </button>
    <input type="text" name="search_product" class="form-control mousetrap" id="search_product"
        style="min-width:0; width:1%" aria-label="Buscar producto por nombre o código"
        placeholder="{{ __('lang_v1.search_product_placeholder') }}"
        @if (empty($default_location)) disabled @endif
        @if (!empty($default_location)) autofocus @endif>
    @if (isset($pos_settings['enable_weighing_scale']) && $pos_settings['enable_weighing_scale'] == 1)
        <button type="button" class="btn btn-outline-primary bg-white" id="weighing_scale_btn"
            data-bs-toggle="modal" data-bs-target="#weighing_scale_modal" title="@lang('lang_v1.weighing_scale')">
            <i class="fa fa-barcode"></i>
        </button>
    @endif
    <x-camera-scan-button target="#search_product" handler="pos" variant="outline-dark"
        class="bg-white" icon-class="text-primary" />
    <button type="button" class="btn btn-primary pos_add_quick_product"
        data-href="{{ action('ProductController@quickAdd') }}" data-container=".quick_add_product_modal"
        title="@lang('product.add_new_product')">
        <i class="fa fa-plus"></i>
    </button>
</div>
@endif
<div class="{{ empty($pos_settings['hide_product_suggestion']) ? 'd-none d-lg-block' : 'd-none' }}">
<div class="row g-2" id="featured_products_box" style="display: none;">
@if(!empty($featured_products))
	@include('sale_pos.partials.featured_products')
@endif
</div>
<div class="row g-2 align-items-center">
	@if(!empty($categories))
		<div class="col-md-6 order-md-2" id="product_category_div">
			<select class="form-select form-select-sm border-0 shadow-sm rounded-2 select2 w-100" id="product_category">

				<option value="all">Categorías</option>

				@foreach($categories as $category)
					<option value="{{$category['id']}}">{{$category['name']}}</option>
				@endforeach

				@foreach($categories as $category)
					@if(!empty($category['sub_categories']))
						<optgroup label="{{$category['name']}}">
							@foreach($category['sub_categories'] as $sc)
								<option value="{{$sc['id']}}">— {{$sc['name']}}</option>
							@endforeach
						</optgroup>
					@endif
				@endforeach
			</select>
		</div>
	@endif

	@if(!empty($brands))
		<div class="col-md-6 order-md-1" id="product_brand_div">
			<select id="product_brand" class="form-select form-select-sm border-0 shadow-sm rounded-2 select2 w-100">
				@foreach($brands as $key => $value)
					<option value="{{ $key }}">{{ $key === 'all' ? 'Marcas' : $value }}</option>
				@endforeach
			</select>
		</div>
	@endif

	<!-- used in repair : filter for service/product -->
	<div class="col-md-6 d-none" id="product_service_div">
		<select id="is_enabled_stock" class="form-select form-select-sm border-0 shadow-sm rounded-2 select2 w-100">
			<option value="">{{ __('messages.all') }}</option>
			<option value="product">{{ __('sale.product') }}</option>
			<option value="service">{{ __('lang_v1.service') }}</option>
		</select>
	</div>

	<div class="col-12 @if(empty($featured_products)) d-none @endif" id="feature_product_div">
		<button type="button" class="btn btn-outline-primary btn-sm rounded-2" id="show_featured_products">
			<i class="fas fa-star me-1"></i>@lang('lang_v1.featured_products')
		</button>
	</div>
</div>
<div class="row mt-2">
	<input type="hidden" id="suggestion_page" value="1">
	<div class="col-md-12">
		<div class="eq-height-row" id="product_list_body" data-catalog="{{ empty($pos_settings['hide_product_suggestion']) ? 'desktop' : 'off' }}"></div>
	</div>
	<div class="col-md-12 text-center" id="suggestion_page_loader" style="display: none;">
		<i class="fa fa-spinner fa-spin fa-2x"></i>
	</div>
</div>
</div>
</div>
</div>

@if(empty($pos_settings['hide_product_suggestion']))
<script>
    // Empezar antes de descargar el paquete general de JavaScript.
    (function () {
        var list = document.getElementById('product_list_body');
        if (!window.fetch || !list.getClientRects().length) return;
        function value(id) {
            var field = document.getElementById(id);
            return field ? field.value : '';
        }
        var params = new URLSearchParams({
            category_id: value('product_category'),
            brand_id: value('product_brand'),
            location_id: value('location_id'),
            page: '1',
            is_enabled_stock: value('is_enabled_stock'),
            repair_model_id: value('repair_model_id')
        });
        if (!params.get('location_id')) return;
        var initial = { params: params };
        list.initialCatalog = initial;
        initial.ready = fetch(@json(url('/sells/pos/get-product-suggestion')) + '?' + params, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (response) {
            if (!response.ok || response.redirected) throw new Error('Catálogo no disponible');
            return response.text();
        }).then(function (html) {
            if (list.initialCatalog !== initial) return;
            list.innerHTML = html;
            return true;
        }).catch(function () { return false; });
    })();
</script>
@endif
