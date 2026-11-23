<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_vision_datasets', function (Blueprint $table) {
            $table->string('archive_disk', 50)->nullable()->after('storage_path');
            $table->string('archive_path')->nullable()->after('archive_disk');
            $table->string('archive_name')->nullable()->after('archive_path');
            $table->string('extracted_path')->nullable()->after('archive_name');
        });
    }

    public function down(): void
    {
        Schema::table('ai_vision_datasets', function (Blueprint $table) {
            $table->dropColumn(['archive_disk', 'archive_path', 'archive_name', 'extracted_path']);
        });
    }
};
