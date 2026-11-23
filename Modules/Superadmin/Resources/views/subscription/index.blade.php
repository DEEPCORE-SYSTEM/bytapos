@extends('layouts.app')
@section('title', __('superadmin::lang.superadmin') . ' | ' . __('superadmin::lang.subscription'))

@section('content')


<section class="app-content">

	@include('superadmin::layouts.partials.currency')
	
	<div class="card">
        <div class="card-header">
            <h3 class="card-title fs-6 fw-semibold mb-0">@lang('superadmin::lang.active_subscription')</h3>
        </div>

        <div class="card-body">
        	@if(!empty($active))
        		<div class="col-md-4">
	        		<div class="card card-success card-outline">
						<div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3 text-center">
							<h2 class="card-title">
								{{$active->package_details['name']}}
							</h2>

							<div class="card-tools float-end">
								<span class="badge text-bg-success">
									@lang('superadmin::lang.running')
								</span>
              				</div>

						</div>
						<div class="card-body text-center">
							@lang('superadmin::lang.start_date') : {{@format_date($active->start_date)}} <br/>
							@lang('superadmin::lang.end_date') : {{@format_date($active->end_date)}} <br/>

								@lang('superadmin::lang.remaining', ['days' => \Carbon::today()->diffInDays($active->end_date)])

								@if(!empty($permission_formatted))
									<hr>
									@foreach($permission_formatted as $permission => $label)
										@if(!empty($active->package_details[$permission]))
											<i class="fa fa-check text-success"></i> {{$label}}<br>
										@endif
									@endforeach
								@endif

							</div>
					</div>
				</div>
        	@else
        		<h3 class="text-danger fs-5 fw-semibold">@lang('superadmin::lang.no_active_subscription')</h3>
        	@endif

        	@if(!empty($nexts))
        		<div class="clearfix"></div>
        		@foreach($nexts as $next)
        			<div class="col-md-4">
		        		<div class="card card-success card-outline">
							<div class="card-header text-center">
								<h2 class="card-title">
									{{$next->package_details['name']}}
								</h2>
							</div>
							<div class="card-body text-center">
								@lang('superadmin::lang.start_date') : {{@format_date($next->start_date)}} <br/>
								@lang('superadmin::lang.end_date') : {{@format_date($next->end_date)}}
							</div>
						</div>
					</div>
        		@endforeach
        	@endif

        	@if(!empty($waiting))
        		<div class="clearfix"></div>
        		@foreach($waiting as $row)
        			<div class="col-md-4">
		        		<div class="card card-success card-outline">
							<div class="card-header text-center">
								<h2 class="card-title">
									{{$row->package_details['name']}}
								</h2>
							</div>
							<div class="card-body text-center">
                                @if($row->paid_via == 'offline')
                                    @lang('superadmin::lang.waiting_approval')
                                @else
                                    @lang('superadmin::lang.waiting_approval_gateway')
                                @endif
							</div>
						</div>
					</div>
        		@endforeach
        	@endif

        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title fs-6 fw-semibold mb-0">@lang('superadmin::lang.all_subscriptions')</h3>
        </div>

        <div class="card-body">
        	<div class="row">
                <div class="col-12">
                <div class="table-responsive">
                    
                        <table class="table align-middle table-hover" 
                        id="all_subscriptions_table">
                            <thead>
                            <tr>
                                <th>@lang( 'superadmin::lang.package_name' )</th>
                                <th>@lang( 'superadmin::lang.start_date' )</th>
                                <th>@lang( 'superadmin::lang.trial_end_date' )</th>
                                <th>@lang( 'superadmin::lang.end_date' )</th>
                                <th>@lang( 'superadmin::lang.price' )</th>
                                <th>@lang( 'superadmin::lang.paid_via' )</th>
                                <th>@lang( 'superadmin::lang.payment_transaction_id' )</th>
                                <th>@lang( 'sale.status' )</th>
                                <th>@lang( 'lang_v1.created_at' )</th>
                                <th>@lang( 'business.created_by' )</th>
                                <th>@lang('messages.action')</th>
                            </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title fs-6 fw-semibold mb-0">@lang('superadmin::lang.packages')</h3>
        </div>

        <div class="card-body">
            <div class="row g-3">
	        	    @include('superadmin::subscription.partials.packages')
            </div>
        </div>
    </div>

</section>
@endsection

@section('javascript')

<script type="text/javascript">
	$(document).ready( function(){
    	$('#all_subscriptions_table').DataTable({
			processing: true,
			serverSide: true,
			ajax: '{{action("\Modules\Superadmin\Http\Controllers\SubscriptionController@allSubscriptions")}}',
			columns: [
			    {data: 'package_name', name: 'P.name'},
			    {data: 'start_date', name: 'start_date'},
			    {data: 'trial_end_date', name: 'trial_end_date'},
			    {data: 'end_date', name: 'end_date'},
			    {data: 'package_price', name: 'package_price'},
			    {data: 'paid_via', name: 'paid_via'},
			    {data: 'payment_transaction_id', name: 'payment_transaction_id'},
			    {data: 'status', name: 'status'},
			    {data: 'created_at', name: 'created_at'},
			    {data: 'created_by', name: 'created_by'},
			    {data: 'action', name: 'action', searchable: false, orderable: false},
			],
			"fnDrawCallback": function (oSettings) {
            	__currency_convert_recursively($('#all_subscriptions_table'), true);
        	}
	    });
	});
</script>
@endsection
