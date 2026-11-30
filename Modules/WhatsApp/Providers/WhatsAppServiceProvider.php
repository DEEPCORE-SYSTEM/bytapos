<?php

namespace Modules\WhatsApp\Providers;

use App\Contracts\AdminMenuContributor;
use Illuminate\Support\ServiceProvider;
use Modules\WhatsApp\Http\Controllers\DataController;

class WhatsAppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([\Modules\WhatsApp\Console\RetryQueuedMessages::class]);

            $this->callAfterResolving(\Illuminate\Console\Scheduling\Schedule::class, function ($schedule) {
                $schedule->command('whatsapp:retry-queued')->everyFiveMinutes()->withoutOverlapping();
            });
        }
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
        $this->app->tag([DataController::class], AdminMenuContributor::TAG);
    }

    protected function registerConfig(): void
    {
        $this->publishes([
            __DIR__.'/../Config/config.php' => config_path('whatsapp.php'),
        ], 'config');

        $this->mergeConfigFrom(__DIR__.'/../Config/config.php', 'whatsapp');
    }

    protected function registerViews(): void
    {
        $viewPath = resource_path('views/modules/whatsapp');
        $sourcePath = __DIR__.'/../Resources/views';

        $this->publishes([$sourcePath => $viewPath], 'views');

        $paths = array_filter(
            array_merge(
                array_map(fn ($path) => $path.'/modules/whatsapp', \Config::get('view.paths')),
                [$sourcePath]
            ),
            'is_dir'
        );

        $this->loadViewsFrom($paths, 'whatsapp');
    }

    protected function registerTranslations(): void
    {
        $langPath = resource_path('lang/modules/whatsapp');

        $this->loadTranslationsFrom(is_dir($langPath) ? $langPath : __DIR__.'/../Resources/lang', 'whatsapp');
    }

    public function provides(): array
    {
        return [];
    }
}
