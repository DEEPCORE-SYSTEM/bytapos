<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecommerce_inventory_reservations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ecommerce_order_id');
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('location_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variation_id');
            $table->decimal('quantity', 22, 4);
            $table->string('status', 20)->default('active');
            $table->timestamp('expires_at');
            $table->timestamp('released_at')->nullable();
            $table->timestamp('converted_at')->nullable();
            $table->timestamps();

            $table->foreign('ecommerce_order_id')->references('id')->on('ecommerce_orders')->cascadeOnDelete();
            $table->index(['variation_id', 'location_id', 'status', 'expires_at'], 'ecom_reservation_stock_idx');
            $table->index(['ecommerce_order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_inventory_reservations');
    }
};
