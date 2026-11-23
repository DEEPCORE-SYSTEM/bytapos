<?php

namespace Modules\Ai\Providers;

use App\Contracts\AdminMenuContributor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\ServiceProvider;
use Modules\Ai\Http\Controllers\DataController;

class AiServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->registerFactories();
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    }

    public function register()
    {
        $this->app->register(RouteServiceProvider::class);
        $this->app->tag([DataController::class], AdminMenuContributor::TAG);
    }

    protected function registerConfig()
    {
        $this->publishes([
            __DIR__.'/../Config/config.php' => config_path('ai.php'),
        ], 'config');

        $this->mergeConfigFrom(__DIR__.'/../Config/config.php', 'ai');
    }

    protected function registerViews()
    {
        $viewPath = resource_path('views/modules/ai');
        $sourcePath = __DIR__.'/../Resources/views';

        if (is_dir($sourcePath)) {
            $this->publishes([
                $sourcePath => $viewPath,
            ], 'views');
        }

        $paths = array_filter(
            array_merge(
                array_map(function ($path) {
                    return $path.'/modules/ai';
                }, \Config::get('view.paths')),
                [$sourcePath]
            ),
            'is_dir'
        );

        if (! empty($paths)) {
            $this->loadViewsFrom($paths, 'ai');
        }
    }

    protected function registerTranslations()
    {
        $langPath = resource_path('lang/modules/ai');

        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, 'ai');
        } else {
            $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'ai');
        }
    }

    protected function registerFactories()
    {
        if (! app()->environment('production')) {
            Factory::guessFactoryNamesUsing(function ($modelName) {
                return 'Modules\\Ai\\Database\\Factories\\'.class_basename($modelName).'Factory';
            });
        }
    }

    public function provides()
    {
        return [];
    }
}
