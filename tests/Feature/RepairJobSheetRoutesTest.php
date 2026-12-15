<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Tests\TestCase;

class RepairJobSheetRoutesTest extends TestCase
{
    public function test_create_form_posts_to_the_registered_store_action(): void
    {
        $controller = '\\Modules\\Repair\\Http\\Controllers\\JobSheetController@store';
        $url = route('job-sheet.store');
        $this->assertStringEndsWith('/repair/job-sheet', $url);
        $route = app('router')->getRoutes()->match(Request::create($url, 'POST'));

        $this->assertSame(ltrim($controller, '\\'), $route->getActionName());
        $view = file_get_contents(base_path('Modules/Repair/Resources/views/job_sheet/create.blade.php'));
        $this->assertStringContainsString("route('job-sheet.store')", $view);
        $this->assertStringNotContainsString('repair/job-sheet/store', $view);
    }

    public function test_edit_form_can_submit_to_the_update_action(): void
    {
        $controller = '\\Modules\\Repair\\Http\\Controllers\\JobSheetController@update';
        $url = action($controller, [42]);
        $route = app('router')->getRoutes()->match(Request::create($url, 'PUT'));

        $this->assertSame(ltrim($controller, '\\'), $route->getActionName());
        $this->assertSame('42', $route->parameter('job_sheet'));
    }
    public function test_previously_opened_forms_can_still_post_to_the_legacy_url(): void
    {
        $routes = app('router')->getRoutes();
        $legacy = $routes->match(Request::create('/repair/job-sheet/store', 'POST'));
        $canonical = $routes->match(Request::create('/repair/job-sheet', 'POST'));

        $this->assertSame($canonical->getActionName(), $legacy->getActionName());
        $this->assertSame($canonical->gatherMiddleware(), $legacy->gatherMiddleware());
    }
}
