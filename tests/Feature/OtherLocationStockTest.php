<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use App\Services\OtherLocationStockService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class OtherLocationStockTest extends TestCase
{
    private OtherLocationStockService $service;

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('business', function (Blueprint $t) { $t->increments('id'); $t->text('common_settings')->nullable(); $t->timestamps(); });
        Schema::create('users', function (Blueprint $t) {
            $t->increments('id'); $t->integer('business_id'); $t->string('username')->nullable(); $t->string('first_name')->nullable();
            $t->string('user_type')->default('user'); $t->string('status')->default('active'); $t->softDeletes(); $t->timestamps();
        });
        Schema::create('business_locations', function (Blueprint $t) { $t->increments('id'); $t->integer('business_id'); $t->string('name'); $t->boolean('is_active')->default(true); $t->softDeletes(); });
        Schema::create('variation_location_details', function (Blueprint $t) { $t->increments('id'); $t->integer('variation_id'); $t->integer('location_id'); $t->decimal('qty_available', 22, 4); });
        require_once database_path('migrations/2026_02_04_000000_create_permission_tables.php');
        (new \CreatePermissionTables)->up();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Business::create(['common_settings' => [OtherLocationStockService::SETTING => 1]]);
        Business::create(['common_settings' => [OtherLocationStockService::SETTING => 1]]);
        DB::table('business_locations')->insert([
            ['id' => 1, 'business_id' => 1, 'name' => 'Sucursal 1', 'is_active' => 1],
            ['id' => 2, 'business_id' => 1, 'name' => 'Sucursal 2', 'is_active' => 1],
            ['id' => 3, 'business_id' => 1, 'name' => 'Sucursal 3', 'is_active' => 1],
            ['id' => 4, 'business_id' => 1, 'name' => 'Cerrada', 'is_active' => 0],
            ['id' => 9, 'business_id' => 2, 'name' => 'Ajena', 'is_active' => 1],
        ]);
        foreach ([1, 2, 3, 4, 9] as $id) {
            Permission::create(['name' => 'location.'.$id, 'guard_name' => 'web']);
        }
        Permission::create(['name' => 'access_all_locations', 'guard_name' => 'web']);
        // Variación 10: stock en todas las sucursales; variación 11 sin stock en otras.
        DB::table('variation_location_details')->insert([
            ['variation_id' => 10, 'location_id' => 1, 'qty_available' => 6],
            ['variation_id' => 10, 'location_id' => 2, 'qty_available' => 5],
            ['variation_id' => 10, 'location_id' => 3, 'qty_available' => 7],
            ['variation_id' => 10, 'location_id' => 4, 'qty_available' => 8],
            ['variation_id' => 10, 'location_id' => 9, 'qty_available' => 9],
            ['variation_id' => 11, 'location_id' => 2, 'qty_available' => 0],
        ]);
        $this->service = app(OtherLocationStockService::class);
    }

    private function user(array $permissions = [], int $business = 1): User
    {
        $user = new User;
        $user->forceFill(['business_id' => $business, 'username' => 'u'.uniqid()])->save();
        foreach ($permissions as $p) {
            Permission::findOrCreate($p, 'web');
        }
        if ($permissions) {
            $user->givePermissionTo($permissions);
        }

        return $user->fresh();
    }

    private function items(): \Illuminate\Support\Collection
    {
        return collect([
            (object) ['variation_id' => 10, 'enable_stock' => 1],
            (object) ['variation_id' => 11, 'enable_stock' => 1],
            (object) ['variation_id' => 10, 'enable_stock' => 0],
        ]);
    }

    private function request(array $data): Request
    {
        return Request::create('/users', 'POST', $data);
    }

    public function test_stock_view_permission_shows_stock_but_does_not_grant_location_access(): void
    {
        $user = $this->user(['location.1', 'stock_view.2']);

        $this->assertSame([1, 2], $this->service->viewableLocationIds($user, 1));
        // Solo consulta: no puede operar/vender en la sucursal 2.
        $this->assertSame([1], $user->permitted_locations(1));
        $this->actingAs($user);
        $this->assertFalse(User::can_access_this_location(2, 1));
        $this->assertTrue(User::can_access_this_location(1, 1));

        $items = $this->items();
        $this->service->annotate($user, 1, 1, $items);
        $this->assertSame([['location_id' => 2, 'name' => 'Sucursal 2', 'qty' => 5.0]], $items[0]->other_locations_stock);
        $this->assertSame([], $items[1]->other_locations_stock, 'qty 0 no se muestra');
        $this->assertSame([], $items[2]->other_locations_stock, 'productos sin control de stock');
    }

    public function test_without_stock_view_permission_sees_nothing_extra(): void
    {
        $user = $this->user(['location.1']);
        $items = $this->items();
        $this->service->annotate($user, 1, 1, $items);
        $this->assertSame([], $items[0]->other_locations_stock);
    }

    public function test_operating_locations_are_visible_and_current_is_excluded(): void
    {
        $user = $this->user(['location.1', 'location.3']);
        $items = $this->items();
        $this->service->annotate($user, 1, 3, $items);
        $this->assertSame([1], array_column($items[0]->other_locations_stock, 'location_id'));
    }

    public function test_all_grants_exclude_inactive_and_foreign_locations(): void
    {
        foreach ([['location.1', 'stock_view.all'], ['access_all_locations']] as $perms) {
            $user = $this->user($perms);
            $this->assertSame([1, 2, 3], $this->service->viewableLocationIds($user, 1));
        }
        $admin = $this->user();
        Role::create(['name' => 'Admin#1', 'guard_name' => 'web', 'business_id' => 1]);
        $admin->assignRole('Admin#1');
        $this->assertSame([1, 2, 3], $this->service->viewableLocationIds($admin->fresh(), 1));

        // Permiso de otra empresa (sucursal 9) no se cuela.
        $user = $this->user(['location.1', 'stock_view.9', 'stock_view.4']);
        $this->assertSame([1], $this->service->viewableLocationIds($user, 1));
    }

    public function test_feature_switch_off_returns_items_untouched(): void
    {
        Business::find(1)->update(['common_settings' => [OtherLocationStockService::SETTING => 0]]);
        $user = $this->user(['location.1', 'stock_view.all']);
        $items = $this->items();
        $this->service->annotate($user, 1, 1, $items);
        $this->assertFalse(property_exists($items[0], 'other_locations_stock'));
    }

    public function test_sync_from_request_grants_revokes_and_keeps_location_permissions(): void
    {
        $user = $this->user(['location.1', 'stock_view.3']);

        // Sin la sección del formulario no toca nada (otros flujos de alta/edición).
        $this->service->syncFromRequest($user, $this->request(['stock_view_locations' => [2]]), 1);
        $this->assertSame(['location.1', 'stock_view.3'], $user->fresh()->getDirectPermissions()->pluck('name')->sort()->values()->all());

        $this->service->syncFromRequest($user, $this->request(['stock_view_submitted' => 1, 'stock_view_locations' => [2, 9]]), 1);
        $this->assertSame(['location.1', 'stock_view.2'], $user->fresh()->getDirectPermissions()->pluck('name')->sort()->values()->all());

        $this->service->syncFromRequest($user, $this->request(['stock_view_submitted' => 1, 'stock_view_all' => 1, 'stock_view_locations' => [2]]), 1);
        $this->assertSame(['location.1', 'stock_view.all'], $user->fresh()->getDirectPermissions()->pluck('name')->sort()->values()->all());

        $this->service->syncFromRequest($user, $this->request(['stock_view_submitted' => 1]), 1);
        $this->assertSame(['location.1'], $user->fresh()->getDirectPermissions()->pluck('name')->sort()->values()->all());
        $this->assertSame(['all' => false, 'locations' => []], $this->service->directGrants($user->fresh()));
    }
}
