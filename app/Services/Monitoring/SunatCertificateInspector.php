<?php

namespace App\Services\Monitoring;

use App\Models\Business;
use Illuminate\Support\Facades\Storage;

/**
 * Lee la vigencia de los certificados digitales SUNAT de cada empresa.
 * Lo usan el comando facturacion:check-certificates y el monitoreo.
 */
class SunatCertificateInspector
{
    /**
     * @return array<int, array{business_id:int, available:bool, valid_to:?string, remaining_days:?int}>
     */
    public function inspectAll(): array
    {
        $results = [];

        Business::query()
            ->whereNotNull('facturacion_settings')
            ->select(['id', 'facturacion_settings'])
            ->chunkById(100, function ($businesses) use (&$results): void {
                foreach ($businesses as $business) {
                    $settings = json_decode((string) $business->facturacion_settings, true) ?: [];
                    $path = trim((string) ($settings['certificate_disk_path'] ?? ''));
                    if ($path === '') {
                        continue;
                    }

                    if (($settings['certificate_disk'] ?? 'facturacion') !== 'facturacion'
                        || ! Storage::disk('facturacion')->exists($path)) {
                        $results[] = ['business_id' => (int) $business->id, 'available' => false, 'valid_to' => null, 'remaining_days' => null];

                        continue;
                    }

                    $metadata = @openssl_x509_parse(Storage::disk('facturacion')->get($path));
                    $validTo = (int) ($metadata['validTo_time_t'] ?? 0);

                    $results[] = [
                        'business_id' => (int) $business->id,
                        'available' => true,
                        'valid_to' => $validTo > 0 ? date(DATE_ATOM, $validTo) : null,
                        'remaining_days' => $validTo > 0 ? (int) floor(($validTo - time()) / 86400) : -1,
                    ];
                }
            });

        return $results;
    }
}
