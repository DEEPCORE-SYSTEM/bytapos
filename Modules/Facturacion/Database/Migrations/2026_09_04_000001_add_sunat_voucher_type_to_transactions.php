<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('transactions')
            || Schema::hasColumn('transactions', 'sunat_voucher_type')) {
            return;
        }

        Schema::table('transactions', function (Blueprint $table): void {
            $table->string('sunat_voucher_type', 2)
                ->nullable()
                ->after('invoice_no')
                ->comment('01 factura, 03 boleta; null para ticket interno');
            $table->index(
                ['business_id', 'sunat_voucher_type'],
                'transactions_business_sunat_voucher_index'
            );
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('transactions')
            || ! Schema::hasColumn('transactions', 'sunat_voucher_type')) {
            return;
        }

        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropIndex('transactions_business_sunat_voucher_index');
            $table->dropColumn('sunat_voucher_type');
        });
    }
};
