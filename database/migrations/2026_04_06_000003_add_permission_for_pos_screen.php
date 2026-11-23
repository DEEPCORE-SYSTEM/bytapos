<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

class AddPermissionForPosScreen extends Migration
{
    public function up()
    {
        Permission::create(['name' => 'edit_product_discount_from_pos_screen']);
        Permission::create(['name' => 'edit_product_price_from_pos_screen']);
    }

    public function down()
    {
    }
}
