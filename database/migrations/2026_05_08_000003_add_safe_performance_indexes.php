<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->createIndexIfNotExists('transactions', 'idx_transactions_business_type_status_date', ['business_id', 'type', 'status', 'transaction_date']);
        $this->createIndexIfNotExists('transactions', 'idx_transactions_location_type_date', ['location_id', 'type', 'transaction_date']);
        $this->createIndexIfNotExists('transactions', 'idx_transactions_contact_date', ['contact_id', 'transaction_date']);
        $this->createIndexIfNotExists('transactions', 'idx_transactions_total_date', ['final_total', 'transaction_date']);
        
        $this->createIndexIfNotExists('products', 'idx_products_business_active_type', ['business_id', 'is_inactive', 'type']);
        $this->createIndexIfNotExists('products', 'idx_products_name_business', ['name', 'business_id']);
        $this->createIndexIfNotExists('products', 'idx_products_sku_business', ['sku', 'business_id']);
        $this->createIndexIfNotExists('products', 'idx_products_category_active', ['category_id', 'is_inactive']);
        $this->createIndexIfNotExists('products', 'idx_products_brand_active', ['brand_id', 'is_inactive']);
        
        $this->createIndexIfNotExists('variations', 'idx_variations_product_active', ['product_id', 'deleted_at']);
        $this->createIndexIfNotExists('variations', 'idx_variations_pv_active', ['product_variation_id', 'deleted_at']);
        
        $this->createIndexIfNotExists('variation_location_details', 'idx_vld_variation_location_qty', ['variation_id', 'location_id', 'qty_available']);
        $this->createIndexIfNotExists('variation_location_details', 'idx_vld_location_qty_available', ['location_id', 'qty_available']);
        $this->createIndexIfNotExists('variation_location_details', 'idx_vld_variation_qty_available', ['variation_id', 'qty_available']);
        
        $this->createIndexIfNotExists('transaction_sell_lines', 'idx_tsl_transaction_variation_qty', ['transaction_id', 'variation_id', 'quantity']);
        $this->createIndexIfNotExists('transaction_sell_lines', 'idx_tsl_variation_created', ['variation_id', 'created_at']);
        $this->createIndexIfNotExists('transaction_sell_lines', 'idx_tsl_transaction_created', ['transaction_id', 'created_at']);
        $this->createIndexIfNotExists('transaction_sell_lines', 'idx_tsl_qty_price', ['quantity', 'unit_price']);
        
        $this->createIndexIfNotExists('contacts', 'idx_contacts_business_type_status', ['business_id', 'type', 'contact_status']);
        $this->createIndexIfNotExists('contacts', 'idx_contacts_name_business', ['name', 'business_id']);
        $this->createIndexIfNotExists('contacts', 'idx_contacts_mobile_business', ['mobile', 'business_id']);
        $this->createIndexIfNotExists('contacts', 'idx_contacts_email_business', ['email', 'business_id']);
        
        $this->createIndexIfNotExists('users', 'idx_users_business_active', ['business_id', 'is_active']);
        $this->createIndexIfNotExists('users', 'idx_users_email_business', ['email', 'business_id']);
        $this->createIndexIfNotExists('users', 'idx_users_username_business', ['username', 'business_id']);
        
        $this->createIndexIfNotExists('business_locations', 'idx_locations_business_active', ['business_id', 'is_active']);
        $this->createIndexIfNotExists('business_locations', 'idx_locations_name_business', ['name', 'business_id']);
        
        $this->createIndexIfNotExists('categories', 'idx_categories_business_active', ['business_id', 'is_active']);
        $this->createIndexIfNotExists('categories', 'idx_categories_name_business', ['name', 'business_id']);
        
        $this->createIndexIfNotExists('brands', 'idx_brands_business_active', ['business_id', 'is_active']);
        $this->createIndexIfNotExists('brands', 'idx_brands_name_business', ['name', 'business_id']);
        
        $this->createIndexIfNotExists('transaction_payments', 'idx_payments_transaction_method', ['transaction_id', 'method']);
        $this->createIndexIfNotExists('transaction_payments', 'idx_payments_method_created', ['method', 'created_at']);
        $this->createIndexIfNotExists('transaction_payments', 'idx_payments_amount_created', ['amount', 'created_at']);
        
        $this->createIndexIfNotExists('discounts', 'idx_discounts_business_active_dates', ['business_id', 'is_active', 'start_date', 'end_date']);
        $this->createIndexIfNotExists('discounts', 'idx_discounts_type_active', ['discount_type', 'is_active']);
        
        $this->createIndexIfNotExists('business', 'idx_business_active', ['is_active']);
        $this->createIndexIfNotExists('business', 'idx_business_currency', ['currency_id']);
    }

    public function down(): void
    {
        $this->dropIndexIfExists('business', 'idx_business_active');
        $this->dropIndexIfExists('business', 'idx_business_currency');
        
        $this->dropIndexIfExists('discounts', 'idx_discounts_business_active_dates');
        $this->dropIndexIfExists('discounts', 'idx_discounts_type_active');
        
        $this->dropIndexIfExists('transaction_payments', 'idx_payments_transaction_method');
        $this->dropIndexIfExists('transaction_payments', 'idx_payments_method_created');
        $this->dropIndexIfExists('transaction_payments', 'idx_payments_amount_created');
        
        $this->dropIndexIfExists('brands', 'idx_brands_business_active');
        $this->dropIndexIfExists('brands', 'idx_brands_name_business');
        
        $this->dropIndexIfExists('categories', 'idx_categories_business_active');
        $this->dropIndexIfExists('categories', 'idx_categories_name_business');
        
        $this->dropIndexIfExists('business_locations', 'idx_locations_business_active');
        $this->dropIndexIfExists('business_locations', 'idx_locations_name_business');
        
        $this->dropIndexIfExists('users', 'idx_users_business_active');
        $this->dropIndexIfExists('users', 'idx_users_email_business');
        $this->dropIndexIfExists('users', 'idx_users_username_business');
        
        $this->dropIndexIfExists('contacts', 'idx_contacts_business_type_status');
        $this->dropIndexIfExists('contacts', 'idx_contacts_name_business');
        $this->dropIndexIfExists('contacts', 'idx_contacts_mobile_business');
        $this->dropIndexIfExists('contacts', 'idx_contacts_email_business');
        
        $this->dropIndexIfExists('transaction_sell_lines', 'idx_tsl_transaction_variation_qty');
        $this->dropIndexIfExists('transaction_sell_lines', 'idx_tsl_variation_created');
        $this->dropIndexIfExists('transaction_sell_lines', 'idx_tsl_transaction_created');
        $this->dropIndexIfExists('transaction_sell_lines', 'idx_tsl_qty_price');
        
        $this->dropIndexIfExists('variation_location_details', 'idx_vld_variation_location_qty');
        $this->dropIndexIfExists('variation_location_details', 'idx_vld_location_qty_available');
        $this->dropIndexIfExists('variation_location_details', 'idx_vld_variation_qty_available');
        
        $this->dropIndexIfExists('variations', 'idx_variations_product_active');
        $this->dropIndexIfExists('variations', 'idx_variations_pv_active');
        
        $this->dropIndexIfExists('products', 'idx_products_business_active_type');
        $this->dropIndexIfExists('products', 'idx_products_name_business');
        $this->dropIndexIfExists('products', 'idx_products_sku_business');
        $this->dropIndexIfExists('products', 'idx_products_category_active');
        $this->dropIndexIfExists('products', 'idx_products_brand_active');
        
        $this->dropIndexIfExists('transactions', 'idx_transactions_business_type_status_date');
        $this->dropIndexIfExists('transactions', 'idx_transactions_location_type_date');
        $this->dropIndexIfExists('transactions', 'idx_transactions_contact_date');
        $this->dropIndexIfExists('transactions', 'idx_transactions_total_date');
    }

    private function createIndexIfNotExists($table, $indexName, $columns)
    {
        try {
            if (! $this->indexExists($table, $indexName)) {
                Schema::table($table, function (Blueprint $blueprint) use ($columns, $indexName) {
                    $blueprint->index($columns, $indexName);
                });
            }
        } catch (\Exception $e) {
            report($e);
        }
    }

    private function dropIndexIfExists($table, $indexName)
    {
        try {
            if ($this->indexExists($table, $indexName)) {
                Schema::table($table, function (Blueprint $blueprint) use ($indexName) {
                    $blueprint->dropIndex($indexName);
                });
            }
        } catch (\Exception $e) {
            report($e);
        }
    }

    private function indexExists(string $table, string $indexName): bool
    {
        return collect(Schema::getIndexes($table))
            ->contains(fn (array $index) => ($index['name'] ?? null) === $indexName);
    }
};
