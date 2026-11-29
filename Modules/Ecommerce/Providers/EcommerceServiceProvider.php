<?php

namespace Modules\Ecommerce\Providers;

use App\Contracts\AdminMenuContributor;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Modules\Ecommerce\Http\Controllers\DataController;

class EcommerceServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->registerFactories();
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->publishAssets();
        $this->registerRateLimiters();
    }

    /**
     * Límites de la tienda: altos (un cliente normal nunca los alcanza) y con un
     * contador independiente por acción. Se cuenta por cliente si inició sesión,
     * o por IP si no. Las contraseñas incorrectas se limitan aparte en
     * StorefrontController::login (solo cuentan los fallos).
     */
    protected function registerRateLimiters(): void
    {
        $limits = [
            'shop-cart' => 300,    // agregar / cambiar / quitar del carrito
            'shop-quote' => 30,    // solicitar cotización
            'shop-auth' => 30,     // login, registro y recuperación de contraseña (respaldo)
            'shop-account' => 60,  // comprobantes de pago
        ];

        foreach ($limits as $name => $perMinute) {
            RateLimiter::for($name, function (Request $request) use ($perMinute) {
                $customerId = Auth::guard('customer')->id();
                $key = ($customerId ? 'customer:'.$customerId : 'ip:'.$request->ip()).'|'.$request->route('business_id');

                return Limit::perMinute($perMinute)->by($key)->response(function (Request $request, array $headers) {
                    $seconds = (int) ($headers['Retry-After'] ?? 60);
                    $message = "Demasiadas solicitudes seguidas. Espera {$seconds} segundos y vuelve a intentarlo.";

                    if ($request->expectsJson()) {
                        return response()->json(['status' => 'error', 'message' => $message], 429, $headers);
                    }

                    return redirect()->back()->withInput($request->except(['password', 'password_confirmation', 'current_password', 'new_password', 'new_password_confirmation']))
                        ->with('status', ['success' => 0, 'msg' => $message]);
                });
            });
        }
    }

    public function register()
    {
        $this->app->register(RouteServiceProvider::class);
        $this->app->tag([DataController::class], AdminMenuContributor::TAG);
    }

    protected function registerConfig()
    {
        $this->publishes([
            __DIR__.'/../Config/config.php' => config_path('ecommerce.php'),
        ], 'config');

        $this->mergeConfigFrom(__DIR__.'/../Config/config.php', 'ecommerce');
    }

    protected function publishAssets()
    {
        // Maps underscore-prefixed partials to their public names (without underscore)
        $staticCssAssets = [
            __DIR__.'/../Resources/assets/css/_variables.css' => public_path('modules/ecommerce/css/variables.css'),
            __DIR__.'/../Resources/assets/css/_utilities.css' => public_path('modules/ecommerce/css/utilities.css'),
        ];

        $this->publishes($staticCssAssets, 'ecommerce-assets');

        // Auto-publish in non-production if files are missing (dev convenience)
        if (! app()->environment('production')) {
            foreach ($staticCssAssets as $source => $destination) {
                if (! file_exists($destination) && file_exists($source)) {
                    @mkdir(dirname($destination), 0775, true);
                    @copy($source, $destination);
                }
            }
        }
    }

    public function registerViews()
    {
        $viewPath = resource_path('views/modules/ecommerce');
        $sourcePath = __DIR__.'/../Resources/views';

        if (is_dir($sourcePath)) {
            $this->publishes([
                $sourcePath => $viewPath,
            ], 'views');
        }

        $paths = array_filter(
            array_merge(array_map(function ($path) {
                return $path.'/modules/ecommerce';
            }, \Config::get('view.paths')), [$sourcePath]),
            'is_dir'
        );

        if (! empty($paths)) {
            $this->loadViewsFrom($paths, 'ecommerce');
        }
    }

    public function registerTranslations()
    {
        $langPath = resource_path('lang/modules/ecommerce');

        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, 'ecommerce');
        } else {
            $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'ecommerce');
        }
    }

    public function registerFactories()
    {
        if (! app()->environment('production')) {
            Factory::guessFactoryNamesUsing(function ($modelName) {
                return 'Modules\\Ecommerce\\Database\\Factories\\'.class_basename($modelName).'Factory';
            });
        }
    }

    public function provides()
    {
        return [];
    }
}
