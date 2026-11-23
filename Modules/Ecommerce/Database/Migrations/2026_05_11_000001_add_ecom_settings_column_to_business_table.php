<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('business', 'ecom_settings')) {
            Schema::table('business', function (Blueprint $table) {
                $table->longText('ecom_settings')->nullable()->after('pos_settings');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('business', 'ecom_settings')) {
            Schema::table('business', function (Blueprint $table) {
                $table->dropColumn('ecom_settings');
            });
        }
    }
};
