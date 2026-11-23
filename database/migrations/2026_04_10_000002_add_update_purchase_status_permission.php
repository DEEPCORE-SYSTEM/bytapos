<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

class AddUpdatePurchaseStatusPermission extends Migration
{
    public function up()
    {
        Permission::create(['name' => 'purchase.update_status']);
    }

    public function down()
    {
    }
}
