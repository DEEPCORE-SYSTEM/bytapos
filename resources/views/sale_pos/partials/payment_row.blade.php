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
			@include('sale_pos.partials.payment_row_form')
		</div>
	</div>
</div>
