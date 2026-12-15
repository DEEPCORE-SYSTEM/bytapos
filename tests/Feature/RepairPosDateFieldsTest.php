<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class RepairPosDateFieldsTest extends TestCase
{
    public function test_date_inputs_render_with_and_without_dates(): void
    {
        $source = file_get_contents(base_path('Modules/Repair/Resources/views/repair/partials/repair_pos.blade.php'));
        foreach (['repair_due_date', 'repair_completed_on'] as $field) {
            preg_match('/<input[^>]*name="'.$field.'"[^>]*>/s', $source, $matches);
            $this->assertNotEmpty($matches);
            foreach ([null, '2026-12-15 14:30:00'] as $date) {
                $html = Blade::render($matches[0], ['repair' => [$field => $date]]);
                $expected = $date ? e(format_date($date, true)) : '';
                $this->assertStringContainsString('value="'.$expected.'"', $html);
            }
        }
    }
}
