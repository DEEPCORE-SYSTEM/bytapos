<?php
namespace Modules\ProductOcr\Providers;

use App\Contracts\AdminMenuContributor;
use Illuminate\Support\ServiceProvider;
use Modules\ProductOcr\Http\Controllers\DataController;

class ProductOcrServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/config.php', 'productocr');
        $this->app->tag([DataController::class], AdminMenuContributor::TAG);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'productocr');
    }
}
