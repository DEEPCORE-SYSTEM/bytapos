<div class="col-md-12">
	<form action="{{action('\Modules\Superadmin\Http\Controllers\SubscriptionController@confirm', [$package->id])}}" method="POST">
	 	{{ csrf_field() }}
	 	<input type="hidden" name="gateway" value="{{$k}}">

	 	<button type="submit" class="btn btn-sm btn-success"> <i class="fas fa-handshake"></i> {{$v}}</button>
	</form>
	<p class="form-text">@lang('superadmin::lang.offline_pay_helptext')</p>
	<p class="form-text">{!! nl2br($offline_payment_details) ?? '' !!}</p>
</div>
