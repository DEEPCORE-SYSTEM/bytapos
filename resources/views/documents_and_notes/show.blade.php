<div class="modal-dialog modal-lg" role="document">
<div class="modal-content">
<div class="modal-header">
<h4 class="modal-title fs-5">{!! $document_note->heading !!}</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="row">
<div class="col-md-12">
{!! $document_note->description !!}
</div>
</div>
@if(($document_note->media)->count() > 0)
<hr>
<div class="row">
<div class="col-md-12">
<h4 class="fs-6 fw-semibold">@lang('lang_v1.documents')</h4>
@foreach($document_note->media as $media)
<a href="{{$media->display_url}}" download="{{$media->display_name}}">
<i class="fa fa-download"></i>
{{$media->display_name}}
</a><br>
@endforeach
</div>
</div>
@endif
</div>
<div class="modal-footer">
<span class="float-start">
<i class="fas fa-pencil-alt"></i>
{{$document_note->createdBy->user_full_name}}
&nbsp;
<i class="fa fa-calendar-check-o"></i>
{{@format_date($document_note->created_at)}}
</span>
<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">
@lang('messages.close')
</button>
</div>
</div>
</div>
