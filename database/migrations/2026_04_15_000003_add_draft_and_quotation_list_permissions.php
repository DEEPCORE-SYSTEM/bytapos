<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

class AddDraftAndQuotationListPermissions extends Migration
{
    public function up()
    {
        Permission::create(['name' => 'list_drafts']);
        Permission::create(['name' => 'list_quotations']);
    }

    public function down()
    {
    }
}
