@extends('layouts.app')
@section('title', __('superadmin::lang.superadmin') . ' | ' . __('superadmin::lang.packages'))

@section('content')
	@include('superadmin::layouts.nav')
	<section class="app-content-header">
		<h1 class="mb-0 fs-3">
			@lang('superadmin::lang.welcome_superadmin')
		</h1>
	</section>

	<section class="app-content">
		
		@include('superadmin::layouts.partials.currency')

		<div class="row">
			<div class="col-md-12 col-12">
			<div class="btn-group float-end" role="group">
				<input type="radio" class="btn-check" name="date-filter" id="date_filter_today"
    				data-start="{{ date('Y-m-d') }}" 
    				data-end="{{ date('Y-m-d') }}"
					checked autocomplete="off">
				<label class="btn btn-sm btn-info" for="date_filter_today">{{ __('home.today') }}</label>
				<input type="radio" class="btn-check" name="date-filter" id="date_filter_week"
    				data-start="{{ $date_filters['this_week']['start']}}" 
    				data-end="{{ $date_filters['this_week']['end']}}"
					autocomplete="off">
				<label class="btn btn-sm btn-info" for="date_filter_week">{{ __('home.this_week') }}</label>
				<input type="radio" class="btn-check" name="date-filter" id="date_filter_month"
    				data-start="{{ $date_filters['this_month']['start']}}" 
    				data-end="{{ $date_filters['this_month']['end']}}"
					autocomplete="off">
				<label class="btn btn-sm btn-info" for="date_filter_month">{{ __('home.this_month') }}</label>
				<input type="radio" class="btn-check" name="date-filter" id="date_filter_year"
    				data-start="{{ $date_filters['this_yr']['start']}}" 
    				data-end="{{ $date_filters['this_yr']['end']}}" 
					autocomplete="off">
				<label class="btn btn-sm btn-info" for="date_filter_year">{{ __('superadmin::lang.this_year') }}</label>
            </div>
		</div>

	</div>
	<br/>
		<div class="row">
	        <div class="col-lg-4 col-6">
	          
	          <div class="small-box text-bg-info">
	            <div class="inner">
	              <h3><span class="new_subscriptions">&nbsp;</span></h3>

	              <p>@lang('superadmin::lang.new_subscriptions')</p>
	            </div>
	            <div class="icon">
	              <i class="fa fa-refresh"></i>
	            </div>
	            <a href="{{action('\Modules\Superadmin\Http\Controllers\SuperadminSubscriptionsController@index')}}" class="small-box-footer">@lang('superadmin::lang.more_info') <i class="fa fa-arrow-circle-right"></i></a>
	          </div>
	        </div>
	        

	     
	        

	        <div class="col-lg-4 col-6">
	          
	          <div class="small-box text-bg-warning">
	            <div class="inner">
	              <h3><span class="new_registrations">&nbsp;</span></h3>

	              <p>@lang('superadmin::lang.new_registrations')</p>
	            </div>
	            <div class="icon">
	              <i class="ion ion-person-add"></i>
	            </div>
	            <a href="{{action('\Modules\Superadmin\Http\Controllers\BusinessController@index')}}" class="small-box-footer">@lang('superadmin::lang.more_info') <i class="fa fa-arrow-circle-right"></i></a>
	          </div>
	        </div>
	        
	        
	        <div class="col-lg-4 col-6">
	          
	          <div class="small-box text-bg-danger">
	            <div class="inner">
	              <h3>{{$not_subscribed}}</h3>

	              <p>@lang('superadmin::lang.not_subscribed')</p>
	            </div>
	            <div class="icon">
	              <i class="ion ion-pie-graph"></i>
	            </div>
	            <a href="{{action('\Modules\Superadmin\Http\Controllers\BusinessController@index')}}" class="small-box-footer">@lang('superadmin::lang.more_info') <i class="fa fa-arrow-circle-right"></i></a>
	          </div>
	        </div>
        	
    	</div>

    	<div class="row">
	  		<div class="col-sm-12">
	  			<div class="card card-primary card-outline">
	  				<div class="card-header">
	         			<h3 class="card-title fs-6 fw-semibold mb-0">{{ __('superadmin::lang.monthly_sales_trend') }}</h3>
	         		</div>
		            <div class="card-body">
		            	{!! $monthly_sells_chart->container() !!}
		            </div>
		            
	          	</div>
	  		</div>
  		</div>

	</section>
@endsection

@section('javascript')
{!! $monthly_sells_chart->script() !!}

<script type="text/javascript">
	$(document).ready(function(){

		var start = $('input[name="date-filter"]:checked').data('start');
		var end = $('input[name="date-filter"]:checked').data('end');
		update_statistics(start, end);
		$(document).on('change', 'input[name="date-filter"]', function(){
			var start = $('input[name="date-filter"]:checked').data('start');
			var end = $('input[name="date-filter"]:checked').data('end');
			update_statistics(start, end);
		});
	});

	function update_statistics(start, end){
		var data = { start: start, end: end };

		//get purchase details
		var loader = '<i class="fa fa-refresh fa-spin fa-fw"></i>';
		$('.new_subscriptions').html(loader);
		$('.new_registrations').html(loader);
		$.ajax({
			method: "GET",
			url: '/superadmin/stats',
			dataType: "json",
			data: data,
			success: function(data){
				$('.new_subscriptions').html(__currency_trans_from_en(data.new_subscriptions, true, true));
				$('.new_registrations').html(data.new_registrations);
			}
		});
	}
</script>
@endsection
