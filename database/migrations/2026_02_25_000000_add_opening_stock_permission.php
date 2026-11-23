<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

class AddOpeningStockPermission extends Migration
{
    public function up()
    {
        $insert_data = ['name' => 'product.opening_stock',
            'guard_name' => 'web',
        ];

        Permission::create($insert_data);
    }

    public function down()
    {
    }
}
