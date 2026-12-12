<?php

namespace Modules\Ai\Http\Controllers;

use App\Models\System;
use Composer\Semver\Comparator;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class InstallController extends Controller
{
    protected $moduleName;

    protected $appVersion;

    public function __construct()
    {
        $this->moduleName = 'ai';
        $this->appVersion = config('ai.module_version');
    }

    public function index()
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '512M');

        $this->installSettings();

        $isInstalled = System::getProperty($this->moduleName . '_version');
        if (! empty($isInstalled)) {
            abort(404);
        }

        $action_url = action('\\Modules\\Ai\\Http\\Controllers\\InstallController@install');

        return view('install.install-module')->with('module_title', 'Inteligencia artificial')->with(compact('action_url'));
    }

    public function install()
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        // Licencia Bytahex: el módulo debe estar incluido (en SaaS decide la suscripción).
        if (! app(\App\Services\Licensing\LicenseManager::class)->hasModule('ai')) {
            return redirect()->back()->with('status', ['success' => 0, 'msg' => __('El módulo no está incluido en la licencia Bytahex de esta instalación.')]);
        }

        try {
            if (! defined('STDIN')) {
                define('STDIN', fopen('php://stdin', 'r'));
            }

            DB::beginTransaction();

            $isInstalled = System::getProperty($this->moduleName . '_version');
            if (! empty($isInstalled)) {
                abort(404);
            }

            DB::statement('SET default_storage_engine=INNODB;');
            Artisan::call('module:migrate', ['module' => 'Ai']);
            Artisan::call('module:publish', ['module' => 'Ai']);
            System::addProperty($this->moduleName . '_version', $this->appVersion);

            DB::commit();

            $output = ['success' => 1, 'msg' => 'AI module installed successfully'];
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());
            $output = ['success' => false, 'msg' => $e->getMessage()];
        }

        return redirect()
            ->action('\\App\\Http\\Controllers\\Install\\ModulesController@index')
            ->with('status', $output);
    }

    public function uninstall()
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            System::removeProperty($this->moduleName . '_version');
            $output = ['success' => true, 'msg' => __('lang_v1.success')];
        } catch (\Exception $e) {
            $output = ['success' => false, 'msg' => $e->getMessage()];
        }

        return redirect()->back()->with(['status' => $output]);
    }

    public function update()
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            DB::beginTransaction();

            ini_set('max_execution_time', 0);
            ini_set('memory_limit', '512M');

            $installedVersion = System::getProperty($this->moduleName . '_version');
            if (! Comparator::greaterThan($this->appVersion, $installedVersion)) {
                abort(404);
            }

            $this->installSettings();

            DB::statement('SET default_storage_engine=INNODB;');
            Artisan::call('module:migrate', ['module' => 'Ai']);
            Artisan::call('module:publish', ['module' => 'Ai']);
            System::addProperty($this->moduleName . '_version', $this->appVersion);

            DB::commit();

            return redirect()->back()->with(['status' => [
                'success' => 1,
                'msg' => 'AI module updated successfully to version ' . $this->appVersion,
            ]]);
        } catch (\Exception $e) {
            DB::rollBack();
            exit($e->getMessage());
        }
    }

    private function installSettings()
    {
        config(['app.debug' => true]);
        Artisan::call('config:clear');
        Artisan::call('cache:clear');
    }
}
