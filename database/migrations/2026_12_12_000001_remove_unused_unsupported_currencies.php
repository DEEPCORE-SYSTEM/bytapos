<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Inspect references before deleting, including optional installed modules.
        $references = [];
        foreach (Schema::getTableListing() as $table) {
            if ($table === 'currencies') {
                continue;
            }
            foreach (Schema::getColumnListing($table) as $column) {
                if ($column === 'currency_id' || str_ends_with($column, '_currency_id')) {
                    $references[] = [$table, $column, 'id'];
                } elseif ($column === 'currency_code') {
                    $references[] = [$table, $column, 'code'];
                }
            }
            foreach (Schema::getForeignKeys($table) as $foreignKey) {
                if ($foreignKey['foreign_table'] === 'currencies') {
                    foreach ($foreignKey['columns'] as $index => $column) {
                        $references[] = [$table, $column, $foreignKey['foreign_columns'][$index]];
                    }
                }
            }
        }

        DB::transaction(function () use ($references) {
            $currencies = DB::table('currencies')->lockForUpdate()->get();
            foreach ($currencies as $currency) {
                if (in_array(strtoupper(trim($currency->code)), ['PEN', 'PE', 'SOL', 'SOLES', 'USD', 'CNY'], true)) {
                    continue;
                }
                foreach ($references as [$table, $column, $target]) {
                    if (DB::table($table)->where($column, $currency->{$target})->exists()) {
                        continue 2;
                    }
                }
                if (Schema::hasTable('system') && DB::table('system')
                    ->where('key', 'app_currency_id')->where('value', (string) $currency->id)->exists()) {
                    continue;
                }
                DB::table('currencies')->where('id', $currency->id)->delete();
            }
        });
    }

    public function down(): void
    {
        // Deleted unused catalog entries cannot be reconstructed automatically.
    }
};
