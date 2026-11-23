<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

class AddPermissionForDiscount extends Migration
{
    public function up()
    {
        Permission::create(['name' => 'discount.access']);
    }

    public function down()
    {
    }
}
