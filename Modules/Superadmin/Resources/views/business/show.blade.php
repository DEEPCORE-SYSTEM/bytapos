@extends('layouts.app')
@section('title', __('superadmin::lang.superadmin') . ' | Business')

@section('content')
@include('superadmin::layouts.nav')

<section class="app-content-header">
    <h1 class="mb-0 fs-3">@lang( 'superadmin::lang.view_business' )
        <small class="d-block fs-6 fw-normal text-body-secondary"> {{$business->name}}</small>
    </h1>
    
</section>


<section class="app-content">
	<div class="card">
        <div class="card-header">
                <h3 class="card-title fs-6 fw-semibold mb-0">
                        <strong><i class="fa fa-briefcase me-1"></i> 
                        {{ $business->name }}</strong>
                </h3>
        </div>

        <div class="card-body">
            <div class="row">
                    <div class="col-sm-3">
                        <div class="border rounded bg-body-tertiary p-2">
                            <strong><i class="fa fa-briefcase me-1"></i> 
                            @lang('business.business_name')</strong>
                            <p class="text-muted">
                                {{ $business->name }}
                            </p>

                            <strong><i class="fa fa-money me-1"></i> 
                            @lang('business.currency')</strong>
                            <p class="text-muted">
                                {{ $business->currency->currency }}
                            </p>

                            <strong><i class="fa fa-file-text-o me-1"></i> 
                            @lang('business.tax_number1')</strong>
                            <p class="text-muted">
                                @if(!empty($business->tax_number_1))
                                    {{ $business->tax_label_1 }}: {{ $business->tax_number_1 }}
                                @endif
                            </p>

                            <strong><i class="fa fa-file-text-o me-1"></i> 
                            @lang('business.tax_number2')</strong>
                            <p class="text-muted">
                                @if(!empty($business->tax_number_2))
                                {{ $business->tax_label_2 }}: {{ $business->tax_number_2 }}
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="col-sm-3">
                        <div class="border rounded bg-body-tertiary p-2">
                            <strong><i class="fa fa-location-arrow me-1"></i> 
                            @lang('business.time_zone')</strong>
                            <p class="text-muted">
                            {{ $business->time_zone }}
                            </p>

                            <strong><i class="fa fa-toggle-on me-1"></i> 
                            @lang('business.is_active')</strong>
                            @if($business->is_active == 0)
                                <p class="text-muted">
                                    Inactive
                                </p>
                            @else
                                <p class="text-muted">
                                    Active
                                </p>
                            @endif

                            <strong><i class="fa fa-user-circle-o me-1"></i> 
                            @lang('business.created_by')</strong>
                            @if(!empty($created_by))
                            <p class="text-muted">
                            {{$created_by->surname}} {{$created_by->first_name}} {{$created_by->last_name}}
                            </p>
                            @endif
                        </div>
                    </div>

                    <div class="col-sm-3">
                        <div class="border rounded bg-body-tertiary p-2">
                            <strong><i class="fa fa-user-circle-o me-1"></i> 
                            @lang('business.owner')</strong>
                            @if(!empty($business->owner))
                            <p class="text-muted">
                            {{$business->owner->surname}} {{$business->owner->first_name}} {{$business->owner->last_name}}
                            </p>
                            @endif

                            <strong><i class="fa fa-envelope me-1"></i> 
                            @lang('business.email')</strong>
                            <p class="text-muted">
                            
                            {{$business->owner?->email ?? 'Sin correo'}}
                            </p>

                            <strong><i class="fa fa-address-book-o me-1"></i> 
                            @lang('business.mobile')</strong>
                            <p class="text-muted">
                                
                            {{$business->owner?->contact_no ??'sin contacto'}}
                            </p>

                            <strong><i class="fa fa-map-marker me-1"></i> 
                            @lang('business.address')</strong>
                            <p class="text-muted">
                            {{$business->owner?->address ?? 'sin address'}}
                            </p>
                        </div>
                    </div>

                    <div class="col-sm-3">
                            <div>
                                @if(!empty($business->logo))
                                    <img class="img-fluid" src="{{ url( 'uploads/business_logos/' . $business->logo ) }}" alt="Business Logo">
                                @endif
                            </div>
                    </div> 
                </div> 
    </div>
    </div>

    <div class="card">
        <div class="card-header">
                <h3 class="card-title fs-6 fw-semibold mb-0">
                    <strong><i class="fa fa-map-marker me-1"></i> 
                    @lang( 'superadmin::lang.business_location' )</strong>
                </h3>
        </div>
        <div class="card-body">
                <div class="row">
                    <div class="col-12">
                    
                            <table class="table align-middle table-hover">
                                <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Location ID</th>
                                    <th>Landmark</th>
                                    <th>city</th>
                                    <th>Zip Code</th>
                                    <th>State</th>
                                    <th>Country</th>
                                </tr>
                                </thead>
                                
                                <tbody>
                                    @foreach($business->locations as $location)
                                    <tr>
                                    <td>{{ $location->name }}</td>
                                    <td>{{ $location->location_id }}</td>
                                    <td>{{ $location->landmark }}</td>
                                    <td>{{ $location->city }}</td>
                                    <td>{{ $location->zip_code }}</td>
                                    <td>{{ $location->state }}</td>
                                    <td>{{ $location->country }}</td>
                                    </tr>
                                    @endforeach
                               
                                </tbody>
                            </table>
                    </div>
                </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
                <h3 class="card-title fs-6 fw-semibold mb-0">
                    <strong><i class="fa fa-refresh me-1"></i> 
                    @lang( 'superadmin::lang.package_subscription' )</strong>
                </h3>
        </div>
        <div class="card-body">
                <div class="row">
                    <div class="col-12">
                    
                            <table class="table align-middle table-hover">
                                <thead>
                                <tr>
                                    <th>Package Name</th>
                                    <th>Start Date</th>
                                    <th>Trail End Date</th>
                                    <th>End Date</th>
                                    <th>Paid Via</th>
                                    <th>Payment Transaction ID</th>
                                    <th>Created At</th>
                                    <th>Created By</th>
                                </tr>
                                </thead>
                                
                                <tbody>
                                    @foreach($business->subscriptions as $subscription)
                                    <tr>
                                    <td>{{ $subscription->package_details['name'] }}</td>
                                    <td>@if(!empty($subscription->start_date)){{@format_date($subscription->start_date)}}@endif</td>
                                    <td>@if(!empty($subscription->trial_end_date)){{@format_date($subscription->trial_end_date)}}@endif</td>
                                    <td>@if(!empty($subscription->end_date)){{@format_date($subscription->end_date)}}@endif</td>
                                    <td>{{ $subscription->paid_via }}</td>
                                    <td>{{ $subscription->payment_transaction_id }}</td>
                                    <td>{{ $subscription->created_at }}</td>
                                    <td>@if(!empty($subscription->created_user)) {{$subscription->created_user->user_full_name}} @endif</td>
                                    </tr>
                                    @endforeach
                               
                                </tbody>
                            </table>
                    </div>
                </div>
        </div>
    </div>

    @component('components.widget', ['class' => 'card-secondary card-outline', 'title' => __( 'user.all_users' )])
        @can('user.view')
            <div class="table-responsive">
                <table class="table align-middle table-striped table-hover" id="users_table">
                    <thead>
                        <tr>
                            <th>@lang( 'business.username' )</th>
                            <th>@lang( 'user.name' )</th>
                            <th>@lang( 'user.role' )</th>
                            <th>@lang( 'business.email' )</th>
                            <th>@lang( 'messages.action' )</th>
                        </tr>
                    </thead>
                </table>
            </div>
        @endcan
    @endcomponent

