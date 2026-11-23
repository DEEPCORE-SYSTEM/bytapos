@foreach($members as $member)
	@if($loop->iteration < $max_count)
		@if(isset($member->media->display_url))
			<img class="user_avatar rounded-circle border" src="{{$member->media->display_url}}" alt="{{$member->user_full_name}}" width="25" height="25" loading="lazy" data-bs-toggle="tooltip" title="{{$member->user_full_name}}">
		@else
			<img class="user_avatar rounded-circle border" src="https://ui-avatars.com/api/?name={{ urlencode($member->first_name) }}" alt="{{$member->user_full_name}}" width="25" height="25" loading="lazy" data-bs-toggle="tooltip" title="{{$member->user_full_name}}">
		@endif
	@elseif($loop->iteration == $max_count)
		<img class="user_avatar rounded-circle border" src="https://ui-avatars.com/api/?name=...." alt="..." width="25" height="25" loading="lazy" data-bs-toggle="tooltip" title="...">
	@endif
@endforeach
