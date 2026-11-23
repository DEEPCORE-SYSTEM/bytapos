@if(!empty($notifications_data))
    @foreach($notifications_data as $notification_data)
        @php
            $isUnread = empty($notification_data['read_at']);
            $iconClass = !empty($notification_data['icon_class']) ? $notification_data['icon_class'] : 'fas fa-info-circle text-primary';
            $link = $notification_data['link'] ?? '#';
        @endphp
        <li class="notification-li border-bottom @if($isUnread) bg-primary-subtle bg-opacity-10 @endif" style="list-style: none;">
            <a href="{{ $link }}" 
               class="d-flex align-items-start gap-3 px-3 py-3 text-decoration-none text-dark notif-item-link @if(isset($notification_data['show_popup'])) show-notification-in-popup @endif"
               style="display: flex !important; align-items: flex-start !important; gap: 12px !important; text-decoration: none !important;">
                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 text-primary bg-light border shadow-sm notif-icon-box"
                     style="width: 38px; height: 38px; min-width: 38px; display: flex; align-items: center; justify-content: center; border-radius: 50% !important; background-color: #eff6ff !important; border: 1px solid #bfdbfe !important;">
                    <i class="{{ $iconClass }}" style="font-size: 0.95rem;"></i>
                </div>
                <div class="flex-grow-1 min-w-0" style="flex: 1 1 auto; min-width: 0;">
                    <div class="notif-info text-secondary small mb-1" style="line-height: 1.45; color: #334155 !important; font-size: 0.88rem;">
                        {!! $notification_data['msg'] ?? '' !!}
                    </div>
                    <div class="d-flex align-items-center justify-content-between mt-1" style="display: flex; justify-content: space-between; align-items: center;">
                        <span class="text-muted" style="font-size: 0.75rem; color: #64748b !important;">
                            <i class="far fa-clock me-1"></i>{{ $notification_data['created_at'] ?? '' }}
                        </span>
                        @if($isUnread)
                            <span class="badge rounded-pill bg-primary" style="font-size: 0.65rem; padding: 3px 7px;">@lang('lang_v1.unread')</span>
                        @endif
                    </div>
                </div>
            </a>
        </li>
    @endforeach
@else
    <li class="text-center py-4 text-muted no-notification notification-li" style="list-style: none;">
        <i class="far fa-bell-slash fa-2x mb-2 text-secondary opacity-50 d-block"></i>
        <span class="small">@lang('lang_v1.no_notifications_found')</span>
    </li>
@endif
