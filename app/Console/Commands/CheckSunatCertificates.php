<?php

namespace App\Console\Commands;

use App\Services\Monitoring\SunatCertificateInspector;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckSunatCertificates extends Command
{
    protected $signature = 'facturacion:check-certificates {--days=30 : Días de anticipación para advertir}';

    protected $description = 'Verifica vigencia y disponibilidad de certificados digitales SUNAT';

    public function handle(SunatCertificateInspector $inspector): int
    {
        $warningDays = max(1, (int) $this->option('days'));
        $problems = 0;

        foreach ($inspector->inspectAll() as $certificate) {
            if (! $certificate['available']) {
                $problems++;
                Log::critical('Certificado SUNAT no disponible.', ['business_id' => $certificate['business_id']]);

                continue;
            }

            if ($certificate['remaining_days'] <= $warningDays) {
                $problems++;
                Log::warning('Certificado SUNAT próximo a vencer o vencido.', [
                    'business_id' => $certificate['business_id'],
                    'valid_to' => $certificate['valid_to'],
                    'remaining_days' => $certificate['remaining_days'],
                ]);
            }
        }

        $this->info("Verificación terminada. Alertas: {$problems}");

        return self::SUCCESS;
    }
}
