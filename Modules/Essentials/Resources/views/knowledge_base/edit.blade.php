@extends('layouts.app')

@php
    $page_title = __( 'essentials::lang.edit_knowledge_base' );
    $kb_type = '';
    if($kb->kb_type == 'section') {
        $page_title = __( 'essentials::lang.edit_section' );
    } else if($kb->kb_type == 'article') {
        $page_title = __( 'essentials::lang.edit_article' );
    }
@endphp
@section('title', $page_title)

@section('content')
@include('essentials::layouts.nav_essentials')


<section class="app-content">
    <form action="{{ action('\Modules\Essentials\Http\Controllers\KnowledgeBaseController@update', [$kb->id]) }}" method="POST">
        @csrf
        @method('PUT')

        @component('components.widget', ['title' => $page_title])
            <div class="row">
                <div class="col-md-12">
                    <div class="mb-3">
                        <label for="title" class="form-label">@lang('essentials::lang.title')*</label>
                        <input type="text" name="title" id="title" class="form-control form-control-sm" required 
                            placeholder="@lang('essentials::lang.title')" value="{{ $kb->title }}">
                    </div>
                </div>

                <div class="col-md-12">
                    <div class="mb-3">
                        <label for="content" class="form-label">@lang('essentials::lang.content')</label>
                        <textarea name="content" id="content" class="form-control form-control-sm" 
                                placeholder="@lang('essentials::lang.content')">{{ $kb->content }}</textarea>
                    </div>
                </div>

                @if($kb->kb_type == 'knowledge_base')
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="share_with" class="form-label">@lang('essentials::lang.share_with')</label>
                            <select name="share_with" id="share_with" class="form-select form-select-sm select2 w-100">
                                <option value="public" {{ $kb->share_with == 'public' ? 'selected' : '' }}>@lang('essentials::lang.public')</option>
                                <option value="private" {{ $kb->share_with == 'private' ? 'selected' : '' }}>@lang('essentials::lang.private')</option>
                                <option value="only_with" {{ $kb->share_with == 'only_with' ? 'selected' : '' }}>@lang('essentials::lang.only_with')</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6" id="user_ids_div" @if($kb->share_with != 'only_with') style="display: none;" @endif>
                        <div class="mb-3">
                            <label for="user_ids" class="form-label">@lang('essentials::lang.share_only_with')</label>
                            <select name="user_ids[]" id="user_ids" class="form-select form-select-sm select2 w-100" multiple style="width: 100%;">
                                @foreach($users as $key => $value)
                                    <option value="{{ $key }}" {{ in_array($key, $kb->users->pluck('id')->toArray()) ? 'selected' : '' }}>
                                        {{ $value }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                @endif

                <div class="col-md-12">
                    <button type="submit" class="btn btn-sm btn-primary float-end">@lang('messages.save')</button>
                </div>
            </div>
        @endcomponent
    </form>
</section>

@stop
@section('javascript')
<script type="text/javascript">
    $(document).ready( function(){
        init_tinymce('content');

        $('#share_with').change( function() {
            if ($(this).val() == 'only_with') {
                $('#user_ids_div').fadeIn();
            } else {
                $('#user_ids_div').fadeOut();
            }
        });
    });
</script>
@endsection
