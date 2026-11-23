@php
    $cardClass = trim($class ?? '');
@endphp
<div class="card mb-3 {{ $cardClass }}" @if(!empty($id)) id="{{$id}}" @endif>
@if(empty($header))
@if(!empty($title) || !empty($tool))
<div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3">
    <div class="d-flex align-items-center gap-2">
        {!!$icon ?? '' !!}
        <h3 class="card-title fs-6 fw-semibold mb-0">{{ $title ?? '' }}</h3>
    </div>
    @if(!empty($tool))
    <div class="card-tools ms-auto d-flex align-items-center flex-wrap gap-2">
        {!!$tool ?? ''!!}
    </div>
    @endif
</div>
@endif
@else
<div class="card-header">
{!! $header !!}
</div>
@endif
<div class="card-body {{ $body_class ?? '' }}">
{{ $slot }}
</div>
</div>
