@php
    $filterId = 'filter_' . \Illuminate\Support\Str::random(10);
    $filterPanelId = $filterId . '_panel';
    if(isMobile()) {
        $closed = true;
    }
@endphp
<div class="card mb-3 {{ trim($class ?? '') }}" id="{{ $filterId }}">
    <div class="card-header py-2 px-3">
        <h3 class="card-title fs-6 fw-semibold mb-0 w-100">
            <button type="button"
                class="btn btn-sm btn-link text-reset text-decoration-none p-0 d-flex align-items-center gap-2 w-100 text-start"
                data-bs-toggle="collapse" data-bs-target="#{{ $filterPanelId }}"
                aria-expanded="{{ empty($closed) ? 'true' : 'false' }}" aria-controls="{{ $filterPanelId }}">
                @if(!empty($icon)) {!! $icon !!} @else <i class="fa fa-filter" aria-hidden="true"></i> @endif
                <span>{{ $title ?? '' }}</span>
                <i class="fa fa-chevron-down small ms-auto" aria-hidden="true"></i>
            </button>
        </h3>
    </div>
    <div id="{{ $filterPanelId }}" class="collapse @if(empty($closed)) show @endif">
        <div class="card-body row g-3">
            {{ $slot }}
        </div>
    </div>
</div>
