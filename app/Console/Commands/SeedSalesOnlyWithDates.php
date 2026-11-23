<?php

namespace App\Console\Commands;

use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Contact;
use App\Models\Transaction;
use App\Models\TransactionPayment;
use App\Models\User;
use App\Models\Variation;
use App\Utils\TransactionUtil;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedSalesOnlyWithDates extends Command
{
    protected $signature = 'pos:seed-sales-only
                            {--business_id= : ID del negocio}
                            {--location_id= : ID de ubicación}
                            {--count=100 : Cantidad de ventas a insertar}
                            {--days=120 : Rango de días hacia atrás}';

    protected $description = 'Inserta solo ventas con fechas diferentes y campos completos';

    public function handle()
    {
        $business = $this->resolveBusiness();
        $location = $this->resolveLocation((int) $business->id);
        $user = User::where('business_id', $business->id)->orderBy('id')->first();
        $customer = Contact::where('business_id', $business->id)
            ->whereIn('type', ['customer', 'both'])
            ->where('contact_status', 'active')
            ->orderBy('id')
            ->first();

        if (! $user || ! $customer) {
            $this->error('Falta usuario o cliente activo para registrar ventas.');
            return Command::FAILURE;
        }

        $count = max((int) $this->option('count'), 1);
        $days = max((int) $this->option('days'), 10);

        $variations = Variation::query()
            ->join('products as p', 'p.id', '=', 'variations.product_id')
            ->join('variation_location_details as vld', 'vld.variation_id', '=', 'variations.id')
            ->where('p.business_id', $business->id)
            ->where('p.is_inactive', 0)
            ->where('p.not_for_selling', 0)
            ->where('vld.location_id', $location->id)
            ->where('vld.qty_available', '>', 0)
            ->select(
                'variations.id',
                'variations.product_id',
                'variations.default_sell_price',
                'variations.default_purchase_price',
                'vld.qty_available'
            )
            ->orderBy('variations.id')
            ->get();

        if ($variations->isEmpty()) {
            $this->error('No hay variaciones con stock disponible en la ubicación seleccionada.');
            return Command::FAILURE;
        }

        $inserted = 0;
        $mapped = 0;
        $errors = 0;

        DB::transaction(function () use (
            $count,
            $days,
            $variations,
            $business,
            $location,
            $user,
            $customer,
            &$inserted,
            &$mapped,
            &$errors
        ) {
            $transactionUtil = app(TransactionUtil::class);
            $businessForMap = $business->toArray();
            $businessForMap['location_id'] = (int) $location->id;

            for ($i = 1; $i <= $count; $i++) {
                $variation = $variations[($i - 1) % $variations->count()];
                $available = (float) $variation->qty_available;
                $qty = max(min((float) random_int(1, 3), $available), 1);

                $sellPrice = (float) $variation->default_sell_price;
                if ($sellPrice <= 0) {
                    $base = (float) $variation->default_purchase_price;
                    $sellPrice = $base > 0 ? round($base * 1.25, 4) : 1;
                }

                $date = Carbon::now()
                    ->subDays(($i * 2) % $days)
                    ->setHour(9 + ($i % 8))
                    ->setMinute(($i * 7) % 60)
                    ->setSecond(0);

                $subtotal = round($qty * $sellPrice, 4);
                $invoiceNo = 'SAL-MAS-'.now()->format('Ymd').'-'.str_pad((string) $i, 5, '0', STR_PAD_LEFT);
                $refNo = 'REF-SAL-'.now()->format('Ymd').'-'.str_pad((string) $i, 5, '0', STR_PAD_LEFT);

                $tx = Transaction::create([
                    'business_id' => $business->id,
                    'location_id' => $location->id,
                    'type' => 'sell',
                    'status' => 'final',
                    'payment_status' => 'paid',
                    'contact_id' => $customer->id,
                    'invoice_no' => $invoiceNo,
                    'ref_no' => $refNo,
                    'transaction_date' => $date,
                    'total_before_tax' => $subtotal,
                    'tax_amount' => 0,
                    'discount_amount' => 0,
                    'shipping_charges' => 0,
                    'final_total' => $subtotal,
                    'created_by' => $user->id,
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);

                $line = $tx->sell_lines()->create([
                    'product_id' => $variation->product_id,
                    'variation_id' => $variation->id,
                    'quantity' => $qty,
                    'unit_price' => $sellPrice,
                    'unit_price_before_discount' => $sellPrice,
                    'unit_price_inc_tax' => $sellPrice,
                    'item_tax' => 0,
                    'tax_id' => null,
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);

                TransactionPayment::create([
                    'transaction_id' => $tx->id,
                    'business_id' => $business->id,
                    'amount' => $subtotal,
                    'method' => 'cash',
                    'paid_on' => $date,
                    'payment_ref_no' => 'PAY-SAL-'.str_pad((string) $tx->id, 6, '0', STR_PAD_LEFT),
                    'created_by' => $user->id,
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);

                try {
                    $transactionUtil->mapPurchaseSell($businessForMap, collect([$line]), 'purchase', false);
                    $mapped++;
                } catch (\Throwable $e) {
                    $errors++;
                }

                $inserted++;
            }
        });

        $this->info("Ventas insertadas: {$inserted}");
        $this->info("Ventas con mapeo de stock OK: {$mapped}");
        if ($errors > 0) {
            $this->warn("Ventas sin mapeo por stock insuficiente: {$errors}");
        }
        $this->info("Fechas: todas distintas dentro de los últimos {$days} días.");

        return Command::SUCCESS;
    }

    private function resolveBusiness(): Business
    {
        $businessId = $this->option('business_id');
        if (! empty($businessId)) {
            $business = Business::find($businessId);
            if ($business) {
                return $business;
            }
        }

        return Business::orderBy('id')->firstOrFail();
    }

    private function resolveLocation(int $businessId): BusinessLocation
    {
        $locationId = $this->option('location_id');
        if (! empty($locationId)) {
            $location = BusinessLocation::where('business_id', $businessId)
                ->where('id', $locationId)
                ->first();
            if ($location) {
                return $location;
            }
        }

        return BusinessLocation::where('business_id', $businessId)->orderBy('id')->firstOrFail();
    }
}

