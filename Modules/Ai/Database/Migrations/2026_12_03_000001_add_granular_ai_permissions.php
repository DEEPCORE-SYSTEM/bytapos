<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos detallados del AI Center. Cada rol recibe los permisos nuevos que
 * equivalen a lo que ya podía hacer, para que nadie pierda acceso al
 * actualizar. ai.manage_settings se reparte en soporte, visión y API keys.
 */
return new class extends Migration
{
    private const OLD = ['ai.view_dashboard', 'ai.manage_settings', 'ai.manage_documents', 'ai.manage_datasets', 'ai.manage_runs'];

    private function legacyMap(): array
    {
        return [
            'ai.view_dashboard' => self::OLD,
            'ai.view_commercial' => ['ai.view_dashboard'],
            'ai.use_lab' => self::OLD,
            'ai.settings_support' => ['ai.manage_settings'],
            'ai.settings_vision' => ['ai.manage_settings'],
            'ai.manage_api_keys' => ['ai.manage_settings'],
            'ai.view_documents' => ['ai.manage_documents'],
            'ai.manage_documents' => [],
            'ai.view_datasets' => ['ai.manage_datasets'],
            'ai.manage_datasets' => [],
            'ai.view_runs' => ['ai.manage_runs'],
            'ai.manage_runs' => [],
            'ai.repair_vision' => ['job_sheet.view_assigned', 'job_sheet.view_all', 'job_sheet.edit'],
        ];
    }

    public function up(): void
    {
        foreach ($this->legacyMap() as $name => $legacy) {
            Permission::findOrCreate($name, 'web');
        }

        foreach ($this->legacyMap() as $name => $legacy) {
            if (empty($legacy)) {
                continue;
            }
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
        Permission::whereIn('name', array_diff(array_keys($this->legacyMap()), self::OLD))->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
