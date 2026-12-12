<?php

namespace Modules\Connector\Http\Controllers;

use App\Models\System;
use Composer\Semver\Comparator;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;


class InstallController extends Controller
{
    protected $module_name;

    protected $appVersion;

    public function __construct()
    {
        $this->module_name = 'connector';
        $this->appVersion = config('connector.module_version');
    }

    /**
     * Install
     *
     * @return Response
     */
    public function index()
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '512M');

        // clear cache & config file
        config(['app.debug' => true]);
        Artisan::call('config:clear');

        // Check if Connector is installed or not.
        $is_installed = System::getProperty($this->module_name . '_version');
        if (! empty($is_installed)) {
            abort(404);
        }

        $action_url = action('\Modules\Connector\Http\Controllers\InstallController@install');

        return view('install.install-module')->with('module_title', 'Connector')
            ->with(compact('action_url'));
    }

    /**
     * Installing Connector Module
     */
    public function install()
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        // Licencia Bytahex: el módulo debe estar incluido (en SaaS decide la suscripción).
        if (! app(\App\Services\Licensing\LicenseManager::class)->hasModule('connector')) {
            return redirect()->back()->with('status', ['success' => 0, 'msg' => __('El módulo no está incluido en la licencia Bytahex de esta instalación.')]);
        }

        try {
            // Define STDIN if not defined (for web context)
            if (!defined('STDIN')) {
                define('STDIN', fopen('php://stdin', 'r'));
            }

            DB::beginTransaction();

            $is_installed = System::getProperty($this->module_name . '_version');
            if (! empty($is_installed)) {
                abort(404);
            }

            DB::statement('SET default_storage_engine=INNODB;');
            Artisan::call('module:migrate', ['module' => 'Connector']);
            Artisan::call('module:publish', ['module' => 'Connector']);
            System::addProperty($this->module_name . '_version', $this->appVersion);

            Artisan::call('passport:install', ['--force' => true]);
            try {
                Artisan::call('apidoc:generate');
            } catch (\Exception $e) {
                Log::info('apidoc:generate command not available: ' . $e->getMessage());
            }

            DB::commit();

            $output = [
                'success' => 1,
                'msg' => 'Connector module installed succesfully',
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());

            $output = [
                'success' => false,
                'msg' => $e->getMessage(),
            ];
        }

        return redirect()
            ->action('\App\Http\Controllers\Install\ModulesController@index')
            ->with('status', $output);
    }

    /**
     * Uninstall
     *
     * @return Response
     */
    public function uninstall()
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            System::removeProperty($this->module_name . '_version');

            $output = [
                'success' => true,
                'msg' => __('lang_v1.success'),
            ];
        } catch (\Exception $e) {
            $output = [
                'success' => false,
                'msg' => $e->getMessage(),
            ];
        }

        return redirect()->back()->with(['status' => $output]);
    }

    /**
     * update module
     *
     * @return Response
     */
    public function update()
    {
        // Check if connector_version is same as appVersion then 404
        // If appVersion > connector_version - run update script.
        // Else there is some problem.
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            DB::beginTransaction();
            ini_set('max_execution_time', 0);
            ini_set('memory_limit', '512M');

            $connector_version = System::getProperty($this->module_name . '_version');

            if (Comparator::greaterThan($this->appVersion, $connector_version)) {
                ini_set('max_execution_time', 0);
                ini_set('memory_limit', '512M');

                // clear cache & config file
                config(['app.debug' => true]);
                Artisan::call('config:clear');
                Artisan::call('cache:clear');

                DB::statement('SET default_storage_engine=INNODB;');
                Artisan::call('module:migrate', ['module' => 'Connector']);
                Artisan::call('module:publish', ['module' => 'Connector']);
                System::setProperty($this->module_name . '_version', $this->appVersion);

                // Ejecutar apidoc:generate si existe
                try {
                    Artisan::call('apidoc:generate');
                } catch (\Exception $e) {
                    // Si el comando no existe, continuar sin error
                    Log::info('apidoc:generate command not available: ' . $e->getMessage());
                }
            } else {
                abort(404);
            }

            DB::commit();

            $output = [
                'success' => 1,
                'msg' => 'Connector module updated Succesfully to version ' . $this->appVersion . ' !!',
            ];

            return redirect()->back()->with(['status' => $output]);
        } catch (Exception $e) {
            DB::rollBack();
            exit($e->getMessage());
        }
    }
}
