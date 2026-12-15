<?php

namespace Tests\Feature;

use App\Utils\ProductUtil;
use Illuminate\Http\Request;
use Modules\Repair\Http\Controllers\JobSheetController;
use Tests\TestCase;

class RepairPartRowTest extends TestCase
{
    public function test_part_row_does_not_require_available_stock(): void
    {
        $user = \Mockery::mock(\App\Models\User::class)->makePartial();
        $user->shouldReceive('can')->with('superadmin')->andReturn(true);
        $this->actingAs($user);
        $request = Request::create('/repair/job-sheet/get-part-row', 'POST', ['variation_id' => 42], [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
        $request->setLaravelSession(app('session.store'));
        $request->session()->put('user.business_id', 1);
        $this->app->instance('request', $request);

        $products = \Mockery::mock(ProductUtil::class);
        $products->shouldReceive('getDetailsFromVariation')->once()->with(42, 1, null, false)->andReturn((object) [
            'product_name' => 'Repuesto', 'sub_sku' => 'R1', 'variation_id' => 42, 'unit' => 'u',
        ]);
        $this->app->instance(ProductUtil::class, $products);

        $view = app(JobSheetController::class)->jobsheetPartRow($request);
        $this->assertSame('repair::job_sheet.partials.job_sheet_part_row', $view->name());
        $this->assertSame(42, $view->getData()['variation_id']);
    }
}
