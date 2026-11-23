<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddWhatsappTextColumnToNotificationTemplatesTable extends Migration
{
    public function up()
    {
        Schema::table('notification_templates', function (Blueprint $table) {
            $table->text('whatsapp_text')->nullable()->after('sms_body');
            $table->boolean('auto_send_wa_notif')->default(0)->after('auto_send_sms');
        });
    }

    public function down() {}
}
