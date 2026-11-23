<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\Ecommerce\Services\EcommerceOrderWorkflow;

class ReleaseExpiredEcommerceReservations extends Command
{
    protected $signature = 'ecommerce:release-expired-reservations';

    protected $description = 'Libera reservas de pedidos e-commerce pendientes cuyo plazo ya venció';

    public function handle(EcommerceOrderWorkflow $workflow): int
    {
        $count = $workflow->releaseExpiredReservations();
        $this->info("Reservas liberadas: {$count}");

        return self::SUCCESS;
    }
}
