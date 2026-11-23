@foreach($comments as $comment)
    <div class="direct-chat-msg">
        <div class="direct-chat-info clearfix">
            <span class="direct-chat-name float-start">
                {{$comment->commentedBy->user_full_name}}
            </span>
            <span class="direct-chat-timestamp float-end">
                {{@format_datetime($comment->created_at)}}
            </span>
        </div>
        
        <img class="direct-chat-img" src="https://ui-avatars.com/api/?name={{$comment->commentedBy->first_name}}" alt="{{ $comment->commentedBy->first_name }}">
        
        <div class="direct-chat-text">
            {!! $comment->comment !!}
            @if(Auth::user()->id == $comment->commented_by)
                <i class="delete-task-comment fa fa-trash float-end text-danger cursor-pointer mt-1" data-comment_id="{{$comment->id}}" data-task_id="{{$comment->project_task_id}}"></i>
            @endif
            @if($comment->media->count() > 0)
                <br><br>
                @foreach($comment->media as $media)
                    <a href="{{$media->display_url}}" download="{{$media->display_name}}">
                        <i class="fa fa-download"></i>
                        {{$media->display_name}}
                    </a> &nbsp;&nbsp;
                @endforeach
            @endif
        </div>
    
    </div>
@endforeach
