<?php

namespace Modules\WhatsApp\Http\Controllers;

use App\Models\System;
use Composer\Semver\Comparator;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class InstallController extends Controller
{
    protected string $moduleName = 'whatsapp';

    protected string $appVersion;

    public function __construct()
    {
        $this->appVersion = (string) config('whatsapp.module_version');
    }

    public function index()
    {
        abort_unless(auth()->user()->can('superadmin'), 403, 'Unauthorized action.');

        $this->installSettings();

        abort_unless(empty(System::getProperty($this->moduleName.'_version')), 404);

        $action_url = action([self::class, 'install']);

        return view('install.install-module')->with('module_title', 'WhatsApp')->with(compact('action_url'));
    }

    public function install()
    {
        abort_unless(auth()->user()->can('superadmin'), 403, 'Unauthorized action.');

        // Licencia Bytahex: el módulo debe estar incluido (en SaaS decide la suscripción).
        if (! app(\App\Services\Licensing\LicenseManager::class)->hasModule('whatsapp')) {
            return redirect()->back()->with('status', ['success' => 0, 'msg' => __('El módulo no está incluido en la licencia Bytahex de esta instalación.')]);
        }

        try {
            abort_unless(empty(System::getProperty($this->moduleName.'_version')), 404);

            DB::statement('SET default_storage_engine=INNODB;');
            Artisan::call('module:migrate', ['module' => 'WhatsApp', '--force' => true]);
            Artisan::call('module:publish', ['module' => 'WhatsApp']);
            System::addProperty($this->moduleName.'_version', $this->appVersion);

            $output = ['success' => 1, 'msg' => __('whatsapp::lang.installed')];
        } catch (\Exception $e) {
            \Log::emergency('WhatsApp install File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => false, 'msg' => $e->getMessage()];
        }

        return redirect()
            ->action('\\App\\Http\\Controllers\\Install\\ModulesController@index')
            ->with('status', $output);
    }

    public function uninstall()
    {
        abort_unless(auth()->user()->can('superadmin'), 403, 'Unauthorized action.');

        // Los datos (conexión, conversaciones) se conservan.
        System::removeProperty($this->moduleName.'_version');

        return redirect()->back()->with(['status' => ['success' => true, 'msg' => __('lang_v1.success')]]);
    }

    public function update()
    {
        abort_unless(auth()->user()->can('superadmin'), 403, 'Unauthorized action.');

        $installed = System::getProperty($this->moduleName.'_version');
        abort_unless(! empty($installed) && Comparator::greaterThan($this->appVersion, $installed), 404);

        try {
            $this->installSettings();
            DB::statement('SET default_storage_engine=INNODB;');
            Artisan::call('module:migrate', ['module' => 'WhatsApp', '--force' => true]);
            Artisan::call('module:publish', ['module' => 'WhatsApp']);
            System::setProperty($this->moduleName.'_version', $this->appVersion);

            $output = ['success' => 1, 'msg' => __('whatsapp::lang.updated', ['version' => $this->appVersion])];
        } catch (\Exception $e) {
            \Log::emergency('WhatsApp update File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => false, 'msg' => $e->getMessage()];
        }

        return redirect()->back()->with(['status' => $output]);
    }

    private function installSettings(): void
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '512M');
        Artisan::call('config:clear');
        Artisan::call('cache:clear');
    }
}
