@extends('layouts.app')
@section('title', __('superadmin::lang.superadmin') . ' | ' . __('superadmin::lang.edit_page'))

@section('content')



<section class="app-content-header">
    <h1 class="mb-0 fs-3">@lang('superadmin::lang.edit_page')</h1>
</section>


<section class="app-content">

    
    <form action="{{ action('\Modules\Superadmin\Http\Controllers\PageController@update', $page->id) }}" method="POST" id="add_page_form">
        @csrf
        @method('PUT')

        
        <div class="card">
            <div class="card-body">
                <div class="row">
                    
                    <div class="col-sm-3">
                        <div class="mb-3">
                            <label for="title" class="form-label">@lang('superadmin::lang.page_title'):</label>
                            <input type="text" name="title" class="form-control form-control-sm" placeholder="@lang('superadmin::lang.page_title')" value="{{ $page->title }}">
                        </div>
                    </div>

                    
                    <div class="col-sm-3">
                        <div class="mb-3">
                            <label for="slug" class="form-label">@lang('superadmin::lang.slug'):</label>
                            <input type="text" name="slug" class="form-control form-control-sm" placeholder="@lang('superadmin::lang.slug')" required value="{{ $page->slug }}">
                        </div>
                    </div>

                    
                    <div class="col-sm-3">
                        <div class="mb-3">
                            <label for="menu_order" class="form-label">
                                @lang('superadmin::lang.menu_order'):
                                <i class="fa fa-info-circle" data-bs-toggle="tooltip" title="@lang('superadmin::lang.menu_order_tooltip')"></i>
                            </label>
                            <input type="number" name="menu_order" class="form-control form-control-sm" placeholder="@lang('superadmin::lang.menu_order')" value="{{ $page->menu_order }}">
                        </div>
                    </div>

                    
                    <div class="col-sm-3">
                        <div class="mb-3">
                            <div class="form-check">
                                <input type="checkbox" name="is_shown" id="is_shown" value="1" class="form-check-input input-icheck" {{ !empty($page->is_shown) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_shown">@lang('superadmin::lang.is_visible')</label>
                            </div>
                        </div>
                    </div>

                </div> 
            </div>
        </div> 

        
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-sm-12">
                        <div class="mb-3">
                            <label for="content" class="form-label">@lang('superadmin::lang.page_content'):</label>
                            <textarea name="content" class="form-control form-control-sm" placeholder="@lang('superadmin::lang.page_content')" rows="5">{{ $page->content }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div> 

        
        <div class="row">
            <div class="col-sm-12">
                <button type="submit" class="btn btn-sm btn-primary float-end">@lang('messages.save')</button>
            </div>
        </div>

    </form> 

</section>

@endsection

@section('javascript')
	@include('superadmin::pages.form_script')
@endsection
