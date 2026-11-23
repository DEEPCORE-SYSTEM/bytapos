<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('system')->updateOrInsert(
            ['key' => 'ecommerce_version'],
            ['value' => config('ecommerce.module_version')]
        );
    }

    public function down(): void
    {
        DB::table('system')->where('key', 'ecommerce_version')->delete();
    }
};
