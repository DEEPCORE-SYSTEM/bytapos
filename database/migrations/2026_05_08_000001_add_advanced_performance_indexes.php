<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        
        Schema::table('transactions', function (Blueprint $table) {
            if (!$this->indexExists('transactions', 'idx_transactions_complex_query')) {
                $table->index(['business_id', 'type', 'status', 'transaction_date'], 'idx_transactions_complex_query');
            }
            if (!$this->indexExists('transactions', 'idx_transactions_location_type_date')) {
                $table->index(['location_id', 'type', 'transaction_date'], 'idx_transactions_location_type_date');
            }
            if (!$this->indexExists('transactions', 'idx_transactions_contact_date')) {
                $table->index(['contact_id', 'transaction_date'], 'idx_transactions_contact_date');
            }
            if (!$this->indexExists('transactions', 'idx_transactions_total_date')) {
                $table->index(['final_total', 'transaction_date'], 'idx_transactions_total_date');
            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (!$this->indexExists('products', 'idx_products_business_active_type')) {
                $table->index(['business_id', 'is_inactive', 'type'], 'idx_products_business_active_type');
            }
            if (!$this->indexExists('products', 'idx_products_name_business')) {
                $table->index(['name', 'business_id'], 'idx_products_name_business');
            }
            if (!$this->indexExists('products', 'idx_products_sku_business')) {
                $table->index(['sku', 'business_id'], 'idx_products_sku_business');
            }
            if (!$this->indexExists('products', 'idx_products_category_active')) {
                $table->index(['category_id', 'is_inactive'], 'idx_products_category_active');
            }
            if (!$this->indexExists('products', 'idx_products_brand_active')) {
                $table->index(['brand_id', 'is_inactive'], 'idx_products_brand_active');
            }
        });

        Schema::table('variations', function (Blueprint $table) {
            if (!$this->indexExists('variations', 'idx_variations_product_active')) {
                $table->index(['product_id', 'deleted_at'], 'idx_variations_product_active');
            }
            if (!$this->indexExists('variations', 'idx_variations_pv_active')) {
                $table->index(['product_variation_id', 'deleted_at'], 'idx_variations_pv_active');
            }
        });

        Schema::table('variation_location_details', function (Blueprint $table) {
            if (!$this->indexExists('variation_location_details', 'idx_vld_variation_location_qty')) {
                $table->index(['variation_id', 'location_id', 'qty_available'], 'idx_vld_variation_location_qty');
            }
            if (!$this->indexExists('variation_location_details', 'idx_vld_location_qty_available')) {
                $table->index(['location_id', 'qty_available'], 'idx_vld_location_qty_available');
            }
            if (!$this->indexExists('variation_location_details', 'idx_vld_variation_qty_available')) {
                $table->index(['variation_id', 'qty_available'], 'idx_vld_variation_qty_available');
            }
        });

        Schema::table('transaction_sell_lines', function (Blueprint $table) {
            if (!$this->indexExists('transaction_sell_lines', 'idx_tsl_transaction_variation_qty')) {
                $table->index(['transaction_id', 'variation_id', 'quantity'], 'idx_tsl_transaction_variation_qty');
            }
            if (!$this->indexExists('transaction_sell_lines', 'idx_tsl_variation_created')) {
                $table->index(['variation_id', 'created_at'], 'idx_tsl_variation_created');
            }
            if (!$this->indexExists('transaction_sell_lines', 'idx_tsl_transaction_created')) {
                $table->index(['transaction_id', 'created_at'], 'idx_tsl_transaction_created');
            }
            if (!$this->indexExists('transaction_sell_lines', 'idx_tsl_qty_price')) {
                $table->index(['quantity', 'unit_price'], 'idx_tsl_qty_price');
            }
        });

        Schema::table('contacts', function (Blueprint $table) {
            if (!$this->indexExists('contacts', 'idx_contacts_business_type_status')) {
                $table->index(['business_id', 'type', 'contact_status'], 'idx_contacts_business_type_status');
            }
            if (!$this->indexExists('contacts', 'idx_contacts_name_business')) {
                $table->index(['name', 'business_id'], 'idx_contacts_name_business');
            }
            if (!$this->indexExists('contacts', 'idx_contacts_mobile_business')) {
                $table->index(['mobile', 'business_id'], 'idx_contacts_mobile_business');
            }
            if (!$this->indexExists('contacts', 'idx_contacts_email_business')) {
                $table->index(['email', 'business_id'], 'idx_contacts_email_business');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (!$this->indexExists('users', 'idx_users_business_status')) {
                $table->index(['business_id', 'status'], 'idx_users_business_status');
            }
            if (!$this->indexExists('users', 'idx_users_email_business')) {
                $table->index(['email', 'business_id'], 'idx_users_email_business');
            }
            if (!$this->indexExists('users', 'idx_users_username_business')) {
                $table->index(['username', 'business_id'], 'idx_users_username_business');
            }
        });

        Schema::table('business_locations', function (Blueprint $table) {
            if (!$this->indexExists('business_locations', 'idx_locations_business_active')) {
                $table->index(['business_id', 'is_active'], 'idx_locations_business_active');
            }
            if (!$this->indexExists('business_locations', 'idx_locations_name_business')) {
                $table->index(['name', 'business_id'], 'idx_locations_name_business');
            }
        });

        Schema::table('categories', function (Blueprint $table) {
            if (!$this->indexExists('categories', 'idx_categories_business')) {
                $table->index(['business_id'], 'idx_categories_business');
            }
            if (!$this->indexExists('categories', 'idx_categories_name_business')) {
                $table->index(['name', 'business_id'], 'idx_categories_name_business');
            }
        });

        Schema::table('brands', function (Blueprint $table) {
            if (!$this->indexExists('brands', 'idx_brands_business')) {
                $table->index(['business_id'], 'idx_brands_business');
            }
            if (!$this->indexExists('brands', 'idx_brands_name_business')) {
                $table->index(['name', 'business_id'], 'idx_brands_name_business');
            }
        });

        Schema::table('transaction_payments', function (Blueprint $table) {
            if (!$this->indexExists('transaction_payments', 'idx_payments_transaction_method')) {
                $table->index(['transaction_id', 'method'], 'idx_payments_transaction_method');
            }
            if (!$this->indexExists('transaction_payments', 'idx_payments_method_created')) {
                $table->index(['method', 'created_at'], 'idx_payments_method_created');
            }
            if (!$this->indexExists('transaction_payments', 'idx_payments_amount_created')) {
                $table->index(['amount', 'created_at'], 'idx_payments_amount_created');
            }
        });

        Schema::table('discounts', function (Blueprint $table) {
            if (!$this->indexExists('discounts', 'idx_discounts_business_active_dates')) {
                $table->index(['business_id', 'is_active', 'starts_at', 'ends_at'], 'idx_discounts_business_active_dates');
            }
            if (!$this->indexExists('discounts', 'idx_discounts_type_active')) {
                $table->index(['discount_type', 'is_active'], 'idx_discounts_type_active');
            }
        });

        Schema::table('business', function (Blueprint $table) {
            if (!$this->indexExists('business', 'idx_business_active')) {
                $table->index(['is_active'], 'idx_business_active');
            }
            if (!$this->indexExists('business', 'idx_business_currency')) {
                $table->index(['currency_id'], 'idx_business_currency');
            }
        });

        $this->createFunctionalIndexes();
    }

    public function down(): void
    {
        Schema::table('business', function (Blueprint $table) {
            $table->dropIndex('idx_business_active');
            $table->dropIndex('idx_business_currency');
        });

        Schema::table('discounts', function (Blueprint $table) {
            $table->dropIndex('idx_discounts_business_active_dates');
            $table->dropIndex('idx_discounts_type_active');
        });

        Schema::table('transaction_payments', function (Blueprint $table) {
            $table->dropIndex('idx_payments_transaction_method');
            $table->dropIndex('idx_payments_method_created');
            $table->dropIndex('idx_payments_amount_created');
        });

        Schema::table('brands', function (Blueprint $table) {
            $table->dropIndex('idx_brands_business');
            $table->dropIndex('idx_brands_name_business');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex('idx_categories_business');
            $table->dropIndex('idx_categories_name_business');
        });

        Schema::table('business_locations', function (Blueprint $table) {
            $table->dropIndex('idx_locations_business_active');
            $table->dropIndex('idx_locations_name_business');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_business_status');
            $table->dropIndex('idx_users_email_business');
            $table->dropIndex('idx_users_username_business');
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->dropIndex('idx_contacts_business_type_status');
            $table->dropIndex('idx_contacts_name_business');
            $table->dropIndex('idx_contacts_mobile_business');
            $table->dropIndex('idx_contacts_email_business');
        });

        Schema::table('transaction_sell_lines', function (Blueprint $table) {
            $table->dropIndex('idx_tsl_transaction_variation_qty');
            $table->dropIndex('idx_tsl_variation_created');
            $table->dropIndex('idx_tsl_transaction_created');
            $table->dropIndex('idx_tsl_qty_price');
        });

        Schema::table('variation_location_details', function (Blueprint $table) {
            $table->dropIndex('idx_vld_variation_location_qty');
            $table->dropIndex('idx_vld_location_qty_available');
            $table->dropIndex('idx_vld_variation_qty_available');
        });

        Schema::table('variations', function (Blueprint $table) {
            $table->dropIndex('idx_variations_product_active');
            $table->dropIndex('idx_variations_pv_active');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_products_business_active_type');
            $table->dropIndex('idx_products_name_business');
            $table->dropIndex('idx_products_sku_business');
            $table->dropIndex('idx_products_category_active');
            $table->dropIndex('idx_products_brand_active');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex('idx_transactions_complex_query');
            $table->dropIndex('idx_transactions_location_type_date');
            $table->dropIndex('idx_transactions_contact_date');
            $table->dropIndex('idx_transactions_total_date');
        });
    }

    private function indexExists($table, $index)
    {
        return collect(Schema::getIndexes($table))
            ->contains(fn (array $existingIndex) => ($existingIndex['name'] ?? null) === $index);
    }

    private function createFunctionalIndexes()
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        try {
            DB::statement('CREATE FULLTEXT INDEX idx_products_search ON products(name, sku, description)');
            
            DB::statement('CREATE FULLTEXT INDEX idx_contacts_search ON contacts(name, mobile, email)');
            
            DB::statement('CREATE INDEX idx_transactions_date_format ON transactions(DATE(transaction_date))');
            
            DB::statement('CREATE INDEX idx_transactions_month_year ON transactions(YEAR(transaction_date), MONTH(transaction_date))');
            
        } catch (\Exception $e) {
            \Log::warning('No se pudieron crear algunos índices funcionales: ' . $e->getMessage());
        }
    }
};
