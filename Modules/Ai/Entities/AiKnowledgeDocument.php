<?php

namespace Modules\Ai\Entities;

use Illuminate\Database\Eloquent\Model;

class AiKnowledgeDocument extends Model
{
    protected $guarded = ['id'];

    public function business()
    {
        return $this->belongsTo(\App\Models\Business::class, 'business_id');
    }

    public function scopeForBusiness($query, int $businessId)
    {
        return $query->where('business_id', $businessId);
    }
}
