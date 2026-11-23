<?php

namespace Modules\SecurityAlerts\Providers;

use Illuminate\Support\ServiceProvider;
use App\Contracts\AdminMenuContributor;
use Modules\SecurityAlerts\Http\Controllers\DataController;

class SecurityAlertsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'securityalerts');
        $this->loadRoutesFrom(__DIR__.'/../Http/routes.php');
        if ($this->app->runningInConsole()) {
            $this->commands([\Modules\SecurityAlerts\Console\SendAlerts::class]);
        }
    }

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/config.php', 'securityalerts');
        $this->app->tag([DataController::class], AdminMenuContributor::TAG);
    }
}
