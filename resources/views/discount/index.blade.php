@extends('layouts.app')
@section('title', __('sale.discount'))
@section('content')
<section class="app-content-header">
<div class="container-fluid">
<h1 class="mb-0 fs-3">@lang('sale.discount')</h1>
</div>
</section>
<section class="app-content">
<div class="container-fluid">
<div class="card card-primary card-outline">
<div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3">
<h3 class="card-title fs-6 fw-semibold mb-0">@lang('lang_v1.all_your_discounts')</h3>
@can('brand.create')
<div class="card-tools">
<button type="button" class="btn btn-sm btn-primary btn-modal"
data-href="{{action('DiscountController@create')}}" data-container=".discount_modal">
<i class="fa fa-plus"></i> @lang( 'messages.add' )</button>
</div>
@endcan
</div>
<div class="card-body">
@can('brand.view')
<div class="table-responsive">
<table class="table table-sm table-striped table-hover align-middle" id="discounts_table">
<thead>
<tr>
<th><input type="checkbox" id="select-all-row" class="form-check-input" data-table-id="discounts_table"></th>
<th>@lang( 'unit.name' )</th>
<th>@lang( 'lang_v1.starts_at' )</th>
<th>@lang( 'lang_v1.ends_at' )</th>
<th>@lang( 'sale.discount_amount' )</th>
<th>@lang( 'lang_v1.priority' )</th>
<th>@lang( 'product.brand' )</th>
<th>@lang( 'product.category' )</th>
<th>@lang( 'report.products' )</th>
<th>@lang( 'sale.location' )</th>
<th>@lang( 'messages.action' )</th>
</tr>
</thead>
<tfoot>
<tr>
<td colspan="11">
<div class="d-flex w-100">
<form action="{{ action('DiscountController@massDeactivate') }}" method="POST"
id="mass_deactivate_form">
@csrf
<input type="hidden" name="selected_discounts" id="selected_discounts">
<button type="submit" class="btn btn-sm btn-warning" id="deactivate-selected">
{{ __('lang_v1.deactivate_selected') }}
</button>
</form>
</div>
</td>
</tr>
</tfoot>
</table>
</div>
@endcan
</div>
</div>
<div class="modal fade discount_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
</div>
</section>
@stop
@section('javascript')
<script type="text/javascript">
$(document).on('click', '#deactivate-selected', function(e) {
e.preventDefault();
var selected_rows = [];
var i = 0;
$('.row-select:checked').each(function() {
selected_rows[i++] = $(this).val();
});
if (selected_rows.length > 0) {
$('input#selected_discounts').val(selected_rows);
swal({
title: LANG.sure,
icon: "warning",
buttons: true,
dangerMode: true,
}).then((willDelete) => {
if (willDelete) {
$('form#mass_deactivate_form').submit();
}
});
} else {
$('input#selected_discounts').val('');
swal('@lang("lang_v1.no_row_selected")');
}
});
$(document).on('click', '.activate-discount', function(e) {
e.preventDefault();
var href = $(this).data('href');
$.ajax({
method: "PATCH",
url: href,
dataType: "json",
success: function(result) {
if (result.success == true) {
toastr.success(result.msg);
discounts_table.ajax.reload();
} else {
toastr.error(result.msg);
}
}
});
});
$(document).on('shown.bs.modal', '.discount_modal', function() {
$('#variation_ids').select2({
ajax: {
url: '/purchases/get_products?check_enable_stock=false&only_variations=true',
dataType: 'json',
delay: 250,
processResults: function(data) {
var results = [];
for (var item in data) {
results.push({
id: data[item].variation_id,
text: data[item].text,
});
}
return {
results: results,
};
},
},
minimumInputLength: 1,
closeOnSelect: false
});
});
$(document).on('change', '#variation_ids', function() {
if ($(this).val().length) {
$('#brand_input').addClass('d-none');
$('#category_input').addClass('d-none');
} else {
$('#brand_input').removeClass('d-none');
$('#category_input').removeClass('d-none');
}
});
$(document).on('hidden.bs.modal', '.discount_modal', function() {
$("#variation_ids").select2('destroy');
});
</script>
@endsection
