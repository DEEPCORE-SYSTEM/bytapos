@extends('layouts.app')
@section('title', __('product.add_new_product'))
@section('css')
<link rel="stylesheet" href="{{ frontend_asset('css/product-image-camera.css') }}">
@endsection

@section('content')


<section class="app-content-header">
    <h1 class="mb-0 fs-3">@lang('product.add_new_product')</h1>


</section>


<section class="app-content">
    @php
    $form_class = empty($duplicate_product) ? 'create' : '';
    @endphp

    <form action="{{ action('ProductController@store') }}" method="post" id="product_add_form"
        class="product_form {{ $form_class }}" enctype="multipart/form-data">
        @csrf
        @component('components.widget', ['class' => 'card-primary card-outline'])

        <div class="row">
            <div class="col-sm-4">
                <div class="mb-3">
                    <label for="name" class="form-label">{{ __('product.product_name') }}:*</label>
                    <input type="text" name="name" id="name" class="form-control form-control-sm" required
                        placeholder="{{ __('product.product_name') }}"
                        value="{{ !empty($duplicate_product->name) ? $duplicate_product->name : null }}">
                </div>
            </div>

            <div class="col-sm-4">
                <div class="mb-3">
                    <label for="sku" class="form-label">{{ __('product.sku') }}:</label>
                    @show_tooltip(__('tooltip.sku'))
                    <input type="text" name="sku" id="sku" class="form-control form-control-sm" placeholder="{{ __('product.sku') }}">
                </div>
            </div>

            <div class="col-sm-4">
                <div class="mb-3">
                    <label for="barcode_type" class="form-label">{{ __('product.barcode_type') }}:*</label>
                    <select name="barcode_type" id="barcode_type" class="form-select form-select-sm select2 w-100" required>
                        @foreach($barcode_types as $key => $value)
                        <option value="{{ $key }}"
                            {{ !empty($duplicate_product->barcode_type) && $duplicate_product->barcode_type == $key ? 'selected' : '' }}>
                            {{ $value }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="col-sm-4">
                <div class="mb-3">
                    <label for="unit_id" class="form-label">{{ __('product.unit') }}:*</label>
                    <div class="input-group input-group-sm">
                        <select name="unit_id" id="unit_id" class="form-select form-select-sm select2" required>
                            @foreach($units as $id => $name)
                            <option value="{{ $id }}"
                                {{ !empty($duplicate_product->unit_id) && $duplicate_product->unit_id == $id ? 'selected' : ($id == old('unit_id', session('business.default_unit')) ? 'selected' : '') }}>
                                {{ $name }}
                            </option>
                            @endforeach
                        </select>
                        <button type="button" @if(!auth()->user()->can('unit.create')) disabled @endif
                                class="btn btn-sm btn-outline-secondary bg-white btn-modal"
                                data-href="{{ action('UnitController@create', ['quick_add' => true]) }}"
                                title="@lang('unit.add_unit')" data-container=".view_modal">
                                <i class="fa fa-plus-circle text-primary fa-lg"></i>
                            </button>
                    </div>
                </div>

            </div>

            <div class="col-sm-4 @if(!session('business.enable_sub_units')) d-none @endif">
                <div class="mb-3">
                    <label for="sub_unit_ids" class="form-label">{{ __('lang_v1.related_sub_units') }}:</label>
                    @show_tooltip(__('lang_v1.sub_units_tooltip'))
                    <select name="sub_unit_ids[]" id="sub_unit_ids" class="form-select form-select-sm select2 w-100" multiple>
                        @if(!empty($duplicate_product->sub_unit_ids))
                        @foreach($duplicate_product->sub_unit_ids as $sub_unit_id)
                        <option value="{{ $sub_unit_id }}" selected>{{ $sub_unit_id }}</option>
                        @endforeach
                        @endif
                    </select>
                </div>
            </div>

            <div class="col-sm-4 @if(!session('business.enable_brand')) d-none @endif">
                <div class="mb-3">
                    <label for="brand_id" class="form-label">{{ __('product.brand') }}:</label>
                    <div class="input-group input-group-sm">
                        <select name="brand_id" id="brand_id" class="form-select form-select-sm select2">
                            <option value="" disabled selected>{{ __('messages.please_select') }}</option>
                            @foreach($brands as $key => $value)
                            <option value="{{ $key }}"
                                {{ !empty($duplicate_product->brand_id) && $duplicate_product->brand_id == $key ? 'selected' : '' }}>
                                {{ $value }}</option>
                            @endforeach
                        </select>
                        <button type="button" @if(!auth()->user()->can('brand.create')) disabled @endif class="btn
                                btn-outline-secondary bg-white  btn-modal"
                                data-href="{{action('BrandController@create', ['quick_add' => true])}}"
                                title="@lang('brand.add_brand')" data-container=".view_modal"><i
                                    class="fa fa-plus-circle text-primary fa-lg"></i></button>
                    </div>
                </div>
            </div>

            <div class="col-sm-4 @if(!session('business.enable_category')) d-none @endif">
                <div class="mb-3">
                    <label for="category_id" class="form-label">{{ __('product.category') }}:</label>
                    <div class="input-group input-group-sm">
                        <select name="category_id" id="category_id" class="form-select form-select-sm select2">
                            <option value="" disabled selected>{{ __('messages.please_select') }}</option>
                            @foreach($categories as $key => $value)
                            <option value="{{ $key }}"
                                {{ !empty($duplicate_product->category_id) && $duplicate_product->category_id == $key ? 'selected' : '' }}>
                                {{ $value }}</option>
                            @endforeach
                        </select>
                        <button type="button" class="btn btn-sm btn-outline-secondary bg-white btn-modal"
                            data-href="{{ action('TaxonomyController@create', ['type' => 'product', 'quick_add' => 1]) }}"
                            data-container=".view_modal" title="@lang('category.add_category')"
                            aria-label="@lang('category.add_category')" @disabled(!auth()->user()->can('category.create'))>
                            <i class="fa fa-plus-circle text-primary fa-lg" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div
                class="col-sm-4 @if(!(session('business.enable_category') && session('business.enable_sub_category'))) d-none @endif">
                <div class="mb-3">
                    <label for="sub_category_id" class="form-label">{{ __('product.sub_category') }}:</label>
                    <select name="sub_category_id" id="sub_category_id" class="form-select form-select-sm select2 w-100">
                        <option value="" disabled selected>{{ __('messages.please_select') }}</option>
                        @foreach($sub_categories as $key => $value)
                        <option value="{{ $key }}"
                            {{ !empty($duplicate_product->sub_category_id) && $duplicate_product->sub_category_id == $key ? 'selected' : '' }}>
                            {{ $value }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @php
            $default_location = null;
            if(count($business_locations) == 1){
            $default_location = array_key_first($business_locations->toArray());
            }
            @endphp
            <div class="col-sm-4">
                <div class="mb-3">
                    <label for="product_locations" class="form-label">{{ __('business.business_locations') }}:</label>
                    @show_tooltip(__('lang_v1.product_location_help'))
                    <select name="product_locations[]" id="product_locations" class="form-select form-select-sm select2 w-100" multiple>
                        @foreach($business_locations as $key => $value)
                        <option value="{{ $key }}" {{ $default_location == $key ? 'selected' : '' }}>{{ $value }}
                        </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="col-sm-4">
                <div class="form-check mt-4">
                    <input type="checkbox" name="enable_stock" id="enable_stock" class="form-check-input input-icheck" value="1"
                        {{ !empty($duplicate_product) ? ($duplicate_product->enable_stock ? 'checked' : '') : 'checked' }}>
                    <label class="form-check-label" for="enable_stock">
                        <strong>@lang('product.manage_stock')</strong>
                    </label>
                    @show_tooltip(__('tooltip.enable_stock'))
                    <p class="form-text">
                        <i>@lang('product.enable_stock_help')</i>
                    </p>
                </div>
            </div>

            <div class="col-sm-4 @if(!empty($duplicate_product) && $duplicate_product->enable_stock == 0) d-none @endif"
                id="alert_quantity_div">
                <div class="mb-3">
                    <label for="alert_quantity" class="form-label">{{ __('product.alert_quantity') }}:</label>
                    @show_tooltip(__('tooltip.alert_quantity'))
                    <input type="text" name="alert_quantity" id="alert_quantity" class="form-control form-control-sm input_number"
                        placeholder="{{ __('product.alert_quantity') }}" min="0"
                        value="{{ !empty($duplicate_product->alert_quantity) ? @format_quantity($duplicate_product->alert_quantity) : null }}">
                </div>
            </div>

            @if(!empty($common_settings['enable_product_warranty']))
            <div class="col-sm-4">
                <div class="mb-3">
                    <label for="warranty_id" class="form-label">{{ __('lang_v1.warranty') }}:</label>
                    <select name="warranty_id" id="warranty_id" class="form-select form-select-sm select2 w-100">
                        <option value="" disabled selected>{{ __('messages.please_select') }}</option>
                        @foreach($warranties as $key => $value)
                        <option value="{{ $key }}">{{ $value }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @endif


            @if(!empty($pos_module_data))
            @foreach($pos_module_data as $key => $value)
            @if(!empty($value['view_path']))
            @includeIf($value['view_path'], ['view_data' => $value['view_data']])
            @endif
            @endforeach
            @endif

            <div class="col-sm-8">
                <div class="mb-3">
                    <label for="product_description" class="form-label">{{ __('lang_v1.product_description') }}:</label>
                    <textarea name="product_description" id="product_description"
                        class="form-control form-control-sm tinymce">{{ !empty($duplicate_product->product_description) ? $duplicate_product->product_description : null }}</textarea>
                </div>
            </div>

            <div class="col-sm-4">
                <div class="mb-3">
                    <label for="upload_image" class="form-label">{{ __('lang_v1.product_image') }}:</label>
                    <div class="d-flex align-items-start gap-2 product-image-upload">
                        <div class="flex-grow-1 product-image-upload-field">
                            <input type="file" name="image" id="upload_image" class="form-control form-control-sm"
                                accept="image/*" data-product-image-input>
                        </div>
                        <button type="button" class="btn btn-outline-primary product-image-camera-button"
                            data-camera-target="#upload_image" title="Tomar foto del producto"
                            aria-label="Tomar foto del producto">
                            <i class="fas fa-camera" aria-hidden="true"></i>
                        </button>
                    </div>
                    <small class="d-block fs-6 fw-normal text-body-secondary">
                        <p class="form-text">
                            @lang('purchase.max_file_size', ['size' => (config('constants.document_size_limit') /
                            1000000)])
                            <br>
                            @lang('lang_v1.aspect_ratio_should_be_1_1')
                        </p>
                    </small>
                    @if(app(\App\Utils\ModuleUtil::class)->isModuleInstalled('ProductOcr') && auth()->user()->can('product.create') && (auth()->user()->can('superadmin') || auth()->user()->can('productocr.use')))
                        @include('productocr::analyzer')
                    @endif
                </div>
            </div>
        </div>


        <div class="col-sm-4">
            <div class="mb-3">
                <label for="product_brochure" class="form-label">{{ __('lang_v1.product_brochure') }}:</label>
                <input type="file" name="product_brochure" id="product_brochure" class="form-control form-control-sm"
                    accept="{{ implode(',', array_keys(config('constants.document_upload_mimes_types'))) }}" />
                <small class="d-block fs-6 fw-normal text-body-secondary">
                    <p class="form-text">
                        {{ __('purchase.max_file_size', ['size' => (config('constants.document_size_limit') / 1000000)]) }}
                        @includeIf('components.document_help_text')
                    </p>
                </small>
            </div>
        </div>

        @endcomponent

        @component('components.widget', ['class' => 'card-primary card-outline'])
        <div class="row">
            @if(session('business.enable_product_expiry'))

            @if(session('business.expiry_type') == 'add_expiry')
            @php
            $expiry_period = 12;
            $hide = true;
            @endphp
            @else
            @php
            $expiry_period = null;
            $hide = false;
            @endphp
            @endif
            <div class="col-sm-4 @if($hide) d-none @endif">
                <div class="mb-3">
                    <label for="expiry_period" class="form-label">{{ __('product.expires_in') }}:</label>
                    <div class="row g-2">
                        <div class="col-7">
                            <input type="text" name="expiry_period" id="expiry_period"
                                value="{{ !empty($duplicate_product->expiry_period) ? number_format($duplicate_product->expiry_period) : $expiry_period }}"
                                class="form-control form-control-sm input_number" placeholder="{{ __('product.expiry_period') }}" />
                        </div>
                        <div class="col-5">
                        <select name="expiry_period_type" id="expiry_period_type" class="form-select form-select-sm select2 w-100">
                            <option value="months"
                                {{ !empty($duplicate_product->expiry_period_type) && $duplicate_product->expiry_period_type == 'months' ? 'selected' : '' }}>
                                {{ __('product.months') }}</option>
                            <option value="days"
                                {{ !empty($duplicate_product->expiry_period_type) && $duplicate_product->expiry_period_type == 'days' ? 'selected' : '' }}>
                                {{ __('product.days') }}</option>
                            <option value=""
                                {{ !empty($duplicate_product->expiry_period_type) && $duplicate_product->expiry_period_type == '' ? 'selected' : '' }}>
                                {{ __('product.not_applicable') }}</option>
                        </select>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <div class="col-sm-4">
                <div class="form-check mt-4">
                    <input type="checkbox" name="enable_sr_no" id="enable_sr_no" value="1"
                            {{ !empty($duplicate_product) && $duplicate_product->enable_sr_no ? 'checked' : '' }}
                            class="form-check-input input-icheck" />
                    <label class="form-check-label" for="enable_sr_no">
                        <strong>{{ __('lang_v1.enable_imei_or_sr_no') }}</strong>
                    </label>
                    <span data-bs-toggle="tooltip" title="{{ __('lang_v1.tooltip_sr_no') }}"></span>
                </div>
            </div>

            <div class="col-sm-4">
                <div class="form-check mt-4">
                    <input type="checkbox" name="not_for_selling" id="not_for_selling" value="1"
                            {{ !empty($duplicate_product) && $duplicate_product->not_for_selling ? 'checked' : '' }}
                            class="form-check-input input-icheck" />
                    <label class="form-check-label" for="not_for_selling">
                        <strong>{{ __('lang_v1.not_for_selling') }}</strong>
                    </label>
                    <span data-bs-toggle="tooltip" title="{{ __('lang_v1.tooltip_not_for_selling') }}"></span>
                </div>
            </div>

            @if(session('business.enable_racks') || session('business.enable_row') ||
            session('business.enable_position'))
            <div class="col-md-12">
                <h4 class="fs-6 fw-semibold">@lang('lang_v1.rack_details'):
                    @show_tooltip(__('lang_v1.tooltip_rack_details'))
                </h4>
            </div>
            @foreach($business_locations as $id => $location)
            <div class="col-sm-3">
                <div class="mb-3">
                    <label for="rack_{{ $id }}" class="form-label">{{ $location }}:</label>

                    @if(session('business.enable_racks'))
                    <input type="text" name="product_racks[{{ $id }}][rack]" id="rack_{{ $id }}"
                        value="{{ !empty($rack_details[$id]['rack']) ? $rack_details[$id]['rack'] : '' }}"
                        class="form-control form-control-sm" placeholder="{{ __('lang_v1.rack') }}">
                    @endif

                    @if(session('business.enable_row'))
                    <input type="text" name="product_racks[{{ $id }}][row]"
                        value="{{ !empty($rack_details[$id]['row']) ? $rack_details[$id]['row'] : '' }}"
                        class="form-control form-control-sm" placeholder="{{ __('lang_v1.row') }}">
                    @endif

                    @if(session('business.enable_position'))
                    <input type="text" name="product_racks[{{ $id }}][position]"
                        value="{{ !empty($rack_details[$id]['position']) ? $rack_details[$id]['position'] : '' }}"
                        class="form-control form-control-sm" placeholder="{{ __('lang_v1.position') }}">
                    @endif
                </div>
            </div>

            @endforeach
            @endif

            <div class="col-sm-4">
                <div class="mb-3">
                    <label for="weight" class="form-label">{{ __('lang_v1.weight') }}:</label>
                    <input type="text" name="weight" id="weight"
                        value="{{ !empty($duplicate_product->weight) ? $duplicate_product->weight : '' }}"
                        class="form-control form-control-sm" placeholder="{{ __('lang_v1.weight') }}">
                </div>

            </div>
            @php
            $custom_labels = json_decode(session('business.custom_labels'), true);
            $product_custom_field1 = !empty($custom_labels['product']['custom_field_1']) ?
            $custom_labels['product']['custom_field_1'] : __('lang_v1.product_custom_field1');
            $product_custom_field2 = !empty($custom_labels['product']['custom_field_2']) ?
            $custom_labels['product']['custom_field_2'] : __('lang_v1.product_custom_field2');
            $product_custom_field3 = !empty($custom_labels['product']['custom_field_3']) ?
            $custom_labels['product']['custom_field_3'] : __('lang_v1.product_custom_field3');
            $product_custom_field4 = !empty($custom_labels['product']['custom_field_4']) ?
            $custom_labels['product']['custom_field_4'] : __('lang_v1.product_custom_field4');
            @endphp

            <div class="col-sm-3">
                <div class="mb-3">
                    <label for="product_custom_field1" class="form-label">{{ $product_custom_field1 }}:</label>
                    <input type="text" name="product_custom_field1" id="product_custom_field1"
                        value="{{ !empty($duplicate_product->product_custom_field1) ? $duplicate_product->product_custom_field1 : '' }}"
                        class="form-control form-control-sm" placeholder="{{ $product_custom_field1 }}">
                </div>
            </div>

            <div class="col-sm-3">
                <div class="mb-3">
                    <label for="product_custom_field2" class="form-label">{{ $product_custom_field2 }}:</label>
                    <input type="text" name="product_custom_field2" id="product_custom_field2"
                        value="{{ !empty($duplicate_product->product_custom_field2) ? $duplicate_product->product_custom_field2 : '' }}"
                        class="form-control form-control-sm" placeholder="{{ $product_custom_field2 }}">
                </div>
            </div>

            <div class="col-sm-3">
                <div class="mb-3">
                    <label for="product_custom_field3" class="form-label">{{ $product_custom_field3 }}:</label>
                    <input type="text" name="product_custom_field3" id="product_custom_field3"
                        value="{{ !empty($duplicate_product->product_custom_field3) ? $duplicate_product->product_custom_field3 : '' }}"
                        class="form-control form-control-sm" placeholder="{{ $product_custom_field3 }}">
                </div>
            </div>

            <div class="col-sm-3">
                <div class="mb-3">
                    <label for="product_custom_field4" class="form-label">{{ $product_custom_field4 }}:</label>
                    <input type="text" name="product_custom_field4" id="product_custom_field4"
                        value="{{ !empty($duplicate_product->product_custom_field4) ? $duplicate_product->product_custom_field4 : '' }}"
                        class="form-control form-control-sm" placeholder="{{ $product_custom_field4 }}">
                </div>
            </div>


            @include('layouts.partials.module_form_part')
        </div>
        @endcomponent

        @component('components.widget', ['class' => 'card-primary card-outline'])
        <div class="row">

            <div class="col-sm-4 @if(!session('business.enable_price_tax')) d-none @endif">
                <div class="mb-3">
                    <label for="tax" class="form-label">{{ __('product.applicable_tax') }}:</label>
                    <select name="tax" id="tax" class="form-select form-select-sm select2 w-100">
                        <option value="">{{ __('messages.please_select') }}</option>
                        @foreach($taxes as $key => $value)
                        <option value="{{ $key }}"
                            {{ !empty($duplicate_product->tax) && $duplicate_product->tax == $key ? 'selected' : '' }}>
                            {{ $value }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="col-sm-4 @if(!session('business.enable_price_tax')) d-none @endif">
                <div class="mb-3">
                    <label for="tax_type" class="form-label">{{ __('product.selling_price_tax_type') }}:*</label>
                    <select name="tax_type" id="tax_type" class="form-select form-select-sm select2 w-100" required>
                        <option value="inclusive"
                            {{ !empty($duplicate_product->tax_type) && $duplicate_product->tax_type == 'inclusive' ? 'selected' : '' }}>
                            {{ __('product.inclusive') }}</option>
                        <option value="exclusive"
                            {{ !empty($duplicate_product->tax_type) && $duplicate_product->tax_type == 'exclusive' ? 'selected' : '' }}>
                            {{ __('product.exclusive') }}</option>
                    </select>
                </div>
            </div>

            <div class="col-sm-4">
                <div class="mb-3">
                    <label for="type" class="form-label">{{ __('product.product_type') }}:*</label>
                    @show_tooltip(__('tooltip.product_type'))

                    <select name="type" id="type" class="form-select form-select-sm select2 w-100" required
                        data-action="{{ !empty($duplicate_product) ? 'duplicate' : 'add' }}"
                        data-product_id="{{ !empty($duplicate_product) ? $duplicate_product->id : '0' }}">
                        @foreach($product_types as $key => $value)
                        <option value="{{ $key }}"
                            {{ !empty($duplicate_product->type) && $duplicate_product->type == $key ? 'selected' : '' }}>
                            {{ $value }}
                        </option>
                        @endforeach
                    </select>

                </div>
            </div>

            <div class="col-12" id="product_form_part">
                @include('product.partials.single_product_form_part', ['profit_percent' => $default_profit_percent])
            </div>

            <input type="hidden" id="variation_counter" value="1">
            <input type="hidden" id="default_profit_percent" value="{{ $default_profit_percent }}">

        </div>

        @endcomponent
        @include('product.partials.equivalences')
        <div class="row">
            <div class="col-sm-12">
                <input type="hidden" name="submit_type" id="submit_type">
                <div class="text-center">
                    <div class="btn-group">
                        @if($selling_price_group_count)
                        <button type="submit" value="submit_n_add_selling_prices"
                            class="btn btn-sm btn-warning submit_product_form">@lang('lang_v1.save_n_add_selling_price_group_prices')</button>
                        @endif

                        @can('product.opening_stock')
                        <button id="opening_stock_button" @if(!empty($duplicate_product) &&
                            $duplicate_product->enable_stock == 0) disabled @endif type="submit"
                            value="submit_n_add_opening_stock" class="btn bg-primary text-white
                            submit_product_form">@lang('lang_v1.save_n_add_opening_stock')</button>
                        @endcan

                        <button type="submit" value="save_n_add_another"
                            class="btn btn-sm bg-danger text-white submit_product_form">@lang('lang_v1.save_n_add_another')</button>

                        <button type="submit" value="submit"
                            class="btn btn-sm btn-primary submit_product_form">@lang('messages.save')</button>
                    </div>

                </div>
            </div>
        </div>
    </form>

</section>

@include('product.partials.image_camera_modal')


@endsection

@section('javascript')
<script src="{{ frontend_asset('js/product-equivalences.js') }}"></script>
@php $asset_v = env('APP_VERSION'); @endphp
<script src="{{ frontend_asset('js/product.js') }}"></script>
<script src="{{ frontend_asset('js/product-image-camera.js') }}"></script>
@if(app(\App\Utils\ModuleUtil::class)->isModuleInstalled('ProductOcr') && app(\App\Utils\ModuleUtil::class)->hasThePermissionInSubscription((int) session('user.business_id'), 'productocr_module') && auth()->user()->can('product.create') && (auth()->user()->can('superadmin') || auth()->user()->can('productocr.use')))
<script src="{{ asset('modules/productocr/analyzer.js') }}"></script>
@endif

<script type="text/javascript">
$(document).ready(function() {
    __page_leave_confirmation('#product_add_form');

    var attachSkuScanner = function(onScanInstance) {
        onScanInstance.attachTo(document, {
            suffixKeyCodes: [13], // enter-key expected at the end of a scan
            reactToPaste: true, // Compatibility to built-in scanners in paste-mode (as opposed to keyboard-mode)
            onScan: function(sCode, iQty) {
                $('input#sku').val(window.BarcodeSku.normalize(sCode)).trigger('change');
            },
            onScanError: function(oDebug) {
                console.log(oDebug);
            },
            minLength: 2,
            ignoreIfFocusOn: ['input', '.form-control']
            // onKeyDetect: function(iKeyCode){ // output all potentially relevant key events - great for debugging!
            //     console.log('Pressed: ' + iKeyCode);
            // }
        });
    };

    if (typeof window.onScan !== 'undefined') {
        attachSkuScanner(window.onScan);
        return;
    }

    if (!window.FRONTEND_ASSETS || typeof window.loadFrontendScriptOnce !== 'function') {
        console.warn('onScan asset loader is not available');
        return;
    }

    window.loadFrontendScriptOnce(window.FRONTEND_ASSETS.onscanJs, 'onscan-js')
        .then(function() {
            if (typeof window.onScan === 'undefined') {
                throw new Error('onScan was not initialized');
            }

            attachSkuScanner(window.onScan);
        })
        .catch(function(error) {
            console.error('Unable to enable product scanner', error);
        });
});
</script>
@endsection
