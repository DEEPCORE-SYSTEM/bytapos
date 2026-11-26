<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Línea de "Servicio / mano de obra" de una venta (caja de reparaciones).
 * No es un producto: solo guarda el precio cobrado en esa venta.
 * Una sola línea por venta (transaction_id único).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_service_lines', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('transaction_id')->unsigned()->unique();
            $table->foreign('transaction_id')->references('id')->on('transactions')->onDelete('cascade');
            $table->decimal('quantity', 22, 4)->default(1);
            $table->decimal('unit_price', 22, 4)->comment('Precio sin impuesto');
            $table->decimal('unit_price_inc_tax', 22, 4)->comment('Precio con impuesto (lo que escribe el cajero)');
            $table->decimal('item_tax', 22, 4)->default(0)->comment('Impuesto por unidad');
            $table->integer('tax_id')->unsigned()->nullable();
            $table->foreign('tax_id')->references('id')->on('tax_rates')->nullOnDelete();
            $table->integer('created_by')->unsigned()->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_service_lines');
    }
};
