<?php

namespace Modules\Facturacion\Http\Controllers;

use App\Models\System;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Throwable;

class InstallController extends Controller
{
    public function __construct()
    {
        $this->module_name = 'facturacion';
        $this->appVersion = config('facturacion.module_version');
    }

    public function index()
    {
        abort_unless(auth()->user()?->can('superadmin'), 403);

        $action_url = action([self::class, 'install']);

        return view('install.install-module', compact('action_url'))->with('module_title', 'Facturación');
    }

    public function install()
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        // Licencia Bytahex: el módulo debe estar incluido (en SaaS decide la suscripción).
        if (! app(\App\Services\Licensing\LicenseManager::class)->hasModule('facturacion')) {
            return redirect()->back()->with('status', ['success' => 0, 'msg' => __('El módulo no está incluido en la licencia Bytahex de esta instalación.')]);
        }

        if (! defined('STDIN')) {
            define('STDIN', fopen('php://stdin', 'r'));
        }

        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '512M');

        Artisan::call('config:clear');

        $is_installed = System::getProperty($this->module_name.'_version');

        if (empty($is_installed)) {
            $this->configureDatabaseEngine();
            Artisan::call('module:migrate', ['module' => 'Facturacion']);
            System::addProperty($this->module_name.'_version', $this->appVersion);
        }

        $output = [
            'success' => 1,
            'msg' => 'Modulo Facturacion instalado correctamente.',
        ];

        return redirect()
            ->action('\App\Http\Controllers\Install\ModulesController@index')
            ->with('status', $output);
    }

    public function update()
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            ini_set('max_execution_time', 0);
            ini_set('memory_limit', '512M');

            Artisan::call('config:clear');

            $this->configureDatabaseEngine();
            Artisan::call('module:migrate', ['module' => 'Facturacion']);
            System::setProperty($this->module_name.'_version', $this->appVersion);

            $output = [
                'success' => 1,
                'msg' => 'Modulo Facturacion actualizado a la version '.$this->appVersion,
            ];

            return redirect()
                ->action('\App\Http\Controllers\Install\ModulesController@index')
                ->with('status', $output);
        } catch (Throwable $e) {
            report($e);

            $output = [
                'success' => 0,
                'msg' => 'No se pudo actualizar Facturación. Revise el registro del servidor; no se cambió la versión del módulo.',
            ];

            return redirect()
                ->action('\App\Http\Controllers\Install\ModulesController@index')
                ->with('status', $output);
        }
    }

    public function uninstall()
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            System::removeProperty($this->module_name.'_version');

            $output = ['success' => true, 'msg' => 'Modulo desinstalado.'];
        } catch (\Exception $e) {
            report($e);
            $output = [
                'success' => false,
                'msg' => 'No se pudo desinstalar el módulo. Revise el registro del servidor.',
            ];
        }

        return redirect()->back()->with(['status' => $output]);
    }

    private function configureDatabaseEngine(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('SET default_storage_engine=INNODB;');
        }
    }
}
