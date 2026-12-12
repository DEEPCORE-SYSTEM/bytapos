<?php

namespace Modules\SecurityAlerts\Http\Controllers;

use App\Models\System;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Artisan;

class InstallController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()?->can('superadmin'), 403);

        $action_url = action([self::class, 'install']);

        return view('install.install-module', compact('action_url'))->with('module_title', 'Alertas de seguridad');
    }

    public function install()
    {
        return $this->update();
    }

    public function update()
    {
        abort_unless(auth()->user()->can('superadmin'), 403);
        $result = Artisan::call('module:migrate', ['module' => 'SecurityAlerts', '--force' => true]);
        if ($result !== 0) {
            return back()->with('status', ['success' => 0, 'msg' => 'No se pudieron ejecutar las migraciones del módulo.']);
        }
        if (System::getProperty('securityalerts_version')) {
            System::setProperty('securityalerts_version', config('securityalerts.module_version'));
        } else {
            System::addProperty('securityalerts_version', config('securityalerts.module_version'));
        }
        return redirect()->action('\App\Http\Controllers\Install\ModulesController@index')->with('status', ['success' => 1, 'msg' => 'Módulo de alertas instalado.']);
    }

    public function uninstall()
    {
        abort_unless(auth()->user()->can('superadmin'), 403);
        System::removeProperty('securityalerts_version');
        return back()->with('status', ['success' => 1, 'msg' => 'Módulo desactivado; se conservaron sus datos.']);
    }
}
