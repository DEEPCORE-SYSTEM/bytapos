<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionSellLinesPurchaseLines extends Model
{
    protected $guarded = ['id'];

    public function purchase_line()
    {
        return $this->belongsTo(\App\Models\PurchaseLine::class, 'purchase_line_id');
    }
}
