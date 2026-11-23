<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ModifyBookingStatusColumnInBookingsTable extends Migration
{
    public function up()
    {
        DB::statement('ALTER TABLE bookings MODIFY COLUMN `booking_status` VARCHAR(191) NOT NULL;');
        Schema::table('bookings', function (Blueprint $table) {
            $table->index('booking_status');
        });
    }

    public function down() {}
}
