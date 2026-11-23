<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ecommerce_orders')) {
            return;
        }

        $hasPaymentMethod = Schema::hasColumn('ecommerce_orders', 'payment_method');
        $hasPaymentReference = Schema::hasColumn('ecommerce_orders', 'payment_reference');

        Schema::table('ecommerce_orders', function (Blueprint $table) use ($hasPaymentMethod, $hasPaymentReference) {
            if (! $hasPaymentMethod) {
                $table->string('payment_method', 30)->nullable()->after('payment_status');
            }
            if (! $hasPaymentReference) {
                $table->string('payment_reference', 100)->nullable()->after('payment_method');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('ecommerce_orders')) {
            return;
        }

        Schema::table('ecommerce_orders', function (Blueprint $table) {
            foreach (['payment_method', 'payment_reference'] as $column) {
                if (Schema::hasColumn('ecommerce_orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
