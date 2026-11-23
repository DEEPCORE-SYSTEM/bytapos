<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

return new class extends Migration
{
    public function up(): void
    {
        Permission::findOrCreate('ai.view_dashboard');
        Permission::findOrCreate('ai.manage_settings');
        Permission::findOrCreate('ai.manage_documents');
        Permission::findOrCreate('ai.manage_datasets');
        Permission::findOrCreate('ai.manage_runs');
    }

    public function down(): void
    {
        Permission::whereIn('name', [
            'ai.view_dashboard',
            'ai.manage_settings',
            'ai.manage_documents',
            'ai.manage_datasets',
            'ai.manage_runs',
        ])->delete();
    }
};
