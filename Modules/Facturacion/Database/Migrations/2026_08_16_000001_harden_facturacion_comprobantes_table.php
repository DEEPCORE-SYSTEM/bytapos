<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLE = 'facturacion_comprobantes';

    public function up(): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            return;
        }

        $this->ensureRestrictiveForeignKey('business_id', 'business');
        $this->ensureRestrictiveForeignKey('transaction_id', 'transactions');

        // Keep the legacy `hash` column intact. Some installations may already
        // contain values there, while the current service writes `xml_hash`.
        if (! Schema::hasColumn(self::TABLE, 'xml_hash')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->string('xml_hash', 128)->nullable()->after('hash');
            });
        }

        if (! Schema::hasColumn(self::TABLE, 'cdr_id')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->string('cdr_id')->nullable()->after('xml_hash');
            });
        }

        if (! Schema::hasColumn(self::TABLE, 'emisor_ruc')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->string('emisor_ruc', 11)->nullable()->after('nombre_comprobante');
            });
        }

        if (! Schema::hasColumn(self::TABLE, 'document_name')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->string('document_name', 255)->nullable()->after('emisor_ruc');
            });
        }

        if (! Schema::hasColumn(self::TABLE, 'idempotency_key')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->string('idempotency_key', 128)->nullable()->after('nombre_comprobante');
            });
        }

        if (! Schema::hasColumn(self::TABLE, 'processing_token')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->string('processing_token', 64)->nullable()->after('idempotency_key');
            });
        }

        if (! Schema::hasColumn(self::TABLE, 'processing_started_at')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->timestamp('processing_started_at')->nullable()->after('processing_token');
            });
        }

        if (! Schema::hasColumn(self::TABLE, 'attempt_count')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->unsignedSmallInteger('attempt_count')->default(0)->after('processing_started_at');
            });
        }

        if (! Schema::hasColumn(self::TABLE, 'last_attempt_at')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->timestamp('last_attempt_at')->nullable()->after('attempt_count');
            });
        }

        if (! Schema::hasColumn(self::TABLE, 'accepted_at')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->timestamp('accepted_at')->nullable()->after('enviado_at');
            });
        }

        if (! Schema::hasColumn(self::TABLE, 'voided_at')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->timestamp('voided_at')->nullable()->after('accepted_at');
            });
        }

        if (! Schema::hasColumn(self::TABLE, 'void_reason')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->string('void_reason')->nullable()->after('voided_at');
            });
        }

        if (! Schema::hasIndex(self::TABLE, 'fact_comp_business_idempotency_unique')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->unique(
                    ['business_id', 'idempotency_key'],
                    'fact_comp_business_idempotency_unique'
                );
            });
        }

        if (! Schema::hasIndex(self::TABLE, 'fact_comp_processing_started_idx')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->index('processing_started_at', 'fact_comp_processing_started_idx');
            });
        }

        $this->ensureFiscalIdentityIndex();

        if (Schema::hasColumn(self::TABLE, 'hash')) {
            DB::table(self::TABLE)
                ->whereNull('xml_hash')
                ->whereNotNull('hash')
                ->update(['xml_hash' => DB::raw('hash')]);
        }

        $this->backfillIssuerIdentity();

        // The original enum cannot represent accepted documents with
        // observations or documents later voided. A string keeps the schema
        // portable between MySQL and SQLite and lets the application evolve
        // without another engine-specific ALTER ENUM statement.
        Schema::table(self::TABLE, function (Blueprint $table) {
            $table->string('estado', 32)->default('pendiente')->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            return;
        }

        if (DB::table(self::TABLE)->exists()) {
            throw new \RuntimeException(
                'No se puede revertir el endurecimiento de facturacion_comprobantes mientras existan '
                .'comprobantes electrónicos. Exporte o respalde los CPE antes de ejecutar este rollback destructivo.'
            );
        }

        // Estado intentionally stays widened: narrowing it to the historical
        // enum would destroy or invalidate `aceptado_observado`/`anulado` rows.
        if (Schema::hasIndex(self::TABLE, 'fact_comp_business_idempotency_unique')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->dropUnique('fact_comp_business_idempotency_unique');
            });
        }

        if (Schema::hasIndex(self::TABLE, 'fact_comp_processing_started_idx')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->dropIndex('fact_comp_processing_started_idx');
            });
        }

        $columns = array_values(array_filter([
            Schema::hasColumn(self::TABLE, 'xml_hash') ? 'xml_hash' : null,
            Schema::hasColumn(self::TABLE, 'cdr_id') ? 'cdr_id' : null,
            Schema::hasColumn(self::TABLE, 'emisor_ruc') ? 'emisor_ruc' : null,
            Schema::hasColumn(self::TABLE, 'document_name') ? 'document_name' : null,
            Schema::hasColumn(self::TABLE, 'idempotency_key') ? 'idempotency_key' : null,
            Schema::hasColumn(self::TABLE, 'processing_token') ? 'processing_token' : null,
            Schema::hasColumn(self::TABLE, 'processing_started_at') ? 'processing_started_at' : null,
            Schema::hasColumn(self::TABLE, 'attempt_count') ? 'attempt_count' : null,
            Schema::hasColumn(self::TABLE, 'last_attempt_at') ? 'last_attempt_at' : null,
            Schema::hasColumn(self::TABLE, 'accepted_at') ? 'accepted_at' : null,
            Schema::hasColumn(self::TABLE, 'voided_at') ? 'voided_at' : null,
            Schema::hasColumn(self::TABLE, 'void_reason') ? 'void_reason' : null,
        ]));

        if ($columns !== []) {
            Schema::table(self::TABLE, function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }

    private function ensureRestrictiveForeignKey(string $column, string $foreignTable): void
    {
        $foreignKey = null;

        foreach (Schema::getForeignKeys(self::TABLE) as $candidate) {
            if (($candidate['columns'] ?? []) === [$column]) {
                $foreignKey = $candidate;
                break;
            }
        }

        $deleteAction = strtolower((string) ($foreignKey['on_delete'] ?? ''));
        $referencesExpectedTable = $foreignKey !== null
            && ($foreignKey['foreign_table'] ?? null) === $foreignTable
            && ($foreignKey['foreign_columns'] ?? []) === ['id'];

        if ($referencesExpectedTable && in_array($deleteAction, ['restrict', 'no action'], true)) {
            return;
        }

        if ($foreignKey !== null) {
            $constraint = ! empty($foreignKey['name']) ? $foreignKey['name'] : [$column];

            Schema::table(self::TABLE, function (Blueprint $table) use ($constraint) {
                $table->dropForeign($constraint);
            });
        }

        Schema::table(self::TABLE, function (Blueprint $table) use ($column, $foreignTable) {
            $table->foreign($column)
                ->references('id')
                ->on($foreignTable)
                ->onDelete('restrict');
        });
    }

    private function ensureFiscalIdentityIndex(): void
    {
        $legacyColumns = ['business_id', 'correlativo', 'serie'];
        sort($legacyColumns);

        foreach (Schema::getIndexes(self::TABLE) as $index) {
            if (empty($index['unique']) || empty($index['name'])) {
                continue;
            }

            $columns = $index['columns'] ?? [];
            sort($columns);
            if ($columns !== $legacyColumns) {
                continue;
            }

            Schema::table(self::TABLE, function (Blueprint $table) use ($index) {
                $table->dropUnique($index['name']);
            });
        }

        if (! Schema::hasIndex(self::TABLE, 'fact_comp_business_tipo_serie_corr_unique')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->unique(
                    ['business_id', 'tipo_doc', 'serie', 'correlativo'],
                    'fact_comp_business_tipo_serie_corr_unique'
                );
            });
        }
    }

    private function backfillIssuerIdentity(): void
    {
        if (! Schema::hasTable('business') || ! Schema::hasColumn('business', 'facturacion_settings')) {
            return;
        }

        $settingsByBusiness = DB::table('business')
            ->whereNotNull('facturacion_settings')
            ->pluck('facturacion_settings', 'id');

        DB::table(self::TABLE)
            ->where(function ($query): void {
                $query->whereNull('emisor_ruc')->orWhereNull('document_name');
            })
            ->chunkById(500, function ($comprobantes) use ($settingsByBusiness): void {
                foreach ($comprobantes as $comprobante) {
                    $settings = json_decode((string) ($settingsByBusiness[$comprobante->business_id] ?? ''), true);
                    $ruc = preg_replace('/\D/', '', (string) ($settings['ruc'] ?? ''));
                    if (preg_match('/^\d{11}$/', $ruc) !== 1) {
                        continue;
                    }

                    $updates = [];
                    if (empty($comprobante->emisor_ruc)) {
                        $updates['emisor_ruc'] = $ruc;
                    }
                    if (empty($comprobante->document_name)) {
                        $updates['document_name'] = implode('-', [
                            $ruc,
                            trim((string) $comprobante->tipo_doc),
                            strtoupper(trim((string) $comprobante->serie)),
                            trim((string) $comprobante->correlativo),
                        ]);
                    }

                    if ($updates !== []) {
                        DB::table(self::TABLE)->where('id', $comprobante->id)->update($updates);
                    }
                }
            });
    }
};
