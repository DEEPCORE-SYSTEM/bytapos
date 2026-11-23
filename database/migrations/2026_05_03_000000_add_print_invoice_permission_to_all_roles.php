<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AddPrintInvoicePermissionToAllRoles extends Migration
{
    public function up()
    {
        $permission_exists = Permission::where('name', 'print_invoice')
            ->exists();

        if (! $permission_exists) {
            Permission::create([
                'name' => 'print_invoice',
                'guard_name' => 'web',
            ]);
        }
        $roles = Role::all();

        foreach ($roles as $role) {
            $role->givePermissionTo('print_invoice');
        }
    }

    public function down() {}
}
