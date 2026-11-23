<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIsServiceStaffToRolesTable extends Migration
{
    public function up()
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->boolean('is_service_staff')->default(0)->after('is_default');
        });
    }

    public function down()
    {
        Schema::table('roles', function (Blueprint $table) {
        });
    }
}
