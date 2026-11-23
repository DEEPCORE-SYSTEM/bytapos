<?php

use App\Models\Contact;
use Illuminate\Database\Migrations\Migration;

class ModifyTypeColumnToVarcharInContactsTable extends Migration
{
    public function up()
    {
        DB::statement('ALTER TABLE contacts MODIFY COLUMN `type` VARCHAR(191) NOT NULL');

        Contact::where('type', '=', '')
            ->orWhereNull('type')
            ->update(['type' => 'lead']);
    }

    public function down() {}
}
