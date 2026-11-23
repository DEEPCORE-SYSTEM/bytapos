<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSubTypeColumnToTransactionsTable extends Migration
{
    public function up()
    {
        Schema::table('transactions', function (Blueprint $table) {

            $table->string('sub_type', 20)->nullable()->after('type');

            $table->index('sub_type');
        });
    }

    public function down()
    {
        Schema::table('transactions', function (Blueprint $table) {
        });
    }
}
