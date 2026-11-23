<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddNewModulesToExistingSubscriptionPlans extends Migration
{
    private const PERMISSIONS = [
        'ai_module',
        'ecommerce_module',
        'facturacion_module',
    ];

    public function up()
    {
        $this->updateJsonColumn('packages', 'custom_permissions', true);
        $this->updateJsonColumn('subscriptions', 'package_details', true);
    }

    public function down()
    {
        $this->updateJsonColumn('packages', 'custom_permissions', false);
        $this->updateJsonColumn('subscriptions', 'package_details', false);
    }

    private function updateJsonColumn(string $table, string $column, bool $add): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return;
        }

        DB::table($table)
            ->select(['id', $column])
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($table, $column, $add): void {
                foreach ($rows as $row) {
                    $details = json_decode($row->{$column} ?: '{}', true);
                    $details = is_array($details) ? $details : [];

                    foreach (self::PERMISSIONS as $permission) {
                        if ($add) {
                            $details[$permission] = $details[$permission] ?? 0;
                        } else {
                            unset($details[$permission]);
                        }
                    }

                    DB::table($table)
                        ->where('id', $row->id)
                        ->update([$column => json_encode($details)]);
                }
            });
    }
}
