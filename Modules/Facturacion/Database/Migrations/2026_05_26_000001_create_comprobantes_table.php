<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('facturacion_comprobantes', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('business_id');
            $table->foreign('business_id')->references('id')->on('business')->onDelete('restrict');
            $table->unsignedInteger('transaction_id');
            $table->foreign('transaction_id')->references('id')->on('transactions')->onDelete('restrict');

            $table->string('tipo_doc', 2);        // '01' factura, '03' boleta
            $table->string('serie', 10);           // F001, B001
            $table->string('correlativo', 10);
            $table->string('nombre_comprobante');  // F001-1, B001-1

            $table->enum('estado', ['pendiente', 'aceptado', 'rechazado', 'error'])->default('pendiente');
            $table->string('hash')->nullable();
            $table->string('sunat_code')->nullable();
            $table->text('sunat_description')->nullable();
            $table->json('sunat_notes')->nullable();

            $table->string('xml_path')->nullable();
            $table->string('cdr_path')->nullable();

            $table->timestamp('enviado_at')->nullable();
            $table->timestamps();

            $table->index('business_id');
            $table->index('transaction_id');
            $table->unique(
                ['business_id', 'tipo_doc', 'serie', 'correlativo'],
                'fact_comp_business_tipo_serie_corr_unique'
            );
        });
    }

    public function down()
    {
        if (Schema::hasTable('facturacion_comprobantes')
            && DB::table('facturacion_comprobantes')->exists()) {
            throw new \RuntimeException(
                'No se puede eliminar facturacion_comprobantes mientras existan comprobantes electrónicos. '
                .'Exporte o respalde los CPE antes de ejecutar este rollback destructivo.'
            );
        }

        Schema::dropIfExists('facturacion_comprobantes');
    }
};
