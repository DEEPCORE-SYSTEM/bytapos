<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_settings') || Schema::hasColumn('ai_settings', 'support_endpoint')) {
            return;
        }

        Schema::table('ai_settings', function (Blueprint $table) {
            $table->string('support_endpoint')->nullable()->after('support_model');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('ai_settings') || ! Schema::hasColumn('ai_settings', 'support_endpoint')) {
            return;
        }

        Schema::table('ai_settings', function (Blueprint $table) {
            $table->dropColumn('support_endpoint');
        });
    }
};
