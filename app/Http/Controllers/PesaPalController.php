<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Log;

class PesaPalController extends Controller
{
    public function pesaPalPaymentConfirmation($transaction_id, $status, $payment_method, $merchant_reference)
    {
        $class = new \Modules\Superadmin\Http\Controllers\PesaPalController;
        Log::emergency('transaction_id:'.$transaction_id.'status:'.$status.'payment_method:'.$payment_method);

        $class->pesaPalPaymentConfirmation($transaction_id, $status, $payment_method, $merchant_reference);
    }
}
