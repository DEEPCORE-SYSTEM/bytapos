@extends('layouts.app')
@section('title', __('lang_v1.customer_groups'))
@section('content')
<section class="app-content-header">
<div class="container-fluid">
<h1 class="mb-0 fs-3">@lang('lang_v1.customer_groups')</h1>
</div>
</section>
<section class="app-content">
<div class="container-fluid">
@component('components.widget', ['class' => 'card-primary card-outline', 'title' => __('lang_v1.all_your_customer_groups')])
@can('customer.create')
@slot('tool')
<div class="card-tools">
<button type="button" class="btn btn-sm btn-primary btn-modal"
data-href="{{ action('CustomerGroupController@create') }}" data-container=".customer_groups_modal">
<i class="fa fa-plus"></i> @lang('messages.add')</button>
</div>
@endslot
@endcan
@can('customer.view')
<div class="table-responsive">
<table class="table table-sm table-striped table-hover align-middle" id="customer_groups_table">
<thead>
<tr>
<th>@lang('lang_v1.customer_group_name')</th>
<th>@lang('lang_v1.calculation_percentage')</th>
<th>@lang('lang_v1.selling_price_group')</th>
<th>@lang('messages.action')</th>
</tr>
</thead>
</table>
</div>
@endcan
@endcomponent
<div class="modal fade customer_groups_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
</div>
</section>
@stop
@section('javascript')
<script type="text/javascript">
$(document).on('change', '#price_calculation_type', function() {
var price_calculation_type = $(this).val();
if (price_calculation_type == 'percentage') {
$('.percentage-field').removeClass('d-none');
$('.selling_price_group-field').addClass('d-none');
} else {
$('.percentage-field').addClass('d-none');
$('.selling_price_group-field').removeClass('d-none');
}
})
</script>
@endsection
