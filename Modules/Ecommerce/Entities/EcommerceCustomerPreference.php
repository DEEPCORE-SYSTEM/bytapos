<?php

namespace Modules\Ecommerce\Entities;

use Illuminate\Database\Eloquent\Model;

class EcommerceCustomerPreference extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'personalized_recommendations' => 'boolean',
        'operational_emails' => 'boolean',
        'marketing_emails' => 'boolean',
    ];
}
