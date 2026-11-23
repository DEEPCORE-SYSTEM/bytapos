<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

class Version12 extends Migration
{
    public function up()
    {
        $now = Carbon::now()->toDateTimeString();
        Permission::insert([
            [
                'name' => 'profit_loss_report.view',
                'guard_name' => 'web',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'direct_sell.access',
                'guard_name' => 'web',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down()
    {
    }
}
