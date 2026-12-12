<?php
namespace Modules\ProductOcr\Http\Controllers;

use App\Models\System;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class InstallController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()?->can('manage_modules'), 403);
        abort_if(System::getProperty('productocr_version'), 404);
        $action_url = action([self::class, 'install']);
        return view('install.install-module', compact('action_url'))->with('module_title', 'OCR de productos');
    }

    public function install()
    {
        abort_unless(auth()->user()?->can('manage_modules'), 403);
        // Licencia Bytahex: el módulo debe estar incluido (en SaaS decide la suscripción).
        if (! app(\App\Services\Licensing\LicenseManager::class)->hasModule('productocr')) {
            return redirect()->back()->with('status', ['success' => 0, 'msg' => __('El módulo no está incluido en la licencia Bytahex de esta instalación.')]);
        }

        $this->ensurePermissions();
        System::addProperty('productocr_version', config('productocr.module_version'));
        return redirect()->action('\App\Http\Controllers\Install\ModulesController@index')->with('status', ['success' => 1, 'msg' => 'OCR de productos instalado.']);
    }

    public function update()
    {
        abort_unless(auth()->user()?->can('manage_modules'), 403);
        $this->ensurePermissions();
        System::setProperty('productocr_version', config('productocr.module_version'));
        return redirect()->action('\App\Http\Controllers\Install\ModulesController@index')->with('status', ['success' => 1, 'msg' => 'OCR de productos actualizado.']);
    }

    public function uninstall()
    {
        abort_unless(auth()->user()?->can('manage_modules'), 403);
        System::removeProperty('productocr_version');
        return redirect()->back()->with('status', ['success' => 1, 'msg' => 'OCR de productos desinstalado.']);
    }

    /**
     * Crea el permiso del módulo para que aparezca en el editor de roles. Solo
     * la primera vez se asigna a los roles que podían usar el OCR hasta ahora
     * (los que crean productos), para no deshacer cambios posteriores del admin.
     */
    private function ensurePermissions(): void
    {
        $existed = Permission::where('name', 'productocr.use')->where('guard_name', 'web')->exists();
        $permission = Permission::findOrCreate('productocr.use', 'web');

        if (! $existed) {
            $legacyId = DB::table('permissions')->where('name', 'product.create')->value('id');
            if ($legacyId) {
                foreach (DB::table('role_has_permissions')->where('permission_id', $legacyId)->pluck('role_id') as $roleId) {
                    DB::table('role_has_permissions')->insertOrIgnore(['permission_id' => $permission->id, 'role_id' => $roleId]);
                }
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
