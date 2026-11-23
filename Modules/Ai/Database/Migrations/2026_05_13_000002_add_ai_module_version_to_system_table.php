<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('system')->updateOrInsert(
            ['key' => 'ai_version'],
            ['value' => config('ai.module_version')]
        );
    }

    public function down(): void
    {
        DB::table('system')->where('key', 'ai_version')->delete();
    }
};
