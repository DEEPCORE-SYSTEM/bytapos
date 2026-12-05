@php
    $notification_counts = auth()->user()->notifications()
        ->reorder()
        ->selectRaw('COUNT(*) AS total, COUNT(CASE WHEN read_at IS NULL THEN 1 END) AS unread')
        ->toBase()
        ->first();
    $total_unread = (int) $notification_counts->unread;
@endphp

<style>
    .notif-dropdown-box {
        width: 380px !important;
        max-width: 95vw !important;
        border-radius: 18px !important;
        box-shadow: 0 20px 40px -15px rgba(15, 23, 42, 0.25) !important;
        border: 1px solid #e2e8f0 !important;
        padding: 0 !important;
        overflow: hidden !important;
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif !important;
    }
    .notif-dropdown-header {
        background: #ffffff !important;
        border-bottom: 1px solid #f1f5f9 !important;
        padding: 12px 18px !important;
    }
    .notif-item-link {
        transition: background-color 0.15s ease !important;
    }
    .notif-item-link:hover {
        background-color: #f8fafc !important;
    }
</style>

<li class="nav-item dropdown notifications-menu">
    <a href="#" class="nav-link load_notifications position-relative d-flex align-items-center px-2 py-1" 
       data-bs-toggle="dropdown" id="show_unread_notifications"
       data-loaded="false" aria-expanded="false" title="@lang('lang_v1.notifications')">
        <i class="fas fa-bell fs-5" aria-hidden="true"></i>
        <span class="navbar-badge badge rounded-pill bg-danger notifications_count @if(empty($total_unread)) d-none @endif" 
              style="font-size: 0.68rem; padding: 0.25em 0.5em; position: absolute; top: 4px; right: 2px;">
            {{ $total_unread ?: '' }}
        </span>
    </a>
    <div class="dropdown-menu dropdown-menu-end notif-dropdown-box mt-2">
        <div class="notif-dropdown-header d-flex align-items-center justify-content-between">
            <span class="fw-bold text-dark fs-6 d-flex align-items-center gap-2 mb-0">
                <i class="fas fa-bell text-primary"></i> @lang('lang_v1.notifications')
            </span>
            @if($total_unread > 0)
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                    {{ $total_unread }} @lang('lang_v1.unread')
                </span>
            @endif
        </div>
        <ul class="menu list-unstyled mb-0 p-0 overflow-auto" id="notifications_list" style="max-height: 360px;">
            <li class="text-center py-4 text-muted">
                <i class="fas fa-spinner fa-spin text-primary me-2"></i> Cargando notificaciones...
            </li>
        </ul>
        @if ($notification_counts->total > 10)
            <li class="footer load_more_li p-2 border-top bg-light text-center" style="list-style: none;">
                <a href="#" class="btn btn-sm btn-link text-primary fw-semibold text-decoration-none load_more_notifications">
                    @lang('lang_v1.load_more') <i class="fas fa-chevron-down ms-1"></i>
                </a>
            </li>
        @endif
    </div>
    <input type="hidden" id="notification_page" value="1">
</li>
