<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddSuperadminRelatedFieldsBusiness extends Migration
{
    public function up()
    {
        Schema::table('business', function (Blueprint $table) {
            $table->integer('created_by')->nullable()->after('ref_no_prefixes');
            $table->boolean('is_active')->default(true)->after('created_by');
        });

        DB::table('system')->insert(['key' => 'default_business_active_status', 'value' => 1]);
    }

    public function down()
    {
        Schema::table('business', function (Blueprint $table) {
        });
    }
}
