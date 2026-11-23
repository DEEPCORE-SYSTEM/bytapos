<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ModifyUsersTableForSalesCmmsnAgnt extends Migration
{
    public function up()
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE users MODIFY COLUMN surname CHAR(10)');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->char('contact_no', 15)->nullable()->after('language');
            $table->text('address')->nullable()->after('contact_no');
            $table->boolean('is_cmmsn_agnt')->default(0)->after('business_id');
            $table->decimal('cmmsn_percent', 4, 2)->default(0)->after('is_cmmsn_agnt');
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
        });
    }
}
