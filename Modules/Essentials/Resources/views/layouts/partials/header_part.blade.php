@if ($__is_essentials_enabled && $is_employee_allowed)
    <li class="nav-item">
        <button type="button"
            class="nav-link border-0 bg-transparent text-primary clock_in_btn @if (!empty($clock_in)) d-none @endif"
            data-type="clock_in" data-bs-toggle="tooltip" data-bs-placement="bottom"
            title="@lang('essentials::lang.clock_in')">
            <i class="fas fa-arrow-circle-down" aria-hidden="true"></i>
        </button>
    </li>
    <li class="nav-item">
        <button type="button"
            class="nav-link border-0 bg-transparent text-warning clock_out_btn @if (empty($clock_in)) d-none @endif"
            data-type="clock_out" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-html="true"
            title="@lang('essentials::lang.clock_out') @if (!empty($clock_in))
                <br><small><b>@lang('essentials::lang.clocked_in_at'):</b> {{ @format_datetime($clock_in->clock_in_time) }}</small>
                <br><small><b>@lang('essentials::lang.shift'):</b> {{ ucfirst($clock_in->shift_name) }}</small>
                @if (!empty($clock_in->start_time) && !empty($clock_in->end_time))
                    <br><small><b>@lang('restaurant.start_time'):</b> {{ @format_time($clock_in->start_time) }}<br>
                    <b>@lang('restaurant.end_time'):</b> {{ @format_time($clock_in->end_time) }}</small>
                @endif
            @endif">
            <i class="fas fa-hourglass-half fa-spin" aria-hidden="true"></i>
        </button>
    </li>
@endif
