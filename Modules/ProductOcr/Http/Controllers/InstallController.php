<?php
namespace Modules\ProductOcr\Http\Controllers;

use App\Models\System;
use Illuminate\Routing\Controller;

class InstallController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()?->can('manage_modules'), 403);
        abort_if(System::getProperty('productocr_version'), 404);
        $action_url = action([self::class, 'install']);
        return view('install.install-module', compact('action_url'));
    }

    public function install()
    {
        abort_unless(auth()->user()?->can('manage_modules'), 403);
        // Licencia Bytahex: el módulo debe estar incluido (en SaaS decide la suscripción).
        if (! app(\App\Services\Licensing\LicenseManager::class)->hasModule('productocr')) {
            return redirect()->back()->with('status', ['success' => 0, 'msg' => __('El módulo no está incluido en la licencia Bytahex de esta instalación.')]);
        }

        System::addProperty('productocr_version', config('productocr.module_version'));
        return redirect()->action('\App\Http\Controllers\Install\ModulesController@index')->with('status', ['success' => 1, 'msg' => 'OCR de productos instalado.']);
    }

    public function update()
    {
        abort_unless(auth()->user()?->can('manage_modules'), 403);
        System::setProperty('productocr_version', config('productocr.module_version'));
        return redirect()->action('\App\Http\Controllers\Install\ModulesController@index')->with('status', ['success' => 1, 'msg' => 'OCR de productos actualizado.']);
    }

    public function uninstall()
    {
        abort_unless(auth()->user()?->can('manage_modules'), 403);
        System::removeProperty('productocr_version');
        return redirect()->back()->with('status', ['success' => 1, 'msg' => 'OCR de productos desinstalado.']);
    }
}
