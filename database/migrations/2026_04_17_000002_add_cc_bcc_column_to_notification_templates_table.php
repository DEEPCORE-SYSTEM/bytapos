<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCcBccColumnToNotificationTemplatesTable extends Migration
{
    public function up()
    {
        Schema::table('notification_templates', function (Blueprint $table) {
            $table->string('cc')->nullable()->after('subject');
            $table->string('bcc')->nullable()->after('cc');
        });
    }

    public function down() {}
}
