<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ReleaseExpiredEcommerceReservations extends Command
{
    protected $signature = 'ecommerce:release-expired-reservations';

    protected $description = 'Libera reservas de pedidos e-commerce pendientes cuyo plazo ya venció';

    public function handle(): int
    {
        // El módulo Ecommerce es opcional: si no está instalado no hay nada que liberar.
        if (! is_file(base_path('Modules/Ecommerce/Services/EcommerceOrderWorkflow.php'))) {
            $this->info('Módulo Ecommerce no instalado; nada que hacer.');

            return self::SUCCESS;
        }

        $workflow = app(\Modules\Ecommerce\Services\EcommerceOrderWorkflow::class);
        $count = $workflow->releaseExpiredReservations();
        $this->info("Reservas liberadas: {$count}");

        return self::SUCCESS;
    }
}
