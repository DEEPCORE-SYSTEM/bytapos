<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            if (! Schema::hasColumn('contacts', 'allow_login')) {
                $table->boolean('allow_login')->default(0);
            }

            if (! Schema::hasColumn('contacts', 'password')) {
                $table->string('password')->nullable();
            }

            if (! Schema::hasColumn('contacts', 'remember_token')) {
                $table->rememberToken();
            }
        });

        if (! Schema::hasTable('password_resets_contacts')) {
            Schema::create('password_resets_contacts', function (Blueprint $table) {
                $table->string('email')->index();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
    }
};
