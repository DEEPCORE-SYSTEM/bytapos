<?php

namespace Modules\Facturacion\Providers;

use App\Contracts\AdminMenuContributor;
use Illuminate\Support\ServiceProvider;
use Modules\Facturacion\Http\Controllers\DataController;

class FacturacionServiceProvider extends ServiceProvider
{
    protected $defer = false;

    public function boot()
    {
        $this->publishes([
            __DIR__.'/../Config/config.php' => config_path('facturacion.php'),
        ], 'config');

        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'facturacion');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->loadRoutesFrom(__DIR__.'/../Http/routes.php');
    }

    public function register()
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/config.php', 'facturacion');
        $this->app->tag([DataController::class], AdminMenuContributor::TAG);
    }
}
