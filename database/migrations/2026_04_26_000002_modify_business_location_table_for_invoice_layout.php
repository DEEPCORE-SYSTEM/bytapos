<?php

use App\Models\BusinessLocation;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ModifyBusinessLocationTableForInvoiceLayout extends Migration
{
    public function up()
    {
        Schema::table('business_locations', function (Blueprint $table) {
            $table->integer('sale_invoice_layout_id')->nullable()->after('invoice_layout_id');
        });

        BusinessLocation::whereNotNull('id')->update([
            'sale_invoice_layout_id' => DB::raw('invoice_layout_id'),
        ]);
    }

    public function down()
    {
    }
}
