<?php

namespace App\Console\Commands;

use App\Models\Contact;
use App\Models\Transaction;
use App\Models\User;
use App\Utils\NotificationUtil;
use App\Utils\ProductUtil;
use App\Utils\TransactionUtil;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RecurringInvoice extends Command
{
    protected $signature = 'pos:generateSubscriptionInvoices';

    protected $description = 'Creates subscribed invoices if enabled';

    protected $transactionUtil;

    protected $productUtil;

    protected $notificationUtil;

    public function __construct(TransactionUtil $transactionUtil, ProductUtil $productUtil, NotificationUtil $notificationUtil)
    {
        parent::__construct();

        $this->transactionUtil = $transactionUtil;
        $this->productUtil = $productUtil;
        $this->notificationUtil = $notificationUtil;
    }

    public function handle()
    {
        try {
            ini_set('max_execution_time', 0);
            ini_set('memory_limit', '512M');
            $transactions = Transaction::where('is_recurring', 1)
                ->where('type', 'sell')
                ->where('status', 'final')
                ->whereNull('recur_stopped_on')
                ->whereNotNull('recur_interval')
                ->whereNotNull('recur_interval_type')
                ->with(['recurring_invoices',
                    'sell_lines', 'business',
                    'sell_lines.product'])
                ->get();

            foreach ($transactions as $transaction) {
                date_default_timezone_set($transaction->business->time_zone);
                try {
                    if (! empty($transaction->business->enabled_modules)
                        && ! in_array('subscription', $transaction->business->enabled_modules)) {
                        continue;
                    }

                    $no_of_recurring_invoice_generated = count($transaction->recurring_invoices);

                    if (! empty($transaction->recur_repetitions) && $no_of_recurring_invoice_generated >= $transaction->recur_repetitions) {
                        continue;
                    }

                    $last_generated = $no_of_recurring_invoice_generated > 0 ? $transaction->recurring_invoices->max('transaction_date') : $transaction->transaction_date;

                    if (! empty($last_generated)) {
                        $last_generated_string = Carbon::parse($last_generated)->format('Y-m-d');
                        $last_generated = Carbon::parse($last_generated_string);
                        $today = Carbon::parse(Carbon::now()->format('Y-m-d'));
                        $diff_from_today = 0;
                        if ($transaction->recur_interval_type == 'days') {
                            $diff_from_today = $last_generated->diffInDays($today);
                        } elseif ($transaction->recur_interval_type == 'months') {

                            if (! empty($transaction->subscription_repeat_on)) {
                                $last_generated_string = $last_generated->format('Y-m');
                                $last_generated = Carbon::parse($last_generated_string.'-'.$transaction->subscription_repeat_on);
                            }
                            $diff_from_today = $last_generated->diffInMonths($today);
                        } elseif ($transaction->recur_interval_type == 'years') {
                            $diff_from_today = $last_generated->diffInYears($today);
                        }

                        if ($diff_from_today == 0) {
                            continue;
                        }

                        if ($diff_from_today % $transaction->recur_interval != 0) {
                            continue;
                        }
                    }

                    $save_as_draft = false;
                    $out_of_stock_product = null;
                    foreach ($transaction->sell_lines as $sell_line) {
                        if ($sell_line->product->enable_stock == 1) {
                            $current_stock = $this->productUtil->getCurrentStock($sell_line->variation_id, $transaction->location_id);

                            if ($current_stock < $sell_line->quantity) {
                                $out_of_stock_product = $sell_line->product->name.' ('.$sell_line->product->sku.')';
                                $save_as_draft = true;
                                break;
                            }
                        }
                    }

                    DB::beginTransaction();
                    $recurring_invoice = $this->transactionUtil->createRecurringInvoice($transaction, $save_as_draft);

                    if ($recurring_invoice->status == 'final') {
                        foreach ($transaction->sell_lines as $sell_line) {
                            $this->productUtil->decreaseProductQuantity(
                                $sell_line->product_id,
                                $sell_line->variation_id,
                                $transaction->location_id,
                                $sell_line->quantity
                            );
                        }

                        $business = ['id' => $transaction->business_id,
                            'accounting_method' => $transaction->business->accounting_method,
                            'location_id' => $transaction->location_id,
                        ];

                        $this->transactionUtil->mapPurchaseSell($business, $recurring_invoice->sell_lines, 'purchase');

                        $contact = Contact::find($recurring_invoice->contact_id);

                        $this->notificationUtil->autoSendNotification($transaction->business_id, 'new_sale', $recurring_invoice, $contact);
                    }

                    $recurring_invoice->out_of_stock_product = $out_of_stock_product;
                    $recurring_invoice->subscription_no = $transaction->subscription_no;

                    $created_by = User::find($transaction->created_by);
                    $this->notificationUtil->recurringInvoiceNotification($created_by, $recurring_invoice);

                    if ($created_by->id != $transaction->business->owner_id) {
                        $admin = User::find($transaction->business->owner_id);
                        $this->notificationUtil->recurringInvoiceNotification($admin, $recurring_invoice);
                    }
                    DB::commit();
                } catch (\Exception $e) {
                    DB::rollBack();
                    Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());
                }
            }

        } catch (\Exception $e) {
            Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());
            exit($e->getMessage());
        }
    }
}
