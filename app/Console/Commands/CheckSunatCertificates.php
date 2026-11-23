<?php

namespace App\Console\Commands;

use App\Models\Business;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CheckSunatCertificates extends Command
{
    protected $signature = 'facturacion:check-certificates {--days=30 : Días de anticipación para advertir}';

    protected $description = 'Verifica vigencia y disponibilidad de certificados digitales SUNAT';

    public function handle(): int
    {
        $warningDays = max(1, (int) $this->option('days'));
        $problems = 0;

        Business::query()
            ->whereNotNull('facturacion_settings')
            ->select(['id', 'name', 'facturacion_settings'])
            ->chunkById(100, function ($businesses) use ($warningDays, &$problems): void {
                foreach ($businesses as $business) {
                    $settings = json_decode((string) $business->facturacion_settings, true) ?: [];
                    $path = trim((string) ($settings['certificate_disk_path'] ?? ''));
                    if ($path === '') {
                        continue;
                    }

                    if (($settings['certificate_disk'] ?? 'facturacion') !== 'facturacion'
                        || ! Storage::disk('facturacion')->exists($path)) {
                        $problems++;
                        Log::critical('Certificado SUNAT no disponible.', ['business_id' => $business->id]);

                        continue;
                    }

                    $metadata = @openssl_x509_parse(Storage::disk('facturacion')->get($path));
                    $validTo = (int) ($metadata['validTo_time_t'] ?? 0);
                    $remainingDays = $validTo > 0 ? (int) floor(($validTo - time()) / 86400) : -1;

                    if ($remainingDays <= $warningDays) {
                        $problems++;
                        Log::warning('Certificado SUNAT próximo a vencer o vencido.', [
                            'business_id' => $business->id,
                            'valid_to' => $validTo > 0 ? date(DATE_ATOM, $validTo) : null,
                            'remaining_days' => $remainingDays,
                        ]);
                    }
                }
            });

        $this->info("Verificación terminada. Alertas: {$problems}");

        return self::SUCCESS;
    }
}
