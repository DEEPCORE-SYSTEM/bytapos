@if(!session('business.enable_price_tax'))
@php
$default = 0;
$class = 'd-none';
@endphp
@else
@php
$default = null;
$class = '';
@endphp
@endif
<div class="col-sm-12"><br>
<div class="table-responsive">
<table class="table align-middle add-product-price-table table-sm {{$class}}">
<tr>
<th>@lang('product.default_purchase_price')</th>
<th>@lang('product.profit_percent') @show_tooltip(__('tooltip.profit_percent'))</th>
<th>@lang('product.default_selling_price')</th>
<th>@lang('lang_v1.product_image')</th>
</tr>
@foreach($product_deatails->variations as $variation )
@if($loop->first)
<tr>
<td>
<input type="hidden" name="single_variation_id" value="{{ $variation->id }}">
<div class="col-sm-6">
<label for="single_dpp" class="form-label">{{ trans('product.exc_of_tax') }}:*</label>
<input type="text" name="single_dpp" id="single_dpp"
value="{{ @num_format($variation->default_purchase_price) }}"
class="form-control form-control-sm dpp input_number" placeholder="{{ __('product.exc_of_tax') }}"
required>
</div>
<div class="col-sm-6">
<label for="single_dpp_inc_tax" class="form-label">{{ trans('product.inc_of_tax') }}:*</label>
<input type="text" name="single_dpp_inc_tax" id="single_dpp_inc_tax" value="{{ @num_format($variation->dpp_inc_tax) }}"
class="form-control form-control-sm dpp_inc_tax input_number"
placeholder="{{ __('product.inc_of_tax') }}" required>
</div>
</td>
<td>
<br />
<input type="text" name="profit_percent" value="{{ @num_format($variation->profit_percent) }}"
class="form-control form-control-sm input_number" id="profit_percent" required>
</td>
<td>
<label for="single_dsp" class="form-label"><span class="dsp_label"></span></label>
<input type="text" name="single_dsp" value="{{ @num_format($variation->default_sell_price) }}"
class="form-control form-control-sm dsp input_number" placeholder="{{ __('product.exc_of_tax') }}"
id="single_dsp" required>
<input type="text" name="single_dsp_inc_tax"
value="{{ @num_format($variation->sell_price_inc_tax) }}"
class="form-control form-control-sm d-none input_number" placeholder="{{ __('product.inc_of_tax') }}"
id="single_dsp_inc_tax" required>
</td>
<td>
@php
$action = !empty($action) ? $action : '';
@endphp
@if($action !== 'duplicate')
@foreach($variation->media as $media)
<div class="img-thumbnail">
<span class="badge bg-danger text-white delete-media"
data-href="{{ action('ProductController@deleteMedia', ['media_id' => $media->id]) }}">
<i class="fa fa-close"></i>
</span>
{!! $media->thumbnail() !!}
</div>
@endforeach
@endif
<div class="mb-3">
<label for="variation_images" class="form-label">{{ __('lang_v1.product_image') }}:</label>
<input type="file" name="variation_images[]" id="variation_images" class="form-control form-control-sm variation_images" multiple>
</div>
</td>
</tr>
@endif
@endforeach
</table>
</div>
</div>
