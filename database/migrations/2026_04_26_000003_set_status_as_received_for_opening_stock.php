<?php

use App\Models\Transaction;
use Illuminate\Database\Migrations\Migration;

class SetStatusAsReceivedForOpeningStock extends Migration
{
    public function up()
    {
        Transaction::where('type', 'opening_stock')
            ->where('status', '!=', 'received')
            ->update(['status' => 'received']);
    }

    public function down()
    {
    }
}
