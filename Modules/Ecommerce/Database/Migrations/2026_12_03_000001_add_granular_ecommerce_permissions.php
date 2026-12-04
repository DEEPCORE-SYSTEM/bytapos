<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos detallados de Ecommerce.
 *
 * Solo heredan acceso los roles que ya tenían permisos propios del módulo
 * (ecommerce.manage_store / view_orders / update_orders). El acceso que antes
 * se obtenía con permisos de ventas o de configuración general era una fuga y
 * no se traslada. Los roles Admin no lo necesitan: Gate::before les concede todo.
 */
return new class extends Migration
{
    private const LEGACY_MAP = [
        'ecommerce.view_dashboard' => ['ecommerce.manage_store', 'ecommerce.view_orders', 'ecommerce.update_orders'],
        'ecommerce.settings_general' => ['ecommerce.manage_store'],
        'ecommerce.settings_design' => ['ecommerce.manage_store'],
        'ecommerce.settings_commercial' => ['ecommerce.manage_store'],
        'ecommerce.settings_payment' => ['ecommerce.manage_store'],
        'ecommerce.settings_contact' => ['ecommerce.manage_store'],
        'ecommerce.view_orders' => ['ecommerce.update_orders'],
        'ecommerce.view_all_locations' => ['ecommerce.view_orders', 'ecommerce.update_orders'],
        'ecommerce.update_order_status' => ['ecommerce.update_orders'],
        'ecommerce.batch_update_status' => ['ecommerce.update_orders'],
        'ecommerce.cancel_orders' => ['ecommerce.update_orders'],
        'ecommerce.view_payment_proof' => ['ecommerce.view_orders', 'ecommerce.update_orders'],
        'ecommerce.approve_payments' => ['ecommerce.update_orders'],
    ];

    public function up(): void
    {
        foreach (array_keys(self::LEGACY_MAP) as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (self::LEGACY_MAP as $name => $legacy) {
            $permissionId = DB::table('permissions')->where('name', $name)->where('guard_name', 'web')->value('id');
            $legacyIds = DB::table('permissions')->whereIn('name', $legacy)->pluck('id');
            if ($legacyIds->isEmpty()) {
                continue;
            }

            $roleIds = DB::table('role_has_permissions')
                ->whereIn('permission_id', $legacyIds)
                ->distinct()
                ->pluck('role_id');

            foreach ($roleIds as $roleId) {
                DB::table('role_has_permissions')->insertOrIgnore([
                    'permission_id' => $permissionId,
                    'role_id' => $roleId,
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // ecommerce.view_orders ya existía antes de esta migración: se conserva.
        Permission::whereIn('name', array_diff(array_keys(self::LEGACY_MAP), ['ecommerce.view_orders']))->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
