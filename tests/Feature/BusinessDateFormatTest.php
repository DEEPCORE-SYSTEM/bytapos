<?php

namespace Tests\Feature;

use App\Utils\Util;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class BusinessDateFormatTest extends TestCase
{
    public function test_lima_display_and_input_do_not_roll_over_at_utc_midnight(): void
    {
        session(['business.time_zone' => 'America/Lima', 'business.date_format' => 'd/m/Y', 'business.time_format' => '24']);
        $util = new Util;
        $date = '2026-12-14 23:09:00';
        $display = '14/12/2026 23:09';
        $this->assertSame($display, $util->format_date($date, true));
        $this->assertSame($display, business_input_date('2026-12-15T04:09:00Z', true));
        $utc = new \DateTimeImmutable('2026-12-15T04:09:00Z');
        $this->assertSame($display, format_date($utc, true));
        $this->assertSame('04:09', $utc->format('H:i'));
        $this->assertSame($date, $util->uf_date($display, true));
        $this->assertSame('03/04/2026', format_date('2026-04-03'));
        $this->assertNull(format_date(null));
    }

    public function test_cached_template_uses_current_business_preferences(): void
    {
        $view = '{{ @format_date($date) }} {{ @format_time($date) }} | {{ @format_datetime($date) }}';
        $data = ['date' => '2026-12-14 23:09:00'];
        session(['business.time_zone' => 'America/Lima', 'business.date_format' => 'm/d/Y', 'business.time_format' => '12']);
        $this->assertSame('12/14/2026 11:09 PM | 12/14/2026 11:09 PM', Blade::render($view, $data));
        session(['business.date_format' => 'd/m/Y', 'business.time_format' => '24']);
        $this->assertSame('14/12/2026 23:09 | 14/12/2026 23:09', Blade::render($view, $data));
    }
}
