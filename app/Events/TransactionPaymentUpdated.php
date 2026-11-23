<?php

namespace App\Events;

use App\Models\TransactionPayment;
use Illuminate\Queue\SerializesModels;

class TransactionPaymentUpdated
{
    use SerializesModels;

    public $transactionPayment;

    public $transactionType;

    public function __construct(TransactionPayment $transactionPayment, $transactionType)
    {
        $this->transactionPayment = $transactionPayment;
        $this->transactionType = $transactionType;
    }
}
