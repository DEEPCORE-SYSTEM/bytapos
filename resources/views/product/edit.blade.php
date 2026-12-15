@extends('layouts.app')
@section('title', __('product.edit_product'))
@section('css')
<link rel="stylesheet" href="{{ frontend_asset('css/product-image-camera.css') }}">
@endsection

@section('content')

<!-- Content Header (Page header) -->
<section class="app-content-header">
    <h1 class="mb-0 fs-3">@lang('product.edit_product')</h1>
    <!-- <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Level</a></li>
        <li class="active">Here</li>
    </ol> -->
</section>

<!-- Main content -->
<section class="app-content">
    <input type="hidden" id="product_id" value="{{ $product->id }}">
      <form action="{{ action('ProductController@update', [$product->id]) }}" method="post" id="product_add_form"
        class="product_form create" enctype="multipart/form-data">
        @csrf
        @method('PUT')
    @component('components.widget', ['class' => 'card-primary card-outline'])
        <div class="row">
            <div class="col-sm-4">
              <div class="mb-3">
                <label for="name" class="form-label">{{ __('product.product_name') }}:*</label>
                <input type="text" name="name" id="name" class="form-control form-control-sm" required
                  placeholder="{{ __('product.product_name') }}" value="{{ old('name', $product->name) }}">
              </div>
            </div>

            <div class="col-sm-4">
              <div class="mb-3">
                <label for="sku" class="form-label">{{ __('product.sku') }}:</label> @show_tooltip(__('tooltip.sku'))
                <input type="text" name="sku" id="sku" class="form-control form-control-sm"
                  placeholder="{{ __('product.sku') }}" value="{{ old('sku', $product->sku) }}">
              </div>
            </div>

            <div class="col-sm-4">
              <div class="mb-3">
                <label for="barcode_type" class="form-label">{{ __('product.barcode_type') }}:*</label>
                <select name="barcode_type" id="barcode_type" class="form-select form-select-sm select2 w-100" required>
                  <option value="">{{ __('messages.please_select') }}</option>
                  @foreach($barcode_types as $key => $value)
                    <option value="{{ $key }}" {{ old('barcode_type', $product->barcode_type) == $key ? 'selected' : '' }}>
                      {{ $value }}
                    </option>
                  @endforeach
                </select>
              </div>
            </div>

            <div class="col-sm-4">
              <div class="mb-3">
                <label for="unit_id" class="form-label">{{ __('product.unit') }}:*</label>
                <div class="input-group input-group-sm">
                  <select name="unit_id" id="unit_id" class="form-select form-select-sm select2" required>
                    <option value="">{{ __('messages.please_select') }}</option>
                    @foreach($units as $key => $value)
                      <option value="{{ $key }}" {{ old('unit_id', $product->unit_id) == $key ? 'selected' : '' }}>
                        {{ $value }}
                      </option>
                    @endforeach
                  </select>
                  <button type="button" @if(!auth()->user()->can('unit.create')) disabled @endif class="btn btn-sm btn-outline-secondary bg-white quick_add_unit btn-modal" data-href="{{action('UnitController@create', ['quick_add' => true])}}" title="@lang('unit.add_unit')" data-container=".view_modal"><i class="fa fa-plus-circle text-primary fa-lg"></i></button>
                </div>
              </div>
            </div>

            <div class="col-sm-4 @if(!session('business.enable_sub_units')) d-none @endif">
              <div class="mb-3">
                <label for="sub_unit_ids" class="form-label">{{ __('lang_v1.related_sub_units') }}:</label> @show_tooltip(__('lang_v1.sub_units_tooltip'))

                @php
                  $selected_sub_units = old('sub_unit_ids', is_array($product->sub_unit_ids) ? $product->sub_unit_ids : []);
                @endphp
                <select name="sub_unit_ids[]" class="form-select form-select-sm select2 w-100" multiple id="sub_unit_ids">
                  @foreach($sub_units as $sub_unit_id => $sub_unit_value)
                    <option value="{{$sub_unit_id}}" 
                      @if(in_array($sub_unit_id, (array) $selected_sub_units)) selected
                      @endif
                    >{{$sub_unit_value['name']}}</option>
                  @endforeach
                </select>
              </div>
            </div>

            <div class="col-sm-4 @if(!session('business.enable_brand')) d-none @endif">
              <div class="mb-3">
                <label for="brand_id" class="form-label">{{ __('product.brand') }}:</label>
                <div class="input-group input-group-sm">
                  <select name="brand_id" id="brand_id" class="form-select form-select-sm select2">
                    <option value="">{{ __('messages.please_select') }}</option>
                    @foreach($brands as $key => $value)
                      <option value="{{ $key }}" {{ old('brand_id', $product->brand_id) == $key ? 'selected' : '' }}>
                        {{ $value }}
                      </option>
                    @endforeach
                  </select>
                  <button type="button" @if(!auth()->user()->can('brand.create')) disabled @endif class="btn btn-sm btn-outline-secondary bg-white btn-modal" data-href="{{action('BrandController@create', ['quick_add' => true])}}" title="@lang('brand.add_brand')" data-container=".view_modal"><i class="fa fa-plus-circle text-primary fa-lg"></i></button>
                </div>
              </div>
            </div>

            

            <div class="col-sm-4 @if(!session('business.enable_category')) d-none @endif">
              <div class="mb-3">
                <label for="category_id" class="form-label">{{ __('product.category') }}:</label>
                <select name="category_id" id="category_id" class="form-select form-select-sm select2 w-100">
                  <option value="">{{ __('messages.please_select') }}</option>
                  @foreach($categories as $key => $value)
                    <option value="{{ $key }}" {{ old('category_id', $product->category_id) == $key ? 'selected' : '' }}>
                      {{ $value }}
                    </option>
                  @endforeach
                </select>
              </div>
            </div>

            <div class="col-sm-4 @if(!(session('business.enable_category') && session('business.enable_sub_category'))) d-none @endif">
              <div class="mb-3">
                <label for="sub_category_id" class="form-label">{{ __('product.sub_category') }}:</label>
                <select name="sub_category_id" id="sub_category_id" class="form-select form-select-sm select2 w-100">
                  <option value="">{{ __('messages.please_select') }}</option>
                  @foreach($sub_categories as $key => $value)
                    <option value="{{ $key }}" {{ old('sub_category_id', $product->sub_category_id) == $key ? 'selected' : '' }}>
                      {{ $value }}
                    </option>
                  @endforeach
                </select>
              </div>
            </div>

            <div class="col-sm-4">
              <div class="mb-3">
                <label for="product_locations" class="form-label">{{ __('business.business_locations') }}:</label> @show_tooltip(__('lang_v1.product_location_help'))
                @php
                  $selected_product_locations = old('product_locations', $product->product_locations->pluck('id')->toArray());
                @endphp
                <select name="product_locations[]" class="form-select form-select-sm select2 w-100" multiple id="product_locations">
                  @foreach($business_locations as $location_id => $location_name)
                    <option value="{{ $location_id }}" {{ in_array($location_id, (array) $selected_product_locations) ? 'selected' : '' }}>
                      {{ $location_name }}
                    </option>
                  @endforeach
                </select>
              </div>
            </div>

            <div class="col-sm-4">
              <div class="form-check mt-4">
                  <input type="checkbox" name="enable_stock" id="enable_stock" class="form-check-input input-icheck" value="1"
                    {{ old('enable_stock', $product->enable_stock) ? 'checked' : '' }}>
                <label class="form-check-label" for="enable_stock"><strong>@lang('product.manage_stock')</strong>
                </label>@show_tooltip(__('tooltip.enable_stock')) <p class="form-text"><i>@lang('product.enable_stock_help')</i></p>
              </div>
            </div>
            <div class="col-sm-4" id="alert_quantity_div" @if(!$product->enable_stock) style="display:none" @endif>
              <div class="mb-3">
                <label for="alert_quantity" class="form-label">{{ __('product.alert_quantity') }}:</label> @show_tooltip(__('tooltip.alert_quantity'))
                <input type="text" name="alert_quantity" id="alert_quantity" class="form-control form-control-sm input_number"
                  placeholder="{{ __('product.alert_quantity') }}" min="0" value="{{ old('alert_quantity', @format_quantity($product->alert_quantity)) }}">
              </div>
            </div>
            @if(!empty($common_settings['enable_product_warranty']))
            <div class="col-sm-4">
              <div class="mb-3">
                <label for="warranty_id" class="form-label">{{ __('lang_v1.warranty') }}:</label>
                <select name="warranty_id" id="warranty_id" class="form-select form-select-sm select2 w-100">
                  <option value="">{{ __('messages.please_select') }}</option>
                  @foreach($warranties as $key => $value)
                    <option value="{{ $key }}" {{ old('warranty_id', $product->warranty_id) == $key ? 'selected' : '' }}>
                      {{ $value }}
                    </option>
                  @endforeach
                </select>
              </div>
            </div>
            @endif
            <!-- include module fields -->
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
                <textarea name="product_description" id="product_description" class="form-control form-control-sm tinymce">{{ old('product_description', $product->product_description) }}</textarea>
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
                <small class="d-block fs-6 fw-normal text-body-secondary"><p class="form-text">@lang('purchase.max_file_size', ['size' => (config('constants.document_size_limit') / 1000000)]). @lang('lang_v1.aspect_ratio_should_be_1_1') @if(!empty($product->image)) <br> @lang('lang_v1.previous_image_will_be_replaced') @endif</p></small>
              </div>
            </div>
            </div>
            <div class="col-sm-4">
              <div class="mb-3">
                <label for="product_brochure" class="form-label">{{ __('lang_v1.product_brochure') }}:</label>
                <input type="file" name="product_brochure" id="product_brochure" class="form-control form-control-sm" accept="{{ implode(',', array_keys(config('constants.document_upload_mimes_types'))) }}">
                <small class="d-block fs-6 fw-normal text-body-secondary">
                    <p class="form-text">
                        @lang('lang_v1.previous_file_will_be_replaced')<br>
                        @lang('purchase.max_file_size', ['size' => (config('constants.document_size_limit') / 1000000)])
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
              <div>
                @php
                  $disabled = false;
                  $disabled_period = false;
                  if( empty($product->expiry_period_type) || empty($product->enable_stock) ){
                    $disabled = true;
                  }
                  if( empty($product->enable_stock) ){
                    $disabled_period = true;
                  }
                @endphp
                  @php
                    $selected_expiry_period_type = old('expiry_period_type', $product->expiry_period_type);
                  @endphp
                  <label for="expiry_period" class="form-label">{{ __('product.expires_in') }}:</label>
                  <div class="row g-2">
                  <div class="col-7">
                    <input type="text" name="expiry_period" id="expiry_period"
                      value="{{ old('expiry_period', @num_format($product->expiry_period)) }}"
                      class="form-control form-control-sm input_number" placeholder="{{ __('product.expiry_period') }}"
                      @if($disabled) disabled @endif>
                  </div>
                  <div class="col-5">
                  <select name="expiry_period_type" class="form-select form-select-sm select2 w-100"
                    id="expiry_period_type" @if($disabled_period) disabled @endif>
                    <option value="months" {{ $selected_expiry_period_type == 'months' ? 'selected' : '' }}>
                      {{ __('product.months') }}
                    </option>
                    <option value="days" {{ $selected_expiry_period_type == 'days' ? 'selected' : '' }}>
                      {{ __('product.days') }}
                    </option>
                    <option value="" {{ $selected_expiry_period_type === '' ? 'selected' : '' }}>
                      {{ __('product.not_applicable') }}
                    </option>
                  </select>
                  </div>
                  </div>
              </div>
            </div>
          </div>
          @endif
          <div class="col-sm-4">
            <div class="form-check mt-4">
                <input type="checkbox" name="enable_sr_no" id="enable_sr_no" value="1" class="form-check-input input-icheck"
                  {{ old('enable_sr_no', $product->enable_sr_no) ? 'checked' : '' }}>
              <label class="form-check-label" for="enable_sr_no"><strong>@lang('lang_v1.enable_imei_or_sr_no')</strong>
              </label>
              @show_tooltip(__('lang_v1.tooltip_sr_no'))
            </div>
          </div>

          <div class="col-sm-4">
          <div class="form-check mt-4">
              <input type="checkbox" name="not_for_selling" id="not_for_selling" value="1" class="form-check-input input-icheck"
                {{ old('not_for_selling', $product->not_for_selling) ? 'checked' : '' }}>
            <label class="form-check-label" for="not_for_selling"><strong>@lang('lang_v1.not_for_selling')</strong>
            </label> @show_tooltip(__('lang_v1.tooltip_not_for_selling'))
          </div>
        </div>

        <!-- Rack, Row & position number -->
        @if(session('business.enable_racks') || session('business.enable_row') || session('business.enable_position'))
          <div class="col-md-12">
            <h4 class="fs-6 fw-semibold">@lang('lang_v1.rack_details'):
              @show_tooltip(__('lang_v1.tooltip_rack_details'))
            </h4>
          </div>
          @foreach($business_locations as $id => $location)
            <div class="col-sm-3">
              <div class="mb-3">
                <label for="rack_{{ $id }}" class="form-label">{{ $location }}:</label>

                
                  @if(!empty($rack_details[$id]))
                    @if(session('business.enable_racks'))
                      <input type="text" name="product_racks_update[{{ $id }}][rack]" class="form-control form-control-sm"
                        id="rack_{{ $id }}" value="{{ old('product_racks_update.' . $id . '.rack', $rack_details[$id]['rack']) }}">
                    @endif

                    @if(session('business.enable_row'))
                      <input type="text" name="product_racks_update[{{ $id }}][row]" class="form-control form-control-sm"
                        value="{{ old('product_racks_update.' . $id . '.row', $rack_details[$id]['row']) }}">
                    @endif

                    @if(session('business.enable_position'))
                      <input type="text" name="product_racks_update[{{ $id }}][position]" class="form-control form-control-sm"
                        value="{{ old('product_racks_update.' . $id . '.position', $rack_details[$id]['position']) }}">
                    @endif
                  @else
                    <input type="text" name="product_racks[{{ $id }}][rack]" class="form-control form-control-sm" id="rack_{{ $id }}"
                      placeholder="{{ __('lang_v1.rack') }}" value="{{ old('product_racks.' . $id . '.rack') }}">

                    <input type="text" name="product_racks[{{ $id }}][row]" class="form-control form-control-sm"
                      placeholder="{{ __('lang_v1.row') }}" value="{{ old('product_racks.' . $id . '.row') }}">

                    <input type="text" name="product_racks[{{ $id }}][position]" class="form-control form-control-sm"
                      placeholder="{{ __('lang_v1.position') }}" value="{{ old('product_racks.' . $id . '.position') }}">
                  @endif

              </div>
            </div>
          @endforeach
        @endif


        <div class="col-sm-4">
          <div class="mb-3">
            <label for="weight" class="form-label">{{ __('lang_v1.weight') }}:</label>
            <input type="text" name="weight" id="weight" class="form-control form-control-sm"
              placeholder="{{ __('lang_v1.weight') }}" value="{{ old('weight', $product->weight) }}">
          </div>
        </div>
        @php
          $custom_labels = json_decode(session('business.custom_labels'), true);
          $product_custom_field1 = !empty($custom_labels['product']['custom_field_1']) ? $custom_labels['product']['custom_field_1'] : __('lang_v1.product_custom_field1');
          $product_custom_field2 = !empty($custom_labels['product']['custom_field_2']) ? $custom_labels['product']['custom_field_2'] : __('lang_v1.product_custom_field2');
          $product_custom_field3 = !empty($custom_labels['product']['custom_field_3']) ? $custom_labels['product']['custom_field_3'] : __('lang_v1.product_custom_field3');
          $product_custom_field4 = !empty($custom_labels['product']['custom_field_4']) ? $custom_labels['product']['custom_field_4'] : __('lang_v1.product_custom_field4');
        @endphp
        <!--custom fields-->
        <div class="col-sm-3">
          <div class="mb-3">
            <label for="product_custom_field1" class="form-label">{{ $product_custom_field1 }}:</label>
            <input type="text" name="product_custom_field1" id="product_custom_field1" class="form-control form-control-sm" placeholder="{{ $product_custom_field1 }}" value="{{ old('product_custom_field1', $product->product_custom_field1) }}">
          </div>
        </div>

        <div class="col-sm-3">
          <div class="mb-3">
            <label for="product_custom_field2" class="form-label">{{ $product_custom_field2 }}:</label>
            <input type="text" name="product_custom_field2" id="product_custom_field2" class="form-control form-control-sm" placeholder="{{ $product_custom_field2 }}" value="{{ old('product_custom_field2', $product->product_custom_field2) }}">
          </div>
        </div>

        <div class="col-sm-3">
          <div class="mb-3">
            <label for="product_custom_field3" class="form-label">{{ $product_custom_field3 }}:</label>
            <input type="text" name="product_custom_field3" id="product_custom_field3" class="form-control form-control-sm" placeholder="{{ $product_custom_field3 }}" value="{{ old('product_custom_field3', $product->product_custom_field3) }}">
          </div>
        </div>

        <div class="col-sm-3">
          <div class="mb-3">
            <label for="product_custom_field4" class="form-label">{{ $product_custom_field4 }}:</label>
            <input type="text" name="product_custom_field4" id="product_custom_field4" class="form-control form-control-sm" placeholder="{{ $product_custom_field4 }}" value="{{ old('product_custom_field4', $product->product_custom_field4) }}">
          </div>
        </div>
        <!--custom fields-->
        @include('layouts.partials.module_form_part')
        </div>
    @endcomponent

    @component('components.widget', ['class' => 'card-primary card-outline'])
        <div class="row">
            <div class="col-sm-4 @if(!session('business.enable_price_tax')) d-none @endif">
              <div class="mb-3">
                <label for="tax" class="form-label">{{ __('product.applicable_tax') }}:</label>
                <select name="tax" id="tax" class="form-select form-select-sm select2 w-100">
                    @foreach($taxes as $key => $value)
                    <option value="{{ $key }}" data-rate="{{ $tax_attributes[$key]['data-rate'] ?? 0 }}"
                        {{ !empty($product->tax) && $product->tax == $key ? 'selected' : '' }}>
                        {{ $value }}
                    </option>
                    @endforeach
                </select>
              </div>
            </div>

            <div class="col-sm-4 @if(!session('business.enable_price_tax')) d-none @endif">
              <div class="mb-3">
                <label for="tax_type" class="form-label">{{ __('product.selling_price_tax_type') }}:*</label>
                <select name="tax_type" id="tax_type" class="form-select form-select-sm select2 w-100" required>
                    <option value="inclusive"
                        {{ !empty($product->tax_type) && $product->tax_type == 'inclusive' ? 'selected' : '' }}>
                        {{ __('product.inclusive') }}
                    </option>
                    <option value="exclusive"
                        {{ !empty($product->tax_type) && $product->tax_type == 'exclusive' ? 'selected' : '' }}>
                        {{ __('product.exclusive') }}
                    </option>
                </select>
              </div>
            </div>

            <div class="col-sm-4">
              <div class="mb-3">
                <label for="type" class="form-label">{{ __('product.product_type') }}:*</label> @show_tooltip(__('tooltip.product_type'))
                <select name="type" id="type" class="form-select form-select-sm select2 w-100" required
                        data-action="edit"
                        data-product_id="{{ $product->id }}">
                        @foreach($product_types as $key => $value)
                        <option value="{{ $key }}"
                            {{ !empty($product->type) && $product->type == $key ? 'selected' : '' }}>
                            {{ $value }}
                        </option>
                        @endforeach
                    </select>
              </div>
            </div>

            <div class="col-12" id="product_form_part">
              @if($product->type === 'single' && $product_deatails)
                @include('product.partials.edit_single_product_form_part', [
                  'product_deatails' => $product_deatails,
                  'action' => 'edit',
                ])
              @elseif($product->type === 'variable')
                @include('product.partials.variable_product_form_part', [
                  'product_variations' => $product_variations,
                  'profit_percent' => $default_profit_percent,
                  'action' => 'edit',
                ])
              @elseif($product->type === 'combo' && $product_deatails)
                @include('product.partials.combo_product_form_part', [
                  'combo_variations' => $combo_variations,
                  'profit_percent' => $product_profit_percent,
                  'action' => 'edit',
                  'variation_id' => $variation_id,
                ])
              @endif
            </div>
            <input type="hidden" id="variation_counter" value="0">
            <input type="hidden" id="default_profit_percent" value="{{ $default_profit_percent }}">
            </div>
    @endcomponent

  @include('product.partials.equivalences')
  <div class="row">
    <input type="hidden" name="submit_type" id="submit_type">
        <div class="col-sm-12">
          <div class="text-center">
            <div class="btn-group">
              @if($selling_price_group_count)
                <button type="submit" value="submit_n_add_selling_prices" class="btn btn-sm btn-warning submit_product_form">@lang('lang_v1.save_n_add_selling_price_group_prices')</button>
              @endif

              @can('product.opening_stock')
              <button type="submit" @if(empty($product->enable_stock)) disabled="true" @endif id="opening_stock_button"  value="update_n_edit_opening_stock" class="btn btn-sm bg-primary text-white submit_product_form">@lang('lang_v1.update_n_edit_opening_stock')</button>
              @endif

              <button type="submit" value="save_n_add_another" class="btn btn-sm bg-danger text-white submit_product_form">@lang('lang_v1.update_n_add_another')</button>

              <button type="submit" value="submit" class="btn btn-sm btn-primary submit_product_form">@lang('messages.update')</button>
            </div>
          </div>
        </div>
  </div>
</form>
</section>
@include('product.partials.image_camera_modal')
<!-- /.content -->

@endsection

@section('javascript')
<script src="{{ frontend_asset('js/product-equivalences.js') }}"></script>
  <script src="{{ frontend_asset('js/product.js') }}"></script>
  <script src="{{ frontend_asset('js/product-image-camera.js') }}"></script>
  <script type="text/javascript">
    $(document).ready( function(){
      __page_leave_confirmation('#product_add_form');
    });
  </script>
@endsection
