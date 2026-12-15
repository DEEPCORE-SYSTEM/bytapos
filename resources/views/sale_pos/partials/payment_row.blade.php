<div class="col-md-12">
	<div class="card payment_row bg-lightgray">
		@if($removable)
			<div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3">
              <div class="card-tools float-end">
                <button type="button" class="btn btn-tool remove_payment_row" title="@lang('messages.delete')" aria-label="@lang('messages.delete')"><i class="fa fa-times fa-2x"></i></button>
              </div>
            </div>
        @endif

        @if(!empty($payment_line['id']))
		<input type="hidden" name="payment[{{ $row_index }}][payment_id]" value="{{ $payment_line['id'] }}">

        @endif

		<div class="card-body" >
			@php
                $posMethods = $payment_types;
                $options = $pos_settings ?? session('business.pos_settings');
                if (is_string($options)) {
                    $options = json_decode($options, true);
                }
                if (empty($options['show_all_payment_methods'])) {
                    $posMethods = array_intersect_key([
                        'cash' => 'Efectivo', 'yape_plin' => 'Yape / Plin',
                        'bank_transfer' => 'Transferencia', 'advance' => 'Saldo a favor',
                    ], $payment_types);
                }
                if (!empty($payment_line['id']) && !empty($payment_line['method'])) {
                    $method = $payment_line['method'];
                    $posMethods[$method] ??= $payment_types[$method] ?? app(\App\Utils\Util::class)
                        ->payment_types(null, true, session('user.business_id'))[$method] ?? $method;
                }
            @endphp
            @include('sale_pos.partials.payment_row_form', ['payment_types' => $posMethods, 'isPosPayment' => true])
		</div>
	</div>
</div>
