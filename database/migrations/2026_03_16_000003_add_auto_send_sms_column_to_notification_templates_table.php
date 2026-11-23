<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAutoSendSmsColumnToNotificationTemplatesTable extends Migration
{
    public function up()
    {
        Schema::table('notification_templates', function (Blueprint $table) {
            $table->boolean('auto_send_sms')->after('auto_send')->default(0);
        });
    }

    public function down()
    {
        Schema::table('notification_templates', function (Blueprint $table) {
        });
    }
}
