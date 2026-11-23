<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AddPermissionToAccessDefaultSellingPrice extends Migration
{
    public function up()
    {
        Permission::create(['name' => 'access_default_selling_price']);

        $roles = Role::get();
        foreach ($roles as $role) {
            $role->givePermissionTo('access_default_selling_price');
        }
    }

    public function down()
    {
    }
}
