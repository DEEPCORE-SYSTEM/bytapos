@php
$colspan = 15;
$custom_labels = json_decode(session('business.custom_labels'), true);
@endphp
<table class="table table-sm table-borderless table-striped table-hover align-middle ajax_view d-none-footer" id="product_table">
<thead>
<tr>
<th>
<input class="form-check-input" type="checkbox" id="select-all-row" data-table-id="product_table"></th>
<th>&nbsp;</th>
<th>@lang('messages.action')</th>
<th>@lang('sale.product')</th>
<th>Ubicación @show_tooltip(__('lang_v1.product_business_location_tooltip'))</th>
@can('access_default_selling_price')
@php
$colspan++;
@endphp
<th>@lang('lang_v1.selling_price')</th>
@endcan
<th>@lang('report.current_stock')</th>
<th>@lang('product.product_type')</th>
<th>@lang('product.category')</th>
<th>@lang('product.brand')</th>
<th>@lang('product.tax')</th>
<th>@lang('product.sku')</th>
<th>{{ $custom_labels['product']['custom_field_1'] ?? __('lang_v1.product_custom_field1') }}</th>
<th>{{ $custom_labels['product']['custom_field_2'] ?? __('lang_v1.product_custom_field2') }}</th>
<th>{{ $custom_labels['product']['custom_field_3'] ?? __('lang_v1.product_custom_field3') }}</th>
<th>{{ $custom_labels['product']['custom_field_4'] ?? __('lang_v1.product_custom_field4') }}</th>
</tr>
</thead>
<tfoot>
<tr>
<td colspan="{{ $colspan }}">
<div class="d-flex flex-wrap align-items-center gap-2 w-100">
@can('product.delete')
<form action="{{ action('ProductController@massDestroy') }}" method="post" id="mass_delete_form">
@csrf
<input type="hidden" name="selected_rows" id="selected_rows">
<button type="submit" class="btn btn-sm btn-danger"
id="delete-selected">{{ __('lang_v1.delete_selected') }}</button>
</form>
@endcan
@can('product.update')
@if(config('constants.enable_product_bulk_edit'))
<form action="{{ action('ProductController@bulkEdit') }}" method="post" id="bulk_edit_form">
@csrf
<input type="hidden" name="selected_products" id="selected_products_for_edit">
<button type="submit" class="btn btn-sm btn-primary" id="edit-selected">
<i class="fa fa-edit"></i>{{ __('lang_v1.bulk_edit') }}
</button>
</form>
@endif
<button type="button" class="btn btn-sm btn-success update_product_location" data-type="add">
@lang('lang_v1.add_to_location')
</button>
<button type="button" class="btn btn-sm bg-dark text-white update_product_location" data-type="remove">
@lang('lang_v1.remove_from_location')
</button>
@endcan
<form action="{{ action('ProductController@massDeactivate') }}" method="post"
id="mass_deactivate_form">
@csrf
<input type="hidden" name="selected_products" id="selected_products">
<button type="submit" class="btn btn-sm btn-warning" id="deactivate-selected">
{{ __('lang_v1.deactivate_selected') }}
</button>
</form>
@show_tooltip(__('lang_v1.deactive_product_tooltip'))
</div>
</td>
</tr>
</tfoot>
</table>
