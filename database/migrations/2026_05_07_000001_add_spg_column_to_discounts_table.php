<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddSpgColumnToDiscountsTable extends Migration
{
    public function up()
    {
        DB::statement('ALTER TABLE discounts DROP COLUMN applicable_in_spg');

        Schema::table('discounts', function (Blueprint $table) {
            $table->string('spg', 100)->nullable()->after('is_active')->comment('Applicable in specified selling price group only. Use of applicable_in_spg column is discontinued')->index();
        });
    }

    public function down() {}
}
