<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

class AddViewPurchasePricePermission extends Migration
{
    public function up()
    {
        Permission::create(['name' => 'view_purchase_price']);
    }

    public function down()
    {
    }
}
