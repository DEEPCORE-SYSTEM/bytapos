<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use Illuminate\Console\Command;

class BackfillTransactionRefNo extends Command
{
    protected $signature = 'pos:backfill-ref-no
                            {--business_id= : Filtrar por negocio}
                            {--dry-run : Solo mostrar cambios}';

    protected $description = 'Completa ref_no faltante en operaciones generadas automáticamente';

    public function handle()
    {
        $businessId = $this->option('business_id');
        $dryRun = (bool) $this->option('dry-run');
        $updated = 0;

        Transaction::query()
            ->when(! empty($businessId), function ($q) use ($businessId) {
                $q->where('business_id', $businessId);
            })
            ->whereIn('type', ['purchase', 'sell'])
            ->where(function ($q) {
                $q->whereNull('ref_no')->orWhere('ref_no', '');
            })
            ->where(function ($q) {
                $q->where('invoice_no', 'like', 'PUR-AUTO-%')
                    ->orWhere('invoice_no', 'like', 'SAL-AUTO-%');
            })
            ->orderBy('id')
            ->chunk(500, function ($rows) use ($dryRun, &$updated) {
                foreach ($rows as $tx) {
                    $prefix = $tx->type === 'purchase' ? 'REF-PUR' : 'REF-SAL';
                    $date = optional($tx->transaction_date)->format('Ymd') ?? now()->format('Ymd');
                    $ref = $prefix.'-'.$date.'-'.str_pad((string) $tx->id, 6, '0', STR_PAD_LEFT);

                    if ($dryRun) {
                        $this->line("TX {$tx->id}: {$tx->invoice_no} -> {$ref}");
                    } else {
                        $tx->ref_no = $ref;
                        $tx->save();
                    }
                    $updated++;
                }
            });

        $msg = $dryRun
            ? "Simulación completada. Operaciones a actualizar: {$updated}."
            : "Actualización completada. Operaciones actualizadas: {$updated}.";
        $this->info($msg);

        return Command::SUCCESS;
    }
}

