<?php

namespace App\Providers;

use App\Services\Licensing\{LicenseKeyRing, LicenseVerifier, LicenseStateStore, LicenseServerClient, LicenseManager};
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\ServiceProvider;

class LicensingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LicenseKeyRing::class, fn ($app) => new LicenseKeyRing(
            // Claves de desarrollo SOLO con APP_ENV local/testing (lista explícita:
            // el instalador escribe APP_ENV=live en las instalaciones de clientes).
            $app->environment('local', 'testing')
                ? array_merge(config('licensing.dev_public_keys', []), config('licensing.public_keys', []))
                : config('licensing.public_keys', [])
        ));
        $this->app->singleton(LicenseVerifier::class, fn ($app) => new LicenseVerifier($app->make(LicenseKeyRing::class), config('licensing.clock_skew_seconds', 300)));
        $this->app->singleton(LicenseStateStore::class, fn ($app) => new LicenseStateStore(config('licensing.state_path'), $app->make(Encrypter::class)));
        $this->app->singleton(LicenseServerClient::class, fn ($app) => new LicenseServerClient($app->make(Factory::class), config('licensing.server_url'), config('licensing.http_timeout', 10)));
        $this->app->scoped(LicenseManager::class, fn ($app) => new LicenseManager(
            $app->make(LicenseVerifier::class), $app->make(LicenseStateStore::class),
            $app->make(LicenseServerClient::class), config('licensing.mode'),
            config('app.url'), config('licensing.high_water_interval', 3600),
            $app->make(LicenseKeyRing::class),
        ));
    }
}
