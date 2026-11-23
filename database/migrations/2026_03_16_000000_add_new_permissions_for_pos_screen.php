<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

class AddNewPermissionsForPosScreen extends Migration
{
    public function up()
    {
        Permission::create(['name' => 'edit_product_price_from_sale_screen']);
        Permission::create(['name' => 'edit_product_discount_from_sale_screen']);
    }

    public function down()
    {
    }
}
