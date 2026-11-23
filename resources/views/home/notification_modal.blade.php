<style>
    .notif-system-modal {
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif !important;
        border-radius: 20px !important;
        border: 0 !important;
        box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.25) !important;
        overflow: hidden !important;
        background: #ffffff !important;
    }
    .notif-system-modal .modal-header {
        background: #ffffff !important;
        border-bottom: 1px solid #e2e8f0 !important;
        padding: 1.25rem 1.5rem !important;
    }
    .notif-system-modal .modal-body {
        background: #f8fafc !important;
        padding: 1.5rem !important;
    }
    .notif-card-item {
        background: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 16px !important;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04) !important;
        margin-bottom: 1rem !important;
        overflow: hidden !important;
        transition: transform 0.2s ease, box-shadow 0.2s ease !important;
    }
    .notif-card-item:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 10px 20px -3px rgba(15, 23, 42, 0.08) !important;
    }
    .notif-card-header {
        background: #ffffff !important;
        border-bottom: 1px solid #f1f5f9 !important;
        padding: 0.85rem 1.25rem !important;
    }
    .notif-card-body {
        padding: 1rem 1.25rem !important;
        color: #334155 !important;
        font-size: 0.94rem !important;
        line-height: 1.6 !important;
    }
    .notif-system-modal .modal-footer {
        background: #ffffff !important;
        border-top: 1px solid #e2e8f0 !important;
        padding: 1rem 1.5rem !important;
    }
</style>

<div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg" role="document">
    <div class="modal-content notif-system-modal">
        <!-- Modal Header -->
        <div class="modal-header d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
                <div class="d-flex align-items-center justify-content-center rounded-circle text-primary"
                    style="width: 44px; height: 44px; background-color: #eff6ff; border: 1px solid #bfdbfe; flex-shrink: 0;">
                    <i class="fas fa-bell fs-5"></i>
                </div>
                <div>
                    <h5 class="modal-title fw-bold text-dark mb-0 fs-5" style="font-family: 'Plus Jakarta Sans', sans-serif;">
                        @lang('lang_v1.system_notification')
                    </h5>
                    <small class="text-muted">Avisos y comunicaciones del sistema</small>
                </div>
            </div>
            <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close"></button>
        </div>

        <!-- Modal Body -->
        <div class="modal-body">
            @forelse($notifications as $notification)
                @php
                    $notification_data = is_array($notification->data) ? $notification->data : (json_decode($notification->data, true) ?? []);
                    $subject = $notification_data['subject'] ?? $notification_data['title'] ?? __('lang_v1.system_notification');
                    $msg = $notification_data['msg'] ?? $notification_data['message'] ?? $notification_data['body'] ?? '';
                    $link = $notification_data['link'] ?? null;
                    $icon = $notification_data['icon_class'] ?? 'fas fa-info-circle text-primary';
                    $timeAgo = !empty($notification->created_at) ? (\Carbon\Carbon::parse($notification->created_at)->diffForHumans()) : '';
                @endphp
                <div class="notif-card-item">
                    <div class="notif-card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge rounded-circle p-2 bg-light border text-primary" style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;">
                                <i class="{{ $icon }}"></i>
                            </span>
                            <h6 class="fw-bold mb-0 text-dark fs-6" style="font-family: 'Plus Jakarta Sans', sans-serif;">
                                {!! $subject !!}
                            </h6>
                        </div>
                        @if(!empty($timeAgo))
                            <span class="badge border fw-normal px-3 py-1" style="background-color: #f8fafc; color: #64748b; border-color: #e2e8f0 !important; font-size: 0.78rem;">
                                <i class="far fa-clock me-1 text-secondary"></i> {{ $timeAgo }}
                            </span>
                        @endif
                    </div>
                    <div class="notif-card-body">
                        <div>
                            {!! $msg !!}
                        </div>
                        @if(!empty($link))
                            <div class="mt-3 pt-2 border-top d-flex justify-content-end" style="border-color: #f1f5f9 !important;">
                                <a href="{{ $link }}" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">
                                    Ver detalles <i class="fas fa-arrow-right ms-1"></i>
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-5">
                    <i class="far fa-bell-slash fa-3x text-muted opacity-30 mb-3 d-block"></i>
                    <h5 class="fw-bold text-dark mb-1">Sin notificaciones</h5>
                    <p class="text-muted small mb-0">No hay notificaciones pendientes en este momento.</p>
                </div>
            @endforelse
        </div>

        <!-- Modal Footer -->
        <div class="modal-footer d-flex justify-content-between align-items-center">
            <span class="small text-muted d-none d-sm-inline-flex align-items-center gap-1">
                <i class="fas fa-shield-halved text-success"></i> Notificación oficial del sistema
            </span>
            <button type="button" class="btn btn-outline-secondary rounded-pill px-4 fw-semibold" data-bs-dismiss="modal" data-dismiss="modal">
                @lang('messages.close')
            </button>
        </div>
    </div>
</div>
