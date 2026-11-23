<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'guests_count')) {
                $table->integer('guests_count')->default(1)->after('booking_note');
            }
            if (!Schema::hasColumn('bookings', 'special_requests')) {
                $table->text('special_requests')->nullable()->after('guests_count');
            }
            if (!Schema::hasColumn('bookings', 'confirmation_code')) {
                $table->string('confirmation_code', 20)->unique()->after('special_requests');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (Schema::hasColumn('bookings', 'confirmation_code')) {
                $table->dropColumn('confirmation_code');
            }
            if (Schema::hasColumn('bookings', 'special_requests')) {
                $table->dropColumn('special_requests');
            }
            if (Schema::hasColumn('bookings', 'guests_count')) {
                $table->dropColumn('guests_count');
            }
        });
    }
};