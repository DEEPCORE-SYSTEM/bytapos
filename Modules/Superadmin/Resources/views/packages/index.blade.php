@extends('layouts.app')
@section('title', __('superadmin::lang.superadmin') . ' | ' . __('superadmin::lang.packages'))

@section('content')
@include('superadmin::layouts.nav')

<section class="app-content-header">
    <h1 class="mb-0 fs-3">@lang('superadmin::lang.packages') <small class="d-block fs-6 fw-normal text-body-secondary">@lang('superadmin::lang.all_packages')</small></h1>
</section>


<section class="app-content">
	@include('superadmin::layouts.partials.currency')

	<div class="card">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3">
            <h3 class="card-title fs-6 fw-semibold mb-0">&nbsp;</h3>
        	<div class="card-tools">
                <a href="{{action('\Modules\Superadmin\Http\Controllers\PackagesController@create')}}" 
                    class="btn btn-sm btn-primary">
                	<i class="fa fa-plus"></i> @lang( 'messages.add' )</a>
            </div>
        </div>

        <div class="card-body">
        	@foreach ($packages as $package)
                <div class="col-md-4">
                	
					<div class="card card-success card-outline hvr-grow-shadow">
                        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <h2 class="card-title float-none mb-0 text-break">{{$package->name}}</h2>
                            <div class="d-inline-flex align-items-center flex-shrink-0 gap-2 ms-auto">
                                @if($package->is_private)
                                    <span class="small text-warning" title="@lang('superadmin::lang.private_superadmin_only')">
                                        <i class="fas fa-lock" aria-hidden="true"></i>
                                        <span class="visually-hidden">@lang('superadmin::lang.private_superadmin_only')</span>
                                    </span>
                                @endif
                                @if($package->is_one_time)
                                    <span class="small text-info" title="@lang('superadmin::lang.one_time_only_subscription')">
                                        <i class="fas fa-dot-circle" aria-hidden="true"></i>
                                        <span class="visually-hidden">@lang('superadmin::lang.one_time_only_subscription')</span>
                                    </span>
                                @endif
                                <span class="small {{ $package->is_active == 1 ? 'text-success' : 'text-danger' }}"
                                    title="{{ $package->is_active == 1 ? __('superadmin::lang.active') : __('superadmin::lang.inactive') }}">
                                    <i class="fas {{ $package->is_active == 1 ? 'fa-check-circle' : 'fa-times-circle' }}" aria-hidden="true"></i>
                                    <span class="visually-hidden">{{ $package->is_active == 1 ? __('superadmin::lang.active') : __('superadmin::lang.inactive') }}</span>
                                </span>
                                <a href="{{action('\Modules\Superadmin\Http\Controllers\PackagesController@edit', [$package->id])}}"
                                    class="btn btn-sm btn-outline-secondary border-0 p-1 lh-1 shadow-none" title="@lang('messages.edit')" aria-label="@lang('messages.edit')">
                                    <i class="fa fa-edit" aria-hidden="true"></i>
                                </a>
                                <form method="POST" action="{{action('\Modules\Superadmin\Http\Controllers\PackagesController@destroy', [$package->id])}}"
                                    class="d-inline-flex m-0" onsubmit="return confirm(window.LANG ? LANG.sure : '¿Está seguro?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger border-0 p-1 lh-1 shadow-none" title="@lang('messages.delete')" aria-label="@lang('messages.delete')">
                                        <i class="fa fa-trash" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                        
						<div class="card-body text-center">

							@if($package->location_count == 0)
								@lang('superadmin::lang.unlimited')
							@else
								{{$package->location_count}}
							@endif

							@lang('business.business_locations')
							<br/>

							@if($package->user_count == 0)
								@lang('superadmin::lang.unlimited')
							@else
								{{$package->user_count}}
							@endif

							@lang('superadmin::lang.users')
							<br/>
						
							@if($package->product_count == 0)
								@lang('superadmin::lang.unlimited')
							@else
								{{$package->product_count}}
							@endif

							@lang('superadmin::lang.products')
							<br/>

							@if($package->invoice_count == 0)
								@lang('superadmin::lang.unlimited')
							@else
								{{$package->invoice_count}}
							@endif

							@lang('superadmin::lang.invoices')
							<br/>

							@if($package->trial_days != 0)
									{{$package->trial_days}} @lang('superadmin::lang.trial_days')
								<br/>
							@endif

							@if(!empty($package->custom_permissions))
								@foreach($package->custom_permissions as $permission => $value)
									@if(!empty($value) && isset($permission_formatted[$permission]))
										{{$permission_formatted[$permission]}}
										<br/>
									@endif
								@endforeach
							@endif
							
							<h3 class="text-center">
								@if($package->price != 0)
									<span class="display_currency" data-currency_symbol="true">
										{{$package->price}}
									</span>

									<small class="d-block fs-6 fw-normal text-body-secondary">
										/ {{$package->interval_count}} {{__('lang_v1.' . $package->interval)}}
									</small>
								@else
									@lang('superadmin::lang.free_for_duration', ['duration' => $package->interval_count . ' ' . __('lang_v1.' . $package->interval)])
								@endif
							</h3>

						</div>
						

						<div class="card-footer text-center">
							{{$package->description}}
						</div>
					</div>
					
                </div>
                @if($loop->iteration%3 == 0)
    				<div class="clearfix"></div>
    			@endif
            @endforeach

            <div class="col-md-12">
                {{ $packages->links() }}
            </div>
        </div>

    </div>

    <div class="modal fade brands_modal" tabindex="-1" role="dialog" 
    	aria-labelledby="gridSystemModalLabel">
    </div>

</section>


@endsection
