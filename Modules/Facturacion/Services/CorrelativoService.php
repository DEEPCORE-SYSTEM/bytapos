<?php

namespace Modules\Facturacion\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use OverflowException;
use RuntimeException;

class CorrelativoService
{
    private const TABLE = 'facturacion_correlativos';

    private const MAX_CORRELATIVO = 99_999_999;

    /**
     * Atomically reserves and returns the next SUNAT correlativo.
     */
    public function reserve(int $businessId, string $tipoDoc, string $serie): int
    {
        [$tipoDoc, $serie] = $this->normalizeKey($businessId, $tipoDoc, $serie);

        return DB::transaction(function () use ($businessId, $tipoDoc, $serie): int {
            $now = now();

            // The unique business/type/series key makes this safe when two
            // workers initialize the same series at the same time.
            DB::table(self::TABLE)->insertOrIgnore([
                'business_id' => $businessId,
                'tipo_doc' => $tipoDoc,
                'serie' => $serie,
                'ultimo_numero' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $counter = DB::table(self::TABLE)
                ->where('business_id', $businessId)
                ->where('tipo_doc', $tipoDoc)
                ->where('serie', $serie)
                ->lockForUpdate()
                ->first();

            if ($counter === null) {
                throw new RuntimeException('No se pudo inicializar el correlativo SUNAT.');
            }

            $current = (int) $counter->ultimo_numero;
            if ($current >= self::MAX_CORRELATIVO) {
                throw new OverflowException(
                    "La serie {$serie} alcanzó el correlativo máximo permitido."
                );
            }

            $next = $current + 1;
            $updated = DB::table(self::TABLE)
                ->where('id', $counter->id)
                ->update([
                    'ultimo_numero' => $next,
                    'updated_at' => $now,
                ]);

            if ($updated !== 1) {
                throw new RuntimeException('No se pudo reservar el correlativo SUNAT.');
            }

            return $next;
        }, 5);
    }

    /**
     * Returns the last reserved number without consuming a new one.
     */
    public function current(int $businessId, string $tipoDoc, string $serie): int
    {
        [$tipoDoc, $serie] = $this->normalizeKey($businessId, $tipoDoc, $serie);

        return (int) (DB::table(self::TABLE)
            ->where('business_id', $businessId)
            ->where('tipo_doc', $tipoDoc)
            ->where('serie', $serie)
            ->value('ultimo_numero') ?? 0);
    }

    private function normalizeKey(int $businessId, string $tipoDoc, string $serie): array
    {
        if ($businessId <= 0) {
            throw new InvalidArgumentException('El identificador de empresa no es válido.');
        }

        $tipoDoc = trim($tipoDoc);
        if (preg_match('/^\d{2}$/', $tipoDoc) !== 1) {
            throw new InvalidArgumentException('El tipo de comprobante SUNAT debe tener dos dígitos.');
        }

        $serie = strtoupper(trim($serie));
        if (preg_match('/^[A-Z0-9]{1,10}$/', $serie) !== 1) {
            throw new InvalidArgumentException('La serie SUNAT contiene caracteres no válidos.');
        }

        return [$tipoDoc, $serie];
    }
}
