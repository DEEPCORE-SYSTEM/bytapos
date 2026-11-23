@extends('layouts.app')
@section('title', __('superadmin::lang.superadmin') . ' | ' . __('superadmin::lang.frontend_pages'))

@section('content')


<section class="app-content-header">
    <h1 class="mb-0 fs-3">@lang('superadmin::lang.frontend_pages')</h1>
</section>


<section class="app-content">

	<div class="card">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3">
            <h3 class="card-title fs-6 fw-semibold mb-0">&nbsp;</h3>
        	<div class="card-tools">
                <a href="{{action('\Modules\Superadmin\Http\Controllers\PageController@create')}}" 
                    class="btn btn-sm btn-primary">
                	<i class="fa fa-plus"></i> @lang( 'messages.add' )</a>
            </div>
        </div>

        <div class="card-body">
        	<div class="row">
        		@foreach ($pages as $page)
	                <div class="col-md-4 page_details">
						<div class="card card-success card-outline hvr-grow-shadow">
							<div class="card-header text-center">
								<h2 class="card-title">{{$page->title}}</h2>

								<div class="row">
									@if($page->is_shown == 1)
										<span class="badge text-bg-success">
											@lang('superadmin::lang.visible')
										</span>
									@else
										<span class="badge text-bg-danger">
										@lang('superadmin::lang.hidden')
										</span>
									@endif

                                    <span class="badge bg-info" title="@lang('superadmin::lang.menu_order')">
                                        {{$page->menu_order}}
                                    </span>
									
									<a href="{{action('\Modules\Superadmin\Http\Controllers\PageController@edit', [$page->id])}}" class="btn btn-tool" title="edit"><i class="fa fa-edit"></i></a>
									<a href="{{action('\Modules\Superadmin\Http\Controllers\PageController@destroy', [$page->id])}}" class="btn btn-tool delete_page" title="delete"><i class="fa fa-trash"></i></a>
	              					
								</div>
							</div>
							
							<div class="card-body" style="max-height: 300px; overflow: hidden;">
								<strong>@lang('superadmin::lang.page_content'):</strong>
								{!! $page->content !!}
							</div>
						</div>
						
	                </div>
	                @if($loop->iteration%3 == 0)
	    				<div class="clearfix"></div>
	    			@endif
	            @endforeach
        	</div>
        </div>

    </div>

</section>

@stop
@section('javascript')
<script type="text/javascript">
	$(document).on('click', 'a.delete_page', function(e) {
		var page_details = $(this).closest('div.page_details')
		e.preventDefault();
        swal({
            title: LANG.sure,
            icon: 'warning',
            buttons: true,
            dangerMode: true,
        }).then(willDelete => {
            if (willDelete) {
                var href = $(this).attr('href');
                var data = $(this).serialize();

                $.ajax({
                    method: 'DELETE',
                    url: href,
                    dataType: 'json',
                    data: data,
                    success: function(result) {
                        if (result.success == true) {
                            page_details.remove();
                            toastr.success(result.msg);
                        } else {
                            toastr.error(result.msg);
                        }
                    },
                });
            }
        });
    });
</script>
@endsection
