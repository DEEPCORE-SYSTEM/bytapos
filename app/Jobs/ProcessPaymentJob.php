<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ProcessPaymentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 5;
    public $timeout = 120;
    public $backoff = [30, 60, 120, 300]; // Reintentar en 30s, 1m, 2m, 5m

    protected $paymentData;
    protected $transactionId;

    public function __construct($paymentData, $transactionId)
    {
        $this->paymentData = $paymentData;
        $this->transactionId = $transactionId;
    }

    public function handle(): void
    {
        try {
            Log::info("Processing payment job for transaction: {$this->transactionId}");

            DB::beginTransaction();

            $result = $this->processExternalPayment();

            if ($result['success']) {
                $this->updateTransactionStatus('paid', $result['reference']);
                
                $this->sendPaymentConfirmation();
                
                Log::info("Payment processed successfully for transaction: {$this->transactionId}");
            } else {
                throw new \Exception("Payment failed: " . $result['error']);
            }

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error("Payment job failed for transaction: {$this->transactionId}", [
                'error' => $e->getMessage(),
                'payment_data' => $this->paymentData
            ]);
            
            $this->updateTransactionStatus('failed', null, $e->getMessage());
            
            throw $e;
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("Payment job permanently failed for transaction: {$this->transactionId}", [
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts()
        ]);

        $this->updateTransactionStatus('permanently_failed', null, $exception->getMessage());
    }

    private function processExternalPayment(): array
    {
        
        $success = rand(0, 100) > 20; // 80% de éxito para demo
        
        if ($success) {
            return [
                'success' => true,
                'reference' => 'PAY_' . time() . '_' . rand(1000, 9999),
                'amount' => $this->paymentData['amount']
            ];
        } else {
            return [
                'success' => false,
                'error' => 'Payment gateway timeout'
            ];
        }
    }

    private function updateTransactionStatus($status, $reference = null, $error = null): void
    {
        DB::table('transactions')
            ->where('id', $this->transactionId)
            ->update([
                'payment_status' => $status,
                'payment_reference' => $reference,
                'payment_error' => $error,
                'updated_at' => now()
            ]);
    }

    private function sendPaymentConfirmation(): void
    {
        Log::info("Payment confirmation sent for transaction: {$this->transactionId}");
    }
}