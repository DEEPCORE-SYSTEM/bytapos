<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

class CreatePermissionForSellsAndPurchase extends Migration
{
    public function up()
    {
        Permission::findOrCreate('purchase.payments');
        Permission::findOrCreate('sell.payments');
    }

    public function down() {}
}
