<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('contacts') || Schema::hasColumn('contacts', 'sunat_document_type')) {
            return;
        }

        Schema::table('contacts', function (Blueprint $table): void {
            $table->string('sunat_document_type', 1)
                ->nullable()
                ->after('tax_number')
                ->comment('Tipo de documento de identidad según SUNAT Catálogo 06');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('contacts') || ! Schema::hasColumn('contacts', 'sunat_document_type')) {
            return;
        }

        Schema::table('contacts', function (Blueprint $table): void {
            $table->dropColumn('sunat_document_type');
        });
    }
};
