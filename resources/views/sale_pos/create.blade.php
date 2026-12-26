@extends('layouts.app')

@section('title', __('sale.pos_sale'))

@section('content')
<section class="app-content d-print-none bg-light px-1 px-md-2 pt-2 pos-content-section">
	<input type="hidden" id="amount_rounding_method" value="{{$pos_settings['amount_rounding_method'] ?? ''}}">
	@if(!empty($pos_settings['allow_overselling']))
		<input type="hidden" id="is_overselling_allowed">
	@endif
	@if(session('business.enable_rp') == 1)
        <input type="hidden" id="reward_point_enabled">
    @endif
    @php
		$is_discount_enabled = $pos_settings['disable_discount'] != 1 ? true : false;
		$is_rp_enabled = session('business.enable_rp') == 1 ? true : false;
	@endphp
	<form action="{{ action('SellPosController@store') }}" method="post" id="add_pos_sell_form" data-skip-choices>
	<div class="row g-2 mb-3">
		<div class="col-md-12">
			<div class="row">
				<div class="@if(empty($pos_settings['hide_product_suggestion'])) col-lg-7 col-xl-7 @else col-lg-10 offset-lg-1 @endif col-12">
					<div class="card border-0 shadow-sm rounded-3 mb-3 h-100">
						<div class="card-body p-3 pb-0">
							<input type="hidden" name="location_id" id="location_id" value="{{ $default_location->id ?? null }}" data-receipt_printer_type="{{ !empty($default_location->receipt_printer_type) ? $default_location->receipt_printer_type : 'browser' }}" data-default_payment_accounts="{{ $default_location->default_payment_accounts ?? '' }}">
							<!-- sub_type -->
							<input type="hidden" name="sub_type" id="sub_type" value="{{ isset($sub_type) ? $sub_type : null }}">
							<input type="hidden" id="item_addition_method" value="{{$business_details->item_addition_method}}">
								@include('sale_pos.partials.pos_form')

								@include('sale_pos.partials.payment_modal')

								@if(empty($pos_settings['disable_suspend']))
									@include('sale_pos.partials.suspend_note_modal')
								@endif

								@if(empty($pos_settings['disable_recurring_invoice']))
									@include('sale_pos.partials.recurring_invoice_modal')
								@endif
							</div>
						</div>
					</div>
				<div class="col-lg-5 col-xl-5 col-12 order-first order-lg-last">
					@include('sale_pos.partials.pos_sidebar')
				</div>
			</div>
		</div>
	</div>
	@include('sale_pos.partials.pos_form_actions')
	    </form>

</section>

<!-- This will be printed -->
<section class="invoice print_section" id="receipt_section">
</section>
<div class="modal fade contact_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
	@include('contact.create', ['quick_add' => true])
</div>
<!-- /.content -->
<div class="modal fade register_details_modal" tabindex="-1" role="dialog" 
	aria-labelledby="gridSystemModalLabel">
</div>
<div class="modal fade close_register_modal" tabindex="-1" role="dialog" 
	aria-labelledby="gridSystemModalLabel">
</div>
<!-- quick product modal -->
<div class="modal fade quick_add_product_modal" tabindex="-1" role="dialog" aria-labelledby="modalTitle"></div>

<div class="modal fade" id="expense_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>

@include('sale_pos.partials.configure_search_modal')
@include('sale_pos.partials.equivalences_modal')

@include('sale_pos.partials.recent_transactions_modal')

@include('sale_pos.partials.weighing_scale_modal')

@stop
@section('css')
	<!-- include module css -->
	@if(!empty($pos_module_data))
	    @foreach($pos_module_data as $key => $value)
            @if(!empty($value['module_css_path']))
                @includeIf($value['module_css_path'])
            @endif
        @endforeach
    @endif
@stop
@section('javascript')
	<script>
		// Cada sucursal tiene su caja: al cambiarla se carga el POS con la caja de esa sucursal.
		$(function () {
			$('select#select_location_id').on('change', function () {
				if ($(this).val() && $(this).val() != @json($default_location->id ?? null)) {
					var url = new URL(window.location.href);
					url.searchParams.set('location_id', $(this).val());
					window.onbeforeunload = null;
					window.location = url.toString();
				}
			});
		});
	</script>
<script src="{{ frontend_asset('js/product-equivalences.js') }}"></script>
	<script src="{{ frontend_asset('js/pos.js') }}"></script>
	<script src="{{ frontend_asset('js/printer.js') }}"></script>
	<script src="{{ frontend_asset('js/product.js') }}"></script>
	<script src="{{ frontend_asset('js/opening_stock.js') }}"></script>
	@include('sale_pos.partials.keyboard_shortcuts')

	<!-- Call restaurant module if defined -->
    @if(in_array('tables' ,$enabled_modules) || in_array('modifiers' ,$enabled_modules) || in_array('service_staff' ,$enabled_modules))
    	<script src="{{ frontend_asset('js/restaurant.js') }}"></script>
    @endif
    <!-- include module js -->
    @if(!empty($pos_module_data))
	    @foreach($pos_module_data as $key => $value)
            @if(!empty($value['module_js_path']))
                @includeIf($value['module_js_path'], ['view_data' => $value['view_data']])
            @endif
	    @endforeach
	@endif
@endsection
