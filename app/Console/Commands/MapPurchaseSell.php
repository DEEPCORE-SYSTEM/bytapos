<?php

namespace App\Console\Commands;

use App\Models\Business;
use App\Models\PurchaseLine;
use App\Models\Transaction;
use App\Utils\BusinessUtil;
use App\Utils\TransactionUtil;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MapPurchaseSell extends Command
{
    protected $signature = 'pos:mapPurchaseSell';

    protected $description = 'Delete existing mapping and Add mapping for purchase & Sell for all transactions of all businesses.';

    protected $transactionUtil;

    protected $businessUtil;

    public function __construct(TransactionUtil $transactionUtil, BusinessUtil $businessUtil)
    {
        parent::__construct();

        $this->transactionUtil = $transactionUtil;
        $this->businessUtil = $businessUtil;
    }

    public function handle()
    {
        try {
            ini_set('max_execution_time', 0);
            ini_set('memory_limit', '512M');

            DB::beginTransaction();




            DB::table('transaction_sell_lines_purchase_lines')->delete();

            PurchaseLine::whereNotNull('created_at')
                ->update(['quantity_sold' => 0]);

            $businesses = Business::all();

            foreach ($businesses as $business) {
                $transactions = Transaction::where('business_id', $business->id)
                    ->with('sell_lines')
                    ->where('type', 'sell')
                    ->where('status', 'final')
                    ->orderBy('created_at', 'asc')
                    ->get();

                $pos_settings = empty($business->pos_settings) ? $this->businessUtil->defaultPosSettings() : json_decode($business->pos_settings, true);

                foreach ($transactions as $transaction) {
                    $business_formatted = ['id' => $business->id,
                        'accounting_method' => $business->accounting_method,
                        'location_id' => $transaction->location_id,
                        'pos_settings' => $pos_settings,
                    ];

                    foreach ($transaction->sell_lines as $line) {
                        if (! empty($line->lot_no_line_id)) {
                            $this->transactionUtil->mapPurchaseSell($business_formatted, [$line], 'purchase', false);
                        }
                    }
                }

                foreach ($transactions as $transaction) {
                    $business_formatted = ['id' => $business->id,
                        'accounting_method' => $business->accounting_method,
                        'location_id' => $transaction->location_id,
                        'pos_settings' => $pos_settings,
                    ];

                    foreach ($transaction->sell_lines as $line) {
                        if (empty($line->lot_no_line_id)) {
                            $this->transactionUtil->mapPurchaseSell($business_formatted, [$line], 'purchase', false);
                        }
                    }
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            exit($e->getMessage());
        }
    }
}
