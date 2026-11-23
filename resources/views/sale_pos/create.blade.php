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

@include('sale_pos.partials.recent_transactions_modal')

@include('sale_pos.partials.weighing_scale_modal')

@stop
@section('css')
	<style type="text/css">
		/* ==========================================================================
		   RESPONSIVE POS LAYOUT & ACTION BAR
		   ========================================================================== */
		.pos-content-section {
			padding-bottom: 140px !important;
		}

		.pos-form-actions {
			position: fixed !important;
			bottom: 0 !important;
			left: 0 !important;
			right: 0 !important;
			width: 100% !important;
			z-index: 1040 !important;
			background: #ffffff !important;
			border-top: 1px solid #e2e8f0 !important;
			box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.08) !important;
			padding-top: 6px !important;
			padding-bottom: 8px !important;
		}

		/* Small screens / Tablets (< 992px) */
		@media (max-width: 991.98px) {
			.pos-content-section {
				padding-bottom: 185px !important;
			}
			.pos_product_div {
				min-height: 250px !important;
				max-height: 48vh !important;
				margin-bottom: 12px !important;
			}
		}

		/* Mobile screens (< 768px) */
		@media (max-width: 767.98px) {
			.pos-content-section {
				padding-bottom: 215px !important;
			}
			.pos-header .navbar-brand,
			.pos-header .fw-bold.fs-5 {
				font-size: 1.05rem !important;
			}
			.pos_product_div {
				min-height: 200px !important;
				max-height: 42vh !important;
			}
			#pos_table th, #pos_table td {
				padding: 5px 6px !important;
				font-size: 0.78rem !important;
			}
			#pos_table .product_row img {
				width: 38px !important;
				height: 38px !important;
			}
			#pos_table .input-group.input-number {
				min-width: 88px !important;
			}
			#pos_table .input-group.input-number input {
				padding: 2px 4px !important;
				font-size: 0.78rem !important;
				text-align: center;
			}
			#pos_table .input-group.input-number button {
				padding: 2px 6px !important;
			}
			.pos_form_totals .flex-fill {
				padding: 4px 6px !important;
				font-size: 0.75rem !important;
			}
			.pos_form_totals .pos-total-payable-box {
				padding: 6px 12px !important;
				width: 100% !important;
			}
			.pos_form_totals #total_payable {
				font-size: 1.25rem !important;
			}
			.pos-action-buttons-wrap {
				gap: 4px !important;
			}
			.pos-action-buttons-wrap .btn {
				font-size: 0.75rem !important;
				padding: 5px 8px !important;
			}
			#pos-charge {
				order: -1 !important;
				width: 100% !important;
				font-size: 0.95rem !important;
				padding: 8px 16px !important;
				font-weight: 900 !important;
			}
		}

		/* Ultra small screens (< 480px) */
		@media (max-width: 479.98px) {
			.pos-content-section {
				padding-bottom: 235px !important;
			}
			.pos-action-buttons-wrap .btn-text {
				display: none;
			}
			.pos-action-buttons-wrap #pos-charge .btn-text,
			.pos-action-buttons-wrap #pos-charge {
				display: inline-flex !important;
			}
		}
	</style>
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
