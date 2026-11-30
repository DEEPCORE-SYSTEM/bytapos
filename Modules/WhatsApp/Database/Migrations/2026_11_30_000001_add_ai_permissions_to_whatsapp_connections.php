<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('whatsapp_connections', 'ai_permissions')) {
            Schema::table('whatsapp_connections', function (Blueprint $table) {
                // Permisos del asistente IA: {"stock": "none|availability|exact", "hide_out_of_stock": bool, ...}
                $table->json('ai_permissions')->nullable()->after('ai_interpretation');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('whatsapp_connections', 'ai_permissions')) {
            Schema::table('whatsapp_connections', function (Blueprint $table) {
                $table->dropColumn('ai_permissions');
            });
        }
    }
};
