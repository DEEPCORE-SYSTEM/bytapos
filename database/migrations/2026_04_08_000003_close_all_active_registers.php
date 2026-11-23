<?php

use App\Models\CashRegister;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;

class CloseAllActiveRegisters extends Migration
{
    public function up()
    {
        CashRegister::where('status', 'open')
            ->whereNull('location_id')
            ->update([
                'closed_at' => Carbon::now()->format('Y-m-d H:i:s'),
                'status' => 'close',
            ]);
    }

    public function down()
    {
    }
}
