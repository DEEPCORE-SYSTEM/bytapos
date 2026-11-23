<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

return new class extends Migration
{
    public function up(): void
    {
        Permission::findOrCreate('ecommerce.manage_store');
        Permission::findOrCreate('ecommerce.view_orders');
        Permission::findOrCreate('ecommerce.update_orders');
    }

    public function down(): void
    {
        Permission::whereIn('name', [
            'ecommerce.manage_store',
            'ecommerce.view_orders',
            'ecommerce.update_orders',
        ])->delete();
    }
};
