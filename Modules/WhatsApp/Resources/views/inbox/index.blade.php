@extends('layouts.app')
@section('title', __('whatsapp::lang.module_name').' — '.__('whatsapp::lang.inbox'))

@section('content')
<section class="app-content-header">
    <h1 class="mb-0 fs-3">@lang('whatsapp::lang.inbox') <small class="d-block fs-6 fw-normal text-body-secondary">@lang('whatsapp::lang.inbox_subtitle')</small></h1>
</section>

<section class="app-content">
    @if (! $connection->isAutomatic())
        <div class="alert alert-info py-2">@lang('whatsapp::lang.connection_manual_notice')</div>
    @endif

    <div class="d-flex flex-wrap gap-2 mb-3">
        @foreach (['all', 'attention', 'manual', 'mine'] as $option)
            <a class="btn btn-sm {{ $filter === $option ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('whatsapp.inbox', $option === 'all' ? [] : ['filter' => $option]) }}">@lang('whatsapp::lang.filter_'.$option)</a>
        @endforeach
        <a class="btn btn-sm btn-outline-secondary ms-auto" href="{{ url()->full() }}"><i class="fa fas fa-sync-alt"></i> @lang('whatsapp::lang.refresh')</a>
    </div>

    <div class="card card-primary card-outline">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>@lang('whatsapp::lang.contact')</th><th>@lang('whatsapp::lang.last_message')</th><th>@lang('whatsapp::lang.status')</th><th>@lang('whatsapp::lang.assigned_to')</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($conversations as $conversation)
                        <tr>
                            <td>
                                <span class="fw-semibold">{{ $conversation->contact_name ?: '+'.$conversation->wa_id }}</span>
                                <span class="d-block small text-body-secondary">+{{ $conversation->wa_id }}</span>
                            </td>
                            <td>{{ $conversation->last_message_at?->format('d/m/Y H:i') ?? '—' }}
                                @if ($conversation->unread_count > 0)<span class="badge text-bg-primary">{{ $conversation->unread_count }} @lang('whatsapp::lang.unread')</span>@endif
                            </td>
                            <td>
                                <span class="badge {{ $conversation->isManual() ? 'text-bg-warning' : 'text-bg-success' }}">{{ $conversation->isManual() ? __('whatsapp::lang.manual') : __('whatsapp::lang.bot') }}</span>
                                @if ($conversation->needs_attention)<span class="badge text-bg-danger">@lang('whatsapp::lang.needs_attention')</span>@endif
                            </td>
                            <td>{{ $conversation->assignedUser ? trim($conversation->assignedUser->first_name.' '.$conversation->assignedUser->last_name) : '—' }}</td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('whatsapp.inbox.show', $conversation->id) }}">@lang('whatsapp::lang.open')</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-body-secondary py-4">@lang('whatsapp::lang.no_conversations')</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="mt-3">{{ $conversations->links() }}</div>
</section>
@endsection