@include('superadmin::business.update_password_modal')
</section>

@stop
@section('javascript')
<script type="text/javascript">
    //Roles table
    $(document).ready( function(){
        var users_table = $('#users_table').DataTable({
            processing: true,
            serverSide: true,
            ajax: '/superadmin/users/' + "{{$business->id}}",
            columnDefs: [ {
                "targets": [4],
                "orderable": false,
                "searchable": false
            } ],
            "columns":[
                {"data":"username"},
                {"data":"full_name"},
                {"data":"role"},
                {"data":"email"},
                {"data":"action"}
            ]
        });
        
    });

    $(document).on('click', '.update_user_password', function (e) {
        e.preventDefault();
        $('form#password_update_form, #user_id').val($(this).data('user_id'));
        $('span#user_name').text($(this).data('user_name'));
        window.showBootstrapModal($('#update_password_modal'));
    });

    password_update_form_validator = $('form#password_update_form').validate();

    $('#update_password_modal').on('hidden.bs.modal', function() {
        password_update_form_validator.resetForm();
        $('form#password_update_form')[0].reset();
    });

    $(document).on('submit', 'form#password_update_form', function(e) {
        e.preventDefault();
        $(this)
            .find('button[type="submit"]')
            .attr('disabled', true);
        var data = $(this).serialize();
        $.ajax({
            method: 'post',
            url: $(this).attr('action'),
            dataType: 'json',
            data: data,
            success: function(result) {
                if (result.success == true) {
                    window.hideBootstrapModal($('#update_password_modal'));
                    toastr.success(result.msg);
                } else {
                    toastr.error(result.msg);
                }
                $('form#password_update_form')
                .find('button[type="submit"]')
                .prop('disabled', false);
            },
        });
    });

</script>      
@endsection
