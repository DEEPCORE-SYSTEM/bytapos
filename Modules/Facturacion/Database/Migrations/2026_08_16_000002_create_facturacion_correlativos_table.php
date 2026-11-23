<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLE = 'facturacion_correlativos';

    public function up(): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            Schema::create(self::TABLE, function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('business_id');
                $table->string('tipo_doc', 2);
                $table->string('serie', 10);
                $table->unsignedBigInteger('ultimo_numero')->default(0);
                $table->timestamps();

                $table->foreign('business_id')
                    ->references('id')
                    ->on('business')
                    ->cascadeOnDelete();
                $table->unique(
                    ['business_id', 'tipo_doc', 'serie'],
                    'fact_corr_business_tipo_serie_unique'
                );
            });
        }

        $this->seedFromExistingDocuments();
    }

    public function down(): void
    {
        if (Schema::hasTable(self::TABLE) && DB::table(self::TABLE)->exists()) {
            throw new \RuntimeException(
                'No se pueden eliminar los correlativos SUNAT mientras exista numeración reservada. '
                .'Exporte o respalde la información fiscal antes de ejecutar este rollback.'
            );
        }

        Schema::dropIfExists(self::TABLE);
    }

    private function seedFromExistingDocuments(): void
    {
        if (! Schema::hasTable('facturacion_comprobantes')) {
            return;
        }

        $rows = DB::table('facturacion_comprobantes')
            ->select(['id', 'business_id', 'tipo_doc', 'serie', 'correlativo'])
            ->whereNotNull('correlativo')
            ->orderBy('id')
            ->cursor();

        // Normalize series before writing. Case-insensitive MySQL collations may
        // already consider f001/F001 equal, while SQLite does not; calculating
        // the maximum here keeps the backfill deterministic on both engines.
        $counters = [];
        foreach ($rows as $row) {
            $businessId = (int) $row->business_id;
            $tipoDoc = trim((string) $row->tipo_doc);
            $serie = strtoupper(trim((string) $row->serie));
            $rawCorrelativo = trim((string) $row->correlativo);

            if ($businessId <= 0
                || preg_match('/^\d{2}$/', $tipoDoc) !== 1
                || preg_match('/^[A-Z0-9]{1,10}$/', $serie) !== 1
                || preg_match('/^\d{1,8}$/', $rawCorrelativo) !== 1
                || (int) $rawCorrelativo < 1) {
                throw new \RuntimeException(
                    "El CPE {$row->id} tiene tipo, serie o correlativo inválido; corríjalo antes de migrar la numeración SUNAT."
                );
            }

            $key = $businessId."\0".$tipoDoc."\0".$serie;
            $lastNumber = (int) $rawCorrelativo;

            if (! isset($counters[$key]) || $lastNumber > $counters[$key]['ultimo_numero']) {
                $counters[$key] = [
                    'businessId' => $businessId,
                    'tipoDoc' => $tipoDoc,
                    'serie' => $serie,
                    'ultimo_numero' => $lastNumber,
                ];
            }
        }

        foreach ($counters as $counter) {
            $where = [
                'business_id' => $counter['businessId'],
                'tipo_doc' => $counter['tipoDoc'],
                'serie' => $counter['serie'],
            ];
            $now = now();

            DB::table(self::TABLE)->insertOrIgnore($where + [
                'ultimo_numero' => $counter['ultimo_numero'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Never lower a counter if the migration is resumed after the
            // table was created or an installation invokes up() twice.
            DB::table(self::TABLE)
                ->where($where)
                ->where('ultimo_numero', '<', $counter['ultimo_numero'])
                ->update([
                    'ultimo_numero' => $counter['ultimo_numero'],
                    'updated_at' => $now,
                ]);
        }
    }
};
