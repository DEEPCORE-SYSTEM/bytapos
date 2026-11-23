<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('res_tables', function (Blueprint $table) {
            $table->integer('capacity')->default(4)->after('description');
            $table->enum('status', ['available', 'occupied', 'reserved', 'maintenance'])->default('available')->after('capacity');
            $table->enum('shape', ['square', 'rectangle', 'round', 'oval'])->default('square')->after('status');
            $table->string('color', 50)->default('#007bff')->after('shape');
            $table->boolean('is_active')->default(true)->after('color');
        });
    }

    public function down(): void
    {
        Schema::table('res_tables', function (Blueprint $table) {
            $table->dropColumn(['capacity', 'status', 'shape', 'color', 'is_active']);
        });
    }
};