<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('ai_settings', 'support_endpoint')) {
                $table->string('support_endpoint')->nullable()->after('support_handoff_channel');
            }
            if (! Schema::hasColumn('ai_settings', 'openai_api_key')) {
                $table->text('openai_api_key')->nullable()->after('support_endpoint');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ai_settings', function (Blueprint $table) {
            $table->dropColumn(array_filter([
                Schema::hasColumn('ai_settings', 'support_endpoint')  ? 'support_endpoint'  : null,
                Schema::hasColumn('ai_settings', 'openai_api_key')    ? 'openai_api_key'    : null,
            ]));
        });
    }
};
