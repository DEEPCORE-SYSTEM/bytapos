@extends('layouts.app')
@section('title', __('whatsapp::lang.module_name').' — '.($conversation->contact_name ?: '+'.$conversation->wa_id))

@section('content')
<section class="app-content-header d-flex flex-wrap align-items-center gap-2">
    <h1 class="mb-0 fs-3 me-auto">{{ $conversation->contact_name ?: '+'.$conversation->wa_id }}
        <small class="d-block fs-6 fw-normal text-body-secondary">+{{ $conversation->wa_id }}
            @if (! empty($conversation->contact_id) && ($linkedContact = $conversation->contact))
                · <a href="{{ route('contacts.show', $linkedContact->id) }}" target="_blank" rel="noopener"><i class="fas fa-user"></i> {{ $linkedContact->name }}</a>
            @endif
        </small>
    </h1>
    <a class="btn btn-sm btn-outline-secondary" href="{{ route('whatsapp.inbox') }}">@lang('whatsapp::lang.back')</a>
    <a class="btn btn-sm btn-outline-secondary" href="{{ url()->current() }}"><i class="fa fas fa-sync-alt"></i> @lang('whatsapp::lang.refresh')</a>
    <a class="btn btn-sm btn-outline-secondary" href="{{ route('whatsapp.catalogue') }}" target="_blank" rel="noopener"><i class="fa fas fa-book-open"></i> @lang('whatsapp::lang.catalogue')</a>
</section>

<section class="app-content">
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <span class="badge {{ $conversation->isManual() ? 'text-bg-warning' : 'text-bg-success' }}">{{ $conversation->isManual() ? __('whatsapp::lang.manual') : __('whatsapp::lang.bot') }}</span>
        @if ($conversation->assignedUser)
            <span class="small">@lang('whatsapp::lang.assigned_to'): {{ trim($conversation->assignedUser->first_name.' '.$conversation->assignedUser->last_name) }}</span>
        @endif
        <div class="ms-auto d-flex gap-2">
            @if ((int) $conversation->assigned_user_id !== (int) auth()->id())
                <form method="POST" action="{{ route('whatsapp.inbox.take', $conversation->id) }}">@csrf<button class="btn btn-sm btn-warning" type="submit">@lang('whatsapp::lang.take')</button></form>
            @endif
            @if ($conversation->isManual())
                <form method="POST" action="{{ route('whatsapp.inbox.release', $conversation->id) }}">@csrf<button class="btn btn-sm btn-success" type="submit">@lang('whatsapp::lang.release')</button></form>
            @endif
        </div>
    </div>

    @php($statusLabels = __('whatsapp::lang.status_labels'))
    <div class="card card-primary card-outline mb-3">
        <div class="card-body" style="max-height: 60vh; overflow-y: auto;">
            @forelse ($messages as $message)
                @php($incoming = $message->direction === 'in')
                <div class="d-flex mb-2 {{ $incoming ? '' : 'justify-content-end' }}">
                    <div class="p-2 rounded border {{ $incoming ? 'bg-body-tertiary' : ($message->sender === 'bot' ? 'bg-success-subtle' : 'bg-primary-subtle') }}" style="max-width: 75%;">
                        <div class="small fw-semibold">
                            @lang('whatsapp::lang.sender_'.$message->sender)
                            @if ($message->sender === 'agent' && $message->user) · {{ trim($message->user->first_name.' '.$message->user->last_name) }} @endif
                        </div>
                        @if ($message->body !== null)
                            <div style="white-space: pre-wrap;">{{ $message->body }}</div>
                        @else
                            <div class="fst-italic text-body-secondary">@lang('whatsapp::lang.non_text', ['type' => $message->type])</div>
                        @endif
                        <div class="small text-body-secondary mt-1">
                            {{ $message->created_at?->format('d/m/Y H:i') }} · {{ $statusLabels[$message->status] ?? $message->status }}
                            @if ($message->status === 'failed' && $message->error_message) · {{ $message->error_message }} @endif
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-body-secondary mb-0">@lang('whatsapp::lang.no_conversations')</p>
            @endforelse
        </div>
    </div>

    @if ($canReply)
        <form method="POST" action="{{ route('whatsapp.inbox.reply', $conversation->id) }}" class="card card-body">
            @csrf
            <label class="form-label" for="body">@lang('whatsapp::lang.reply')</label>
            <textarea class="form-control mb-2" id="body" name="body" rows="3" maxlength="4000" placeholder="@lang('whatsapp::lang.reply_placeholder')" required>{{ old('body') }}</textarea>
            <div><button class="btn btn-primary btn-sm" type="submit">@lang('whatsapp::lang.send')</button></div>
        </form>
    @elseif ($conversation->isManual() && (int) $conversation->assigned_user_id === (int) auth()->id())
        <div class="alert alert-warning">@lang('whatsapp::lang.window_closed')</div>
    @endif
</section>
@endsection
