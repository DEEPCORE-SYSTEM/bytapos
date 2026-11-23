<?php

namespace App\Events;

use App\Models\TransactionPayment;
use Illuminate\Queue\SerializesModels;

class TransactionPaymentAdded
{
    use SerializesModels;

    public $transactionPayment;

    public $formInput;

    public function __construct(TransactionPayment $transactionPayment, $formInput = [])
    {
        $this->transactionPayment = $transactionPayment;
        $this->formInput = $formInput;
    }
}
