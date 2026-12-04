<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Crea los permisos propios de Facturación Electrónica y se los asigna a los
 * roles que hasta ahora tenían ese acceso mediante permisos generales, para
 * que nadie pierda acceso al actualizar. Los roles Admin no lo necesitan:
 * Gate::before ya les concede todo.
 */
return new class extends Migration
{
    /** Permiso nuevo => permisos antiguos que daban ese acceso. */
    private const LEGACY_MAP = [
        'facturacion.view_all' => ['sell.view', 'direct_sell.view'],
        'facturacion.view_own' => ['view_own_sell_only', 'print_invoice'],
        'facturacion.download' => ['sell.view', 'direct_sell.view', 'view_own_sell_only', 'print_invoice'],
        'facturacion.resend' => ['sell.create'],
        'facturacion.recover_cdr' => ['sell.create'],
        'facturacion.emit_boleta' => ['sell.create'],
        'facturacion.emit_factura' => ['sell.create'],
        'facturacion.settings_emisor' => ['business_settings.access'],
        'facturacion.settings_series' => ['business_settings.access'],
        'facturacion.settings_credentials' => ['business_settings.access'],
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
        Permission::whereIn('name', array_keys(self::LEGACY_MAP))->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
