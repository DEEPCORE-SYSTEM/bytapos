<?php

namespace Modules\Ecommerce\Entities;

use Illuminate\Database\Eloquent\Model;

class EcommerceCustomerActivity extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['metadata' => 'array', 'occurred_at' => 'datetime'];
}
