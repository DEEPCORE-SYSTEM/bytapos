<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('license:status', function (\App\Services\Licensing\LicenseManager $manager) {
    $this->table(['Campo', 'Valor'], collect($manager->diagnostics())->map(fn ($value, $key) => [$key, $value ?? '—'])->values()->all());
})->describe('Estado de licencia Bytahex sin revelar credenciales');

Artisan::command('license:refresh', function (\App\Services\Licensing\LicenseManager $manager) {
    $error = $manager->refresh();
    if ($error !== null) {
        $this->error($error);
        return 1;
    }
    $this->info($manager->isSaas() ? 'Modo SaaS.' : 'Licencia renovada.');
    return 0;
})->describe('Renovar la licencia Bytahex');

Artisan::command('license:activate', function (\App\Services\Licensing\LicenseManager $manager) {
    // La clave se pide de forma oculta: no queda en el historial de la terminal.
    $key = (string) $this->secret('Clave de licencia Bytahex (BYTA-…)');
    try {
        $status = $manager->activate($key);
    } catch (\App\Services\Licensing\LicenseActivationException $e) {
        $this->error($e->getMessage());
        return 1;
    }
    $this->info('Licencia activada: '.$status->payload()?->licenseId.' ('.$status->state.')');
    return 0;
})->describe('Activar esta instalación con una clave de licencia Bytahex');

Artisan::command('license:deactivate {--force : no pedir confirmación}', function (\App\Services\Licensing\LicenseManager $manager) {
    if (! $this->option('force') && ! $this->confirm('Esta instalación quedará sin licencia. ¿Continuar?')) {
        return 1;
    }
    try {
        $error = $manager->deactivate();
    } catch (\App\Services\Licensing\LicenseActivationException $e) {
        $this->error($e->getMessage());
        return 1;
    }
    if ($error !== null) {
        $this->error((new \App\Services\Licensing\LicenseActivationException($error))->getMessage());
        return 1;
    }
    $this->info('Instalación liberada en el servidor de licencias.');
    return 0;
})->describe('Liberar esta instalación (para migrar de servidor o dominio)');


Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->describe('Display an inspiring quote');
