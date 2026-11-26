<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Revierte la versión anterior de "mano de obra", que creaba un producto falso
 * ("Servicio / mano de obra") y agregaba columnas a products.
 *
 * El producto NO se borra: borrar un producto elimina en cascada sus líneas de venta.
 * Solo se desactiva y se marca como "no para venta" para que deje de aparecer.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'is_repair_service')) {
            return;
        }

        DB::table('products')
            ->where('is_repair_service', 1)
            ->update(['is_inactive' => 1, 'not_for_selling' => 1]);

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['is_repair_service']);
            $table->dropColumn(['is_repair_service', 'repair_service_type']);
        });
    }

    public function down(): void
    {
        // Sin reversa: la funcionalidad anterior fue reemplazada por transaction_service_lines.
    }
};
