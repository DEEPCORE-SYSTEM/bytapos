@extends('layouts.app')
@section('title', __('superadmin::lang.superadmin') . ' | Business')

@section('content')
@include('superadmin::layouts.nav')

<section class="app-content">

	<div class="card">
        <div class="card-header">
        	<h3 class="card-title fs-6 fw-semibold mb-0">@lang( 'superadmin::lang.add_new_business' ) <small>(@lang( 'superadmin::lang.add_business_help' ))</small></h3>
        </div>

        <div class="card-body">
            <form action="{{ action('\Modules\Superadmin\Http\Controllers\BusinessController@store') }}" method="post" id="business_register_form" enctype="multipart/form-data">
                @csrf

                @include('business.partials.register_form')

                <div class="clearfix"></div>
                <div class="col-md-12"><hr></div>

                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="package_id" class="form-label">{{ __('superadmin::lang.subscription_packages') }}:</label>
                        <select id="package_id" name="package_id" class="form-select form-select-sm">
                            <option value="">{{ __('messages.please_select') }}</option>
                            @foreach($packages as $key => $value)
                                <option value="{{ $key }}">{{ $value }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="paid_via" class="form-label">{{ __('superadmin::lang.paid_via') }}:</label>
                        <select id="paid_via" name="paid_via" class="form-select form-select-sm">
                            <option value="">{{ __('messages.please_select') }}</option>
                            @foreach($gateways as $key => $value)
                                <option value="{{ $key }}">{{ $value }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="payment_transaction_id" class="form-label">{{ __('superadmin::lang.payment_transaction_id') }}:</label>
                        <input type="text" id="payment_transaction_id" name="payment_transaction_id" class="form-control form-control-sm" placeholder="{{ __('superadmin::lang.payment_transaction_id') }}">
                    </div>
                </div>

                <button type="submit" class="btn btn-sm btn-success float-end">{{ __('messages.submit') }}</button>
            </form>
        </div>

    </div>

    <div class="modal fade brands_modal" tabindex="-1" role="dialog" 
    	aria-labelledby="gridSystemModalLabel">
    </div>

</section>

@endsection


@section('javascript')
    <script type="text/javascript">
        $(document).ready(function(){
            $('.select2_register').select2();
            $("form#business_register_form").validate({
                onkeyup: false,
                errorPlacement: function(error, element) {
                    if(element.parent('.input-group').length) {
                        error.insertAfter(element.parent());
                    } else {
                        error.insertAfter(element);
                    }
                },
                rules: {
                    name: "required",
                    email: {
                        email: true,
                        remote: {
                            url: "/business/register/check-email",
                            type: "post",
                            data: {
                                email: function() {
                                    return $( "#email" ).val();
                                }
                            }
                        }
                    },
                    password: {
                        required: true,
                        minlength: 8
                    },
                    confirm_password: {
                        equalTo: "#password"
                    },
                    paid_via: {
                        required: function(element){
                                return $('#package_id').val() != '';
                            }
                    },
                    username: {
                        required: true,
                        minlength: 4,
                        remote: {
                            url: "/business/register/check-username",
                            type: "post",
                            data: {
                                username: function() {
                                    return $( "#username" ).val();
                                }
                            }
                        }
                    }
                },
                messages: {
                    name: LANG.specify_business_name,
                    password: {
                        minlength: LANG.password_min_length,
                    },
                    confirm_password: {
                        equalTo: LANG.password_mismatch
                    },
                    username: {
                        remote: LANG.invalid_username
                    },
                    email: {
                        remote: '{{ __("validation.unique", ["attribute" => __("business.email")]) }}'
                    }
                }
            });

            $("#business_logo").fileinput({'showUpload':false, 'showPreview':false, 'browseLabel': LANG.file_browse_label, 'removeLabel': LANG.remove});
        });
    </script>
@endsection
