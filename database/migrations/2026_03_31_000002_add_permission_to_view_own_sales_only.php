<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

class AddPermissionToViewOwnSalesOnly extends Migration
{
    public function up()
    {
        Permission::create(['name' => 'view_own_sell_only']);
    }

    public function down()
    {
    }
}
