<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->index(['business_id', 'transaction_date'], 'idx_transactions_business_date');
            $table->index(['business_id', 'type', 'status'], 'idx_transactions_business_type_status');
            $table->index(['contact_id', 'type'], 'idx_transactions_contact_type');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index(['business_id', 'is_inactive'], 'idx_products_business_active');
            $table->index(['business_id', 'type'], 'idx_products_business_type');
            $table->index(['name', 'sku'], 'idx_products_name_sku');
        });

        Schema::table('variation_location_details', function (Blueprint $table) {
            $table->index(['variation_id', 'location_id'], 'idx_vld_variation_location');
            $table->index(['location_id', 'qty_available'], 'idx_vld_location_qty');
        });

        Schema::table('transaction_sell_lines', function (Blueprint $table) {
            $table->index(['transaction_id', 'variation_id'], 'idx_tsl_transaction_variation');
            $table->index(['variation_id', 'quantity'], 'idx_tsl_variation_qty');
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->index(['business_id', 'type'], 'idx_contacts_business_type');
            $table->index(['business_id', 'contact_status'], 'idx_contacts_business_status');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index(['business_id', 'user_type'], 'idx_users_business_type');
            $table->index(['business_id', 'status'], 'idx_users_business_status');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex('idx_transactions_business_date');
            $table->dropIndex('idx_transactions_business_type_status');
            $table->dropIndex('idx_transactions_contact_type');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_products_business_active');
            $table->dropIndex('idx_products_business_type');
            $table->dropIndex('idx_products_name_sku');
        });

        Schema::table('variation_location_details', function (Blueprint $table) {
            $table->dropIndex('idx_vld_variation_location');
            $table->dropIndex('idx_vld_location_qty');
        });

        Schema::table('transaction_sell_lines', function (Blueprint $table) {
            $table->dropIndex('idx_tsl_transaction_variation');
            $table->dropIndex('idx_tsl_variation_qty');
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->dropIndex('idx_contacts_business_type');
            $table->dropIndex('idx_contacts_business_status');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_business_type');
            $table->dropIndex('idx_users_business_status');
        });
    }
};