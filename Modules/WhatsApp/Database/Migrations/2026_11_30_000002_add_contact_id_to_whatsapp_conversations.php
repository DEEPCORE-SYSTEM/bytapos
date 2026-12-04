<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Vincula cada chat de WhatsApp con su cliente en Contactos (permiso "Registrar clientes"). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_conversations') && ! Schema::hasColumn('whatsapp_conversations', 'contact_id')) {
            Schema::table('whatsapp_conversations', function (Blueprint $table) {
                $table->unsignedInteger('contact_id')->nullable()->index()->after('contact_name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('whatsapp_conversations') && Schema::hasColumn('whatsapp_conversations', 'contact_id')) {
            Schema::table('whatsapp_conversations', function (Blueprint $table) {
                $table->dropIndex(['contact_id']);
                $table->dropColumn('contact_id');
            });
        }
    }
};
