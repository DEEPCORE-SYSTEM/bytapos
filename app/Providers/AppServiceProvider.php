<?php

namespace App\Providers;

use App\Models\System;
use App\Utils\ModuleUtil;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function boot()
    {
        // Política de contraseñas unificada para todo el sistema.
        // Se aplica en cada punto de creación/cambio de contraseña vía Password::defaults().
        Password::defaults(function () {
            return Password::min(8)->mixedCase()->numbers()->symbols();
        });

        $url = parse_url(config('app.url'));

        if ($url['scheme'] == 'https') {
            URL::forceScheme('https');
        }

        if (request()->has('lang')) {
            App::setLocale(request()->get('lang'));
        }

        Blade::withoutDoubleEncoding(); // Evita la doble codificación en Blade

        Paginator::useBootstrapFive(); // Para que la paginación use Bootstrap 5

        $asset_v = config('constants.asset_version', 1);
        View::share('asset_v', $asset_v);

        View::composer(
            ['*'],
            function ($view) {
                $enabled_modules = ! empty(session('business.enabled_modules')) ? session('business.enabled_modules') : [];

                $__is_pusher_enabled = isPusherEnabled();

                if (! Auth::check()) {
                    $__is_pusher_enabled = false;
                }

                $view->with('enabled_modules', $enabled_modules);
                $view->with('__is_pusher_enabled', $__is_pusher_enabled);
            }
        );

        View::composer(
            ['layouts.app'],
            function ($view) {
                $additional_views = [];
                $additional_html = '';
                $__system_settings = [];

                if ($this->canLoadSystemSettings()) {
                    $keys = ['additional_js', 'additional_css'];
                    $__system_settings = System::getProperties($keys, true);

                    $moduleUtil = new ModuleUtil;
                    $module_additional_script = $moduleUtil->getModuleData('get_additional_script');
                    foreach ($module_additional_script as $key => $value) {
                        if (! empty($value['additional_js'])) {
                            if (isset($__system_settings['additional_js'])) {
                                $__system_settings['additional_js'] .= $value['additional_js'];
                            } else {
                                $__system_settings['additional_js'] = $value['additional_js'];
                            }

                        }
                        if (! empty($value['additional_css'])) {
                            if (isset($__system_settings['additional_css'])) {
                                $__system_settings['additional_css'] .= $value['additional_css'];
                            } else {
                                $__system_settings['additional_css'] = $value['additional_css'];
                            }
                        }
                        if (! empty($value['additional_html'])) {
                            $additional_html .= $value['additional_html'];
                        }
                        if (! empty($value['additional_views'])) {
                            $additional_views = array_merge($additional_views, $value['additional_views']);
                        }
                    }
                }

                $view->with('__additional_views', $additional_views);
                $view->with('__additional_html', $additional_html);
                $view->with('__system_settings', $__system_settings);
            }
        );

        Schema::defaultStringLength(191);

        Blade::directive('num_format', function ($expression) {
            return "number_format($expression, config('constants.currency_precision', 2), session('currency')['decimal_separator'], session('currency')['thousand_separator'])";
        });

        Blade::directive('format_quantity', function ($expression) {
            return "number_format($expression, config('constants.quantity_precision', 2), session('currency')['decimal_separator'], session('currency')['thousand_separator'])";
        });

        Blade::directive('transaction_status', function ($status) {
            return "<?php if($status == 'ordered'){
                echo 'text-bg-info';
            }elseif($status == 'pending'){
                echo 'text-bg-danger';
            }elseif ($status == 'received') {
                echo 'text-bg-success';
            }?>";
        });

        Blade::directive('payment_status', function ($status) {
            return "<?php if($status == 'partial'){
                echo 'text-bg-info';
            }elseif($status == 'due'){
                echo 'text-bg-warning';
            }elseif ($status == 'paid') {
                echo 'text-bg-success';
            }elseif ($status == 'overdue') {
                echo 'text-bg-danger';
            }elseif ($status == 'partial-overdue') {
                echo 'text-bg-danger';
            }?>";
        });

        Blade::directive('show_tooltip', function ($message) {
            return "<?php
                if(session('business.enable_tooltip')){
                    echo '<i class=\"fa fa-info-circle text-info hover-q d-print-none \" aria-hidden=\"true\" 
                    data-bs-container=\"body\" data-bs-toggle=\"popover\" data-bs-placement=\"auto\" 
                    data-bs-content=\"' . $message . '\" data-bs-html=\"true\" data-bs-trigger=\"hover\" 
                    data-bs-container=\"body\" data-bs-toggle=\"popover\" data-bs-placement=\"auto\" 
                    data-content=\"' . $message . '\" data-html=\"true\" data-trigger=\"hover\"></i>';
                }
                ?>";
        });

        Blade::directive('format_date', function ($date) {
            if (! empty($date)) {
                return "Carbon::createFromTimestamp(strtotime($date))->format(session('business.date_format'))";
            } else {
                return null;
            }
        });

        Blade::directive('format_time', function ($date) {
            if (! empty($date)) {
                $time_format = 'h:i A';
                if (session('business.time_format') == 24) {
                    $time_format = 'H:i';
                }

                return "Carbon::createFromTimestamp(strtotime($date))->format('$time_format')";
            } else {
                return null;
            }
        });

        Blade::directive('format_datetime', function ($date) {
            if (! empty($date)) {
                $time_format = 'h:i A';
                if (session('business.time_format') == 24) {
                    $time_format = 'H:i';
                }

                return "Carbon::createFromTimestamp(strtotime($date))->format(session('business.date_format') . ' ' . '$time_format')";
            } else {
                return null;
            }
        });

        Blade::directive('format_currency', function ($number) {
            return '<?php 
            $formated_number = "";
            if (session("business.currency_symbol_placement") == "before") {
                $formated_number .= session("currency")["symbol"] . " ";
            } 
            $formated_number .= number_format((float) '.$number.', config("constants.currency_precision", 2) , session("currency")["decimal_separator"], session("currency")["thousand_separator"]);

            if (session("business.currency_symbol_placement") == "after") {
                $formated_number .= " " . session("currency")["symbol"];
            }
            echo $formated_number; ?>';
        });

        $this->registerCommands();

        if (file_exists(base_path('Modules/Essentials/Providers/EssentialsServiceProvider.php'))) {
            $this->app->register(\Modules\Essentials\Providers\EssentialsServiceProvider::class);
        }

    }

    public function register()
    {
        // Telescope: solo en desarrollo local (se instala con composer --dev).
        if ($this->app->environment('local') && class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
    }

    protected function registerCommands() {}

    protected function canLoadSystemSettings(): bool
    {
        if (! isAppInstalled()) {
            return false;
        }

        try {
            return Schema::hasTable('system');
        } catch (\Throwable $exception) {
            return false;
        }
    }
}
