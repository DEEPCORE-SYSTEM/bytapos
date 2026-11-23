<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockAdjustmentLine extends Model
{
    protected $guarded = ['id'];

    public function variation()
    {
        return $this->belongsTo(\App\Models\Variation::class, 'variation_id');
    }
}
