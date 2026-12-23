<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Utils\ModuleUtil;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Repair\Entities\JobSheet;
use Modules\Repair\Entities\RepairStatus;
use Modules\Repair\Http\Controllers\DashboardController;
use Modules\Repair\Http\Controllers\DataController;
use Modules\Repair\Http\Controllers\DeviceModelController;
use Modules\Repair\Http\Controllers\JobSheetController;
use Modules\Repair\Http\Controllers\RepairController;
use Modules\Repair\Http\Controllers\RepairSettingsController;
use Modules\Repair\Utils\RepairUtil;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class RepairLogicTest extends TestCase
{
    private const OLD_DATE = '2026-01-01 10:00:00';

    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false]);

        $this->table('business', ['name', 'repair_settings']);
        $this->table('contacts', ['name', 'mobile', 'business_id']);
        $this->table('brands', ['name', 'business_id']);
        $this->table('categories', ['name', 'business_id', 'category_type', 'parent_id', 'short_code']);
        $this->table('barcodes', ['name', 'business_id']);
        $this->table('users', ['surname', 'first_name', 'last_name', 'business_id']);
        $this->table('variations', ['name', 'product_id', 'product_variation_id', 'sub_sku']);
        $this->table('repair_device_models', ['name', 'business_id', 'device_id', 'brand_id', 'repair_checklist']);
        $this->table('repair_statuses', ['name', 'business_id', 'is_completed_status', 'sort_order', 'color', 'sms_template', 'email_subject', 'email_body']);
        $this->table('repair_job_sheets', ['business_id', 'location_id', 'contact_id', 'status_id', 'service_staff', 'created_by', 'brand_id', 'device_id', 'device_model_id', 'job_sheet_no', 'serial_no', 'delivery_date', 'parts', 'checklist']);
        $this->table('transactions', ['business_id', 'location_id', 'contact_id', 'type', 'sub_type', 'status', 'invoice_no', 'created_by', 'res_waiter_id', 'repair_job_sheet_id', 'repair_status_id', 'repair_completed_on', 'repair_due_date', 'repair_warranty_id', 'repair_brand_id', 'repair_device_id', 'repair_model_id', 'repair_serial_no', 'repair_defects', 'repair_checklist', 'repair_security_pwd', 'repair_security_pattern']);

        DB::table('business')->insert(['id' => 1, 'name' => 'Taller']);
        DB::table('contacts')->insert([['id' => 1, 'name' => 'Ana'], ['id' => 9, 'name' => 'Ajeno']]);
        DB::table('repair_statuses')->insert([
            ['id' => 1, 'business_id' => 1, 'name' => 'Pendiente', 'is_completed_status' => 0],
            ['id' => 2, 'business_id' => 1, 'name' => 'Completado', 'is_completed_status' => 1],
            ['id' => 3, 'business_id' => 1, 'name' => 'Entregado', 'is_completed_status' => 1],
        ]);
    }

    private function table(string $name, array $columns): void
    {
        Schema::create($name, function (Blueprint $table) use ($columns) {
            $table->id();
            foreach ($columns as $column) {
                str_ends_with($column, '_id') || in_array($column, ['created_by', 'service_staff', 'is_completed_status', 'sort_order'])
                    ? $table->integer($column)->nullable()
                    : $table->text($column)->nullable();
            }
            $table->timestamps();
            $table->softDeletes();
        });
    }

    private function sale(array $data = []): Transaction
    {
        $id = DB::table('transactions')->insertGetId($data + [
            'business_id' => 1, 'location_id' => 1, 'contact_id' => 1, 'type' => 'sell', 'sub_type' => 'repair', 'status' => 'final', 'created_by' => 5,
        ]);

        return Transaction::findOrFail($id);
    }

    private function jobSheet(array $data = []): JobSheet
    {
        $id = DB::table('repair_job_sheets')->insertGetId($data + [
            'business_id' => 1, 'location_id' => 1, 'contact_id' => 9, 'status_id' => 1, 'job_sheet_no' => 'OT-1', 'serial_no' => 'AJENA', 'created_by' => 5,
        ]);

        return JobSheet::findOrFail($id);
    }

    private function actAs(array $abilities, $locations = 'all', int $id = 5): void
    {
        $user = \Mockery::mock(\App\Models\User::class)->makePartial();
        $user->id = $id;
        $user->business_id = 1;
        $user->shouldReceive('can')->andReturnUsing(fn ($ability) => in_array($ability, $abilities));
        $user->shouldReceive('hasRole')->andReturn(false);
        $user->shouldReceive('permitted_locations')->andReturn($locations);
        $this->actingAs($user);

        $module = \Mockery::mock(ModuleUtil::class)->makePartial();
        $module->shouldReceive('hasThePermissionInSubscription')->andReturn(true);
        $this->app->instance(ModuleUtil::class, $module);
    }

    private function ajax(array $input = []): Request
    {
        $request = Request::create('/', 'POST', $input, [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
        $request->setLaravelSession(app('session.store'));
        $request->session()->put('user.business_id', 1);
        $this->app->instance('request', $request);

        return $request;
    }

    public function test_sms_tags_of_a_sale_without_job_sheet_never_use_another_customers_job_sheet(): void
    {
        $sale = $this->sale(['repair_serial_no' => 'PROPIA', 'repair_status_id' => 1]);
        $sheet = $this->jobSheet();
        $this->assertSame($sale->id, $sheet->id);
        $template = ['sms_body' => '{customer_name}|{serial_number}|{status}|{job_sheet_no}|{service_staff}|{business_name}'];

        $util = app(RepairUtil::class);
        $this->assertSame('Ana|PROPIA|Pendiente|||Taller', $util->replaceModuleTags(1, $template, $sale)['sms_body']);
        $this->assertSame('Ajeno|AJENA|Pendiente|OT-1||Taller', $util->replaceModuleTags(1, $template, $sheet)['sms_body']);

        $sale->repair_job_sheet_id = $sheet->id;
        $this->assertStringStartsWith('Ajeno|AJENA', $util->replaceModuleTags(1, $template, $sale)['sms_body']);
    }

    public function test_changing_between_completed_statuses_is_saved_directly(): void
    {
        $this->actAs(['superadmin']);
        $sheet = $this->jobSheet(['status_id' => 2]);

        $result = app(JobSheetController::class)->updateStatus($this->ajax(['status_id' => 3]), $sheet->id);

        $this->assertTrue($result['success']);
        $this->assertSame(3, (int) $sheet->fresh()->status_id);
        $this->assertNull(session('repair_status_update_data'));
    }

    public function test_completing_a_pending_job_sheet_still_asks_for_parts_first(): void
    {
        $this->actAs(['superadmin']);
        $sheet = $this->jobSheet();
        $request = $this->ajax(['status_id' => 2]);

        app(JobSheetController::class)->updateStatus($request, $sheet->id);

        $this->assertSame(1, (int) $sheet->fresh()->status_id);
        $this->assertSame($sheet->id, $request->session()->get('repair_status_update_data')['job_sheet_id']);
    }

    public function test_checklist_renders_items_without_a_saved_answer(): void
    {
        $html = view('repair::repair.partials.checklists', [
            'checklists' => ['Pantalla', 'Bateria'], 'selected_checklist' => ['Pantalla' => 'yes'],
        ])->render();

        $this->assertMatchesRegularExpression('/id="0_yes"[^>]*checked/s', $html);
        $this->assertMatchesRegularExpression('/id="1_not_applicable"[^>]*checked/s', $html);
        $this->assertSame(2, preg_match_all('/\bchecked\b/', $html));
    }

    public function test_reopening_from_the_job_sheet_restarts_the_completion_date(): void
    {
        $sheet = $this->jobSheet(['status_id' => 2]);
        $completed = $this->sale(['repair_job_sheet_id' => $sheet->id, 'repair_status_id' => 2, 'repair_completed_on' => self::OLD_DATE]);
        $manual = $this->sale(['repair_job_sheet_id' => $sheet->id, 'repair_status_id' => 1, 'repair_completed_on' => self::OLD_DATE]);
        $util = app(RepairUtil::class);

        $util->syncJobSheetStatusToInvoices($sheet, RepairStatus::find(3));
        $this->assertSame(self::OLD_DATE, (string) $completed->fresh()->repair_completed_on);

        DB::table('transactions')->where('id', $manual->id)->update(['repair_status_id' => 1]);
        $util->syncJobSheetStatusToInvoices($sheet, RepairStatus::find(1));
        $this->assertNull($completed->fresh()->repair_completed_on);
        $this->assertSame(self::OLD_DATE, (string) $manual->fresh()->repair_completed_on);

        $util->syncJobSheetStatusToInvoices($sheet, RepairStatus::find(2));
        $this->assertNotEmpty($completed->fresh()->repair_completed_on);
        $this->assertNotSame(self::OLD_DATE, (string) $completed->fresh()->repair_completed_on);
    }

    public function test_reopening_from_the_sale_clears_the_completion_date(): void
    {
        $this->actAs(['superadmin']);
        $sale = $this->sale(['repair_status_id' => 2, 'repair_completed_on' => self::OLD_DATE]);

        $result = app(RepairController::class)->updateRepairStatus($this->ajax(['repair_id' => $sale->id, 'repair_status_id_modal' => 1]));

        $this->assertTrue($result['success']);
        $this->assertNull($sale->fresh()->repair_completed_on);

        $sale = $this->sale(['repair_status_id' => 2, 'repair_completed_on' => self::OLD_DATE]);
        (new DataController)->after_sale_saved(['transaction' => $sale, 'input' => ['repair_status_id' => 1]]);
        $this->assertNull($sale->fresh()->repair_completed_on);
    }

    public function test_warranty_expiry_is_only_shown_when_there_is_a_warranty(): void
    {
        $util = app(RepairUtil::class);
        $repair = ['repair_completed_on' => now()->subHour()->toDateTimeString()];

        $this->assertSame('', $util->repairWarrantyExpiresIn((object) ($repair + ['duration' => null, 'duration_type' => null])));
        $this->assertNotSame('', $util->repairWarrantyExpiresIn((object) ($repair + ['duration' => 3, 'duration_type' => 'months'])));
    }

    public function test_sale_fields_can_be_cleared_without_losing_status_or_job_sheet(): void
    {
        $sheet = $this->jobSheet();
        $sale = $this->sale(['repair_job_sheet_id' => $sheet->id, 'repair_status_id' => 1, 'repair_warranty_id' => 3, 'repair_defects' => 'x', 'repair_serial_no' => 'S']);

        (new DataController)->after_sale_saved(['transaction' => $sale, 'input' => [
            'repair_warranty_id' => null, 'repair_defects' => null, 'repair_status_id' => null, 'repair_job_sheet_id' => null,
        ]]);
        $sale->refresh();

        $this->assertNull($sale->repair_warranty_id);
        $this->assertNull($sale->repair_defects);
        $this->assertSame('S', $sale->repair_serial_no);
        $this->assertSame(1, (int) $sale->repair_status_id);
        $this->assertSame($sheet->id, (int) $sale->repair_job_sheet_id);
    }

    public function test_product_device_model_can_be_cleared_but_not_set_from_another_business(): void
    {
        $this->table('products', ['business_id', 'repair_model_id']);
        DB::table('repair_device_models')->insert([['id' => 1, 'business_id' => 1], ['id' => 2, 'business_id' => 2]]);
        DB::table('products')->insert(['id' => 1, 'business_id' => 1, 'repair_model_id' => 1]);
        $product = \App\Models\Product::find(1);
        $save = fn (array $input) => (new DataController)->after_product_saved(['product' => $product, 'request' => new Request($input)])->repair_model_id;

        $this->assertSame(1, (int) $save(['repair_model_id' => 2]));
        $this->assertSame(1, (int) $save([]));
        $this->assertNull($save(['repair_model_id' => null]));
    }

    public function test_drafts_do_not_count_as_the_first_invoice(): void
    {
        $sheet = $this->jobSheet();
        $this->sale(['repair_job_sheet_id' => $sheet->id, 'status' => 'draft']);
        $this->assertFalse($sheet->finalInvoices()->exists());

        $this->sale(['repair_job_sheet_id' => $sheet->id]);
        $this->assertTrue($sheet->finalInvoices()->exists());
    }

    public function test_status_of_sales_outside_the_users_scope_cannot_be_changed(): void
    {
        $this->actAs(['repair_status.update'], [1]);
        $own = $this->sale(['repair_status_id' => 1]);
        $assigned = $this->sale(['repair_status_id' => 1, 'created_by' => 8, 'res_waiter_id' => 5]);
        $other_location = $this->sale(['repair_status_id' => 1, 'location_id' => 2]);
        $other_user = $this->sale(['repair_status_id' => 1, 'created_by' => 8]);

        foreach ([[$own, true], [$assigned, true], [$other_location, false], [$other_user, false]] as [$sale, $allowed]) {
            $result = app(RepairController::class)->updateRepairStatus($this->ajax(['repair_id' => $sale->id, 'repair_status_id_modal' => 2]));
            $this->assertSame($allowed, $result['success']);
            $this->assertSame($allowed ? 2 : 1, (int) $sale->fresh()->repair_status_id);
        }
    }

    public function test_dashboard_requires_a_repair_permission(): void
    {
        $this->actAs([]);
        $this->ajax();

        try {
            app(DashboardController::class)->index();
            $this->fail('El dashboard debe rechazar a usuarios sin permisos.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_models_can_be_filtered_by_brand_alone(): void
    {
        DB::table('repair_device_models')->insert([
            ['name' => 'ModeloUno', 'business_id' => 1, 'brand_id' => 1, 'device_id' => 4],
            ['name' => 'ModeloDos', 'business_id' => 1, 'brand_id' => 2, 'device_id' => 4],
        ]);

        $html = app(DeviceModelController::class)->getDeviceModels($this->ajax(['brand_id' => 1]));

        $this->assertStringContainsString('ModeloUno', $html);
        $this->assertStringNotContainsString('ModeloDos', $html);
    }

    public function test_settings_open_when_the_default_product_was_deleted(): void
    {
        $this->actAs(['superadmin']);
        $module = \Mockery::mock(ModuleUtil::class)->makePartial();
        $module->shouldReceive('getTaxonomyData')->andReturn([]);
        $this->app->instance(ModuleUtil::class, $module);
        // Función de MySQL usada por Category::forDropdown().
        DB::connection()->getPdo()->sqliteCreateFunction('IF', fn ($condition, $yes, $no) => $condition ? $yes : $no, 3);
        DB::table('business')->update(['repair_settings' => json_encode(['default_product' => 99])]);
        $this->ajax();

        $view = app(RepairSettingsController::class)->index();

        $this->assertSame(__('repair::lang.no_default_product_selected'), $view->getData()['default_product_name']);
    }
}
