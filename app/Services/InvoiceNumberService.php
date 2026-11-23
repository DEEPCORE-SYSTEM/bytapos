<?php

namespace App\Services;

use App\Models\BusinessLocation;
use App\Models\InvoiceScheme;
use Illuminate\Support\Facades\DB;

class InvoiceNumberService
{
    public function nextFinalNumber($business_id, $location_id, $invoice_scheme_id = null): string
    {
        return DB::transaction(function () use ($business_id, $location_id, $invoice_scheme_id): string {
            if (empty($invoice_scheme_id)) {
                $scheme = $this->getInvoiceScheme($business_id, $location_id, true);
            } else {
                $scheme = InvoiceScheme::where('business_id', $business_id)
                    ->whereKey($invoice_scheme_id)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            if ($scheme->scheme_type == 'blank') {
                $prefix = $scheme->prefix;
            } else {
                $prefix = $scheme->prefix.date('Y').config('constants.invoice_scheme_separator');
            }

            $count = $scheme->start_number + $scheme->invoice_count;
            $count = str_pad($count, $scheme->total_digits, '0', STR_PAD_LEFT);

            $invoice_no = $prefix.$count;

            $scheme->invoice_count = $scheme->invoice_count + 1;
            $scheme->save();

            return $invoice_no;
        });
    }

    private function getInvoiceScheme($business_id, $location_id, bool $lockForUpdate = false)
    {
        $scheme_id = BusinessLocation::where('business_id', $business_id)
            ->where('id', $location_id)
            ->value('invoice_scheme_id');

        $query = InvoiceScheme::where('business_id', $business_id);
        if (! empty($scheme_id) && $scheme_id != 0) {
            $query->whereKey($scheme_id);
        } else {
            $query->where('is_default', 1);
        }

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->firstOrFail();
    }
}
