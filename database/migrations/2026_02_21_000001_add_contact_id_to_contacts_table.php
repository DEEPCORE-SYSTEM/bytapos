<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddContactIdToContactsTable extends Migration
{
    public function up()
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->string('contact_id')->nullable()->after('name');
        });
    }

    public function down()
    {
        Schema::table('contacts', function (Blueprint $table) {
        });
    }
}
