<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ModuleInstallationFlowTest extends TestCase
{
    public function test_previously_direct_installers_only_show_confirmation_on_get(): void
    {
        $user = new class {
            public function can($permission): bool { return $permission === 'superadmin'; }
        };
        Auth::shouldReceive('user')->andReturn($user);
        Artisan::shouldReceive('call')->never();

        foreach (['Facturacion', 'Essentials', 'Superadmin', 'SecurityAlerts'] as $module) {
            $class = "Modules\\{$module}\\Http\\Controllers\\InstallController";
            $view = app($class)->index();
            $this->assertSame('install.install-module', $view->name());
            $this->assertNotEmpty($view->getData()['module_title']);
            $this->assertSame(action([$class, 'install']), $view->getData()['action_url']);
        }
    }

    public function test_every_module_has_separate_confirmation_and_post_install_routes(): void
    {
        foreach (['Ai', 'Connector', 'Ecommerce', 'Essentials', 'Facturacion', 'Manufacturing', 'ProductCatalogue', 'ProductOcr', 'Project', 'Repair', 'SecurityAlerts', 'Superadmin', 'WhatsApp'] as $module) {
            $class = "Modules\\{$module}\\Http\\Controllers\\InstallController";
            $form = Route::getRoutes()->getByAction($class.'@index');
            $install = Route::getRoutes()->getByAction($class.'@install');
            $this->assertNotNull($form, $module);
            $this->assertNotNull($install, $module);
            $this->assertContains('GET', $form->methods(), $module);
            $this->assertSame(['POST'], $install->methods(), $module);
            $this->assertContains('web', $install->gatherMiddleware(), $module);
        }
    }
}
