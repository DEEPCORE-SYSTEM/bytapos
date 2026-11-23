<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

class AddAccountPermission extends Migration
{
    public function up()
    {
        Permission::create(['name' => 'account.access']);
    }

    public function down()
    {
    }
}
