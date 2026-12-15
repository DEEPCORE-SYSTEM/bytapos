<?php

namespace Tests\Feature;

use App\Http\Controllers\ReportController;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ActivityLogVisibilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('business', function (Blueprint $t) { $t->increments('id'); $t->text('common_settings')->nullable(); $t->timestamps(); });
        DB::table('business')->insert([['id' => 1], ['id' => 2], ['id' => 3]]);
        Schema::create('users', function (Blueprint $t) {
            $t->increments('id'); $t->integer('business_id'); $t->string('username')->nullable();
            $t->string('surname')->nullable(); $t->string('first_name')->nullable(); $t->string('last_name')->nullable();
            $t->string('user_type')->default('user'); $t->string('status')->default('active'); $t->boolean('allow_login')->default(true);
            $t->softDeletes(); $t->timestamps();
        });
        Schema::create('transactions', function (Blueprint $t) { $t->increments('id'); $t->integer('business_id'); $t->string('type'); });
        require_once database_path('migrations/2026_03_26_000001_create_activity_log_table.php');
        require_once database_path('migrations/2026_05_03_000003_add_business_id_to_activity_log_table.php');
        (new \CreateActivityLogTable)->up();
        (new \AddBusinessIdToActivityLogTable)->up();
        (require database_path('migrations/2026_05_10_000001_add_event_column_to_activity_log_table.php'))->up();
        require_once database_path('migrations/2026_02_04_000000_create_permission_tables.php');
        (new \CreatePermissionTables)->up();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::table('users')->insert([
            ['id' => 1, 'business_id' => 1, 'username' => 'superadmin', 'first_name' => 'Superadmin'],
            ['id' => 2, 'business_id' => 2, 'username' => 'adolfo', 'first_name' => 'Adolfo'],
            ['id' => 3, 'business_id' => 2, 'username' => 'vendedor', 'first_name' => 'Vendedor'],
            ['id' => 4, 'business_id' => 3, 'username' => 'otro', 'first_name' => 'Otra empresa'],
        ]);
        $log = fn ($causer, $description) => [
            'log_name' => 'default', 'description' => $description, 'business_id' => 2,
            'causer_type' => $causer ? User::class : null, 'causer_id' => $causer,
            'created_at' => now(), 'updated_at' => now(),
        ];
        DB::table('activity_log')->insert([
            $log(1, 'hecho por superadmin'),
            $log(4, 'hecho por usuario de otra empresa'),
            $log(2, 'hecho por adolfo'),
            $log(3, 'hecho por vendedor'),
            $log(null, 'hecho por el sistema'),
            $log(99, 'hecho por usuario eliminado'),
        ]);
    }

    private function descriptions(int $userId): array
    {
        $user = User::find($userId);
        Role::firstOrCreate(['name' => 'Admin#'.$user->business_id, 'guard_name' => 'web'], ['business_id' => $user->business_id]);
        $user->assignRole('Admin#'.$user->business_id);
        $this->actingAs($user->fresh());

        $request = Request::create('/reports/activity-log', 'GET', ['draw' => 1, 'start' => 0, 'length' => 50]);
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');
        $request->setLaravelSession($this->app['session.store']);
        $request->session()->put('user.business_id', 2);
        $request->setUserResolver(fn () => $user->fresh());
        $this->app->instance('request', $request);

        $data = app(ReportController::class)->activityLog()->getData(true);
        $this->assertArrayNotHasKey('error', $data);

        return array_map('trim', array_column($data['data'], 'created_by'));
    }

    public function test_business_admin_does_not_see_superadmin_or_foreign_users(): void
    {
        $authors = $this->descriptions(2);
        $this->assertCount(4, $authors); // adolfo, vendedor, sistema, usuario eliminado
        $this->assertNotContains('Superadmin', $authors);
        $this->assertNotContains('Otra empresa', $authors);
        $this->assertContains('Adolfo', $authors);
        $this->assertContains('Vendedor', $authors);
    }

    public function test_superadmin_still_sees_everything(): void
    {
        config(['constants.administrator_usernames' => 'superadmin']);
        DB::table('users')->where('id', 1)->update(['business_id' => 2]);
        $this->assertCount(6, $this->descriptions(1));
    }
}
